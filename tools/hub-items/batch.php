<?php
/**
 * Hand out hub items whose "where" lists need a look (brief: WHERE.md).
 *
 *   php tools/hub-items/batch.php OUT.json HUB [FROM] [COUNT]
 *
 * An item is listed when one of its entries is too broad for its hub: activities and buys
 * entries that are only a town, province or region; cultures and foods entries that are only
 * a province or a region. Each entry carries "check": true when it was flagged.
 * FROM and COUNT slice the list of flagged items (0-based), so a hub can be split.
 */
require __DIR__ . '/../../vendor/autoload.php';
$app = require __DIR__ . '/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

[$self, $out, $hub] = $argv + [null, null, null];
$from = (int) ($argv[3] ?? 0);
$count = (int) ($argv[4] ?? 1000);
if (!$out || !in_array($hub, ['activities', 'buys', 'cultures', 'foods'], true)) {
    fwrite(STDERR, "usage: php tools/hub-items/batch.php OUT.json activities|buys|cultures|foods [FROM] [COUNT]\n");
    exit(1);
}

$loc = app(\App\Services\PlaceLocator::class);
$file = base_path("database/data/hub_items/$hub.json");
$data = json_decode((string) file_get_contents($file), true);
$strictTown = in_array($hub, ['activities', 'buys'], true);

$items = [];
foreach ($data as $slug => $it) {
    if (!is_array($it) || empty($it['where'])) continue;
    $where = [];
    $flag = false;
    foreach ($it['where'] as $w) {
        $hits = $loc->locateAll((string) ($w['place'] ?? ''));
        $levels = array_unique(array_column($hits, 'level'));
        $specific = in_array('site', $levels, true) || in_array('near', $levels, true) || ($levels && !$strictTown && $levels === ['town']);
        $where[] = $w + ['check' => !$specific];
        if (!$specific) $flag = true;
    }
    if (!$flag) continue;
    $items[] = ['hub' => $hub, 'slug' => $slug, 'page' => \App\Services\HubItems::url($hub, $slug)] + array_intersect_key($it, array_flip(['title', 'intro', 'sections', 'tips', 'faq', 'sources'])) + ['where' => $where];
}

$slice = array_slice($items, $from, $count);
file_put_contents($out, json_encode($slice, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n");
echo count($slice) . " of " . count($items) . " flagged $hub items in $out (" . array_sum(array_map(fn ($i) => count(array_filter($i['where'], fn ($w) => $w['check'])), $slice)) . " entries to check)\n";
