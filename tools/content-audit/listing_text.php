<?php
// Usage (project root): php tools/content-audit/listing_text.php [--apply]
// The site has no business listings while accounts are closed (demo businesses are hidden), but the
// seeded guide text still points readers at "the listings above" and tells owners to "claim a spot".
// Rewrites those template sentences in rg_content_blocks (seo pages). Dry run by default; --apply saves
// the old rows to storage/app/content-backups/ first.
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;

$apply = in_array('--apply', $argv, true);
// patterns run on the JSON-encoded payload; none of these sentences contain quotes
$rules = [
    // "Scroll back up if you want to compare the listings, and message the team if you run a property in X that should be on this page."
    '~Scroll back up if you want to compare the listings, and message the team if you run a property in ([^".]+?) that should be on this page\.~'
        => 'If you run a property in $1, send us a note through the List your business form.',
    // "Rates shift and properties come online quickly in X, so the listings above will look different in a few months."
    '~ ?Rates shift and properties come online quickly in [^".]+?, so the listings above will look different in a few months\.~' => '',
    // "If you operate a property here, claim a spot before someone else does."
    '~If you operate a property here, claim a spot before someone else does\.~'
        => 'If you operate a property here, you can ask to be listed through the List your business form.',
    // "... a single trip narrative rather than the curated property lists you see above."
    '~ rather than the curated property lists you see above\.~' => '.',
];
$rows = DB::table('rg_content_blocks')->where('owner_type', 'seo_page')
    ->where(fn ($q) => $q->where('payload_json', 'like', '%compare the listings%')->orWhere('payload_json', 'like', '%listings above will%')
        ->orWhere('payload_json', 'like', '%claim a spot before someone%')->orWhere('payload_json', 'like', '%curated property lists you see above%'))
    ->get(['id', 'payload_json']);
$changed = [];
$hits = array_fill_keys(array_keys($rules), 0);
foreach ($rows as $r) {
    $new = $r->payload_json;
    foreach ($rules as $re => $to) {
        $new = preg_replace($re, $to, $new, -1, $n);
        $hits[$re] += $n;
    }
    if ($new === $r->payload_json) continue;
    if (json_decode($new, true) === null) { fwrite(STDERR, "#{$r->id}: would break the JSON, skipped\n"); continue; }
    $changed[$r->id] = [$r->payload_json, $new];
}
foreach ($hits as $re => $n) echo str_pad((string) $n, 5) . substr($re, 1, 70) . "\n";
echo count($changed), ' blocks ' . ($apply ? 'changed' : 'to change (dry run, --apply writes)') . "\n";
if ($apply && $changed) {
    @mkdir(storage_path('app/content-backups'), 0775, true);
    $file = storage_path('app/content-backups/listing-text-' . date('Ymd-His') . '.json');
    file_put_contents($file, json_encode(array_map(fn ($p) => $p[0], $changed), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    foreach ($changed as $id => [$old, $new]) DB::table('rg_content_blocks')->where('id', $id)->update(['payload_json' => $new, 'updated_at' => now()]);
    echo "backup: $file\n";
}
