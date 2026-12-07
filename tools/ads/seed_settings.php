<?php
/**
 * Adds the ad settings to rg_settings (group "ads") so they show in the btc-check admin under
 * Resort Guru > Settings. Only missing keys are inserted; existing values are never changed.
 * The site works without these rows (App\Support\Ads falls back to placeholder mode).
 *
 *   php tools/ads/seed_settings.php            dry run
 *   php tools/ads/seed_settings.php --apply    insert the missing rows
 */
require __DIR__ . '/../../vendor/autoload.php';
$app = require __DIR__ . '/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

$apply = in_array('--apply', $argv, true);
$rows = [
    ['ads_mode', 'placeholder', 'Ads mode', 'placeholder = reserved boxes marked "Advertisement" (no request to Google), adsense = real AdSense units, off = no ads at all.'],
    ['ads_client', '', 'AdSense publisher id', 'ca-pub- followed by digits. Needed for adsense mode; without it no ads show.'],
    ['ads_slot_default', '', 'AdSense slot id: default display unit', 'Used by any display format below that has no slot id of its own.'],
    ['ads_slot_leaderboard', '', 'AdSense slot id: leaderboard', 'Horizontal unit between page sections (728 x 90, 320 x 100 on phones).'],
    ['ads_slot_rectangle', '', 'AdSense slot id: sidebar rectangle', 'Rectangle near the top of the sidebar (300 x 250).'],
    ['ads_slot_halfpage', '', 'AdSense slot id: sidebar half-page', 'Sticky vertical unit at the bottom of the sidebar on wide screens (300 x 600).'],
    ['ads_slot_inarticle', '', 'AdSense slot id: in-article', 'An In-article unit for places inside guide and blog text. Without it those places use the default display unit.'],
    ['ads_slot_responsive', '', 'AdSense slot id: responsive', 'Full-width responsive unit (end of blog posts).'],
];

$have = DB::table('rg_settings')->whereIn('key', array_column($rows, 0))->pluck('key')->all();
$sort = 0; $added = 0;
foreach ($rows as [$key, $value, $label, $help]) {
    $sort++;
    if (in_array($key, $have, true)) { echo "keep   $key (already set)\n"; continue; }
    echo ($apply ? 'insert ' : 'would insert ') . "$key = " . ($value === '' ? '(empty)' : $value) . "\n";
    if ($apply) {
        DB::table('rg_settings')->insert(['key' => $key, 'value' => $value, 'type' => 'string', 'label' => $label, 'group' => 'ads', 'help_text' => $help, 'sort_order' => $sort, 'created_at' => now(), 'updated_at' => now()]);
        $added++;
    }
}
if ($apply && $added) Cache::forget('rg_settings_all');
echo $apply ? "Done, $added row(s) added.\n" : "Dry run. Run with --apply to insert.\n";
