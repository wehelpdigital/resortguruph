<?php
/**
 * Photos of the places on the hero pages: most life stops and places to visit had no photo of their own
 * and showed as text cards (or as the photo of a marker plaque). This finds photos of the places
 * themselves on Wikimedia Commons, freely licensed, for review; nothing is published without a review.
 *
 *   php tools/heroes-research/place_photos.php find OUT.json [slug ...]
 *       For every life stop and place without an `image`: the Wikidata items with a photo (P18) within
 *       800 m of it (historical markers and towns left out: the markers have their own photos), ranked
 *       by the words their name shares with the place, and where no item matches well, the Commons
 *       files taken within 250 m whose title shares a word. Licences are read from Commons; only public
 *       domain, CC0, CC BY and CC BY-SA are kept. Up to 3 files per place.
 *   php tools/heroes-research/place_photos.php fetch OUT.json DIR
 *       Downloads each candidate (960 px) to DIR/{n}.jpg for the review (contact sheets, by eye).
 *   php tools/heroes-research/place_photos.php apply PICKS.json DIR OUT.json [--apply]
 *       PICKS: [{"key": "lapulapu|places|1", "n": 12, "caption": "The Lapulapu statue at the Liberty
 *       Shrine"}]: the reviewed file n goes to storage/app/public/rg-media/heroes/places/ and its
 *       `image` block (src, caption, author, license, license_url, source) into the page file. A
 *       photo is used once per page. Then: php artisan rg:image-variants --dir=rg-media/heroes/places
 *
 * One Wikidata query a second; Commons one request every COMMONS_GAP seconds (a client without a
 * contact address gets about ten a minute). Keep one Commons job running at a time.
 */
require __DIR__ . '/../../vendor/autoload.php';
$app = require __DIR__ . '/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

const UA_COMMONS = 'image-audit-script/1.0 (generic client)';
const UA_WIKIDATA = 'route-preview/1.0 (generic client)';
const COMMONS_GAP = 6;
const WIDTH = 960;
const DIR_PAGES = __DIR__ . '/../../database/data/heroes';
// words that say what a place is, not which one: they count for little in a name match
const GENERIC = ['church', 'shrine', 'monument', 'house', 'museum', 'park', 'plaza', 'national', 'memorial', 'city', 'statue',
    'parish', 'cathedral', 'school', 'building', 'hall', 'center', 'centre', 'old', 'new', 'saint', 'san', 'santa', 'santo', 'our',
    'lady', 'street', 'road', 'bridge', 'cemetery', 'chapel', 'fort', 'library', 'university', 'college', 'heritage', 'ancestral',
    'historical', 'historic', 'marker', 'site', 'where', 'birthplace', 'home', 'municipal', 'provincial', 'capitol', 'philippines'];
const STOP = ['the', 'of', 'and', 'de', 'del', 'la', 'las', 'los', 'ng', 'sa', 'at', 'in', 'on', 'a', 'an', 'to', 'y', 'ni', 'kay', 'he', 'his', 'her', 'was'];

$mode = $argv[1] ?? '';
if (!in_array($mode, ['find', 'fetch', 'apply'], true)) { fwrite(STDERR, "usage: find OUT.json [slug ...] | fetch OUT.json DIR | apply PICKS.json DIR [--apply]\n"); exit(1); }

function fetchUrl(string $url, string $ua, float $gap): ?string
{
    static $last = [];
    $host = (string) parse_url($url, PHP_URL_HOST);
    $wait = $gap - (microtime(true) - ($last[$host] ?? 0));
    if ($wait > 0) usleep((int) ($wait * 1e6));
    for ($try = 1; $try <= 3; $try++) {
        $last[$host] = microtime(true);
        $ctx = stream_context_create(['http' => ['header' => 'User-Agent: ' . $ua . "\r\nAccept: application/json, image/*\r\n", 'timeout' => 90, 'ignore_errors' => true]]);
        $body = @file_get_contents($url, false, $ctx);
        $code = isset($http_response_header[0]) ? (int) explode(' ', $http_response_header[0])[1] : 0;
        if ($code === 200 && $body !== false) return $body;
        fwrite(STDERR, "  HTTP $code for " . substr($url, 0, 140) . "\n");
        if ($code === 404 || $code === 400) return null;
        sleep((int) ($gap * 5 * $try));
    }
    return null;
}
function commons(array $params): array
{
    $q = http_build_query(['format' => 'json', 'formatversion' => 2] + $params);
    return json_decode((string) fetchUrl('https://commons.wikimedia.org/w/api.php?' . $q, UA_COMMONS, COMMONS_GAP), true) ?: [];
}
function plain(?string $html): string
{
    $t = html_entity_decode(strip_tags((string) $html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    return trim(preg_replace('~\s+~', ' ', $t));
}
function freeLicence(string $short): bool
{
    return (bool) preg_match('~^(CC[ -]BY(-SA)?[ -]\d|CC0|Public domain|PD\b|PD-|No restrictions)~i', trim($short));
}
function words(string $s): array
{
    $s = mb_strtolower(\Illuminate\Support\Str::ascii($s));
    $w = preg_split('~[^a-z0-9]+~', $s, -1, PREG_SPLIT_NO_EMPTY);
    // "Lapu-Lapu" is also "lapulapu"
    if (preg_match_all('~[a-z]+(?:-[a-z]+)+~', $s, $m)) foreach ($m[0] as $h) $w[] = str_replace('-', '', $h);
    return array_values(array_unique(array_filter($w, fn ($x) => strlen($x) > 1 && !in_array($x, STOP, true))));
}
/** How well a name matches the place: distinctive shared words count 2, generic ones 0.5. */
function score(array $place, string $name): float
{
    $a = array_unique(array_merge(words($place['name']), words($place['alt'] ?? '')));
    $b = words($name);
    $s = 0.0;
    foreach (array_intersect($a, $b) as $w) $s += in_array($w, GENERIC, true) ? 0.5 : 2;
    return $s;
}
function pages(array $only = []): array
{
    $out = [];
    foreach (glob(DIR_PAGES . '/*.json') as $f) {
        $slug = basename($f, '.json');
        if ($slug[0] === '_' || ($only && !in_array($slug, $only, true))) continue;
        $out[$slug] = json_decode((string) file_get_contents($f), true);
    }
    return $out;
}
function savePage(string $slug, array $p): void
{
    $e = json_encode($p, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $e = preg_replace_callback('~^( +)~m', fn ($m) => str_repeat(' ', intdiv(strlen($m[1]), 2)), $e) . "\n";
    file_put_contents(DIR_PAGES . "/$slug.json", $e);
}

// ------------------------------------------------------------------------------------------- find
if ($mode === 'find') {
    $out = $argv[2] ?? null;
    if (!$out) exit("OUT.json?\n");
    $items = [];
    foreach (pages(array_slice($argv, 3)) as $slug => $p) {
        foreach (['places', 'life'] as $list) foreach ($p[$list] ?? [] as $i => $s) {
            if (!empty($s['image']) || !isset($s['lat'], $s['lng']) || ($s['country'] ?? 'Philippines') !== 'Philippines') continue;
            $items[] = ['key' => "$slug|$list|$i", 'name' => (string) ($s['name'] ?? ''), 'alt' => (string) ($s['title'] ?? ''), 'town' => (string) ($s['town'] ?? ''),
                'province' => (string) ($s['province'] ?? ''), 'lat' => (float) $s['lat'], 'lng' => (float) $s['lng'], 'approx' => !empty($s['approx'])];
        }
    }
    echo count($items) . " life stops and places without a photo of their own\n";

    // 1. Wikidata items with a photo near each spot (one query per distinct spot)
    $near = [];
    foreach ($items as $it) {
        $pt = round($it['lat'], 4) . ',' . round($it['lng'], 4);
        if (isset($near[$pt])) continue;
        $sparql = 'SELECT ?item ?itemLabel ?image ?dist (GROUP_CONCAT(DISTINCT ?tl; separator=", ") AS ?types) WHERE {
          SERVICE wikibase:around { ?item wdt:P625 ?loc . bd:serviceParam wikibase:center "Point(' . $it['lng'] . ' ' . $it['lat'] . ')"^^geo:wktLiteral .
            bd:serviceParam wikibase:radius "' . ($it['approx'] ? '1.5' : '0.8') . '" . bd:serviceParam wikibase:distance ?dist . }
          ?item wdt:P18 ?image .
          FILTER NOT EXISTS { ?item wdt:P31/wdt:P279* wd:Q21562164 }
          FILTER NOT EXISTS { ?item wdt:P31 ?adm . VALUES ?adm { wd:Q61878 wd:Q104157 wd:Q24764 wd:Q24746 wd:Q29946056 wd:Q1637706 } }
          OPTIONAL { ?item wdt:P31 ?t . ?t rdfs:label ?tl . FILTER(lang(?tl) = "en") }
          SERVICE wikibase:label { bd:serviceParam wikibase:language "en,tl,es". }
        } GROUP BY ?item ?itemLabel ?image ?dist ORDER BY ?dist LIMIT 40';
        $res = json_decode((string) fetchUrl('https://query.wikidata.org/sparql?' . http_build_query(['format' => 'json', 'query' => $sparql]), UA_WIKIDATA, 1.2), true);
        $near[$pt] = array_map(fn ($b) => [
            'qid' => basename($b['item']['value']), 'label' => $b['itemLabel']['value'] ?? '', 'types' => $b['types']['value'] ?? '',
            'file' => 'File:' . rawurldecode(basename($b['image']['value'])), 'dist' => round((float) $b['dist']['value'], 3),
        ], $res['results']['bindings'] ?? []);
        echo '.';
    }
    echo "\n";

    // 2. rank; places with no Wikidata match get a Commons search by position
    $cands = [];
    $geo = 0;
    foreach ($items as $it) {
        $pt = round($it['lat'], 4) . ',' . round($it['lng'], 4);
        $list = [];
        foreach ($near[$pt] as $c) {
            $sc = score($it, $c['label']);
            // a close building of a kind the place is (a church for a church) also counts a little
            if ($sc < 1.5 && $c['dist'] > 0.15) continue;
            if ($sc < 0.5) continue;
            $list[] = $c + ['score' => $sc - $c['dist'], 'via' => 'wikidata'];
        }
        // no Wikidata item with two distinctive words of the name: also the Commons files taken there
        if (!$list || max(array_column($list, 'score')) < 3.5) {
            $res = commons(['action' => 'query', 'list' => 'geosearch', 'gsnamespace' => 6, 'gslimit' => 100,
                'gscoord' => $it['lat'] . '|' . $it['lng'], 'gsradius' => $it['approx'] ? 1000 : 250]);
            $geo++;
            foreach ($res['query']['geosearch'] ?? [] as $g) {
                $sc = score($it, preg_replace('~\.\w+$~', '', substr($g['title'], 5)));
                if ($sc < 2) continue;
                $list[] = ['qid' => '', 'label' => substr($g['title'], 5), 'types' => '', 'file' => $g['title'], 'dist' => round($g['dist'] / 1000, 3), 'score' => $sc - $g['dist'] / 1000, 'via' => 'commons'];
            }
        }
        usort($list, fn ($a, $b) => $b['score'] <=> $a['score']);
        $seen = [];
        $list = array_values(array_filter($list, function ($c) use (&$seen) { if (isset($seen[$c['file']])) return false; return $seen[$c['file']] = true; }));
        $cands[$it['key']] = $it + ['cands' => array_slice($list, 0, 3)];
    }
    echo "$geo Commons position searches\n";

    // 3. licences, 50 files a request
    $files = [];
    foreach ($cands as $c) foreach ($c['cands'] as $f) $files[$f['file']] = true;
    $info = [];
    foreach (array_chunk(array_keys($files), 50) as $chunk) {
        $res = commons(['action' => 'query', 'prop' => 'imageinfo', 'iiprop' => 'url|extmetadata|size', 'iiurlwidth' => WIDTH,
            'iiextmetadatafilter' => 'LicenseShortName|LicenseUrl|Artist|ImageDescription|DateTimeOriginal', 'titles' => implode('|', $chunk)]);
        $norm = [];
        foreach ($res['query']['normalized'] ?? [] as $nm) $norm[$nm['to']] = $nm['from'];
        foreach ($res['query']['pages'] ?? [] as $pg) {
            $ii = $pg['imageinfo'][0] ?? null;
            if ($ii) $info[$norm[$pg['title']] ?? $pg['title']] = $ii;
        }
    }
    $n = 0; $with = 0;
    foreach ($cands as $k => &$c) {
        $keep = [];
        foreach ($c['cands'] as $f) {
            $ii = $info[$f['file']] ?? null;
            if (!$ii) continue;
            $md = $ii['extmetadata'] ?? [];
            $lic = plain($md['LicenseShortName']['value'] ?? '');
            if (!freeLicence($lic) || (int) ($ii['width'] ?? 0) < 640) continue;
            $artist = plain($md['Artist']['value'] ?? '') ?: 'Unknown author';
            if (mb_strlen($artist) > 120) $artist = mb_substr($artist, 0, 117) . '...';
            $keep[] = $f + ['n' => ++$n, 'thumb' => (string) ($ii['thumburl'] ?? ''), 'width' => (int) $ii['width'], 'height' => (int) $ii['height'],
                'license' => $lic, 'license_url' => (string) ($md['LicenseUrl']['value'] ?? ''), 'author' => $artist,
                'description' => mb_substr(plain($md['ImageDescription']['value'] ?? ''), 0, 240), 'source' => (string) ($ii['descriptionurl'] ?? '')];
        }
        $c['cands'] = $keep;
        if ($keep) $with++;
    }
    unset($c);
    file_put_contents($out, json_encode($cands, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n");
    echo "$with of " . count($cands) . " have a freely licensed candidate; $n files to review\n";
    exit;
}

// ------------------------------------------------------------------------------------------ fetch
if ($mode === 'fetch') {
    [$in, $dir] = [$argv[2] ?? '', $argv[3] ?? ''];
    $cands = json_decode((string) file_get_contents($in), true);
    @mkdir($dir, 0775, true);
    $got = []; // one download per file (a file can be a candidate for several stops)
    foreach ($cands as $c) foreach ($c['cands'] as $f) {
        $to = "$dir/{$f['n']}.jpg";
        if (isset($got[$f['file']]) && !is_file($to)) copy($got[$f['file']], $to);
        if (is_file($to)) { $got[$f['file']] = $to; continue; }
        if ($f['thumb'] === '') continue;
        $body = fetchUrl($f['thumb'], UA_COMMONS, COMMONS_GAP);
        $im = $body ? @imagecreatefromstring($body) : null;
        if (!$im) { echo "{$f['n']}: download failed\n"; continue; }
        imagejpeg($im, $to, 84);
        imagedestroy($im);
        $got[$f['file']] = $to;
        echo "{$f['n']} ";
    }
    echo "\n";
    exit;
}

// ------------------------------------------------------------------------------------------ apply
$args = array_values(array_filter(array_slice($argv, 2), fn ($a) => !str_starts_with($a, '--')));
[$picksFile, $dir, $candsFile] = [$args[0] ?? '', $args[1] ?? '', $args[2] ?? ''];
$write = in_array('--apply', $argv, true);
$picks = json_decode((string) file_get_contents($picksFile), true) ?: [];
$cands = json_decode((string) file_get_contents($candsFile), true) ?: [];
$byN = [];
foreach ($cands as $c) foreach ($c['cands'] as $f) $byN[$f['n']] = $f;
$pages = pages();
$media = storage_path('app/public/rg-media/heroes/places');
@mkdir($media, 0775, true);
$used = [];
foreach ($pages as $slug => $p) foreach (['places', 'life'] as $list) foreach ($p[$list] ?? [] as $s) if (!empty($s['image']['src'])) $used[$slug][$s['image']['src']] = true;
$done = 0;
foreach ($picks as $pk) {
    [$slug, $list, $i] = explode('|', $pk['key']);
    $f = $byN[$pk['n']] ?? null;
    if (!$f || !isset($pages[$slug][$list][(int) $i])) { echo "skip {$pk['key']}: no such file or stop\n"; continue; }
    $s = &$pages[$slug][$list][(int) $i];
    $name = \Illuminate\Support\Str::slug(\Illuminate\Support\Str::limit(preg_replace('~\.\w+$~', '', substr($f['file'], 5)), 70, '')) . '.jpg';
    $src = '/storage/rg-media/heroes/places/' . $name;
    if (isset($used[$slug][$src])) { echo "skip {$pk['key']}: the page already uses $name\n"; unset($s); continue; }
    $used[$slug][$src] = true;
    if ($write && !is_file("$media/$name")) copy("$dir/{$pk['n']}.jpg", "$media/$name");
    // Commons signatures carry wiki links ("Patrick Roque (talk) (Uploads)", "User:Name"): keep the name.
    $author = preg_replace(['~\s*\((?:talk|uploads|contribs|talk\s*\|\s*contribs)\)~i', '~^User:~i', '~\s+~'], ['', '', ' '], (string) $f['author']);
    $s['image'] = ['src' => $src, 'caption' => (string) $pk['caption'], 'author' => trim($author), 'license' => $f['license'],
        'license_url' => $f['license_url'], 'source' => $f['source']];
    unset($s);
    $done++;
    echo "{$pk['key']}: $name\n";
}
if ($write) foreach ($pages as $slug => $p) savePage($slug, $p);
echo "$done photos" . ($write ? " written\n" : " (dry run, add --apply)\n");
