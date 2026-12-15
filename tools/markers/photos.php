<?php
/**
 * Photos of the historical markers: the Wikidata photo of each marker (P18; the first JPEG, else a
 * photo of its surroundings, else the image file of the plaque), kept only with a free licence
 * (CC BY, CC BY-SA, CC0 or public domain, read from Commons), downloaded at 800 px to
 * storage/app/public/rg-media/markers/{qid}.{ext} and listed in database/data/markers/photos.json
 * with the credit, licence and file page. Resumes where it stopped; one Commons request every
 * COMMONS_GAP seconds (Commons allows a client without a contact address about ten a minute).
 * Run build.php afterwards.
 *
 *   php tools/markers/photos.php [--limit=N]
 */
require __DIR__ . '/../../vendor/autoload.php';
$app = require __DIR__ . '/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

const UA = 'image-audit-script/1.0 (generic client)';
const COMMONS_GAP = 6;
const WIDTH = 800;
const STEPS = [500, 330, 250]; // standard thumbnail widths of Wikimedia, for files narrower than WIDTH
$limit = 0;
foreach ($argv as $a) if (preg_match('~^--limit=(\d+)$~', $a, $m)) $limit = (int) $m[1];

$dir = database_path('data/markers');
$out = "$dir/photos.json";
$done = is_file($out) ? (json_decode((string) file_get_contents($out), true) ?: []) : [];
$skip = is_file("$dir/photos-skipped.json") ? (json_decode((string) file_get_contents("$dir/photos-skipped.json"), true) ?: []) : [];
// a failed download is tried again
$skip = array_filter($skip, fn ($r) => $r !== 'download failed');
$media = storage_path('app/public/rg-media/markers');
@mkdir($media, 0775, true);

function get(string $url): ?string
{
    static $last = 0.0;
    $wait = COMMONS_GAP - (microtime(true) - $last);
    if ($wait > 0) usleep((int) ($wait * 1e6));
    for ($try = 1; $try <= 3; $try++) {
        $last = microtime(true);
        $ctx = stream_context_create(['http' => ['header' => 'User-Agent: ' . UA . "\r\n", 'timeout' => 60, 'ignore_errors' => true]]);
        $body = @file_get_contents($url, false, $ctx);
        $code = isset($http_response_header[0]) ? (int) explode(' ', $http_response_header[0])[1] : 0;
        if ($code === 200 && $body !== false) return $body;
        fwrite(STDERR, "  HTTP $code for " . substr($url, 0, 120) . "\n");
        if ($code === 404) return null;
        // originals are refused to this client: do not wait for them
        if ($code === 429 && str_contains($url, 'upload.wikimedia.org') && !str_contains($url, '/thumb/')) return null;
        sleep(COMMONS_GAP * 5 * $try);
    }
    return null;
}
function save(string $f, array $d): void
{
    ksort($d);
    file_put_contents($f, json_encode($d, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n");
}
function freeLicence(string $short): bool
{
    return (bool) preg_match('~^(CC[ -]BY(-SA)?[ -]\d|CC0|Public domain|PD\b|PD-|No restrictions)~i', trim($short));
}
/** Any image as a JPEG at most WIDTH wide (transparent parts on white), quality 72. */
function toJpeg(string $body, string $to): bool
{
    $im = @imagecreatefromstring($body);
    if (!$im) return false;
    $w = imagesx($im); $h = imagesy($im);
    $nw = min($w, WIDTH); $nh = (int) round($h * $nw / $w);
    $out = imagecreatetruecolor($nw, $nh);
    imagefill($out, 0, 0, imagecolorallocate($out, 255, 255, 255));
    imagecopyresampled($out, $im, 0, 0, 0, 0, $nw, $nh, $w, $h);
    $ok = imagejpeg($out, $to, 72);
    imagedestroy($im); imagedestroy($out);
    return $ok;
}
function plain(?string $html): string
{
    $t = html_entity_decode(strip_tags((string) $html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    return trim(preg_replace('~\s+~', ' ', $t));
}

// the file to use for each marker
$want = []; $isVicinity = [];
foreach (glob("$dir/provinces/*.json") as $f) {
    foreach (json_decode((string) file_get_contents($f), true) as $qid => $m) {
        if (isset($done[$qid]) || isset($skip[$qid])) continue;
        $cands = array_merge(
            array_filter($m['images'], fn ($n) => preg_match('~\.jpe?g$~i', $n)),
            array_filter($m['vicinity'], fn ($n) => preg_match('~\.jpe?g$~i', $n)),
            array_filter($m['images'], fn ($n) => preg_match('~\.(png|tiff?|webp)$~i', $n)),
        );
        if ($cands) { $want[$qid] = array_values($cands); $isVicinity[$qid] = in_array($want[$qid][0], $m['vicinity'], true); }
        else $skip[$qid] = 'no photo on Wikidata';
    }
}
echo count($want) . " markers to look up, " . count($done) . " done\n";

$n = 0;
foreach (array_chunk($want, 40, true) as $chunk) {
    // licence and thumbnail of the first candidate of each marker in one request
    $titles = [];
    foreach ($chunk as $qid => $c) $titles[$qid] = 'File:' . $c[0];
    $url = 'https://commons.wikimedia.org/w/api.php?' . http_build_query([
        'action' => 'query', 'format' => 'json', 'formatversion' => 2, 'prop' => 'imageinfo',
        'iiprop' => 'url|extmetadata|size|mime', 'iiurlwidth' => WIDTH, 'iiextmetadatafilter' => 'LicenseShortName|LicenseUrl|Artist|Credit|UsageTerms',
        'titles' => implode('|', array_values($titles)),
    ]);
    $res = json_decode((string) get($url), true);
    $info = [];
    foreach ($res['query']['normalized'] ?? [] as $nm) foreach ($titles as $q => $t) if ($t === $nm['from']) $titles[$q] = $nm['to'];
    foreach ($res['query']['pages'] ?? [] as $p) $info[$p['title']] = $p['imageinfo'][0] ?? null;
    // a file no wider than WIDTH comes back as the original, which upload.wikimedia.org refuses to a
    // client like this one (HTTP 429): ask again for a thumbnail at the largest standard step below it
    $again = [];
    foreach ($info as $t => $ii) {
        if (!$ii || str_contains((string) ($ii['thumburl'] ?? ''), '/thumb/')) continue;
        $step = 0;
        foreach (STEPS as $w) if ($w < (int) ($ii['width'] ?? 0)) { $step = $w; break; }
        if ($step) $again[$step][] = $t;
    }
    foreach ($again as $step => $ts) {
        $r2 = json_decode((string) get('https://commons.wikimedia.org/w/api.php?' . http_build_query([
            'action' => 'query', 'format' => 'json', 'formatversion' => 2, 'prop' => 'imageinfo',
            'iiprop' => 'url', 'iiurlwidth' => $step, 'titles' => implode('|', $ts),
        ])), true);
        foreach ($r2['query']['pages'] ?? [] as $p) {
            $u = $p['imageinfo'][0]['thumburl'] ?? '';
            if ($u !== '' && isset($info[$p['title']]) && str_contains($u, '/thumb/')) $info[$p['title']]['thumburl'] = $u;
        }
    }
    foreach ($chunk as $qid => $c) {
        $ii = $info[$titles[$qid]] ?? null;
        if (!$ii) { $skip[$qid] = 'file not found: ' . $c[0]; continue; }
        $md = $ii['extmetadata'] ?? [];
        $lic = plain($md['LicenseShortName']['value'] ?? '');
        if (!freeLicence($lic)) { $skip[$qid] = "licence: $lic"; continue; }
        $thumb = $ii['thumburl'] ?? $ii['url'];
        $local = "$media/" . strtolower($qid) . '.jpg';
        if (!is_file($local)) {
            $body = get($thumb);
            if ($body === null || strlen($body) < 2000 || !toJpeg($body, $local)) { $skip[$qid] = 'download failed'; continue; }
        }
        $artist = plain($md['Artist']['value'] ?? '') ?: 'Unknown author';
        if (mb_strlen($artist) > 120) $artist = mb_substr($artist, 0, 117) . '...';
        $done[$qid] = [
            'src' => '/storage/rg-media/markers/' . basename($local),
            'file' => substr($titles[$qid], 5),
            'author' => $artist,
            'license' => $lic,
            'license_url' => (string) ($md['LicenseUrl']['value'] ?? ''),
            'source' => (string) ($ii['descriptionurl'] ?? ''),
            'kind' => !empty($isVicinity[$qid]) ? 'vicinity' : 'marker',
        ];
        $n++;
        if ($n % 20 === 0) { save($out, $done); save("$dir/photos-skipped.json", $skip); echo "  $n photos\n"; }
        if ($limit && $n >= $limit) break 2;
    }
    save($out, $done);
    save("$dir/photos-skipped.json", $skip);
}
save($out, $done);
save("$dir/photos-skipped.json", $skip);
echo count($done) . " photos, " . count($skip) . " markers without one\n";
