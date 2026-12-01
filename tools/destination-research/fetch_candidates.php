<?php
/**
 * Photo candidates for photo subjects: Flickr (licences that allow commercial reuse and edits:
 * CC BY, CC BY-SA, CC0, Public Domain Mark, no known copyright restrictions) and Wikimedia
 * Commons (CC BY / CC BY-SA / CC0 / public domain). Commons is skipped for the rest of the run
 * once it starts refusing requests. Writes <candDir>/cand-<tag>.jsonl in the image-audit format
 * (subject_sheets.php shows them, apply_subjects.php downloads the pick with its credit).
 *
 *   php tools/destination-research/fetch_candidates.php <subjects.json> <candDir> <tag>
 */
[$_, $sfile, $out, $tag] = $argv;
@mkdir("$out/thumbs", 0777, true);
$subjects = json_decode(file_get_contents($sfile), true);
$UA = 'image-audit-script/1.0 (generic client)';
$ctx = stream_context_create(['http' => ['header' => "User-Agent: $UA\r\n", 'timeout' => 40, 'ignore_errors' => true]]);
$bad = '~\b(map|maps|logo|seal|flag|coat of arms|locator|diagram|chart|signature|stamp|banknote|coin|poster|document|scan|svg|plan|layout|route|signage|screenshot|newspaper|ticket|menu|djvu|pdf|label|advertisement)\b~i';
$FLICKR_LIC = [4 => 'CC BY 2.0', 5 => 'CC BY-SA 2.0', 7 => 'No known copyright restrictions', 9 => 'CC0', 10 => 'Public Domain Mark', 11 => 'CC BY 4.0', 12 => 'CC BY-SA 4.0'];
$commonsOk = true;

function http(string $url, $ctx, int &$status): string|false
{
    $d = @file_get_contents($url, false, $ctx);
    $status = 0;
    foreach (($http_response_header ?? []) as $h) if (preg_match('~^HTTP/\S+\s+(\d+)~', $h, $m)) $status = (int) $m[1];
    return $status === 200 ? $d : false;
}

function flickr(string $q, $ctx, array $lic): array
{
    $st = 0;
    $html = http('https://www.flickr.com/search/?text=' . rawurlencode($q) . '&license=' . implode('%2C', array_keys($lic)) . '&sort=relevance', $ctx, $st);
    if ($html === false) return [];
    $out = [];
    $pos = 0;
    while (($p = strpos($html, '"_flickrModelRegistry":"photo-lite-models"', $pos)) !== false && count($out) < 4) {
        $pos = $p + 10;
        $start = strrpos(substr($html, 0, $p), '{');
        $depth = 0; $end = null; $inStr = false;
        for ($i = $start, $n = strlen($html); $i < $n; $i++) {
            $c = $html[$i];
            if ($inStr) { if ($c === '\\') { $i++; continue; } if ($c === '"') $inStr = false; continue; }
            if ($c === '"') $inStr = true; elseif ($c === '{') $depth++; elseif ($c === '}') { if (--$depth === 0) { $end = $i; break; } }
        }
        if ($end === null) break;
        $m = json_decode(substr($html, $start, $end - $start + 1), true);
        if (!$m || !isset($lic[(int) ($m['license'] ?? -1)])) continue;
        $sz = $m['sizes']['data'] ?? [];
        $get = function (array $keys) use ($sz) { foreach ($keys as $k) if (!empty($sz[$k]['data']['url'])) return ['https:' . $sz[$k]['data']['url'], (int) $sz[$k]['data']['width'], (int) $sz[$k]['data']['height']]; return null; };
        $th = $get(['n', 'm', 'w']); $big = $get(['b', 'c', 'l', 'z']);
        if (!$th || !$big || !preg_match('~/(\d+)_[0-9a-f]+~', $big[0], $im)) continue;
        [$w, $h] = [$big[1], $big[2]];
        if ($w < 640 || $w / max($h, 1) < 1.05 || $w / max($h, 1) > 2.4) continue;
        $owner = ($m['pathAlias'] ?? '') ?: ($m['ownerNsid'] ?? '');
        $title = html_entity_decode((string) ($m['title'] ?? ''), ENT_QUOTES);
        $out[] = ['title' => $title . ' (Flickr)', 'thumb' => $th[0], 'orig' => $big[0], 'w' => $w, 'h' => $h, 'license' => $lic[(int) $m['license']],
            'license_url' => '', 'artist' => (string) (($m['realname'] ?? '') ?: ($m['username'] ?? '')), 'desc' => mb_substr(strip_tags(html_entity_decode((string) ($m['description'] ?? ''))), 0, 200),
            'page' => 'https://www.flickr.com/photos/' . $owner . '/' . $im[1] . '/', 'source' => 'flickr'];
    }
    return $out;
}

function commons(string $q, $ctx, bool &$ok, string $bad): array
{
    if (!$ok) return [];
    $st = 0;
    $raw = http('https://commons.wikimedia.org/w/api.php?' . http_build_query([
        'action' => 'query', 'format' => 'json', 'generator' => 'search', 'gsrnamespace' => 6, 'gsrsearch' => "$q filetype:bitmap", 'gsrlimit' => 12,
        'prop' => 'imageinfo', 'iiprop' => 'url|size|mime|extmetadata', 'iiextmetadatafilter' => 'LicenseShortName|Artist|LicenseUrl|ImageDescription',
    ]), $ctx, $st);
    if ($raw === false) { if ($st === 429 || $st >= 500 || $st === 0) { $ok = false; fwrite(STDERR, "  commons refused ($st), Flickr only from here\n"); } return []; }
    $pages = json_decode($raw, true)['query']['pages'] ?? [];
    uasort($pages, fn ($a, $b) => ($a['index'] ?? 0) <=> ($b['index'] ?? 0));
    $out = [];
    foreach ($pages as $p) {
        $i = $p['imageinfo'][0] ?? null;
        if (!$i || empty($i['url'])) continue;
        $thumb = preg_replace('~^https://upload\.wikimedia\.org/wikipedia/commons/([0-9a-f])/([0-9a-f]{2})/([^/?]+).*$~', 'https://thumb.wikimedia.org/wikipedia/commons/thumb/$1/$2/$3/330px-$3', (string) $i['url']);
        $lic = strip_tags($i['extmetadata']['LicenseShortName']['value'] ?? '');
        $w = (int) $i['width']; $h = (int) $i['height'];
        if (!str_contains($thumb, '/thumb/') || !in_array($i['mime'], ['image/jpeg', 'image/png', 'image/webp'], true)) continue;
        if ($w < 700 || $h < 450 || $w / max($h, 1) < 1.05 || $w / max($h, 1) > 2.4) continue;
        if (!preg_match('~^(CC BY|CC-BY|CC0|Public domain|PD)~i', $lic) || preg_match($bad, $p['title'])) continue;
        $out[] = ['title' => substr($p['title'], 5), 'thumb' => $thumb, 'orig' => $i['url'], 'w' => $w, 'h' => $h, 'license' => $lic,
            'license_url' => $i['extmetadata']['LicenseUrl']['value'] ?? '', 'artist' => trim(html_entity_decode(strip_tags($i['extmetadata']['Artist']['value'] ?? ''))),
            'desc' => mb_substr(trim(html_entity_decode(strip_tags($i['extmetadata']['ImageDescription']['value'] ?? ''))), 0, 200), 'page' => $i['descriptionurl'], 'source' => 'commons'];
        if (count($out) >= 4) break;
    }
    return $out;
}

$file = "$out/cand-$tag.jsonl";
$done = [];
$keep = [];
// RETRY_EMPTY=1: search again for subjects that found nothing last time (e.g. while Commons refused)
$retry = getenv('RETRY_EMPTY') === '1';
if (is_file($file)) foreach (file($file) as $line) {
    $r = json_decode($line, true);
    if (!$r) continue;
    if ($retry && !$r['candidates']) continue;
    $done[$r['id']] = true;
    $keep[] = rtrim($line, "
");
}
if ($retry) file_put_contents($file, $keep ? implode("
", $keep) . "
" : '');
$fh = fopen($file, 'a');
foreach ($subjects as $s) {
    if (isset($done[$s['id']])) continue;
    $f = flickr($s['query'], $ctx, $FLICKR_LIC);
    sleep(2);
    $c = commons($s['query'], $ctx, $commonsOk, $bad);
    if ($commonsOk) sleep(2);
    if (count($f) + count($c) < 2 && !empty($s['alt_query']) && $s['alt_query'] !== $s['query']) {
        $f = array_merge($f, flickr($s['alt_query'], $ctx, $FLICKR_LIC));
        sleep(2);
    }
    // alternate the two sources so each shows in the first cells of the review sheet
    $list = []; $seenPage = [];
    for ($i = 0; $i < 4 && count($list) < 4; $i++) foreach ([$c[$i] ?? null, $f[$i] ?? null] as $x) if ($x && !isset($seenPage[$x['page']]) && count($list) < 4) { $seenPage[$x['page']] = 1; $list[] = $x; }
    foreach ($list as &$x) {
        $tf = "$out/thumbs/" . md5($x['thumb']) . '.jpg';
        if (!is_file($tf)) { $st = 0; $d = http($x['thumb'], $ctx, $st); if ($d !== false) file_put_contents($tf, $d); usleep(200000); }
        $x['thumb_file'] = is_file($tf) ? $tf : '';
    }
    unset($x);
    fwrite($fh, json_encode(['id' => $s['id'], 'candidates' => $list], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n");
    fflush($fh);
    fwrite(STDERR, "#{$s['id']} {$s['name']} ({$s['place']}): " . count($list) . "\n");
}
fclose($fh);
fwrite(STDERR, "done\n");
