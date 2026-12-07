<?php
/**
 * Photo candidates for photo subjects: Flickr (licences that allow commercial reuse and edits:
 * CC BY, CC BY-SA, CC0, Public Domain Mark, no known copyright restrictions) and Wikimedia
 * Commons (CC BY / CC BY-SA / CC0 / public domain). When Commons throttles, the run waits and
 * retries; after three refusals in a row Commons is skipped for the rest of the run. Writes <candDir>/cand-<tag>.jsonl in the image-audit format
 * (subject_sheets.php shows them, apply_subjects.php downloads the pick with its credit).
 *
 *   php tools/destination-research/fetch_candidates.php <subjects.json> <candDir> <tag>
 *
 * CATEGORY_ONLY=1 browses only Commons categories (places without a checked photo): the subject's own
 * `commons_category` when it has one (commons_leads.php), else the town's category. PREV_DIR skips
 * photos a subject was already shown, ONLY_PAGES=<file> keeps the run to those town pages.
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


/**
 * A Commons API call, decoded. When Commons throttles (a 429, or a 200 with a plain-text "too many
 * requests" page instead of JSON) wait and try again, longer each time; after three refusals in a
 * row Commons is skipped for the rest of the run.
 */
function commonsApi(array $params, $ctx, bool &$ok): ?array
{
    if (!$ok) return null;
    foreach ([0, 90, 240, 600] as $wait) {
        if ($wait) { fwrite(STDERR, "  commons throttled, waiting {$wait}s\n"); sleep($wait); }
        $st = 0;
        $raw = http('https://commons.wikimedia.org/w/api.php?' . http_build_query($params), $ctx, $st);
        $d = $raw === false ? null : json_decode($raw, true);
        if (is_array($d)) return $d;
        if ($raw === false && $st !== 429 && $st < 500 && $st !== 0) return null; // a plain error, not throttling
    }
    $ok = false;
    fwrite(STDERR, "  commons refused, Flickr only from here\n");
    return null;
}
function commons(string $q, $ctx, bool &$ok, string $bad): array
{
    if (!$ok) return [];
    $d = commonsApi([
        'action' => 'query', 'format' => 'json', 'generator' => 'search', 'gsrnamespace' => 6, 'gsrsearch' => "$q filetype:bitmap", 'gsrlimit' => 12,
        'prop' => 'imageinfo', 'iiprop' => 'url|size|mime|extmetadata', 'iiextmetadatafilter' => 'LicenseShortName|Artist|LicenseUrl|ImageDescription',
    ], $ctx, $ok);
    $pages = $d['query']['pages'] ?? [];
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

/**
 * Commons category browsing for small places that a text search misses: the town's category
 * ("Category:Clarin, Bohol") and its subcategories ("Category:Clarin Church"). Files are matched
 * to the subject by name words; a church subject takes the town's church subcategory.
 */
function commonsCategory(array $s, string $prov, $ctx, bool &$ok, string $bad, array $skip = []): array
{
    static $cache = [];
    if (!$ok || $s['kind'] !== 'place' || trim($s['place']) === '') return [];
    $list = function (string $cat) use (&$cache, $ctx, &$ok) {
        if (isset($cache[$cat])) return $cache[$cat];
        $d = commonsApi(['action' => 'query', 'format' => 'json', 'list' => 'categorymembers',
            'cmtitle' => 'Category:' . $cat, 'cmlimit' => 200, 'cmtype' => 'file|subcat'], $ctx, $ok);
        sleep((int) (getenv('COMMONS_GAP') ?: 6));
        return $cache[$cat] = array_column($d['query']['categorymembers'] ?? [], 'title');
    };
    $words = fn (string $t) => array_values(array_filter(preg_split('~[^a-z0-9]+~', strtolower(strtr($t, ['ñ' => 'n', 'Ñ' => 'n']))), fn ($w) => strlen($w) > 2));
    $generic = array_flip(['the', 'and', 'of', 'parish', 'church', 'saint', 'san', 'santa', 'santo', 'our', 'lady', 'national', 'shrine', 'old', 'park', 'beach', 'falls', 'island', 'spring', 'cave', 'hill', 'hills', 'view', 'deck', 'town', 'municipal', 'plaza', 'museum', 'river', 'bohol', strtolower($s['place']), strtolower($prov)]);
    $isChurch = (bool) preg_match('~church|cathedral|parish|chapel|basilica~i', $s['name']);
    $files = [];
    $subj = array_diff($words($s['name']), array_keys($generic));
    // a subject that names its category (commons_leads.php found it): that category's files, ranked below
    if (!empty($s['commons_category'])) {
        $members = [];
        foreach ($list($s['commons_category']) as $m) if (str_starts_with($m, 'File:')) $files[] = $m;
    } else {
        // Commons writes "Surigao del Norte", "Davao de Oro": the site's names capitalise Del/De
        $members = $list($s['place'] . ', ' . preg_replace_callback('~ (Del|De|Y) ~', fn ($m) => strtolower($m[0]), $prov));
        if (!$members) $members = $list($s['place']);
    }
    foreach ($members as $m) {
        if (str_starts_with($m, 'Category:')) {
            $sw = $words(substr($m, 9));
            $churchCat = $isChurch && preg_match('~church|cathedral|parish~i', $m) && !preg_match('~earthquake|interior|bell|damage~i', $m);
            $named = $subj && count(array_intersect($subj, $sw)) >= max(1, min(2, count($subj)));
            if ($churchCat || $named) foreach ($list(substr($m, 9)) as $f) if (str_starts_with($f, 'File:')) $files[] = $f;
        } elseif ($subj && count(array_intersect($subj, $words($m))) >= max(1, min(2, count($subj)))) {
            $files[] = $m;
        }
        if (count($files) >= 12) break;
    }
    $files = array_values(array_unique(array_filter($files, fn ($f) => preg_match('~\.(jpe?g|png|webp)$~i', $f) && !preg_match($bad, $f) && !isset($skip[substr($f, 5)]))));
    // A big church category lists camera-numbered street shots ("Balayan,Calaca,Batangasjf0186 02.JPG")
    // before "Calaca Church Facade.JPG": rank by title before cutting the list. The subject's own words
    // and its kind count for a file, a front view more; interiors, plaques and numbered names count less.
    $kindWords = $isChurch ? '~church|cathedral|parish|basilica|simbahan|iglesia~i' : '~beach|falls|island|lake|lagoon|spring|cave|hill|mount|lighthouse|plaza|park|museum|fort|ruins|river|bay|cove|shrine|bridge|market~i';
    $rank = function (string $f) use ($words, $subj, $kindWords) {
        $sc = 3 * count(array_intersect($subj, $words($f)));
        if (preg_match($kindWords, $f)) $sc += 2;
        if (preg_match('~fa[cç]ade|exterior|front|frontage|aerial|view of~i', $f)) $sc += 2;
        if (preg_match('~interior|inside|ceiling|altar|retablo|relief|pulpit|nave|marker|plaque|bell|choir|stations? of|statue|tomb|crypt|door|window|detail|sign~i', $f)) $sc -= 2;
        if (preg_match('~jf\d|fvf|\bimg[ _-]?\d|\bdsc[ _-]?\d|^File:\d{3,}~i', $f)) $sc -= 1;
        return $sc;
    };
    $order = array_flip($files);
    usort($files, fn ($a, $b) => [$rank($b), $order[$a]] <=> [$rank($a), $order[$b]]);
    $files = array_slice($files, 0, 10);
    if (!$files) return [];
    $d = commonsApi(['action' => 'query', 'format' => 'json', 'titles' => implode('|', $files),
        'prop' => 'imageinfo', 'iiprop' => 'url|size|mime|extmetadata', 'iiextmetadatafilter' => 'LicenseShortName|Artist|LicenseUrl|ImageDescription'], $ctx, $ok);
    sleep((int) (getenv('COMMONS_GAP') ?: 6));
    $out = [];
    foreach ($d['query']['pages'] ?? [] as $p) {
        $i = $p['imageinfo'][0] ?? null;
        if (!$i) continue;
        $thumb = preg_replace('~^https://upload\.wikimedia\.org/wikipedia/commons/([0-9a-f])/([0-9a-f]{2})/([^/?]+).*$~', 'https://thumb.wikimedia.org/wikipedia/commons/thumb/$1/$2/$3/330px-$3', (string) $i['url']);
        $lic = strip_tags($i['extmetadata']['LicenseShortName']['value'] ?? '');
        $w = (int) $i['width']; $h = (int) $i['height'];
        if (!str_contains($thumb, '/thumb/') || $w < 700 || $h < 450 || $w / max($h, 1) < 1.05 || $w / max($h, 1) > 2.4) continue;
        if (!preg_match('~^(CC BY|CC-BY|CC0|Public domain|PD)~i', $lic)) continue;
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
$retry = getenv('RETRY_EMPTY') === '1' || getenv('RETRY_UNPHOTOGRAPHED') === '1';
// RETRY_UNPHOTOGRAPHED=1: also search again for subjects whose candidates were all turned down
$redo = [];
if (getenv('RETRY_UNPHOTOGRAPHED') === '1') {
    require_once __DIR__ . '/../../vendor/autoload.php';
    $app = require __DIR__ . '/../../bootstrap/app.php';
    $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
    foreach ($subjects as $sx) if (App\Support\GuideHtml::subjectPhoto($sx['kind'], $sx['name'], $sx['kind'] === 'food' ? '' : $sx['place']) === '') $redo[$sx['id']] = true;
}
if (is_file($file)) foreach (file($file) as $line) {
    $r = json_decode($line, true);
    if (!$r) continue;
    if ($retry && (!$r['candidates'] || isset($redo[$r['id']]))) continue;
    $done[$r['id']] = true;
    $keep[] = rtrim($line, "
");
}
if ($retry) file_put_contents($file, $keep ? implode("
", $keep) . "
" : '');
// CATEGORY_ONLY=1: a second pass over places whose search results were all turned down, browsing only
// the town's Commons category (with the files ranked by title). PREV_DIR=<old candidate dir> skips the
// photos a subject was already shown; ONLY_PAGES=<file of page paths> keeps the run to those town pages.
$catOnly = getenv('CATEGORY_ONLY') === '1';
$prev = [];
if ($catOnly && getenv('PREV_DIR')) foreach (glob(rtrim(getenv('PREV_DIR'), '/') . '/cand-*.jsonl') as $pf) foreach (file($pf) as $line) {
    $r = json_decode($line, true);
    foreach ($r['candidates'] ?? [] as $x) $prev[$r['id']][$x['title']] = true;
}
$onlyPages = getenv('ONLY_PAGES') ? array_flip(array_map('trim', file(getenv('ONLY_PAGES'), FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES))) : null;
if ($catOnly) {
    require_once __DIR__ . '/../../vendor/autoload.php';
    $app = require __DIR__ . '/../../bootstrap/app.php';
    $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
}
$fh = fopen($file, 'a');
foreach ($subjects as $s) {
    if (isset($done[$s['id']])) continue;
    if ($onlyPages !== null && !array_intersect($s['pages'] ?? [], array_keys($onlyPages))) continue;
    if ($catOnly) {
        if ($s['kind'] !== 'place' || App\Support\GuideHtml::subjectPhoto('place', $s['name'], $s['place']) !== '') continue;
        $list = array_slice(commonsCategory($s, (string) ($s['province'] ?? ''), $ctx, $commonsOk, $bad, $prev[$s['id']] ?? []), 0, 4);
        if (!$list) { fwrite(STDERR, "#{$s['id']} {$s['name']} ({$s['place']}): 0\n"); continue; }
        foreach ($list as &$x) {
            $tf = "$out/thumbs/" . md5($x['thumb']) . '.jpg';
            if (!is_file($tf)) { $st = 0; $d = http($x['thumb'], $ctx, $st); if ($d !== false) file_put_contents($tf, $d); usleep(200000); }
            $x['thumb_file'] = is_file($tf) ? $tf : '';
        }
        unset($x);
        fwrite($fh, json_encode(['id' => $s['id'], 'candidates' => $list], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n");
        fflush($fh);
        fwrite(STDERR, "#{$s['id']} {$s['name']} ({$s['place']}): " . count($list) . " (category)\n");
        continue;
    }
    $f = flickr($s['query'], $ctx, $FLICKR_LIC);
    sleep(2);
    $c = commons($s['query'], $ctx, $commonsOk, $bad);
    if ($commonsOk) sleep((int) (getenv('COMMONS_GAP') ?: 6)); // Commons allows a client without a contact address about ten requests a minute
    // FORCE_CATEGORY=1: browse the town's Commons category for every place, not only when search finds little
    if (count($c) < 2 || isset($redo[$s['id']]) || (getenv('FORCE_CATEGORY') === '1' && $s['kind'] === 'place')) $c = array_merge(commonsCategory($s, (string) ($s['province'] ?? ''), $ctx, $commonsOk, $bad), $c);
    if (count($f) + count($c) < 2 && !empty($s['alt_query']) && $s['alt_query'] !== $s['query']) {
        $f = array_merge($f, flickr($s['alt_query'], $ctx, $FLICKR_LIC));
        sleep(2);
    }
    // still little: the research queries can carry extra words (a barangay, "chocolate museum") that no
    // photo title has, so ask both sources again with the bare name and the town, then (places and foods)
    // the bare name and "Philippines"
    if (count($f) + count($c) < 2) {
        $nm = trim(preg_replace('~\s*\(.*?\)~', '', (string) $s['name']));
        $more = [trim($nm . ' ' . ($s['place'] ?? ''))];
        if ($s['kind'] !== 'festival' && str_word_count($nm) >= 2) $more[] = $nm . ' Philippines';
        // a long name's head ("Malagos Garden Resort" of "... and Chocolate Museum", "Mount Apo" of "... via the X Trail")
        $head = trim(preg_split('~\s+(?:and|via|at|in|on)\s+~i', $nm)[0]);
        if ($head !== $nm && str_word_count($head) >= 2) $more[] = trim($head . ' ' . ($s['place'] ?? ''));
        foreach (array_unique($more) as $q2) {
            if (count($f) + count($c) >= 2) break;
            if (strcasecmp($q2, $s['query']) === 0 || strcasecmp($q2, (string) ($s['alt_query'] ?? '')) === 0) continue;
            $f = array_merge($f, flickr($q2, $ctx, $FLICKR_LIC));
            sleep(2);
            if ($commonsOk) { $c = array_merge($c, commons($q2, $ctx, $commonsOk, $bad)); sleep((int) (getenv('COMMONS_GAP') ?: 6)); }
        }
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
