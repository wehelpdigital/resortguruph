<?php
/**
 * Coverage of every Philippine province and city/municipality (PSGC list) on the site:
 * guide pages about the town (keyword phrase names it), tourist-spot library entries,
 * festival pages and destination knowledge-base entries. Writes a JSON matrix.
 *
 *   php tools/destination-research/coverage.php <psgc-dir> <out.json>
 *   (psgc-dir holds provinces.json, cities-municipalities.json, regions.json from psgc.gitlab.io/api)
 */
require __DIR__ . '/../../vendor/autoload.php';
$app = require __DIR__ . '/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;

[$_, $dir, $out] = $argv;
$provinces = json_decode(file_get_contents("$dir/provinces.json"), true);
$towns = json_decode(file_get_contents("$dir/cities-municipalities.json"), true);
$regions = array_column(json_decode(file_get_contents("$dir/regions.json"), true), 'regionName', 'code');
$provName = array_column($provinces, 'name', 'code');
$norm = fn ($s) => trim(preg_replace('~\s+~', ' ', preg_replace('~[^a-z0-9 ]+~', ' ', strtolower(strtr((string) $s, ['ñ' => 'n', 'Ñ' => 'n', 'é' => 'e', 'í' => 'i'])))));
$clean = fn ($n) => preg_replace('~^(city of )|( city)$~i', '', preg_replace('~\s*\(.*?\)~', '', (string) $n));

// how many towns share each name (for disambiguation)
$nameCount = [];
foreach ($towns as $t) $nameCount[$norm($clean($t['name']))] = ($nameCount[$norm($clean($t['name']))] ?? 0) + 1;

$pages = DB::table('rg_keywords as k')->join('rg_seo_pages as p', 'p.keyword_id', '=', 'k.id')->where('p.is_published', 1)
    ->get(['k.phrase', 'k.slug', 'k.category', 'k.cluster_tag']);
$spots = DB::table('rg_tourist_spots')->where('status', 'published')->get(['name', 'location', 'region_label']);
$fiestas = DB::table('rg_fiestas')->where('is_published', 1)->get(['slug', 'province', 'city_or_town']);
$kb = require base_path('database/data/destinations.php');

$rows = [];
foreach ($towns as $t) {
    $tn = $norm($clean($t['name']));
    $pn = $norm($provName[$t['provinceCode']] ?? 'metro manila');
    $unique = ($nameCount[$tn] ?? 0) === 1;
    $hit = function (string $text) use ($tn, $pn, $unique, $norm) {
        $h = ' ' . $norm($text) . ' ';
        if (!str_contains($h, ' ' . $tn . ' ')) return false;
        return $unique || str_contains($h, ' ' . $pn . ' ');
    };
    $r = [
        'code' => $t['code'], 'name' => $clean($t['name']), 'city' => (bool) $t['isCity'], 'capital' => (bool) ($t['isCapital'] ?? false),
        'province' => $provName[$t['provinceCode']] ?? 'Metro Manila', 'region' => $regions[$t['regionCode']] ?? '',
        'guides' => [], 'tourist_guides' => [], 'spots' => 0, 'fiestas' => [], 'kb' => [],
    ];
    foreach ($pages as $p) {
        if (!$hit($p->phrase . ' ' . ($unique ? '' : $p->slug))) continue;
        if (preg_match('~tourist|where to go|things to do~', $p->phrase)) $r['tourist_guides'][] = $p->slug; else $r['guides'][] = $p->slug;
    }
    foreach ($spots as $s) if ($hit($s->location . ' ' . $s->region_label)) $r['spots']++;
    foreach ($fiestas as $f) if ($hit($f->city_or_town . ' ' . $f->province)) $r['fiestas'][] = $f->slug;
    foreach ($kb as $key => $d) if ($hit(($d['name'] ?? '') . ' ' . str_replace('-', ' ', $key))) $r['kb'][] = $key;
    $rows[] = $r;
}
file_put_contents($out, json_encode($rows, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
$byProv = [];
foreach ($rows as $r) {
    $b = &$byProv[$r['province']];
    $b['towns'] = ($b['towns'] ?? 0) + 1;
    $b['with_guide'] = ($b['with_guide'] ?? 0) + (($r['guides'] || $r['tourist_guides']) ? 1 : 0);
    $b['with_tourist_guide'] = ($b['with_tourist_guide'] ?? 0) + ($r['tourist_guides'] ? 1 : 0);
    $b['with_spots'] = ($b['with_spots'] ?? 0) + ($r['spots'] ? 1 : 0);
    unset($b);
}
ksort($byProv);
$t = array_sum(array_column($byProv, 'towns'));
echo count($rows) . " towns in " . count($byProv) . " provinces (incl. Metro Manila)\n";
echo "with any guide: " . array_sum(array_column($byProv, 'with_guide')) . ", with a tourist-spot guide: " . array_sum(array_column($byProv, 'with_tourist_guide')) . ", with library spots: " . array_sum(array_column($byProv, 'with_spots')) . "\n";
foreach ($byProv as $p => $b) printf("%-28s towns %3d  guide %3d  tourist %2d  spots %3d\n", $p, $b['towns'], $b['with_guide'], $b['with_tourist_guide'], $b['with_spots']);
