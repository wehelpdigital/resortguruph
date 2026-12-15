<?php
/**
 * Builds the historical markers data from storage/app/markers-cache/wikidata.json (fetch_wikidata.php):
 *
 *   database/data/markers/index.json            every marker, light (map pins, lists, slugs)
 *   database/data/markers/provinces/{slug}.json the full records of a province (inscriptions, dates,
 *                                               address, what the marker commemorates, photo)
 *
 * The province comes from the marker's position on the province shapes of database/data/ph_map.json
 * (Wikidata files independent and highly urbanized cities under their region), then from the address.
 * Slugs are kept from the previous build (a page keeps its URL when a title changes on Wikidata).
 * Photos come from database/data/markers/photos.json (photos.php: free licences only).
 *
 *   php tools/markers/build.php
 */
require __DIR__ . '/../../vendor/autoload.php';
$app = require __DIR__ . '/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Services\HistoryTrails;
use Illuminate\Support\Str;

$src = storage_path('app/markers-cache/wikidata.json');
$dir = database_path('data/markers');
@mkdir($dir . '/provinces', 0775, true);
$raw = json_decode((string) file_get_contents($src), true) or exit("no $src\n");
$v = fn (array $r, string $k) => isset($r[$k]['value']) ? (string) $r[$k]['value'] : null;
$by = [];
foreach ($raw as $q => $rows) {
    if (!is_array($rows) || $q === '_fetched') continue;
    foreach ($rows as $r) $by[$q][$r['markerQid']['value']][] = $r;
}
$old = is_file("$dir/index.json") ? (json_decode((string) file_get_contents("$dir/index.json"), true)['markers'] ?? []) : [];
$oldSlug = [];
foreach ($old as $m) $oldSlug[$m['qid']] = [$m['province'], $m['slug']];
$photos = is_file("$dir/photos.json") ? (json_decode((string) file_get_contents("$dir/photos.json"), true) ?: []) : [];

// ---- province shapes: point in polygon on the projected map -----------------------------------
$shapes = [];
foreach (HistoryTrails::map()['provinces'] ?? [] as $pr) {
    $rings = [];
    preg_match_all('~([MmLlHhVvZz])([^MmLlHhVvZz]*)~', $pr['d'], $cmds, PREG_SET_ORDER);
    $x = $y = 0; $ring = [];
    foreach ($cmds as [, $c, $args]) {
        preg_match_all('~-?\d*\.?\d+(?:e-?\d+)?~i', $args, $nm);
        $n = array_map('floatval', $nm[0]);
        switch ($c) {
            case 'M': if ($ring) $rings[] = $ring; $ring = []; for ($i = 0; $i + 1 < count($n); $i += 2) { $x = $n[$i]; $y = $n[$i + 1]; $ring[] = [$x, $y]; } break;
            case 'm': if ($ring) $rings[] = $ring; $ring = []; for ($i = 0; $i + 1 < count($n); $i += 2) { $x += $n[$i]; $y += $n[$i + 1]; $ring[] = [$x, $y]; } break;
            case 'L': for ($i = 0; $i + 1 < count($n); $i += 2) { $x = $n[$i]; $y = $n[$i + 1]; $ring[] = [$x, $y]; } break;
            case 'l': for ($i = 0; $i + 1 < count($n); $i += 2) { $x += $n[$i]; $y += $n[$i + 1]; $ring[] = [$x, $y]; } break;
            case 'H': foreach ($n as $a) { $x = $a; $ring[] = [$x, $y]; } break;
            case 'h': foreach ($n as $a) { $x += $a; $ring[] = [$x, $y]; } break;
            case 'V': foreach ($n as $a) { $y = $a; $ring[] = [$x, $y]; } break;
            case 'v': foreach ($n as $a) { $y += $a; $ring[] = [$x, $y]; } break;
            default: if ($ring) { $rings[] = $ring; $x = $ring[0][0]; $y = $ring[0][1]; } $ring = [];
        }
    }
    if ($ring) $rings[] = $ring;
    $shapes[] = ['key' => $pr['key'], 'region' => $pr['region'] ?? '', 'b' => $pr['b'], 'c' => $pr['c'], 'rings' => $rings];
}
function inRing(float $x, float $y, array $r): bool
{
    $in = false;
    for ($i = 0, $j = count($r) - 1; $i < count($r); $j = $i++) {
        [$xi, $yi] = $r[$i]; [$xj, $yj] = $r[$j];
        if ((($yi > $y) !== ($yj > $y)) && ($x < ($xj - $xi) * ($y - $yi) / (($yj - $yi) ?: 1e-9) + $xi)) $in = !$in;
    }
    return $in;
}
function provinceAt(float $x, float $y, array $shapes): ?array
{
    foreach ($shapes as $s) {
        if ($x < $s['b'][0] || $x > $s['b'][2] || $y < $s['b'][1] || $y > $s['b'][3]) continue;
        foreach ($s['rings'] as $r) if (inRing($x, $y, $r)) return $s;
    }
    return null;
}
/** Nearest province edge point within $max map units (markers on a shore the simplified outline cuts off). */
function provinceNear(float $x, float $y, array $shapes, float $max = 6): ?array
{
    $best = null; $bd = $max;
    foreach ($shapes as $s) {
        if ($x < $s['b'][0] - $max || $x > $s['b'][2] + $max || $y < $s['b'][1] - $max || $y > $s['b'][3] + $max) continue;
        foreach ($s['rings'] as $r) foreach ($r as [$px, $py]) { $d = hypot($px - $x, $py - $y); if ($d < $bd) { $bd = $d; $best = $s; } }
    }
    return $best;
}

$keyBySlug = [];
foreach ($shapes as $sh) $keyBySlug[Str::slug($sh['key'])] = $sh['key'];
$keyBySlug['maguindanao-del-norte'] = $keyBySlug['maguindanao-del-sur'] = 'Maguindanao';
// towns of the trip planner by name: [town slug][province slug] => [lat, lng]
$townGeo = [];
foreach (json_decode((string) file_get_contents(database_path('data/trip_geo.json')), true)['towns'] ?? [] as $k => $t) {
    $townGeo[Str::slug($t['n'])][Str::slug(explode('|', $k, 2)[0])] = $t['ll'];
}

const TOWN_TYPES = ['Q24764', 'Q29946056', 'Q106078286', 'Q106079704'];
const PROVINCE_TYPE = 'Q24746';
const MANILA_DISTRICT = 'Q15634883';
const TOWN_OF = ['Malibay' => 'Pasay'];
const LANGS = ['en' => 'English', 'tl' => 'Filipino', 'ceb' => 'Cebuano', 'ilo' => 'Ilocano', 'pam' => 'Kapampangan', 'es' => 'Spanish', 'de' => 'German', 'fr' => 'French', 'nl' => 'Dutch'];

function cleanText(string $t): string
{
    $t = preg_replace('~<br\s*/?>~i', "\n", $t);
    $t = html_entity_decode(strip_tags($t), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    // typography only: the house style has no long dashes, so a dash between dates becomes a hyphen
    $t = preg_replace('~\s*[\x{2013}\x{2014}]\s*~u', ' - ', $t);
    $t = preg_replace("~[ \t]+~", ' ', $t);
    $t = preg_replace("~\n{3,}~", "\n\n", trim($t));
    return $t;
}
function nameFromLabel(?string $label): string
{
    $l = trim((string) $label);
    $l = preg_replace('~\s+(?:NHCP\s+|NHI\s+|NHC\s+)?(?:historical|historic)\s+marker(?:\s*\(.*\))?$~i', '', $l);
    $l = preg_replace('~^(?:historical|historic)\s+marker\s+(?:of|for|in)\s+~i', '', $l);
    return trim($l);
}
/** Names and titles without long dashes (house style): "Lalloc–Nueva Segovia" -> "Lalloc-Nueva Segovia". */
function noDash(string $s): string
{
    $s = trim(preg_replace(['~\s+[\x{2013}\x{2014}]\s+~u', '~[\x{2013}\x{2014}]~u'], [' - ', '-'], $s));
    // a life span whose dash was lost on Wikidata ("(18691964)")
    return (string) preg_replace('~\((1[5-9]\d\d|20\d\d)(1[5-9]\d\d|20\d\d)\)~', '($1-$2)', $s);
}
function fileName(string $url): string
{
    return rawurldecode(preg_replace('~^.*/Special:FilePath/~', '', $url));
}

$markers = [];
foreach ($by['coord'] ?? [] as $qid => $rows) {
    $lat = $lon = 0;
    foreach ($rows as $r) { $p = explode(' ', trim(preg_replace('~^Point\(|\)$~', '', $v($r, 'coord')))); $lon += (float) $p[0]; $lat += (float) $p[1]; }
    $lat = round($lat / count($rows), 6); $lon = round($lon / count($rows), 6);

    // titles (one per language marker)
    $titles = []; $label = null;
    foreach ($by['title'][$qid] ?? [] as $r) {
        $label ??= $v($r, 'markerLabel');
        if (!isset($r['title'])) continue;
        $t = noDash(trim(preg_replace('~\s+~', ' ', strip_tags(str_replace('<br>', ' ', $v($r, 'title'))))));
        $key = $t . '|' . ($v($r, 'subtitle') ?? '');
        $titles[$key] = ['text' => $t, 'lang' => $r['title']['xml:lang'] ?? '', 'subtitle' => $v($r, 'subtitle') ? noDash(trim(strip_tags(str_replace('<br>', ' ', $v($r, 'subtitle'))))) : null];
    }
    $titles = array_values($titles);
    // location: the row with the most address levels
    $locRows = $by['location'][$qid] ?? [];
    usort($locRows, fn ($a, $b) => count($b) <=> count($a));
    $L = $locRows[0] ?? [];
    $country = $v($L, 'countryLabel') ?? 'Philippines';
    $town = null; $district = null; $provLabel = null; $region = null;
    for ($i = 0; $i < 4; $i++) {
        $type = $v($L, "admin{$i}TypeQid"); $lab = $v($L, "admin{$i}Label");
        if (!$lab || $v($L, "admin{$i}Qid") === $v($L, 'countryQid')) break;
        if ($type === MANILA_DISTRICT) { $district = $lab; $town ??= null; continue; }
        if (in_array($type, TOWN_TYPES, true) && !$town) $town = $lab;
        elseif ($type === PROVINCE_TYPE && !$provLabel) $provLabel = $lab;
        elseif ($type === 'Q24698' && !$region) $region = $lab;
    }
    if ($district && !$town) $town = 'Manila';
    // districts Wikidata gives as the town
    if (isset(TOWN_OF[$town])) { $district = $district ?: $town; $town = TOWN_OF[$town]; }
    $place = $v($L, 'locationLabel');
    if ($place && preg_match('~^Q\d+$~', $place)) $place = null;
    $street = $v($L, 'streetAddress');

    // inscriptions
    $ins = [];
    foreach ($by['inscription'][$qid] ?? [] as $r) {
        if (!isset($r['inscription'])) continue;
        $lang = $r['inscription']['xml:lang'] ?? '';
        $text = cleanText($v($r, 'inscription'));
        // a few texts carry the wrong language tag on Wikidata (Filipino tagged English and back)
        $fil = preg_match_all('~\b(ng|mga|sa|ang|na|at|noong|si|ni|kay|ay)\b~iu', $text);
        $eng = preg_match_all('~\b(the|of|and|was|in|to|by|on|for|with)\b~iu', $text);
        if ($lang === 'en' && $fil >= 8 && $fil > 2 * $eng) $lang = 'tl';
        elseif ($lang === 'tl' && $eng >= 10 && $fil <= 1) $lang = 'en';
        if ($text !== '') $ins[md5($text)] = ['lang' => $lang, 'language' => LANGS[$lang] ?? $lang, 'text' => $text];
    }
    $ins = array_values($ins);
    usort($ins, fn ($a, $b) => (array_search($a['lang'], array_keys(LANGS)) <=> array_search($b['lang'], array_keys(LANGS))));
    // dates: the earliest unveiling
    $date = null; $prec = null;
    foreach ($by['date'][$qid] ?? [] as $r) {
        $d = substr((string) $v($r, 'date'), 0, 10);
        if ($date === null || $d < $date) { $date = $d; $prec = (int) $v($r, 'datePrecision'); }
    }
    if ($date && $prec !== null) $date = $prec >= 11 ? $date : ($prec === 10 ? substr($date, 0, 7) : substr($date, 0, 4));
    // photos: the marker itself (first by ordinal), and a photo of the place around it
    $imgs = []; $vic = [];
    foreach ($by['photo'][$qid] ?? [] as $r) {
        if ($u = $v($r, 'image')) $imgs[fileName($u)] = (int) ($v($r, 'ordinal') ?? 9);
        if ($u = $v($r, 'vicinityImage')) $vic[fileName($u)] = true;
    }
    asort($imgs);
    // what it commemorates
    $comm = [];
    foreach ($by['commemorates'][$qid] ?? [] as $r) {
        $cq = $v($r, 'commemoratesQid');
        if (!isset($comm[$cq]) || ($r['commemoratesLabel']['xml:lang'] ?? '') === 'en') $comm[$cq] = array_filter(['qid' => $cq, 'label' => noDash((string) $v($r, 'commemoratesLabel')), 'wiki' => $v($r, 'commemoratesArticle')]);
    }

    // province from the position, then from the address
    $abroad = $country !== 'Philippines';
    [$x, $y] = HistoryTrails::project($lat, $lon);
    $prov = null;
    if (!$abroad) {
        // the address's province first (border towns fall on the wrong side of the simplified outlines),
        // Metro Manila for its cities, then the position (independent cities file under their region)
        $s = provinceAt($x, $y, $shapes) ?? provinceNear($x, $y, $shapes);
        if ($provLabel && isset($keyBySlug[Str::slug($provLabel)])) $prov = $keyBySlug[Str::slug($provLabel)];
        elseif ($region && preg_match('~Metro Manila|National Capital~i', $region)) $prov = 'Metro Manila';
        elseif ($s) $prov = $s['key'];
        elseif ($provLabel) $prov = $provLabel;
        // the address names a town of another province, and the marker stands in it
        // (Wikidata files the Hermosa, Bataan markers under Pampanga, and the Cape Bojeador
        // lighthouse in Burgos, Ilocos Norte, under Ilocos Sur, which has a Burgos far away)
        $tk = Str::slug(preg_replace('~^(City of |Municipality of )|( City)$~i', '', (string) $town));
        $kmTo = fn ($ll) => hypot($ll[0] - $lat, ($ll[1] - $lon) * cos(deg2rad($lat))) * 111.2;
        $own = $prov ? ($townGeo[$tk][Str::slug($prov)] ?? null) : null;
        if ($prov && $prov !== 'Metro Manila' && isset($townGeo[$tk]) && (!$own || $kmTo($own) > 30)) {
            foreach ($townGeo[$tk] as $ps => $ll) {
                if ($ps !== Str::slug($prov) && $kmTo($ll) < 10 && isset($keyBySlug[$ps])) { $prov = $keyBySlug[$ps]; break; }
            }
        }
        foreach ($shapes as $sh) if ($sh['key'] === $prov && $sh['region']) { $region = $sh['region']; break; }
    }
    $provName = $abroad ? 'Outside the Philippines' : ($prov ?? 'Philippines');
    $name = noDash(nameFromLabel($label) ?: ($titles[0]['text'] ?? $qid));

    // addresses read with hyphens, not long dashes ("Tagudin-Cervantes-Sabangan Road")
    $d = fn ($t) => $t === null || $t === '' ? $t : noDash((string) $t);
    [$town, $district, $place, $street] = [$d($town), $d($district), $d($place), $d($street)];

    $markers[$qid] = [
        'qid' => $qid,
        'name' => $name,
        'titles' => $titles,
        'province' => Str::slug($provName),
        'province_name' => $provName,
        'region' => $abroad ? null : $region,
        'town' => $abroad ? ($d($v($L, 'admin0Label')) ?: null) : $town,
        'district' => $district,
        'place' => $place,
        'street' => $street,
        'country' => $country,
        'address' => $abroad ? implode(', ', array_filter([$place, $street, $d($v($L, 'admin0Label')), $country])) : null,
        'lat' => $lat, 'lng' => $lon,
        'x' => $abroad ? null : $x, 'y' => $abroad ? null : $y,
        'date' => $date,
        'inscriptions' => $ins,
        'images' => array_keys($imgs),
        'vicinity' => array_keys($vic),
        'commemorates' => array_values($comm),
    ];
}

// ---- slugs: kept from the last build; new ones from the English name, unique per province ------
$taken = [];
foreach ($markers as $qid => &$m) {
    if (isset($oldSlug[$qid]) && $oldSlug[$qid][0] === $m['province']) { $m['slug'] = $oldSlug[$qid][1]; $taken[$m['province']][$m['slug']] = true; }
}
unset($m);
foreach ($markers as $qid => &$m) {
    if (isset($m['slug'])) continue;
    $base = Str::slug(Str::ascii($m['name'])) ?: strtolower($qid);
    $base = substr($base, 0, 80);
    $s = $base;
    if (isset($taken[$m['province']][$s]) && $m['town']) $s = $base . '-' . Str::slug($m['town']);
    if (isset($taken[$m['province']][$s])) $s = $base . '-' . strtolower($qid);
    $m['slug'] = $s;
    $taken[$m['province']][$s] = true;
}
unset($m);

// ---- pages that moved (a corrected province): the old address answers with a 301 --------------
$moved = [];
foreach (json_decode((string) @file_get_contents("$dir/index.json"), true)['moved'] ?? [] as $from => $to) $moved[$from] = $to;
foreach ($markers as $qid => $m) {
    if (!isset($oldSlug[$qid])) continue;
    [$op, $os] = $oldSlug[$qid];
    if ($op !== $m['province'] || $os !== $m['slug']) $moved["$op/$os"] = $m['province'] . '/' . $m['slug'];
}
foreach ($moved as $from => $to) {
    // a later move of the same page, or a page now back at its old address
    while (isset($moved[$to]) && $moved[$to] !== $from) $to = $moved[$to];
    $moved[$from] = $to;
}
$live = [];
foreach ($markers as $m) $live[$m['province'] . '/' . $m['slug']] = true;
$moved = array_filter($moved, fn ($to, $from) => !isset($live[$from]) && isset($live[$to]), ARRAY_FILTER_USE_BOTH);
ksort($moved);

// ---- photo per marker (photos.json: free licences only) --------------------------------------
foreach ($markers as $qid => &$m) {
    $m['photo'] = $photos[$qid] ?? null;
}
unset($m);

// ---- write ------------------------------------------------------------------------------------
uasort($markers, fn ($a, $b) => [$a['province'], $a['town'] ?? '', $a['name']] <=> [$b['province'], $b['town'] ?? '', $b['name']]);
$index = []; $provs = []; $files = [];
foreach ($markers as $m) {
    $t0 = $m['titles'][0]['text'] ?? $m['name'];
    $index[] = [
        'qid' => $m['qid'], 'slug' => $m['slug'], 'province' => $m['province'], 'name' => $m['name'], 'title' => $t0,
        'town' => $m['town'], 'x' => $m['x'], 'y' => $m['y'], 'lat' => $m['lat'], 'lng' => $m['lng'],
        'date' => $m['date'], 'lang' => $m['inscriptions'][0]['lang'] ?? null, 'photo' => $m['photo']['src'] ?? null,
    ];
    $p = &$provs[$m['province']];
    $p ??= ['name' => $m['province_name'], 'region' => $m['region'], 'count' => 0];
    $p['count']++;
    unset($p);
    $files[$m['province']][$m['qid']] = $m;
}
ksort($provs);
$json = fn ($d) => json_encode($d, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n";
file_put_contents("$dir/index.json", $json(['source' => 'Wikidata (CC0), historical markers of the Philippines as mapped by the Encyclopedia of Philippine Heritage', 'fetched' => substr((string) ($raw['_fetched'] ?? ''), 0, 10), 'count' => count($index), 'provinces' => $provs, 'markers' => $index, 'moved' => (object) $moved]));
foreach (glob("$dir/provinces/*.json") as $f) if (!isset($files[basename($f, '.json')])) unlink($f);
foreach ($files as $slug => $list) file_put_contents("$dir/provinces/$slug.json", $json($list));

$noProv = array_filter($markers, fn ($m) => $m['province'] === 'philippines');
echo count($markers) . " markers in " . count($provs) . " groups; " . count($noProv) . " without a province; " . count(array_filter($markers, fn ($m) => $m['photo'])) . " with a photo\n";
foreach ($noProv as $m) echo "  no province: {$m['qid']} {$m['name']} ({$m['lat']}, {$m['lng']})\n";
arsort($provs);
echo implode(', ', array_map(fn ($k, $p) => "$k {$p['count']}", array_keys(array_slice($provs, 0, 12, true)), array_slice($provs, 0, 12, true))) . "\n";
