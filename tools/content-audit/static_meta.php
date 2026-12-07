<?php
/**
 * Meta titles of the static pages that are too long or carry an em dash (house rule: none):
 * the blog index ("Tourist Guide Ph Blog — destination guides, food kwento, and route plans", 72
 * characters), the about page (65) and the contact page content row. Each new title says the same
 * thing in 50 to 60 characters. A row is only changed while it still holds the old title.
 *
 *   php tools/content-audit/static_meta.php            dry run
 *   php tools/content-audit/static_meta.php --apply    write (old rows saved to storage/app/content-backups)
 */
require __DIR__ . '/../../vendor/autoload.php';
$app = require __DIR__ . '/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;

$apply = in_array('--apply', $argv, true);
// slug => [old title, new title]
const FIX = [
    'blog-index' => ['Tourist Guide Ph Blog — destination guides, food kwento, and route plans', 'Philippines Travel Blog: Itineraries, Tips and Stories'],
    'about' => ['About Tourist Guide PH: Your One-Stop Guide to Philippine Tourism', 'About Tourist Guide Ph: A Travel Guide to the Philippines'],
    'contact-page' => ['Contact Tourist Guide Ph — corrections, listings, and partnership inquiries', 'Contact Tourist Guide Ph: Corrections and Listings'],
];
$changes = [];
foreach (FIX as $slug => [$old, $new]) {
    $r = DB::table('rg_static_pages')->where('slug', $slug)->first(['id', 'slug', 'meta_title']);
    if (!$r) continue;
    if (trim((string) $r->meta_title) !== $old) { echo "$slug: title changed since, kept ({$r->meta_title})\n"; continue; }
    $changes[] = [$r, $new];
    echo "$slug: " . mb_strlen($old) . " -> " . mb_strlen($new) . "\n  old: $old\n  new: $new\n";
}
if (!$apply) { echo "dry run, nothing written (add --apply)\n"; exit; }
if (!$changes) exit;
@mkdir(storage_path('app/content-backups'), 0775, true);
$file = storage_path('app/content-backups/static-meta-' . date('Ymd-His') . '.json');
file_put_contents($file, json_encode(array_map(fn ($c) => ['id' => $c[0]->id, 'slug' => $c[0]->slug, 'meta_title' => $c[0]->meta_title], $changes), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
foreach ($changes as [$r, $new]) DB::table('rg_static_pages')->where('id', $r->id)->update(['meta_title' => $new, 'updated_at' => now()]);
echo "written; old values in $file\n";
