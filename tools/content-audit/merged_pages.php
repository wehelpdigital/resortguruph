<?php
/**
 * Unpublishes the pages and blog posts listed in database/data/redirects.php (content merged into
 * another page), so lists, related bands, footer clouds and the sitemap stop linking them; the
 * ContentRedirects middleware 301s their URLs to the page that replaced them. Checks that every
 * target exists and is published first. Run tools/content-audit/redirect_links.php afterwards to
 * point stored links at the targets.
 *
 *   php tools/content-audit/merged_pages.php                dry run
 *   php tools/content-audit/merged_pages.php --apply        unpublish (old values saved to storage/app/content-backups)
 *   php tools/content-audit/merged_pages.php --undo=FILE    publish them again
 */
require __DIR__ . '/../../vendor/autoload.php';
$app = require __DIR__ . '/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

$apply = in_array('--apply', $argv, true);
$undo = null;
foreach ($argv as $a) if (str_starts_with($a, '--undo=')) $undo = substr($a, 7);

if ($undo) {
    foreach (json_decode((string) file_get_contents($undo), true) ?: [] as $r) {
        DB::table($r['table'])->where('id', $r['id'])->update([$r['column'] => $r['was']]);
        echo "{$r['table']} #{$r['id']} {$r['column']} = {$r['was']}\n";
    }
    Cache::flush();
    exit;
}

/** the row behind a site path: a keyword page (slug) or a blog post (blog/slug) */
$find = function (string $path): ?array {
    $path = trim($path, '/');
    if (str_starts_with($path, 'blog/')) {
        $r = DB::table('rg_blog_posts')->where('slug', substr($path, 5))->first(['id', 'status']);
        return $r ? ['table' => 'rg_blog_posts', 'id' => $r->id, 'column' => 'status', 'live' => $r->status === 'published', 'value' => $r->status, 'off' => 'draft'] : null;
    }
    $r = DB::table('rg_seo_pages')->where('slug', $path)->first(['id', 'is_published']);
    return $r ? ['table' => 'rg_seo_pages', 'id' => $r->id, 'column' => 'is_published', 'live' => (bool) $r->is_published, 'value' => (int) $r->is_published, 'off' => 0] : null;
};

$backup = [];
$todo = [];
foreach (\App\Support\Redirects::map() as $from => $to) {
    $old = $find($from);
    $new = $find($to);
    if (!$new || !$new['live']) { echo "SKIP /$from: target $to is missing or unpublished\n"; continue; }
    if (!$old) { echo "ok   /$from (no row) -> $to\n"; continue; }
    if (!$old['live']) { echo "ok   /$from (already unpublished) -> $to\n"; continue; }
    echo ($apply ? 'off  ' : 'would unpublish ') . "/$from ({$old['table']} #{$old['id']}) -> $to\n";
    $backup[] = ['table' => $old['table'], 'id' => $old['id'], 'column' => $old['column'], 'was' => $old['value']];
    $todo[] = $old;
}
if (!$apply || !$todo) { echo count($todo) . ' to unpublish' . ($apply ? '' : ' (dry run, add --apply)') . "\n"; exit; }

$dir = storage_path('app/content-backups');
if (!is_dir($dir)) mkdir($dir, 0775, true);
$file = $dir . '/merged-pages-' . date('Ymd-His') . '.json';
file_put_contents($file, json_encode($backup, JSON_PRETTY_PRINT));
foreach ($todo as $o) DB::table($o['table'])->where('id', $o['id'])->update([$o['column'] => $o['off']]);
Cache::flush();
echo count($todo) . " unpublished (backup: $file)\n";
