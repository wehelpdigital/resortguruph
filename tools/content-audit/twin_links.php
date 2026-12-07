<?php
/**
 * Footer hashtags (rg_tags) that link to a near-twin page, one whose canonical_url points at another
 * page (set by duplicate_canonicals.php), send every page's link to the copy instead of the page we
 * want found. A tag is pointed at the canonical page, or switched off (is_active = 0, nothing is
 * deleted) when another active tag already links there.
 *
 *   php tools/content-audit/twin_links.php            dry run
 *   php tools/content-audit/twin_links.php --apply    write (old rows saved to storage/app/content-backups)
 */
require __DIR__ . '/../../vendor/autoload.php';
$app = require __DIR__ . '/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

$apply = in_array('--apply', $argv, true);

$rows = DB::table('rg_tags as t')->join('rg_seo_pages as p', 'p.slug', '=', 't.slug')
    ->where('t.is_active', 1)->whereNotNull('p.canonical_url')->where('p.canonical_url', '<>', '')
    ->whereRaw("p.canonical_url <> concat('/', p.slug)")
    ->get(['t.id', 't.tag', 't.slug', 't.keyword_id', 't.is_active', 'p.canonical_url']);

$backup = []; $plan = [];
foreach ($rows as $r) {
    $target = ltrim((string) $r->canonical_url, '/');
    $page = DB::table('rg_seo_pages')->where('slug', $target)->where('is_published', 1)->first(['keyword_id']);
    if (!$page) { echo "  skip #{$r->tag}: canonical page /$target is not published\n"; continue; }
    $taken = DB::table('rg_tags')->where('is_active', 1)->where('slug', $target)->where('id', '<>', $r->id)->value('tag');
    $new = $taken ? ['is_active' => 0] : ['slug' => $target, 'keyword_id' => $page->keyword_id];
    $plan[] = [$r, $new];
    $backup[] = (array) $r;
    echo "#{$r->tag} /{$r->slug} -> " . ($taken ? "off (#$taken already links /$target)" : "/$target") . "\n";
}
echo count($plan) . " tags to change\n";
if (!$apply) { echo "dry run, nothing written (add --apply)\n"; exit; }
if (!$plan) exit;
@mkdir(storage_path('app/content-backups'), 0775, true);
$file = storage_path('app/content-backups/twin-links-' . date('Ymd-His') . '.json');
file_put_contents($file, json_encode($backup, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
foreach ($plan as [$r, $new]) DB::table('rg_tags')->where('id', $r->id)->update($new + ['updated_at' => now()]);
Cache::forget('footer_hashtags_v2_resort');
echo "written; old rows in $file\n";
