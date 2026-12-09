<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The Google AdSense settings in the btc-check admin (Resort Guru > Settings > Ads): every row exists, with
 * labels and help that say what to paste, plus Auto ads (ads_auto). Saved values are never changed; only
 * missing rows are inserted and the label, help text and order of the existing ones refreshed.
 * Read by App\Support\Ads and partials/ad-slot.
 */
return new class extends Migration
{
    private function rows(): array
    {
        return [
            ['ads_mode', 'string', 'placeholder', 'Ads mode',
                'Placeholder = grey boxes marked "Advertisement" where ads will go (no request to Google). Google AdSense = live ads, needs the publisher ID below and at least one ad unit or Auto ads. Off = no ads and no boxes.'],
            ['ads_client', 'string', '', 'AdSense publisher ID',
                'ca-pub- followed by digits (AdSense > Account > Account information), or paste the AdSense code snippet and only the ID is kept. As soon as it is set, the site carries the google-adsense-account tag and /ads.txt has the Google line, which is what AdSense checks when you add the site, even before ads are switched on.'],
            ['ads_auto', 'bool', '0', 'Auto ads',
                'Yes = the AdSense script loads on every public page so the Auto ads you turn on in AdSense (Ads > By site) can place ads by themselves. Works with or without the ad units below. Only in Google AdSense mode.'],
            ['ads_slot_default', 'string', '', 'Ad unit: default display unit',
                'Create a Display ad unit (responsive) in AdSense > Ads > By ad unit and paste its code here (only the data-ad-slot number is kept). Used by every place below that has no unit of its own.'],
            ['ads_slot_leaderboard', 'string', '', 'Ad unit: horizontal banner',
                'A Display unit for the banners between page sections (728 x 90, 320 x 100 on phones). Paste its code or its slot number.'],
            ['ads_slot_rectangle', 'string', '', 'Ad unit: sidebar rectangle',
                'A Display unit for the rectangle near the top of the sidebar (300 x 250). Paste its code or its slot number.'],
            ['ads_slot_halfpage', 'string', '', 'Ad unit: sidebar half-page',
                'A Display unit for the tall sticky unit low in the sidebar on wide screens (300 x 600). Paste its code or its slot number.'],
            ['ads_slot_inarticle', 'string', '', 'Ad unit: in-article',
                'An In-article ad unit for the places inside guide and blog text. Paste its code or its slot number. Without it those places use the default display unit.'],
            ['ads_slot_responsive', 'string', '', 'Ad unit: full-width responsive',
                'A Display unit for the full-width places (end of blog posts). Paste its code or its slot number.'],
        ];
    }

    public function up(): void
    {
        if (!Schema::hasTable('rg_settings')) return;
        $have = DB::table('rg_settings')->whereIn('key', array_column($this->rows(), 0))->pluck('key')->all();
        foreach ($this->rows() as $i => [$key, $type, $value, $label, $help]) {
            $meta = ['type' => $type, 'label' => $label, 'group' => 'ads', 'help_text' => $help, 'sort_order' => $i + 1];
            if (in_array($key, $have, true)) {
                DB::table('rg_settings')->where('key', $key)->update($meta);
            } else {
                DB::table('rg_settings')->insert(['key' => $key, 'value' => $value, 'created_at' => now(), 'updated_at' => now()] + $meta);
            }
        }
        // the ads.txt lines added by the earlier settings migration come last
        DB::table('rg_settings')->where('key', 'ads_txt_extra')->update(['sort_order' => count($this->rows()) + 1]);
        Cache::forget('rg_settings_all');
    }

    public function down(): void
    {
        if (!Schema::hasTable('rg_settings')) return;
        DB::table('rg_settings')->where('key', 'ads_auto')->where('value', '0')->delete();
        Cache::forget('rg_settings_all');
    }
};
