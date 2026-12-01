<?php
/**
 * Links the town guides of one province to each other: the "More places nearby" band of every
 * town page lists up to six other town pages of the same province (with their lead photo).
 * Provinces with fewer than three town pages keep the automatic same-region list.
 * Run after build_pages.php.
 *
 *   php tools/destination-research/link_pages.php [--apply]
 */
require __DIR__ . '/../../vendor/autoload.php';
$app = require __DIR__ . '/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

$apply = in_array('--apply', $argv, true);
$pages = DB::table('rg_seo_pages as p')->join('rg_keywords as k', 'k.id', '=', 'p.keyword_id')
    ->where('k.notes', 'town-research')->where('p.is_published', 1)->get(['p.id', 'p.slug', 'p.h1', 'p.subtitle']);
$byProv = [];
foreach ($pages as $p) {
    if (!preg_match('~^Tourist Spots in (.+), (.+)$~', $p->h1, $m)) continue;
    $hero = json_decode((string) DB::table('rg_content_blocks')->where('owner_type', 'seo_page')->where('owner_id', $p->id)->where('block_type', 'hero_slider')->value('payload_json'), true);
    $img = $hero['images'][0]['src'] ?? '';
    $byProv[$m[2]][] = ['id' => $p->id, 'town' => $m[1], 'slug' => $p->slug, 'img' => $img, 'lede' => (string) $p->subtitle];
}
$n = 0;
foreach ($byProv as $prov => $towns) {
    if (count($towns) < 4) continue; // three or more other towns to show
    foreach ($towns as $t) {
        $others = array_values(array_filter($towns, fn ($o) => $o['id'] !== $t['id'] && $o['img'] !== ''));
        // a stable spread: start after this town in the list so neighbours differ from page to page
        usort($others, fn ($a, $b) => strcmp($a['town'], $b['town']));
        $pos = 0;
        foreach ($others as $i => $o) if (strcmp($o['town'], $t['town']) > 0) { $pos = $i; break; }
        $pick = array_slice(array_merge(array_slice($others, $pos), array_slice($others, 0, $pos)), 0, 6);
        $items = array_map(fn ($o) => [
            'title' => 'Tourist spots in ' . $o['town'], 'url' => '/' . $o['slug'], 'image' => $o['img'], 'eyebrow' => $prov,
            'blurb' => mb_strimwidth(trim($o['lede']), 0, 120, '…', 'UTF-8'),
        ], $pick);
        $payload = ['heading' => 'More towns in ' . $prov, 'intro' => '', 'auto_from_cluster' => '', 'exclude_slug' => $t['slug'], 'max' => 6, 'items' => $items];
        $n++;
        if ($apply) DB::table('rg_content_blocks')->where('owner_type', 'seo_page')->where('owner_id', $t['id'])->where('block_type', 'nearby_destinations')
            ->update(['payload_json' => json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), 'updated_at' => now()]);
    }
}
if ($apply) Cache::flush();
echo "$n town pages linked to their province's other towns\n";
