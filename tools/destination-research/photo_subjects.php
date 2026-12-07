<?php
/**
 * Photo subjects for researched towns: every spot (kind "place", keyed to its town), festival
 * (kind "festival") and dish (kind "food") that has no checked photo yet. Output matches the
 * image-audit subjects format (subject_sheets.php / apply_subjects.php).
 *
 *   php tools/destination-research/photo_subjects.php <out-subjects.json> <first-id> <data.json> [more.json ...]
 */
require __DIR__ . '/../../vendor/autoload.php';
$app = require __DIR__ . '/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Support\GuideHtml;

[$_, $out, $first] = $argv;
$id = (int) $first;
$subjects = [];
$seen = [];
foreach (array_slice($argv, 3) as $file) {
    foreach (json_decode(file_get_contents($file), true) as $t) {
        if (empty($t['town'])) continue; // the province overview object
        $town = $t['town']; $prov = $t['province']; $GLOBALS['curProv'] = $prov;
        $page = '/tourist-spots-in-' . \Illuminate\Support\Str::slug((strcasecmp($town, $prov) === 0 ? "$town Town" : $town) . ' ' . $prov);
        $add = function (string $kind, string $name, string $place, string $desc, string $query, string $alt, string $cat = '') use (&$subjects, &$id, &$seen, $page) {
            $key = $kind . '|' . GuideHtml::nameKey($name) . '|' . GuideHtml::nameKey($place);
            if (isset($seen[$key])) return;
            $seen[$key] = true;
            if (GuideHtml::subjectPhoto($kind, $name, $place) !== '') return; // already has a checked photo
            $subjects[] = ['id' => $id++, 'kind' => $kind, 'name' => $name, 'place' => $place, 'province' => $GLOBALS['curProv'], 'cluster' => '', 'uses' => 1, 'pages' => [$page],
                'current' => '', 'desc' => $desc, 'query' => $query, 'alt_query' => $alt, 'local' => []]
                + ($cat !== '' ? ['commons_category' => $cat] : []); // a category commons_leads.php found for the spot
        };
        foreach ($t['spots'] ?? [] as $s) $add('place', $s['name'], $town, $s['desc'] ?? '', $s['photo_query'] ?? ($s['name'] . ' ' . $town), $s['name'] . ' ' . $prov, (string) ($s['commons_category'] ?? ''));
        foreach ($t['festivals'] ?? [] as $f) $add('festival', $f['name'], $town, $f['desc'] ?? '', $f['name'] . ' ' . $town, $f['name'] . ' ' . $prov);
        foreach ($t['foods'] ?? [] as $f) $add('food', $f['name'], '', $f['desc'] ?? '', $f['name'], $f['name'] . ' ' . $prov);
    }
}
file_put_contents($out, json_encode($subjects, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
$k = array_count_values(array_column($subjects, 'kind'));
echo count($subjects) . " subjects (" . json_encode($k) . "), ids $first.." . ($id - 1) . "\n";
