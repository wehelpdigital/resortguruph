<?php
/**
 * Leads from OpenStreetMap for the town research: named attractions, viewpoints, museums,
 * lighthouses, forts, ruins and heritage sites per town. Source: the HOT OpenStreetMap exports
 * listed on data.bettergov.ph ("Points of Interest of Philippines" and "Cultural Places of
 * Philippines", ODbL). They are leads only: a researcher still confirms each place from a real
 * source before it goes on a page, and the index itself is not published.
 *
 *   php tools/destination-research/osm_leads.php build <points_of_interest.geojson> <cultural_places.geojson>
 *       writes storage/app/osm-leads.json, keyed by the 9-digit PSGC town code used in batches.json
 *   php tools/destination-research/osm_leads.php show <psgc> [<psgc> ...]
 *   php tools/destination-research/osm_leads.php gaps <data.json> [more.json ...]
 *       leads in researched towns that no spot in the JSON seems to cover
 *
 * Download (GeoJSON zips):
 *   https://production-raw-data-api.s3.amazonaws.com/ISO3/PHL/points_of_interest/hotosm_phl_points_of_interest_osm_geojson.zip
 *   https://production-raw-data-api.s3.amazonaws.com/ISO3/PHL/cultural_places/hotosm_phl_cultural_places_osm_geojson.zip
 */
$index = __DIR__ . '/../../storage/app/osm-leads.json';
$cmd = $argv[1] ?? '';

// "PH1705316" (adm3 pcode) -> "175316000" (the old 9-digit PSGC in batches.json)
function psgc9(string $pcode): string
{
    $d = preg_replace('~\D~', '', $pcode);
    return strlen($d) >= 7 ? substr($d, 0, 2) . substr($d, 3, 2) . substr($d, 5, 2) . '000' : '';
}

function leadKind(array $p): ?string
{
    $t = $p['tourism'] ?? null;
    if (in_array($t, ['attraction', 'viewpoint', 'museum', 'gallery', 'theme_park', 'zoo', 'aquarium'], true)) return $t;
    if (($p['man_made'] ?? null) === 'lighthouse') return 'lighthouse';
    $h = $p['historic'] ?? null;
    if (in_array($h, ['monument', 'ruins', 'fort', 'castle', 'archaeological_site', 'church'], true)) return $h;
    if (!empty($p['heritage'])) return 'heritage' . ($h ? " ($h)" : '');
    return null;
}

function nameKey(string $s): string
{
    $s = strtolower(iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $s) ?: $s);
    $s = preg_replace('~\b(the|of|and|de|del|ng|sa|st|san|santa|santo|saint|parish|church|island|beach|falls|lake|mount|mt|park|resort)\b~', ' ', $s);
    return trim(preg_replace('~[^a-z0-9]+~', ' ', $s));
}

if ($cmd === 'build') {
    $out = [];
    $n = 0;
    foreach (array_slice($argv, 2) as $file) {
        $fh = fopen($file, 'r');
        while (($line = fgets($fh)) !== false) {
            if (!str_starts_with($line, '{ "type": "Feature"')) continue;
            $f = json_decode(rtrim(trim($line), ','), true);
            $p = $f['properties'] ?? [];
            $name = trim((string) ($p['name_en'] ?? '') ?: (string) ($p['name'] ?? ''));
            if ($name === '' || !($kind = leadKind($p))) continue;
            $code = psgc9((string) ($p['adm3_pcode'] ?? ''));
            if ($code === '') continue;
            [$lon, $lat] = $f['geometry']['type'] === 'Point' ? $f['geometry']['coordinates'] : [null, null];
            $key = nameKey($name);
            if (isset($out[$code][$key])) continue; // same place in both exports, or mapped twice
            $out[$code][$key] = array_filter(['name' => $name, 'kind' => $kind, 'brgy' => $p['adm4_name'] ?? null,
                'lat' => $lat ? round($lat, 5) : null, 'lon' => $lon ? round($lon, 5) : null, 'osm' => $p['id'] ?? null,
                'web' => $p['website'] ?? null, 'town' => $p['adm3_name'] ?? null, 'prov' => $p['adm2_name'] ?? null]);
            $n++;
        }
        fclose($fh);
    }
    foreach ($out as &$list) $list = array_values($list);
    file_put_contents($index, json_encode($out, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    echo "$n leads in " . count($out) . " towns -> storage/app/osm-leads.json\n";
    exit;
}

$leads = is_file($index) ? json_decode(file_get_contents($index), true) : exit("run build first\n");

if ($cmd === 'show') {
    foreach (array_slice($argv, 2) as $code) {
        $list = $leads[$code] ?? [];
        echo "== $code " . ($list[0]['town'] ?? '') . ', ' . ($list[0]['prov'] ?? '') . ' (' . count($list) . " leads)\n";
        foreach ($list as $l) echo "  - {$l['name']} [{$l['kind']}]" . (!empty($l['brgy']) ? " brgy {$l['brgy']}" : '') . (!empty($l['lat']) ? " ({$l['lat']}, {$l['lon']})" : '') . "\n";
    }
    exit;
}

if ($cmd === 'gaps' || $cmd === 'gapsjson') {
    $json = [];
    foreach (array_slice($argv, 2) as $file) foreach (json_decode(file_get_contents($file), true) as $t) {
        if (empty($t['town']) || empty($t['psgc'])) continue;
        $have = array_map(fn ($s) => nameKey($s['name']), $t['spots'] ?? []);
        $miss = [];
        foreach ($leads[$t['psgc']] ?? [] as $l) {
            $k = nameKey($l['name']);
            $hit = false;
            foreach ($have as $h) if ($k !== '' && $h !== '' && (str_contains($h, $k) || str_contains($k, $h) || similar_text($h, $k) >= 0.8 * max(strlen($h), strlen($k)))) { $hit = true; break; }
            if (!$hit) $miss[] = $l;
        }
        if (!$miss) continue;
        if ($cmd === 'gaps') echo "{$t['town']}, {$t['province']}: " . implode('; ', array_map(fn ($l) => "{$l['name']} [{$l['kind']}]", $miss)) . "\n";
        else $json[] = ['psgc' => $t['psgc'], 'town' => $t['town'], 'province' => $t['province'], 'have' => array_column($t['spots'] ?? [], 'name'),
            'leads' => array_map(fn ($l) => array_intersect_key($l, array_flip(['name', 'kind', 'brgy', 'lat', 'lon'])), $miss)];
    }
    if ($cmd === 'gapsjson') echo json_encode($json, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

echo "usage: build | show | gaps (see the header)\n";
