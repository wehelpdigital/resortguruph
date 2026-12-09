<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Settings for search-engine verification, analytics and ads.txt, edited in the btc-check admin
 * (Resort Guru > Settings, tabs "Search verification", "Analytics" and "Ads") and printed by
 * App\Support\SiteTags. Only missing keys are inserted, so a rerun never changes a saved value.
 */
return new class extends Migration
{
    private function rows(): array
    {
        $rows = [];
        $add = function (string $group, string $key, string $type, string $value, string $label, string $help) use (&$rows) {
            $rows[] = compact('group', 'key', 'type', 'value', 'label', 'help') + ['sort' => count(array_filter($rows, fn ($r) => $r['group'] === $group)) + 1];
        };

        $add('verification', 'verify_google', 'string', '', 'Google Search Console',
            'HTML tag method: paste the code from content="..." (or the whole <meta> tag, only the code is kept). Several codes can be separated by commas. A Domain property is verified with a DNS TXT record at the domain registrar instead.');
        $add('verification', 'verify_bing', 'string', '', 'Bing Webmaster Tools',
            'The msvalidate.01 code (or the whole <meta> tag). Bing can also import the site from Google Search Console.');
        $add('verification', 'verify_yandex', 'string', '', 'Yandex Webmaster',
            'The yandex-verification code (or the whole <meta> tag).');
        $add('verification', 'verify_pinterest', 'string', '', 'Pinterest (claim website)',
            'The p:domain_verify code (or the whole <meta> tag).');
        $add('verification', 'verify_facebook', 'string', '', 'Meta / Facebook domain verification',
            'The facebook-domain-verification code from Meta Business Suite (or the whole <meta> tag).');
        $add('verification', 'verify_meta_tags', 'text', '', 'Other verification meta tags',
            'Any other <meta name="..." content="..."> verification tags, one per line. Only meta tags are printed; scripts and other markup are ignored.');
        $add('verification', 'verify_files', 'text', '', 'Verification files',
            'For the HTML file method: one file per line as "file name | file content", served at /file-name. A Google file name alone (google1234abcd.html) gets Google\'s standard content. Also works for an IndexNow key file (abc123.txt | abc123). Names: letters, digits, - _ . ending in .html, .txt or .xml.');

        $add('analytics', 'analytics_enabled', 'bool', '1', 'Load analytics and tracking',
            'No = none of the tracking below loads (verification tags stay). Tracking only loads on the live site, never on member, admin, preview or live-editor pages.');
        $add('analytics', 'analytics_ga4_id', 'string', '', 'Google Analytics 4 measurement ID',
            'G-XXXXXXXXXX, from GA4 Admin > Data streams. Several IDs (a Google Ads AW- tag too) can be separated by commas. Leave empty when GA4 is loaded through Tag Manager below, or visits are counted twice.');
        $add('analytics', 'analytics_gtm_id', 'string', '', 'Google Tag Manager container ID',
            'GTM-XXXXXXX. Adds the container script in the head and its noscript frame at the top of the body.');
        $add('analytics', 'analytics_clarity_id', 'string', '', 'Microsoft Clarity project ID',
            'The project ID from Clarity > Settings > Setup (letters and digits).');
        $add('analytics', 'analytics_meta_pixel_id', 'string', '', 'Meta (Facebook) Pixel ID',
            'The numeric Pixel / dataset ID from Meta Events Manager. Tracks page views.');
        $add('analytics', 'analytics_head_html', 'text', '', 'Extra code in <head>',
            'Snippets from other tools (Plausible, Hotjar, TikTok Pixel...). Printed as is at the end of <head> on public pages, with the same rules as the tracking above. Only paste code from a provider you trust.');
        $add('analytics', 'analytics_body_html', 'text', '', 'Extra code before </body>',
            'Printed as is at the end of every public page, with the same rules as the tracking above.');

        $add('ads', 'ads_txt_extra', 'text', '', 'Extra ads.txt lines',
            'Lines added to /ads.txt after the AdSense line (built from the publisher id above), one per line, for other ad networks. /ads.txt answers 404 while both are empty.');

        return $rows;
    }

    public function up(): void
    {
        if (!Schema::hasTable('rg_settings')) return;
        $rows = $this->rows();
        $have = DB::table('rg_settings')->whereIn('key', array_column($rows, 'key'))->pluck('key')->all();
        // ads_txt_extra goes after the existing ads rows
        $adsBase = (int) DB::table('rg_settings')->where('group', 'ads')->max('sort_order');
        foreach ($rows as $r) {
            if (in_array($r['key'], $have, true)) continue;
            DB::table('rg_settings')->insert([
                'key' => $r['key'], 'value' => $r['value'], 'type' => $r['type'], 'label' => $r['label'],
                'group' => $r['group'], 'help_text' => $r['help'],
                'sort_order' => $r['group'] === 'ads' ? $adsBase + $r['sort'] : $r['sort'],
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        Cache::forget('rg_settings_all');
    }

    public function down(): void
    {
        if (!Schema::hasTable('rg_settings')) return;
        // only rows nobody filled in, so a rollback never loses a saved code
        foreach ($this->rows() as $r) {
            DB::table('rg_settings')->where('key', $r['key'])->where(fn ($q) => $q->whereNull('value')->orWhere('value', '')->orWhere('value', $r['value']))->delete();
        }
        Cache::forget('rg_settings_all');
    }
};
