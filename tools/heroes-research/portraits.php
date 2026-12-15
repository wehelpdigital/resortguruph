<?php
/**
 * Portraits of the heroes: the Wikidata image (P18) of each person in heroes.json, kept only with a
 * free licence read from Commons (public domain, CC0, CC BY, CC BY-SA), saved at most 600 px wide as
 * storage/app/public/rg-media/heroes/{slug}.jpg. Prints what it found and writes the candidates to
 * OUT (default portraits.json in the scratch dir given). Nothing is published from here: review each
 * picture (it must show the person, or for someone with no likeness from life, say what it is, a
 * statue or a later painting), then put the reviewed `portrait` block into database/data/heroes/{slug}.json:
 *
 *   "portrait": {"src": "/storage/rg-media/heroes/{slug}.jpg", "caption": "...", "author": "...",
 *                "license": "...", "license_url": "...", "source": "https://commons.wikimedia.org/wiki/File:..."}
 *
 * One Wikidata request, then one Commons request every COMMONS_GAP seconds (Commons allows a client
 * without a contact address about ten a minute). Run php artisan rg:image-variants --dir=rg-media/heroes after.
 *
 *   php tools/heroes-research/portraits.php OUT.json [slug ...]
 */
require __DIR__ . '/../../vendor/autoload.php';
$app = require __DIR__ . '/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

const UA_COMMONS = 'image-audit-script/1.0 (generic client)';
const UA_WIKIDATA = 'route-preview/1.0 (generic client)';
const COMMONS_GAP = 6;
const WIDTH = 600;
const STEPS = [500, 330, 250]; // standard thumbnail widths, for files no wider than WIDTH

$out = $argv[1] ?? null;
if (!$out) { fwrite(STDERR, "usage: php portraits.php OUT.json [slug ...]\n"); exit(1); }
$only = array_slice($argv, 2);

function fetch(string $url, string $ua, int $gap = COMMONS_GAP): ?string
{
    static $last = 0.0;
    $wait = $gap - (microtime(true) - $last);
    if ($wait > 0) usleep((int) ($wait * 1e6));
    for ($try = 1; $try <= 3; $try++) {
        $last = microtime(true);
        $ctx = stream_context_create(['http' => ['header' => 'User-Agent: ' . $ua . "\r\n", 'timeout' => 60, 'ignore_errors' => true]]);
        $body = @file_get_contents($url, false, $ctx);
        $code = isset($http_response_header[0]) ? (int) explode(' ', $http_response_header[0])[1] : 0;
        if ($code === 200 && $body !== false) return $body;
        fwrite(STDERR, "  HTTP $code for " . substr($url, 0, 120) . "\n");
        if ($code === 404) return null;
        if ($code === 429 && str_contains($url, 'upload.wikimedia.org') && !str_contains($url, '/thumb/')) return null;
        sleep($gap * 5 * $try);
    }
    return null;
}
function freeLicence(string $short): bool
{
    return (bool) preg_match('~^(CC[ -]BY(-SA)?[ -]\d|CC0|Public domain|PD\b|PD-|No restrictions)~i', trim($short));
}
function plain(?string $html): string
{
    $t = html_entity_decode(strip_tags((string) $html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    return trim(preg_replace('~\s+~', ' ', $t));
}
function toJpeg(string $body, string $to): bool
{
    $im = @imagecreatefromstring($body);
    if (!$im) return false;
    $w = imagesx($im); $h = imagesy($im);
    $nw = min($w, WIDTH); $nh = (int) round($h * $nw / $w);
    $o = imagecreatetruecolor($nw, $nh);
    imagefill($o, 0, 0, imagecolorallocate($o, 255, 255, 255));
    imagecopyresampled($o, $im, 0, 0, 0, 0, $nw, $nh, $w, $h);
    $ok = imagejpeg($o, $to, 80);
    imagedestroy($im); imagedestroy($o);
    return $ok;
}

$heroes = json_decode((string) file_get_contents(__DIR__ . '/heroes.json'), true);
if ($only) $heroes = array_values(array_filter($heroes, fn ($h) => in_array($h['slug'], $only, true)));
$ids = array_column($heroes, 'qid');

// P18 of every person in one Wikidata request (preferred rank first)
$wd = json_decode((string) fetch('https://www.wikidata.org/w/api.php?' . http_build_query([
    'action' => 'wbgetentities', 'format' => 'json', 'props' => 'claims', 'ids' => implode('|', $ids),
]), UA_WIKIDATA, 1), true);
// reviewed choices where the Wikidata image is missing or poor (a 199 px coloured copy for Luna)
const OVERRIDE = [
    'emilio-jacinto' => 'Emilio jacinto PG.jpg',
    'antonio-luna' => 'Antonio luna small.jpg',
];
$file = [];
foreach ($heroes as $h) {
    if (isset(OVERRIDE[$h['slug']])) { $file[$h['slug']] = 'File:' . OVERRIDE[$h['slug']]; continue; }
    $claims = $wd['entities'][$h['qid']]['claims']['P18'] ?? [];
    usort($claims, fn ($a, $b) => ($b['rank'] === 'preferred') <=> ($a['rank'] === 'preferred'));
    $v = $claims[0]['mainsnak']['datavalue']['value'] ?? null;
    if ($v) $file[$h['slug']] = 'File:' . $v;
    else echo "{$h['slug']}: no image on Wikidata\n";
}

$media = storage_path('app/public/rg-media/heroes');
@mkdir($media, 0775, true);
$res = json_decode((string) fetch('https://commons.wikimedia.org/w/api.php?' . http_build_query([
    'action' => 'query', 'format' => 'json', 'formatversion' => 2, 'prop' => 'imageinfo',
    'iiprop' => 'url|extmetadata|size', 'iiurlwidth' => WIDTH,
    'iiextmetadatafilter' => 'LicenseShortName|LicenseUrl|Artist|ImageDescription|DateTimeOriginal',
    'titles' => implode('|', array_values($file)),
]), UA_COMMONS), true);
$titles = $file;
foreach ($res['query']['normalized'] ?? [] as $nm) foreach ($titles as $s => $t) if ($t === $nm['from']) $titles[$s] = $nm['to'];
$info = [];
foreach ($res['query']['pages'] ?? [] as $p) $info[$p['title']] = $p['imageinfo'][0] ?? null;

$found = [];
foreach ($titles as $slug => $t) {
    $ii = $info[$t] ?? null;
    if (!$ii) { echo "$slug: $t not found\n"; continue; }
    $md = $ii['extmetadata'] ?? [];
    $lic = plain($md['LicenseShortName']['value'] ?? '');
    if (!freeLicence($lic)) { echo "$slug: $t licence '$lic', not used\n"; continue; }
    $thumb = (string) ($ii['thumburl'] ?? '');
    if (!str_contains($thumb, '/thumb/')) {
        // the original is refused to this client: ask for the largest standard thumbnail below it
        // (a file narrower than every step gets a thumbnail 10 px narrower than itself)
        foreach (array_merge(STEPS, [max(100, (int) ($ii['width'] ?? 0) - 10)]) as $w) {
            if ($w >= (int) ($ii['width'] ?? 0)) continue;
            $r2 = json_decode((string) fetch('https://commons.wikimedia.org/w/api.php?' . http_build_query([
                'action' => 'query', 'format' => 'json', 'formatversion' => 2, 'prop' => 'imageinfo',
                'iiprop' => 'url', 'iiurlwidth' => $w, 'titles' => $t,
            ]), UA_COMMONS), true);
            $thumb = (string) ($r2['query']['pages'][0]['imageinfo'][0]['thumburl'] ?? '');
            break;
        }
    }
    $local = "$media/$slug.jpg";
    if (!is_file($local)) {
        $body = $thumb !== '' ? fetch($thumb, UA_COMMONS) : null;
        if ($body === null || strlen($body) < 2000 || !toJpeg($body, $local)) { echo "$slug: download failed\n"; continue; }
    }
    $artist = plain($md['Artist']['value'] ?? '') ?: 'Unknown author';
    if (mb_strlen($artist) > 120) $artist = mb_substr($artist, 0, 117) . '...';
    $found[$slug] = [
        'src' => '/storage/rg-media/heroes/' . $slug . '.jpg',
        'file' => substr($t, 5),
        'description' => mb_substr(plain($md['ImageDescription']['value'] ?? ''), 0, 300),
        'date' => plain($md['DateTimeOriginal']['value'] ?? ''),
        'author' => $artist,
        'license' => $lic,
        'license_url' => (string) ($md['LicenseUrl']['value'] ?? ''),
        'source' => (string) ($ii['descriptionurl'] ?? ''),
    ];
    echo "$slug: {$found[$slug]['file']} ($lic)\n";
}
file_put_contents($out, json_encode($found, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n");
echo count($found) . " portraits\n";
