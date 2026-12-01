<?php
/**
 * Builds database/data/trip_geo.json for the trip planner: where each town is, what kind of place each
 * photographed spot is and where it sits, and the local foods per province.
 *
 *   php tools/destination-research/trip_geo.php              town positions from the OpenStreetMap leads
 *   php tools/destination-research/trip_geo.php --geocode    also ask Nominatim for towns the leads cannot place
 *                                                            (1 request a second, cached in storage/app/trip-geocode.json)
 *
 * Town position: the median of the mapped points of interest in that town (OSM leads, see osm_leads.php),
 * after dropping points far from the rest. Spots inherit their town's position unless an OSM point
 * with the same name sits in that town. Positions are approximate (a few km); the planner uses them
 * for rough travel times only.
 */

use App\Support\GuideHtml;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

require __DIR__ . '/../../vendor/autoload.php';
$app = require __DIR__ . '/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$geocode = in_array('--geocode', $argv, true);
$provName = require __DIR__ . '/province_name.php';
$cluster = require __DIR__ . '/clusters.php';
$islands = require base_path('database/data/island_groups.php');

$tkey = function (string $s): string {
    $s = GuideHtml::nameKey($s);
    $s = preg_replace('~^city of ~', '', $s);
    return trim(preg_replace('~ city$~', '', $s));
};
$median = function (array $v): float {
    sort($v);
    $n = count($v);
    return $n % 2 ? $v[intdiv($n, 2)] : ($v[$n / 2 - 1] + $v[$n / 2]) / 2;
};
$km = function (array $a, array $b): float {
    $r = 6371; $p = M_PI / 180;
    $h = sin(($b[0] - $a[0]) * $p / 2) ** 2 + cos($a[0] * $p) * cos($b[0] * $p) * sin(($b[1] - $a[1]) * $p / 2) ** 2;
    return 2 * $r * asin(min(1, sqrt($h)));
};
$islandOf = function (string $prov, string $town) use ($islands, $tkey): string {
    foreach ($islands['towns'][$prov] ?? [] as $t => $g) if ($tkey($t) === $tkey($town)) return $g;
    if (isset($islands['province'][$prov])) return $islands['province'][$prov];
    return in_array($prov, $islands['mindanao'], true) ? 'mindanao' : 'luzon';
};

// ---- 1. towns (PSGC list) ------------------------------------------------------------------------
$towns = []; $byName = []; $byLoose = []; // loose: "Sapian" finds "Sapi-An"
foreach (json_decode(file_get_contents(__DIR__ . '/batches.json'), true) as $batch) {
    $prov = $provName($batch['province']);
    foreach ($batch['towns'] as [$psgc, $name, $isCity]) {
        $k = $prov . '|' . $tkey($name);
        $towns[$k] = ['n' => $name, 'p' => $prov, 'psgc' => $psgc, 'city' => (bool) $isCity, 'll' => null, 'src' => ''];
        $byName[$tkey($name)][] = $k;
        $byLoose[str_replace(' ', '', $tkey($name))][] = $k;
    }
}

// ---- 2. positions from the OpenStreetMap leads -------------------------------------------------------
$leads = is_file(storage_path('app/osm-leads.json')) ? json_decode(file_get_contents(storage_path('app/osm-leads.json')), true) : [];
$nodesByTown = [];
foreach ($towns as $k => &$t) {
    $pts = array_values(array_filter($leads[$t['psgc']] ?? [], fn ($l) => isset($l['lat'], $l['lon'])));
    $nodesByTown[$k] = $pts;
    if (count($pts) < 1) continue;
    $c = [$median(array_column($pts, 'lat')), $median(array_column($pts, 'lon'))];
    $near = array_values(array_filter($pts, fn ($l) => $km($c, [$l['lat'], $l['lon']]) < 25));
    if ($near) $c = [$median(array_column($near, 'lat')), $median(array_column($near, 'lon'))];
    $t['ll'] = [round($c[0], 5), round($c[1], 5)];
    $t['src'] = 'osm';
}
unset($t);

// ---- 3. Nominatim: the town centre itself (cached; --geocode asks for towns not in the cache) -------------
// A lookup counts only when the answer names the province, so a same-named town elsewhere is not used.
// The town centre is preferred over the median of mapped points, which can lean toward one barangay.
$cacheFile = storage_path('app/trip-geocode.json');
$cache = is_file($cacheFile) ? json_decode(file_get_contents($cacheFile), true) : [];
$asked = 0;
foreach ($towns as $k => &$t) {
    if (!array_key_exists($k, $cache) && $geocode) {
        $q = http_build_query(['q' => ($t['city'] && !str_contains($t['n'], 'City') ? $t['n'] . ' City' : $t['n']) . ', ' . $t['p'] . ', Philippines', 'format' => 'json', 'limit' => 3, 'countrycodes' => 'ph']);
        $ctx = stream_context_create(['http' => ['header' => "User-Agent: image-audit-script/1.0 (generic client)\r\n", 'timeout' => 20]]);
        $res = @file_get_contents('https://nominatim.openstreetmap.org/search?' . $q, false, $ctx);
        $cache[$k] = false;
        $want = $t['p'] === 'Metro Manila' ? ['metro manila', 'national capital region'] : [mb_strtolower($t['p'])];
        foreach ($res ? (json_decode($res, true) ?: []) : [] as $hit) {
            $dn = mb_strtolower((string) ($hit['display_name'] ?? ''));
            foreach ($want as $w) if (str_contains($dn, $w)) { $cache[$k] = [round((float) $hit['lat'], 5), round((float) $hit['lon'], 5)]; break 2; }
        }
        if (++$asked % 25 === 0) { file_put_contents($cacheFile, json_encode($cache)); fwrite(STDERR, "geocoded $asked\n"); }
        usleep(1100000);
    }
    if (!empty($cache[$k])) { $t['ll'] = $cache[$k]; $t['src'] = 'geocode'; }
}
unset($t);

// Independent cities (Zamboanga, Davao, Bacolod...) are not addressed under their province, so the
// check above can reject the right answer or accept a namesake. For cities found nowhere, or far from
// the rest of their province, search the city alone and keep the answer nearest the province's towns.
$provMid = [];
foreach ($towns as $k => $t) if (!$t['city'] && $t['ll']) $provMid[$t['p']][] = $t['ll'];
foreach ($provMid as $p => $pts) $provMid[$p] = [$median(array_column($pts, 0)), $median(array_column($pts, 1))];
$cityKey = fn ($k) => 'city:' . $k;
foreach ($towns as $k => &$t) {
    if (!$t['city'] || !isset($provMid[$t['p']])) continue;
    $far = !$t['ll'] || $km($t['ll'], $provMid[$t['p']]) > 70;
    if (!$far) continue;
    if (!array_key_exists($cityKey($k), $cache) && $geocode) {
        $name = str_contains($t['n'], 'City') ? $t['n'] : $t['n'] . ' City';
        $q = http_build_query(['q' => $name . ', Philippines', 'format' => 'json', 'limit' => 6, 'countrycodes' => 'ph']);
        $ctx = stream_context_create(['http' => ['header' => "User-Agent: image-audit-script/1.0 (generic client)\r\n", 'timeout' => 20]]);
        $res = @file_get_contents('https://nominatim.openstreetmap.org/search?' . $q, false, $ctx);
        $best = false; $bd = 120;
        foreach ($res ? (json_decode($res, true) ?: []) : [] as $hit) {
            $ll = [round((float) $hit['lat'], 5), round((float) $hit['lon'], 5)];
            $d = $km($ll, $provMid[$t['p']]);
            if ($d < $bd) { $bd = $d; $best = $ll; }
        }
        $cache[$cityKey($k)] = $best;
        usleep(1100000);
    }
    if (!empty($cache[$cityKey($k)])) { $t['ll'] = $cache[$cityKey($k)]; $t['src'] = 'geocode'; }
}
unset($t);
if ($geocode) file_put_contents($cacheFile, json_encode($cache));

// Hand-checked positions where the lookups cannot tell (Zamboanga City sits far from the rest of its province).
foreach (['Zamboanga del Sur|zamboanga' => [6.90469, 122.07649]] as $k => $ll) if (isset($towns[$k])) { $towns[$k]['ll'] = $ll; $towns[$k]['src'] = 'geocode'; }

// ---- 4. spot types from the research files ----------------------------------------------------------
$types = []; $foods = [];
foreach (glob(__DIR__ . '/data/*.json') as $f) {
    foreach (json_decode(file_get_contents($f), true) ?: [] as $t) {
        if (empty($t['town'])) continue;
        $prov = $provName($t['province']); $town = trim($t['town']);
        foreach ($t['spots'] ?? [] as $s) $types[Str::slug($s['name'] . ' ' . $town . ' ' . $prov)] = $s['type'] ?? 'other';
        foreach ($t['foods'] ?? [] as $fd) {
            $fk = GuideHtml::nameKey($fd['name']);
            if ($fk === '' || isset($foods[$prov][$fk])) continue;
            $foods[$prov][$fk] = ['n' => $fd['name'], 'town' => $town, 'd' => $fd['desc'] ?? '', 'w' => $fd['where'] ?? ''];
        }
    }
}
$guess = function (string $name): string {
    $n = mb_strtolower($name);
    foreach ([
        'waterfall' => '~falls|waterfall~', 'dive site' => '~dive|reef|marine sanctuary|sardine~', 'island' => '~island|islet~',
        'beach' => '~beach|cove|sandbar|shore~', 'church' => '~church|cathedral|basilica|parish|chapel|shrine|monastery~',
        'museum' => '~museum|gallery~', 'cave' => '~cave~', 'lake' => '~lake|lagoon~', 'mountain' => '~mount |mt\.|peak|volcano|summit|ridge~',
        'river' => '~river~', 'spring' => '~spring|hot spring~', 'market' => '~market|palengke|pasalubong~', 'farm' => '~farm|plantation|orchard~',
        'viewpoint' => '~view|deck|overlook|hill~', 'park' => '~park|garden|plaza|boulevard|baywalk~',
        'heritage' => '~lighthouse|fort|ruins|heritage|house|mansion|calle|street|monument|tower|bridge|capitol|watchtower~',
    ] as $type => $re) if (preg_match($re, $n)) return $type;
    return 'other';
};

// ---- 5. photographed spots: town, province, type, position ------------------------------------------
$regionCluster = ['north luzon' => 'north-luzon', 'visayas' => 'visayas', 'mindanao' => 'mindanao', 'bicol' => 'bicol', 'palawan' => 'palawan', 'metro manila' => 'metro-manila'];
$alias = ['boracay' => 'Aklan|malay', 'samal island' => 'Davao del Norte|island garden of samal', 'davao' => 'Davao del Sur|davao',
    'san juan la union' => 'La Union|san juan', 'el nido' => 'Palawan|el nido', 'subic' => 'Zambales|subic'];
$provinces = [];
foreach ($towns as $t) $provinces[$t['p']] = true;
$resolve = function (object $s) use ($towns, $byName, $byLoose, $tkey, $provName, $provinces, $regionCluster, $alias, $cluster): array {
    $loc = trim((string) $s->location); $reg = trim((string) $s->region_label);
    $regProv = $provName($reg);
    if (isset($provinces[$regProv])) {
        // town guides store the town and the province; older entries sometimes store "Town, Province"
        $town = str_contains($loc, ',') ? trim(explode(',', $loc)[0]) : $loc;
        if (isset($towns[$regProv . '|' . $tkey($town)])) return [$regProv . '|' . $tkey($town), $regProv];
        if ($tkey($town) === $tkey($regProv) || $tkey($town) === $tkey($regProv . ' province')) return [null, $regProv];
        foreach ($byName[$tkey($town)] ?? [] as $k) return [$k, $towns[$k]['p']];
        foreach ($byLoose[str_replace(' ', '', $tkey($town))] ?? [] as $k) if ($towns[$k]['p'] === $regProv) return [$k, $regProv];
        return [null, $regProv];
    }
    $l = mb_strtolower($loc);
    if (isset($alias[$l])) { [$p, $tk] = explode('|', $alias[$l]); $k = $p . '|' . $tk; return [isset($towns[$k]) ? $k : null, $p]; }
    if (str_contains($loc, ',')) {
        [$town, $prov] = array_map('trim', explode(',', $loc, 2));
        $prov = $provName($prov);
        if (isset($towns[$prov . '|' . $tkey($town)])) return [$prov . '|' . $tkey($town), $prov];
    }
    $asProv = $provName(preg_replace('~ Province$~i', '', $loc));
    if (isset($provinces[$asProv])) return [null, $asProv];
    $want = $regionCluster[mb_strtolower($reg)] ?? (string) $s->cluster_tag;
    $cands = $byName[$tkey($loc)] ?? [];
    if (count($cands) > 1 && $want !== '') $cands = array_values(array_filter($cands, fn ($k) => $cluster($towns[$k]['p']) === $want)) ?: $cands;
    if ($cands) return [$cands[0], $towns[$cands[0]]['p']];
    return [null, null];
};

// A town page's "nearby" list was imported as spots of that town: "Manaoag Shrine (20 min away)" sits in
// Urdaneta, "Bolinao and Hundred Islands (1-1.5 hours away)" too. Those go to the town they name, or are
// left out when they cannot be placed (several places in one, or far away with no town named).
$townIn = function (string $text, ?string $prov) use ($towns, $byName, $tkey, $alias): ?string {
    $t = ' ' . GuideHtml::nameKey($text) . ' ';
    $l = mb_strtolower(trim($text));
    if (isset($alias[$l])) { [$p, $k] = explode('|', $alias[$l]); return isset($towns[$p . '|' . $k]) ? $p . '|' . $k : null; }
    $best = null; $bestLen = 0; $any = [];
    foreach ($byName as $name => $keys) {
        $name = (string) $name;
        if (mb_strlen($name) < 4 || !str_contains($t, ' ' . $name . ' ')) continue;
        foreach ($keys as $k) {
            if ($prov && $towns[$k]['p'] === $prov && mb_strlen($name) > $bestLen) { $best = $k; $bestLen = mb_strlen($name); }
            $any[$name][] = $k;
        }
    }
    if ($best) return $best;
    // another province only when the name is unique there (Antipolo from a Marikina page)
    foreach ($any as $keys) if (count($keys) === 1) return $keys[0];
    return null;
};
// $tk is the full town key ("Province|town")
$dayTrip = function (object $s, ?string $tk, ?string $prov) use ($townIn, $towns): ?array {
    if (!preg_match('~^(.*?)\s*\(([^)]*)\)\s*$~u', (string) $s->name, $m)) return [$tk, $prov, null];
    if (!preg_match('~away|next town|nearby|\bhours?\b|\bmins?\b|minutes|ferry|into |north|south|east|west~i', $m[2])) return [$tk, $prov, null];
    $clean = trim((string) preg_replace('~^side trips?:\s*~i', '', $m[1]));
    $hit = $townIn($m[2], $prov);
    if (!$hit) {
        if (preg_match('~,|\band\b|^side trips?~i', $m[1])) return null;            // several places in one
        $hit = $townIn($clean, $prov);
    }
    if ($hit) return [$hit, $towns[$hit]['p'], $clean];
    // no town named: a short hop stays put, a long trip cannot be placed
    if (preg_match('~(\d+(?:\.\d+)?)\s*(?:-\s*(\d+(?:\.\d+)?)\s*)?(hours?|hrs?|h\b|min)~i', $m[2], $d)) {
        $mins = stripos($d[3], 'h') === 0 ? 60 * (float) ($d[2] ?: $d[1]) : (float) ($d[2] ?: $d[1]);
        if ($mins >= 30) return null;
    }
    return [$tk, $prov, $clean];
};
$dropped = 0;
$spots = []; $unplaced = 0;
$rows = DB::table('rg_tourist_spots as s')->leftJoin('rg_keywords as k', 'k.id', '=', 's.keyword_id')
    ->where('s.status', 'published')->whereNotNull('s.media_id')
    ->get(['s.id', 's.slug', 's.name', 's.location', 's.region_label', 's.cluster_tag', 'k.notes']);
foreach ($rows as $s) {
    [$tk, $prov] = $resolve($s);
    if (!$prov) { $unplaced++; continue; }
    $trip = $dayTrip($s, $tk, $prov);
    if ($trip === null) { $dropped++; continue; }
    [$tk, $prov, $clean] = $trip;
    $ll = null;
    if ($tk) {
        // an OSM point with the same name in that town gives the spot its own position
        $want = GuideHtml::nameKey(preg_replace('~\(.*?\)~', '', $clean ?? $s->name));
        foreach ($nodesByTown[$tk] ?? [] as $n) {
            $nk = GuideHtml::nameKey($n['name']);
            if (mb_strlen($nk) >= 6 && mb_strlen($want) >= 6 && (str_contains($want, $nk) || str_contains($nk, $want))) { $ll = [round($n['lat'], 5), round($n['lon'], 5)]; break; }
        }
    }
    $spots[$s->slug] = array_filter([
        't' => $types[$s->slug] ?? $guess($s->name),
        'k' => $tk ? explode('|', $tk, 2)[1] : null,
        'p' => $prov,
        'll' => $ll,
        'g' => $s->notes === 'town-research' ? 1 : null,
        'n' => $clean,
    ], fn ($v) => $v !== null);
}

// ---- 6. write -----------------------------------------------------------------------------------------
$outTowns = []; $placed = 0;
foreach ($towns as $k => $t) {
    if (!$t['ll']) continue;
    $placed++;
    $outTowns[$k] = ['n' => $t['n'], 'll' => $t['ll'], 'i' => $islandOf($t['p'], $t['n'])] + ($t['city'] ? ['c' => 1] : []);
}
$outProv = [];
foreach (array_keys($provinces) as $p) {
    $pts = array_values(array_filter($outTowns, fn ($t, $k) => str_starts_with($k, $p . '|'), ARRAY_FILTER_USE_BOTH));
    $outProv[$p] = ['cl' => $cluster($p), 'i' => $islandOf($p, '')]
        + ($pts ? ['ll' => [round($median(array_map(fn ($t) => $t['ll'][0], $pts)), 4), round($median(array_map(fn ($t) => $t['ll'][1], $pts)), 4)]] : []);
}
$out = ['v' => 1, 'built' => date('c'), 'provinces' => $outProv, 'towns' => $outTowns, 'spots' => $spots,
    'foods' => array_map(fn ($l) => array_values($l), $foods)];
file_put_contents(base_path('database/data/trip_geo.json'), json_encode($out, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

$spotTowns = array_filter($spots, fn ($s) => isset($s['k']));
$missing = [];
foreach ($spots as $sl => $s) if (isset($s['k']) && !isset($outTowns[$s['p'] . '|' . $s['k']])) $missing[$s['p'] . '|' . $s['k']] = true;
printf("towns placed %d of %d (osm %d, town centre lookups %d), spots %d (with town %d, own position %d, unplaced %d), spot towns without a position %d\n",
    $placed, count($towns), count(array_filter($towns, fn ($t) => $t['src'] === 'osm')), count(array_filter($towns, fn ($t) => $t['src'] === 'geocode')), count($spots), count($spotTowns),
    count(array_filter($spots, fn ($s) => isset($s['ll']))), $unplaced, $dropped, count($missing));
if ($missing) echo '  ' . implode("\n  ", array_slice(array_keys($missing), 0, 40)) . "\n";
