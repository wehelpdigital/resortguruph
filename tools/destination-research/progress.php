<?php
/**
 * Progress of the town research: per province, towns in the PSGC list, towns researched
 * (data/*.json), town guides published, and whether the province page exists.
 *
 *   php tools/destination-research/progress.php
 */
require __DIR__ . '/../../vendor/autoload.php';
$app = require __DIR__ . '/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

$batches = json_decode(file_get_contents(__DIR__ . '/batches.json'), true);
$total = [];
$provName = require __DIR__ . '/province_name.php';
foreach ($batches as $b) $total[$provName($b['province'])] = ($total[$provName($b['province'])] ?? 0) + count($b['towns']);
// the PSGC list still has one Maguindanao; the research files use the two provinces it was split into in 2022
$listed = fn (string $p): string => preg_match('~^Maguindanao del (Norte|Sur)$~', $p) ? 'Maguindanao' : $p;
$researched = [];
foreach (glob(__DIR__ . '/data/*.json') as $f) foreach (json_decode(file_get_contents($f), true) ?: [] as $o) if (!empty($o['town'])) $researched[$listed($provName($o['province']))][$o['town']] = true;
$pages = DB::table('rg_seo_pages as p')->join('rg_keywords as k', 'k.id', '=', 'p.keyword_id')->where('k.notes', 'town-research')->where('p.is_published', 1)->pluck('p.h1');
$built = []; $prov = [];
foreach ($pages as $h1) {
    if (preg_match('~^Tourist Spots in (.+), (.+)$~', $h1, $m)) $built[$m[2]] = ($built[$m[2]] ?? 0) + 1;
    elseif (preg_match('~^Tourist Spots in (.+)$~', $h1, $m)) $prov[$m[1]] = true;
}
$sum = [0, 0, 0, 0];
foreach ($total as $p => $n) {
    $r = count($researched[$p] ?? []);
    if (!$r) continue;
    printf("%-22s towns %3d  researched %3d  town guides %3d  province page %s\n", $p, $n, $r, $built[$p] ?? 0, isset($prov[$p]) ? 'yes' : 'no');
}
$all = array_sum($total);
$r = array_sum(array_map('count', $researched));
printf("\nAll: %d towns, %d researched, %d town guides, %d province pages; %d provinces not started\n", $all, $r, array_sum($built), count($prov), count(array_diff_key($total, $researched)));
