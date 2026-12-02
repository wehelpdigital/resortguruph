<?php
/**
 * Photo subjects (kind "dish") for every researched dish that has no checked photo yet, so the trip
 * planner can show a picture of each one. A "dish" photo only has to show that dish clearly; it is
 * used by the planner, not by the town guides (those keep the stricter "food" photos).
 *
 *   php tools/destination-research/dish_subjects.php <out-dir> <first-id> [per-batch=65]
 *   writes <out-dir>/dish-1/subjects.json, dish-2/... and prints the batch names
 */
require __DIR__ . '/../../vendor/autoload.php';
$app = require __DIR__ . '/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Support\GuideHtml;

[$_, $outDir, $first] = $argv;
$per = (int) ($argv[3] ?? 65);
$geo = app(App\Services\TravelGeo::class);
$data = $geo->data();

// place names inside a dish name ("Kalibo sweet longganisa", "Lake Bato tilapia") are dropped for the
// second search, which looks for the dish itself
$places = [];
foreach ($data['towns'] as $k => $t) { $places[] = GuideHtml::nameKey($t['n']); $places[] = explode('|', $k, 2)[1]; }
foreach (array_keys($data['provinces']) as $p) $places[] = GuideHtml::nameKey($p);
$places = array_values(array_unique(array_filter($places, fn ($p) => mb_strlen($p) >= 4)));
usort($places, fn ($a, $b) => mb_strlen($b) <=> mb_strlen($a));
$core = function (string $name) use ($places): string {
    $k = ' ' . GuideHtml::nameKey(preg_replace('~\(.*?\)~', '', $name)) . ' ';
    $k = preg_replace('~ (from|at|in|of) .*$~', ' ', $k);
    foreach ($places as $p) $k = str_replace(' ' . $p . ' ', ' ', $k);
    $k = preg_replace('~ (de|ni|ng|sa) ~', ' ', $k);
    $k = preg_replace('~ (grilled|fresh|fried|dried|local|native|homemade|smoked|baked|steamed|stuffed|famous|town|lake|river|sea|island|style) ~', ' ', $k);
    $k = trim(preg_replace('~\s+~', ' ', $k));
    return $k !== '' ? $k : GuideHtml::nameKey($name);
};

$subjects = []; $seen = [];
foreach ($data['foods'] as $prov => $list) {
    foreach ($list as $f) {
        $nk = GuideHtml::nameKey($f['n']);
        if ($nk === '' || isset($seen[$nk])) continue;
        $p = GuideHtml::subjectPhoto('food', $f['n'], $f['town']);
        if ($p !== '' && GuideHtml::usable($p)) continue;
        $d = GuideHtml::subjectPhoto('dish', $f['n']);
        if ($d !== '' && GuideHtml::usable($d)) continue;
        $seen[$nk] = true;
        $c = $core($f['n']);
        $subjects[] = ['kind' => 'dish', 'name' => $f['n'], 'place' => '', 'province' => $prov, 'cluster' => '', 'uses' => 1, 'pages' => [],
            'current' => '', 'desc' => trim($f['d'] . ($f['w'] ? ' Where: ' . $f['w'] . '.' : '')) . ' (' . $f['town'] . ', ' . $prov . ')',
            'query' => $f['n'], 'alt_query' => $c . ' Filipino food', 'local' => []];
    }
}

$id = (int) $first; $batches = [];
foreach (array_chunk($subjects, $per) as $i => $chunk) {
    $name = 'dish-' . ($i + 1);
    @mkdir("$outDir/$name/c", 0777, true);
    foreach ($chunk as &$s) $s = ['id' => $id++] + $s;
    unset($s);
    file_put_contents("$outDir/$name/subjects.json", json_encode($chunk, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    $batches[] = $name . ' (' . count($chunk) . ')';
}
echo count($subjects) . ' dishes without a photo, ids ' . $first . '..' . ($id - 1) . ': ' . implode(', ', $batches) . "\n";
