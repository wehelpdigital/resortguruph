<?php
/**
 * Where travelers catch a ride, for the trip planner's "getting there" and commute steps: airports with
 * scheduled passenger flights, ferry ports and bus or van terminals, per town (the same "Province|town key"
 * keys trip_geo.json uses). Names and positions come from OpenStreetMap (HOT Philippines exports, ODbL);
 * which airports count is our own short list below (an aerodrome on the map is often an airstrip).
 *
 *   php tools/destination-research/osm_hubs.php <airports.geojson> <sea_ports.geojson> <points_of_interest.geojson>
 *       writes database/data/trip_hubs.json
 *
 * Downloads (unzip each): https://production-raw-data-api.s3.amazonaws.com/ISO3/PHL/{airports,sea_ports,points_of_interest}/hotosm_phl_{theme}_osm_geojson.zip
 */
require __DIR__ . '/../../vendor/autoload.php';
$app = require __DIR__ . '/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Services\TravelGeo;

[$airFile, $portFile, $poiFile] = [$argv[1] ?? null, $argv[2] ?? null, $argv[3] ?? null];
if (!$airFile || !$portFile || !$poiFile) exit("usage: osm_hubs.php <airports.geojson> <sea_ports.geojson> <points_of_interest.geojson>\n");

// Airports with scheduled passenger flights (OpenStreetMap name => the name travelers use). Legazpi's old
// airport is left out: flights moved to Bicol International in Daraga in 2021.
$AIRPORTS = [
    'Ninoy Aquino International Airport' => 'Manila (NAIA)', 'Clark International Airport' => 'Clark',
    '~^Mactan.{1,3}Cebu International Airport$~u' => 'Cebu (Mactan)', 'Francisco Bangoy International Airport' => 'Davao',
    'Iloilo International Airport' => 'Iloilo', 'Bacolod-Silay Airport' => 'Bacolod (Silay)',
    'Puerto Princesa International Airport' => 'Puerto Princesa', 'Kalibo International Airport' => 'Kalibo',
    'Godofredo P. Ramos Airport' => 'Caticlan', 'Bohol-Panglao International Airport' => 'Bohol (Panglao)',
    'Laoag International Airport' => 'Laoag', 'Tuguegarao Airport' => 'Tuguegarao', 'Naga Airport' => 'Naga (Pili)',
    'Virac Airport' => 'Virac', 'Roxas Airport' => 'Roxas', 'San Jose Airport' => 'San Jose, Mindoro',
    'Francisco B. Reyes Airport' => 'Busuanga (Coron)', 'El Nido Airport' => 'El Nido', 'Daniel Z. Romualdez Airport' => 'Tacloban',
    'Dumaguete-Sibulan Airport' => 'Dumaguete', 'Dipolog Airport' => 'Dipolog', 'Zamboanga International Airport' => 'Zamboanga',
    'Laguindingan Airport' => 'Cagayan de Oro (Laguindingan)', 'General Santos International Airport' => 'General Santos',
    'Cotabato Airport' => 'Cotabato', 'Bancasi Airport' => 'Butuan', 'Surigao Airport' => 'Surigao', 'Sayak Airport' => 'Siargao',
    'Camiguin Airport' => 'Camiguin', 'Labo Airport' => 'Ozamiz', 'Pagadian Airport' => 'Pagadian', 'Basco Airport' => 'Basco (Batanes)',
    'Tablas Airport' => 'Tablas (Romblon)', 'Marinduque Airport' => 'Marinduque', 'Calbayog Airport' => 'Calbayog',
    'Catarman Airport' => 'Catarman', 'Jolo Airport' => 'Jolo', 'Sanga Sanga Airport' => 'Tawi-Tawi', 'Cauayan Airport' => 'Cauayan',
];
// Airports not mapped as a named aerodrome in the export: placed at their town (close enough for travel times)
$AIRPORT_TOWNS = [
    ['Bicol International Airport', 'Legazpi (Bicol International)', 'Albay|daraga'],
    ['Masbate Airport', 'Masbate', 'Masbate|masbate'],
];

$geo = app(TravelGeo::class);
$geoTowns = $geo->data()['towns'] ?? [];
$fix = [];
foreach (array_keys($geoTowns) as $k) $fix[mb_strtolower($k)] = $k;
// PSGC town code -> "Province|town key"
$towns = [];
foreach (json_decode(file_get_contents(__DIR__ . '/batches.json'), true) as $batch) {
    foreach ($batch['towns'] as [$psgc, $name]) $towns[$psgc] = $batch['province'] . '|' . TravelGeo::townKey($name);
}
$psgc9 = function (string $pcode): string {
    $d = preg_replace('~\D~', '', $pcode);
    return strlen($d) >= 7 ? substr($d, 0, 2) . substr($d, 3, 2) . substr($d, 5, 2) . '000' : '';
};
$townOf = function (array $p) use ($psgc9, $towns, $fix): ?string {
    $tk = $towns[$psgc9((string) ($p['adm3_pcode'] ?? ''))] ?? null;
    return $tk ? ($fix[mb_strtolower($tk)] ?? $tk) : null;
};
$centre = function (array $g): ?array {
    if (($g['type'] ?? '') === 'Point') return [$g['coordinates'][1], $g['coordinates'][0]];
    $ring = match ($g['type'] ?? '') {
        'Polygon' => $g['coordinates'][0] ?? [], 'MultiPolygon' => $g['coordinates'][0][0] ?? [], 'LineString' => $g['coordinates'] ?? [], default => [],
    };
    if (!$ring) return null;
    return [array_sum(array_column($ring, 1)) / count($ring), array_sum(array_column($ring, 0)) / count($ring)];
};
$nameOf = fn (array $p) => trim((string) ($p['name_en'] ?? '') ?: (string) ($p['name'] ?? ''));
$r5 = fn (float $x) => round($x, 5);

// ---- airports
$airports = []; $seenAir = [];
foreach (json_decode(file_get_contents($airFile), true)['features'] ?? [] as $f) {
    $p = $f['properties'] ?? [];
    if (($p['aeroway'] ?? '') !== 'aerodrome') continue;
    $name = $nameOf($p);
    $short = null;
    foreach ($AIRPORTS as $pat => $s) {
        if ($pat[0] === '~' ? preg_match($pat, $name) : $name === $pat) { $short = $s; break; }
    }
    if (!$short || isset($seenAir[$short])) continue;
    $ll = $centre($f['geometry'] ?? []);
    if (!$ll) continue;
    // newer town codes (the 2022 Maguindanao split, some BARMM towns) are not in batches.json: the nearest town
    $tk = $townOf($p);
    if (!$tk) {
        $best = 30.0;
        foreach ($geoTowns as $k => $t) if (($d = TravelGeo::km($ll, $t['ll'])) < $best) { $best = $d; $tk = $k; }
    }
    if (!$tk) continue;
    $seenAir[$short] = true;
    $airports[] = [preg_replace('~^Mactan.{1,3}Cebu~u', 'Mactan-Cebu', $name), $short, $r5($ll[0]), $r5($ll[1]), $tk];
}
foreach ($AIRPORT_TOWNS as [$name, $short, $tk]) {
    $t = $geoTowns[$tk] ?? null;
    if ($t && !isset($seenAir[$short])) { $airports[] = [$name, $short, $t['ll'][0], $t['ll'][1], $tk]; $seenAir[$short] = true; }
}
usort($airports, fn ($a, $b) => strcmp($a[1], $b[1]));
$missing = array_diff(array_values($AIRPORTS), array_column($airports, 1));
if ($missing) echo 'Airports not found in the export: ' . implode(', ', $missing) . "\n";

// ---- ports: named passenger ports and ferry terminals (no fish ports, river ferry stops or cargo-only ports)
$ports = [];
$portName = '~\b(port|seaport|wharf|pier|jetty|harbou?r|ferry terminal|passenger terminal)\b~i';
$notPort = '~fish|cargo|shipyard|coast ?guard|navy|naval|river ?ferry|station|landing$|bridge~i';
$addPort = function (array $p, ?array $ll) use (&$ports, $townOf, $portName, $notPort, $nameOf, $r5) {
    $name = $nameOf($p);
    if (!$ll || $name === '' || mb_strlen($name) > 70 || !preg_match($portName, $name) || preg_match($notPort, $name)) return;
    $tk = $townOf($p);
    if (!$tk || str_starts_with($tk, 'Metro Manila|') && !preg_match('~north harbou?r|manila south harbou?r|eva macapagal~i', $name)) return;
    foreach ($ports[$tk] ?? [] as $o) if (mb_strtolower($o[0]) === mb_strtolower($name)) return;
    $ports[$tk][] = [$name, $r5($ll[0]), $r5($ll[1])];
};
foreach (json_decode(file_get_contents($portFile), true)['features'] ?? [] as $f) {
    $p = $f['properties'] ?? [];
    $passenger = ($p['amenity'] ?? '') === 'ferry_terminal' || preg_match('~passenger|roro~', (string) ($p['port'] ?? ''));
    if ($passenger || ($p['industrial'] ?? '') === 'port' && !preg_match('~fishing|cargo~', (string) ($p['port'] ?? ''))) $addPort($p, $centre($f['geometry'] ?? []));
}

// ---- bus and van terminals (and ferry terminals the points of interest export adds)
$terms = [];
$fh = fopen($poiFile, 'r');
while (($line = fgets($fh)) !== false) {
    if (!str_starts_with($line, '{ "type": "Feature"') || !preg_match('~"amenity": "(bus_station|ferry_terminal)"~', $line, $m)) continue;
    $f = json_decode(rtrim(trim($line), ','), true);
    $p = $f['properties'] ?? [];
    $ll = $centre($f['geometry'] ?? []);
    if ($m[1] === 'ferry_terminal') { $addPort($p, $ll); continue; }
    $name = $nameOf($p);
    // a bus or van terminal by name (jeepney route stops, waiting sheds and tricycle stands are not)
    if (!$ll || $name === '' || mb_strlen($name) > 70 || !preg_match('~terminal|bus|transit|liner|integrated|transport hub~i', $name)) continue;
    if (preg_match('~^(puj|jeepney)\s*:|tricycle|waiting shed|parking|airport|school|shuttle service~i', $name)) continue;
    $tk = $townOf($p);
    if (!$tk) continue;
    $kind = preg_match('~\b(uv|van|vans|fx)\b~i', $name) ? 'van' : (preg_match('~jeep|puj~i', $name) ? 'jeep' : 'bus');
    foreach ($terms[$tk] ?? [] as $o) if (mb_strtolower($o[0]) === mb_strtolower($name)) continue 2;
    // the big shared terminals first
    $rank = preg_match('~integrated|grand|central|city bus terminal|transport terminal|bus terminal complex~i', $name) ? 0 : ($kind === 'bus' ? 1 : 2);
    $terms[$tk][] = [$name, $r5($ll[0]), $r5($ll[1]), $kind, $rank];
}
fclose($fh);
foreach ($terms as &$list) {
    usort($list, fn ($a, $b) => [$a[4], $a[0]] <=> [$b[4], $b[0]]);
    $list = array_map(fn ($t) => array_slice($t, 0, 4), array_slice($list, 0, 4));
}
unset($list);
foreach ($ports as &$list) $list = array_slice($list, 0, 4);
unset($list);
ksort($ports); ksort($terms);

file_put_contents(base_path('database/data/trip_hubs.json'), json_encode([
    '_source' => 'Airports, ports and terminals from OpenStreetMap (c) OpenStreetMap contributors, ODbL; HOT Philippines exports. Airport list: ours.',
    'airports' => $airports,
    'ports' => $ports,
    'terminals' => $terms,
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
echo count($airports) . ' airports, ' . array_sum(array_map('count', $ports)) . ' ports in ' . count($ports) . ' towns, '
    . array_sum(array_map('count', $terms)) . ' terminals in ' . count($terms) . " towns -> database/data/trip_hubs.json\n";
