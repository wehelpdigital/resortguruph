<?php
/**
 * Places to stay for the trip planner: named hotels, resorts, inns, guesthouses and hostels from
 * OpenStreetMap, per town (the HOT "Points of Interest of Philippines" export, ODbL). Real businesses
 * as mapped by OSM contributors; the planner shows them with a map link and credits OpenStreetMap.
 *
 *   php tools/destination-research/osm_stays.php <points_of_interest.geojson>
 *       writes database/data/trip_stays.json: {"_source": ..., "towns": {"Province|town key": [[name, kind, lat, lng, barangay], ...]}}
 *
 * Download: https://production-raw-data-api.s3.amazonaws.com/ISO3/PHL/points_of_interest/hotosm_phl_points_of_interest_osm_geojson.zip
 */
require __DIR__ . '/../../vendor/autoload.php';
$app = require __DIR__ . '/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Services\TravelGeo;

$file = $argv[1] ?? exit("usage: osm_stays.php <points_of_interest.geojson>\n");
$kinds = ['resort' => 0, 'hotel' => 1, 'guest_house' => 2, 'motel' => 3, 'hostel' => 4];
$label = ['resort' => 'resort', 'hotel' => 'hotel', 'guest_house' => 'guesthouse', 'motel' => 'inn', 'hostel' => 'hostel'];

// PSGC town code -> "Province|town key", the same keys trip_geo.json uses
$towns = [];
$provName = fn (string $p) => app(TravelGeo::class)->province($p) ? $p : $p;
foreach (json_decode(file_get_contents(__DIR__ . '/batches.json'), true) as $batch) {
    foreach ($batch['towns'] as [$psgc, $name]) $towns[$psgc] = $batch['province'] . '|' . TravelGeo::townKey($name);
}
$geoTowns = app(TravelGeo::class)->data()['towns'] ?? [];
// batches.json and trip_geo.json can spell a province differently ("Davao Del Sur" / "Davao del Sur")
$fix = [];
foreach (array_keys($geoTowns) as $k) $fix[mb_strtolower($k)] = $k;

$psgc9 = function (string $pcode): string {
    $d = preg_replace('~\D~', '', $pcode);
    return strlen($d) >= 7 ? substr($d, 0, 2) . substr($d, 3, 2) . substr($d, 5, 2) . '000' : '';
};
$centre = function (array $g): ?array {
    if (($g['type'] ?? '') === 'Point') return [$g['coordinates'][1], $g['coordinates'][0]];
    $ring = $g['type'] === 'Polygon' ? ($g['coordinates'][0] ?? []) : ($g['type'] === 'MultiPolygon' ? ($g['coordinates'][0][0] ?? []) : []);
    if (!$ring) return null;
    $la = array_sum(array_column($ring, 1)) / count($ring); $lo = array_sum(array_column($ring, 0)) / count($ring);
    return [$la, $lo];
};
// a bare word is not a business name
$generic = '~^(hotel|resort|inn|lodge|lodging|lodging house|guest ?house|pension|pension house|transient|transient house|apartelle|hostel|motel|cottages?|rooms?|beach resort|homestay|bnb|b&b)$~i';

$out = []; $n = 0; $seen = [];
$fh = fopen($file, 'r');
while (($line = fgets($fh)) !== false) {
    if (!str_starts_with($line, '{ "type": "Feature"') || !preg_match('~"tourism": "(resort|hotel|guest_house|motel|hostel)"~', $line)) continue;
    $f = json_decode(rtrim(trim($line), ','), true);
    $p = $f['properties'] ?? [];
    $kind = $p['tourism'] ?? '';
    $name = trim((string) ($p['name_en'] ?? '') ?: (string) ($p['name'] ?? ''));
    if ($name === '' || !isset($kinds[$kind]) || preg_match($generic, $name) || mb_strlen($name) > 80) continue;
    // dormitories, condos, boarding houses and staff housing are not places a traveler books
    if (preg_match('~dormitor|\bdorm\b|condominium|condo\b|apartment|boarding|bed ?space|staff house|barracks|quarters|transient house~i', $name)) continue;
    $code = $psgc9((string) ($p['adm3_pcode'] ?? ''));
    $tk = $towns[$code] ?? null;
    if (!$tk) continue;
    $tk = $fix[mb_strtolower($tk)] ?? $tk;
    $ll = $centre($f['geometry'] ?? []);
    if (!$ll) continue;
    $dk = $tk . '|' . mb_strtolower(preg_replace('~\W+~u', ' ', $name));
    if (isset($seen[$dk])) continue;
    $seen[$dk] = true;
    $rooms = (int) ($p['rooms'] ?? 0) ?: (int) ($p['beds'] ?? 0);
    $out[$tk][] = [$name, $label[$kind], round($ll[0], 5), round($ll[1], 5), (string) ($p['adm4_name'] ?? ''), $kinds[$kind], $rooms];
    $n++;
}
fclose($fh);
$kept = 0;
foreach ($out as &$list) {
    // resorts first, then hotels...; within a kind the larger places (rooms mapped), then by name
    usort($list, fn ($a, $b) => [$a[5], -$a[6], $a[0]] <=> [$b[5], -$b[6], $b[0]]);
    $list = array_map(fn ($s) => array_slice($s, 0, 5), array_slice($list, 0, 12));
    $kept += count($list);
}
unset($list);
ksort($out);
file_put_contents(base_path('database/data/trip_stays.json'), json_encode([
    '_source' => 'Places to stay from OpenStreetMap (c) OpenStreetMap contributors, ODbL; HOT Philippines points of interest export.',
    'towns' => $out,
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
echo "$n named places to stay, $kept kept in " . count($out) . " towns -> database/data/trip_stays.json\n";
