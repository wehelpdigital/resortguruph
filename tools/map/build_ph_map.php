<?php
// Usage (project root): php tools/map/build_ph_map.php [--width=1000] [--tol=0.32]
//
// Builds database/data/ph_map.json for the interactive Philippines map (/philippines-map):
// one SVG path per province, projected (Web Mercator) and simplified, with its region and a
// label point. Source: faeldon/philippines-json-maps (MIT), medium resolution provinces per
// region, from OCHA COD-AB boundaries by NAMRIA and PSA (CC BY-IGO). The files are cached in
// storage/app/map-src; delete them to fetch a newer quarter.

$root = dirname(__DIR__, 2);
$opt = ['width' => 1000, 'tol' => 0.32];
foreach (array_slice($argv, 1) as $a) if (preg_match('~^--(\w+)=(.+)$~', $a, $m)) $opt[$m[1]] = (float) $m[2];

$regions = [
    100000000 => ['Ilocos Region', 'I'], 200000000 => ['Cagayan Valley', 'II'], 300000000 => ['Central Luzon', 'III'],
    400000000 => ['CALABARZON', 'IV-A'], 1700000000 => ['MIMAROPA', 'IV-B'], 500000000 => ['Bicol Region', 'V'],
    600000000 => ['Western Visayas', 'VI'], 700000000 => ['Central Visayas', 'VII'], 800000000 => ['Eastern Visayas', 'VIII'],
    1800000000 => ['Negros Island Region', 'NIR'], 900000000 => ['Zamboanga Peninsula', 'IX'], 1000000000 => ['Northern Mindanao', 'X'],
    1100000000 => ['Davao Region', 'XI'], 1200000000 => ['SOCCSKSARGEN', 'XII'], 1600000000 => ['Caraga', 'XIII'],
    1300000000 => ['Metro Manila', 'NCR'], 1400000000 => ['Cordillera Administrative Region', 'CAR'], 1900000000 => ['BARMM', 'BARMM'],
];
// map names to the province keys the site uses (database/data/trip_geo.json)
$rename = [
    'Maguindanao del Norte' => 'Maguindanao', 'Maguindanao del Sur' => 'Maguindanao',
    'City of Isabela (Not a Province)' => 'Basilan', 'Special Geographic Area' => 'Cotabato',
];

$src = "$root/storage/app/map-src";
@mkdir($src, 0775, true);
$ctx = stream_context_create(['http' => ['header' => "User-Agent: image-audit-script/1.0 (generic client)\r\n", 'timeout' => 60]]);

// Web Mercator, scaled to the width
$lon0 = 116.9; $lon1 = 126.65; $lat0 = 4.55; $lat1 = 21.15;
$my = fn ($lat) => log(tan(M_PI / 4 + deg2rad($lat) / 2));
$k = $opt['width'] / deg2rad($lon1 - $lon0);
$yTop = $my($lat1);
$H = round(($yTop - $my($lat0)) * $k, 1);
$proj = fn ($lon, $lat) => [deg2rad($lon - $lon0) * $k, ($yTop - $my($lat)) * $k];

function dp(array $pts, float $tol): array
{
    $n = count($pts);
    if ($n < 3) return $pts;
    // a closed ring (first point = last point): split it at the point farthest from the start
    if ($pts[0] == $pts[$n - 1]) {
        $far = 1; $best = -1;
        for ($i = 1; $i < $n - 1; $i++) {
            $d = ($pts[$i][0] - $pts[0][0]) ** 2 + ($pts[$i][1] - $pts[0][1]) ** 2;
            if ($d > $best) { $best = $d; $far = $i; }
        }
        $a = dp(array_slice($pts, 0, $far + 1), $tol);
        $b = dp(array_slice($pts, $far), $tol);
        return array_merge($a, array_slice($b, 1));
    }
    $keep = array_fill(0, $n, false); $keep[0] = $keep[$n - 1] = true;
    $stack = [[0, $n - 1]];
    while ($stack) {
        [$a, $b] = array_pop($stack);
        [$ax, $ay] = $pts[$a]; [$bx, $by] = $pts[$b];
        $dx = $bx - $ax; $dy = $by - $ay; $len = sqrt($dx * $dx + $dy * $dy) ?: 1e-9;
        $max = 0; $idx = -1;
        for ($i = $a + 1; $i < $b; $i++) {
            $d = abs($dy * $pts[$i][0] - $dx * $pts[$i][1] + $bx * $ay - $by * $ax) / $len;
            if ($d > $max) { $max = $d; $idx = $i; }
        }
        if ($max > $tol && $idx > 0) { $keep[$idx] = true; $stack[] = [$a, $idx]; $stack[] = [$idx, $b]; }
    }
    $out = [];
    foreach ($pts as $i => $p) if ($keep[$i]) $out[] = $p;
    return $out;
}
function area(array $pts): float
{
    $s = 0; $n = count($pts);
    for ($i = 0; $i < $n; $i++) { [$x1, $y1] = $pts[$i]; [$x2, $y2] = $pts[($i + 1) % $n]; $s += $x1 * $y2 - $x2 * $y1; }
    return $s / 2;
}
function centroid(array $pts): array
{
    $a = area($pts); if (abs($a) < 1e-6) return $pts[0];
    $cx = 0; $cy = 0; $n = count($pts);
    for ($i = 0; $i < $n; $i++) { [$x1, $y1] = $pts[$i]; [$x2, $y2] = $pts[($i + 1) % $n]; $f = $x1 * $y2 - $x2 * $y1; $cx += ($x1 + $x2) * $f; $cy += ($y1 + $y2) * $f; }
    return [$cx / (6 * $a), $cy / (6 * $a)];
}
$fmt = fn ($v) => rtrim(rtrim(number_format($v, 1, '.', ''), '0'), '.') ?: '0';

$provinces = [];
$outline = [];
foreach ($regions as $code => [$rname, $rcode]) {
    $file = "$src/provdists-region-$code.0.01.json";
    if (!is_file($file) || filesize($file) < 1000) {
        $raw = @file_get_contents("https://raw.githubusercontent.com/faeldon/philippines-json-maps/master/latest/geojson/regions/medres/provdists-region-$code.0.01.json", false, $ctx);
        if (!$raw) { fwrite(STDERR, "could not fetch region $code\n"); exit(1); }
        file_put_contents($file, $raw);
        sleep(1);
    }
    $geo = json_decode(file_get_contents($file), true);
    foreach ($geo['features'] as $f) {
        $p = $f['properties'];
        $name = (string) $p['adm2_en'];
        $key = $rename[$name] ?? (str_starts_with($name, 'NCR') ? 'Metro Manila' : $name);
        $polys = $f['geometry']['type'] === 'Polygon' ? [$f['geometry']['coordinates']] : $f['geometry']['coordinates'];
        $rings = [];
        foreach ($polys as $poly) foreach ($poly as $ri => $ring) {
            $pts = array_map(fn ($c) => $proj($c[0], $c[1]), $ring);
            $simple = dp($pts, $opt['tol']);
            // a light silhouette for menus and cards (public/images/ph-map-outline.svg)
            if ($ri === 0) {
                $mini = dp($pts, 5);
                if (count($mini) >= 4 && abs(area($mini)) > 60) $outline[] = $mini;
            }
            if (count($simple) < 4) continue;
            $a = abs(area($simple));
            $rings[] = ['pts' => $simple, 'area' => $a, 'hole' => $ri > 0];
        }
        if (!$rings) continue;
        usort($rings, fn ($x, $y) => $y['area'] <=> $x['area']);
        $biggest = $rings[0]['area'];
        $d = ''; $minx = $miny = INF; $maxx = $maxy = -INF;
        foreach ($rings as $i => $r) {
            // drop specks (tiny islets) but keep anything a finger could find when zoomed
            if ($i > 0 && $r['area'] < 0.6 && $r['area'] < $biggest * 0.5) continue;
            $prev = null; $seg = '';
            foreach ($r['pts'] as $j => [$x, $y]) {
                $x = round($x, 1); $y = round($y, 1);
                $minx = min($minx, $x); $miny = min($miny, $y); $maxx = max($maxx, $x); $maxy = max($maxy, $y);
                if ($j === 0) { $seg .= 'M' . $fmt($x) . ' ' . $fmt($y); $prev = [$x, $y]; continue; }
                $dx = round($x - $prev[0], 1); $dy = round($y - $prev[1], 1);
                if ($dx == 0 && $dy == 0) continue;
                $seg .= 'l' . $fmt($dx) . ($dy < 0 ? '' : ' ') . $fmt($dy);
                $prev = [$x, $y];
            }
            $d .= $seg . 'z';
        }
        $c = centroid($rings[0]['pts']);
        $provinces[] = [
            'key' => $key, 'name' => $key === 'Metro Manila' ? 'Metro Manila' : $name, 'part' => $key !== $name ? $name : null,
            'psgc' => (int) $p['adm2_psgc'], 'region' => $rname, 'rcode' => $rcode,
            'c' => [round($c[0], 1), round($c[1], 1)], 'b' => [$minx, $miny, $maxx, $maxy], 'd' => $d,
        ];
    }
}
usort($provinces, fn ($a, $b) => strcmp($a['key'], $b['key']));
$out = [
    'w' => $opt['width'], 'h' => $H,
    'proj' => ['lon0' => $lon0, 'lat1' => $lat1, 'k' => round($k, 6)],
    'credit' => 'Boundaries: NAMRIA and PSA through OCHA COD-AB (CC BY-IGO), via faeldon/philippines-json-maps (MIT)',
    'source' => json_decode(@file_get_contents("$src/manifest.json") ?: '{}', true),
    'provinces' => $provinces,
];
file_put_contents("$root/database/data/ph_map.json", json_encode($out, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
$od = '';
foreach ($outline as $ring) {
    $od .= 'M' . implode('L', array_map(fn ($p) => round($p[0]) . ' ' . round($p[1]), $ring)) . 'z';
}
file_put_contents("$root/public/images/ph-map-outline.svg", '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' . $opt['width'] . ' ' . round($H) . '"><path fill="#ffffff" stroke="#ffffff" stroke-width="4" stroke-linejoin="round" d="' . $od . '"/></svg>' . "
");
printf("outline: %d rings, %.1f KB
", count($outline), strlen($od) / 1024);
$size = array_sum(array_map(fn ($p) => strlen($p['d']), $provinces));
printf("%d shapes, %d province keys, path data %.0f KB, viewBox 0 0 %d %s\n", count($provinces), count(array_unique(array_column($provinces, 'key'))), $size / 1024, $opt['width'], $H);
