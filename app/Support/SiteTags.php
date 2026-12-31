<?php

namespace App\Support;

use App\Models\RgSetting;

/**
 * Search-engine verification, analytics and ads.txt, from the rg_settings rows the btc-check admin edits
 * (Resort Guru > Settings: "Search verification", "Analytics" and "Ads" tabs; rows added by the
 * 2026_12_10 migration). An empty setting falls back to the RG_* env value in config('rg.site_tags'),
 * so a code can also be set on the host directly.
 *
 *   verificationTags()  <meta> tags for Google, Bing, Yandex, Pinterest, Meta + any other pasted meta tags
 *   headScripts()       GA4 (gtag), Tag Manager, Clarity, Meta Pixel + extra head code
 *   bodyStart()         Tag Manager / Pixel noscript fallbacks
 *   bodyEnd()           extra code before </body>
 *   verificationFile()  content of a verification file (/google123.html, /BingSiteAuth.xml, an IndexNow key)
 *   adsTxt()            /ads.txt
 *
 * Tracking (everything but the verification tags) loads only in production (or with
 * RG_ANALYTICS_EVERYWHERE=true), when analytics_enabled is on, and never on private, preview or
 * live-editor (?_lt=) requests; the sign-in and member pages get GA4 alone (memberGtag()). IDs that do not have the provider's format are ignored.
 */
final class SiteTags
{
    /** setting => meta name */
    public const VERIFY = [
        'verify_google' => 'google-site-verification',
        'verify_bing' => 'msvalidate.01',
        'verify_yandex' => 'yandex-verification',
        'verify_pinterest' => 'p:domain_verify',
        'verify_facebook' => 'facebook-domain-verification',
    ];

    public const FILE_NAME = '~^[A-Za-z0-9][A-Za-z0-9_.-]{0,120}\.(html|txt|xml)$~';

    /** Private paths that still send a GA4 page view (not the admin, nor links that carry a secret token). */
    private const MEMBER_PATHS = ['login', 'register', 'password/reset', 'dashboard', 'dashboard/*'];

    /** The site's GA4 id, for the member pages when the analytics_ga4_id setting holds none. */
    private const GA4_DEFAULT = 'G-QJF3FHEB5Z';

    public static function setting(string $key): string
    {
        $v = trim((string) RgSetting::get($key, ''));
        if ($v === '') $v = trim((string) config('rg.site_tags.' . $key, ''));
        return $v;
    }

    /** Codes from a setting that holds a code, several codes, or pasted <meta> tags. */
    public static function codes(string $raw): array
    {
        if ($raw === '') return [];
        if (stripos($raw, '<meta') !== false) {
            preg_match_all('~\bcontent\s*=\s*(["\'])(.*?)\1~is', $raw, $m);
            $parts = $m[2];
        } else {
            $parts = preg_split('~[\s,;]+~', $raw);
        }
        $out = [];
        foreach ($parts as $p) {
            $p = trim(html_entity_decode($p, ENT_QUOTES));
            if (preg_match('~^[A-Za-z0-9_\-+/=.:]{4,200}$~', $p)) $out[$p] = true;
        }
        return array_keys($out);
    }

    public static function verificationTags(): string
    {
        $html = [];
        foreach (self::VERIFY as $key => $name) {
            foreach (self::codes(self::setting($key)) as $code) {
                $html[] = '<meta name="' . e($name) . '" content="' . e($code) . '">';
            }
        }
        // other pasted meta tags: only name/property + content are kept, re-escaped
        $other = self::setting('verify_meta_tags');
        if ($other !== '' && preg_match_all('~<meta\b[^>]*>~i', $other, $tags)) {
            foreach ($tags[0] as $tag) {
                $attr = [];
                preg_match_all('~\b(name|property|content)\s*=\s*(["\'])(.*?)\2~is', $tag, $m, PREG_SET_ORDER);
                foreach ($m as $a) $attr[strtolower($a[1])] = html_entity_decode($a[3], ENT_QUOTES);
                $key = isset($attr['name']) ? 'name' : (isset($attr['property']) ? 'property' : null);
                if (!$key || !isset($attr['content']) || $attr[$key] === '' || strlen($attr['content']) > 300) continue;
                $html[] = '<meta ' . $key . '="' . e($attr[$key]) . '" content="' . e($attr['content']) . '">';
            }
        }
        // AdSense site check: the publisher id as soon as it is set, whatever the ads mode
        if (($client = Ads::client()) !== '') $html[] = '<meta name="google-adsense-account" content="' . e($client) . '">';
        return implode("\n    ", array_unique($html));
    }

    /** Tracking is switched on for the site and this is not a live-editor or heatmap view. */
    private static function enabled(): bool
    {
        if (!app()->environment('production') && !config('rg.analytics_everywhere')) return false;
        $enabled = RgSetting::get('analytics_enabled', null);
        if ($enabled !== null && !$enabled) return false;
        return !request()->has('_lt') && !request()->has('_hm');
    }

    /** Whether tracking code may load on this request. */
    public static function trackingOn(): bool
    {
        return self::enabled() && !request()->is(...Phase::PRIVATE_PATHS);
    }

    /**
     * GA4 alone (no Tag Manager, Clarity, Pixel or extra code) on the sign-in and member pages, so their
     * page views are counted. Text a member typed (the title of a trip or business) and the token and email
     * of a password reset link in the referrer are not sent; on dashboard pages rg-bh.js forwards nothing (RGBH.p).
     */
    private static function memberGtag(): string
    {
        if (!self::enabled() || !request()->is(...self::MEMBER_PATHS)) return '';
        $id = collect(self::gtagIds())->first(fn ($i) => str_starts_with($i, 'G-')) ?? self::GA4_DEFAULT;
        $params = ['content_group' => Behavior::pageType()];
        if (request()->routeIs('dashboard.trips.show')) $params['page_title'] = 'Trip';
        elseif (request()->routeIs('dashboard.businesses.edit')) $params['page_title'] = 'Edit business';
        elseif (request()->routeIs('dashboard.businesses.placements')) $params['page_title'] = 'Placements';
        return self::gtagLoader($id)
            . "\n    <script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag('js',new Date());"
            . '(function(p){if(document.referrer.indexOf("/password/reset/")>-1)p.page_referrer=location.origin+"/password/reset";'
            . "gtag('config'," . json_encode($id) . ',p);})(' . json_encode($params, JSON_HEX_TAG) . ');' . self::eventGate($id) . '</script>';
    }

    /**
     * Loads gtag.js for real browsers only: without it nothing is sent, so bots, crawlers and headless browsers are
     * not counted. Decided in the browser, not here: GuidePageCache gives every signed-out visitor the same HTML.
     * "bot" counts at the end of a word (Googlebot, AdsBot), not in the name of the CUBOT phones.
     */
    private static function gtagLoader(string $id): string
    {
        $bots = '(^|[^u])bot\b|crawl|spider|slurp|headless|lighthouse|pagespeed|gtmetrix|pingdom|uptime|phantomjs|selenium|playwright|puppeteer'
            . '|python|curl\/|wget|httpclient|okhttp|go-http|axios|node-fetch|mediapartners|facebookexternalhit|google-inspectiontool|bingpreview';
        return '<script>(function(n,d){if(n.webdriver||!n.userAgent||/' . $bots . '/i.test(n.userAgent))return;'
            . "var s=d.createElement('script');s.async=true;s.src='https://www.googletagmanager.com/gtag/js?id='+" . json_encode($id) . ';d.head.appendChild(s);})(navigator,document);</script>';
    }

    /**
     * window.rgGtag(name, params): how our own scripts send a GA4 event. Events wait until gtag.js has loaded and run
     * the config above (its 'get' answers then; 5 seconds at most), so the page view is always first. GA4 starts a new
     * visit after 30 idle minutes: someone who comes back to an open tab then gets a page view first, too.
     */
    private static function eventGate(string $id): string
    {
        return '(function(w,d){var q=[],on=0,t=Date.now(),idle=18e5;'
            . "function view(){if(Date.now()-t>idle)gtag('event','page_view');t=Date.now();}"
            . "function send(n,p){view();gtag('event',n,p||{});}"
            . 'function go(){if(on)return;on=1;for(var i=0;i<q.length;i++)send(q[i][0],q[i][1]);q=[];}'
            . 'w.rgGtag=function(n,p){if(on)send(n,p);else q.push([n,p]);};'
            . "d.addEventListener('visibilitychange',function(){if(d.visibilityState==='visible')view();else t=Date.now();});"
            . "gtag('get'," . json_encode($id) . ",'client_id',go);setTimeout(go,5000);})(window,document);";
    }

    /** gtag IDs: G- (GA4), AW- (Google Ads), DC- (Floodlight); also found inside a pasted gtag snippet. */
    public static function gtagIds(): array
    {
        preg_match_all('~\b(?:G|AW|DC)-[A-Z0-9]{4,20}\b~', strtoupper(self::setting('analytics_ga4_id')), $m);
        return array_values(array_unique($m[0]));
    }

    public static function gtmId(): string
    {
        return preg_match('~\bGTM-[A-Z0-9]{4,12}\b~', strtoupper(self::setting('analytics_gtm_id')), $m) ? $m[0] : '';
    }

    /** A Clarity project id, or the one inside a pasted Clarity snippet. */
    public static function clarityId(): string
    {
        $v = self::setting('analytics_clarity_id');
        if (preg_match('~(?:clarity\.ms/tag/|["\']script["\']\s*,\s*["\'])([a-z0-9]{6,20})\b~i', $v, $m)) $v = $m[1];
        $v = strtolower($v);
        return preg_match('~^[a-z0-9]{6,20}$~', $v) ? $v : '';
    }

    /** A Meta Pixel id, or the one inside a pasted fbq('init', ...) snippet. */
    public static function pixelId(): string
    {
        $v = self::setting('analytics_meta_pixel_id');
        if (preg_match('~fbq\(\s*["\']init["\']\s*,\s*["\'](\d{6,20})~', $v, $m)) $v = $m[1];
        return preg_match('~^\d{6,20}$~', $v) ? $v : '';
    }

    public static function headScripts(): string
    {
        if (!self::trackingOn()) return self::memberGtag();
        $out = [];
        if ($ids = self::gtagIds()) {
            // content_group: the page type (guide, blog, fiesta, history...), so GA4 can report by kind of page
            $group = json_encode(['content_group' => Behavior::pageType()], JSON_HEX_TAG);
            $config = implode('', array_map(fn ($id) => "gtag('config'," . json_encode($id) . (str_starts_with($id, 'G-') ? ',' . $group : '') . ');', $ids));
            $out[] = self::gtagLoader($ids[0]);
            $out[] = "<script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag('js',new Date());{$config}" . self::eventGate(collect($ids)->first(fn ($i) => str_starts_with($i, 'G-')) ?? $ids[0]) . '</script>';
        }
        if ($gtm = self::gtmId()) {
            $out[] = "<script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer'," . json_encode($gtm) . ');</script>';
        }
        if ($clarity = self::clarityId()) {
            $out[] = '<script>(function(c,l,a,r,i,t,y){c[a]=c[a]||function(){(c[a].q=c[a].q||[]).push(arguments)};t=l.createElement(r);t.async=1;t.src="https://www.clarity.ms/tag/"+i;y=l.getElementsByTagName(r)[0];y.parentNode.insertBefore(t,y);})(window,document,"clarity","script",' . json_encode($clarity) . ');</script>';
        }
        if ($pixel = self::pixelId()) {
            $out[] = "<script>!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');fbq('init'," . json_encode($pixel) . ");fbq('track','PageView');</script>";
        }
        $extra = self::setting('analytics_head_html');
        if ($extra !== '') $out[] = $extra;
        return implode("\n    ", $out);
    }

    public static function bodyStart(): string
    {
        if (!self::trackingOn()) return '';
        $out = [];
        if ($gtm = self::gtmId()) {
            $out[] = '<noscript><iframe src="https://www.googletagmanager.com/ns.html?id=' . e($gtm) . '" height="0" width="0" style="display:none;visibility:hidden" title=""></iframe></noscript>';
        }
        if ($pixel = self::pixelId()) {
            $out[] = '<noscript><img height="1" width="1" style="display:none" alt="" src="https://www.facebook.com/tr?id=' . e($pixel) . '&amp;ev=PageView&amp;noscript=1"></noscript>';
        }
        return implode("\n", $out);
    }

    public static function bodyEnd(): string
    {
        return self::trackingOn() ? self::setting('analytics_body_html') : '';
    }

    /** name => [content, content type] from the verify_files setting. */
    public static function files(): array
    {
        $files = [];
        foreach (preg_split('~\R~', self::setting('verify_files')) as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#')) continue;
            [$name, $content] = array_pad(array_map('trim', explode('|', $line, 2)), 2, '');
            $name = ltrim($name, '/');
            if (!preg_match(self::FILE_NAME, $name)) continue;
            // Google's HTML file: the name alone is enough, its content is always the same line
            if ($content === '' && preg_match('~^google[a-z0-9]+\.html$~i', $name)) $content = 'google-site-verification: ' . $name;
            if ($content === '') continue;
            $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
            $type = ['html' => 'text/html', 'xml' => 'application/xml', 'txt' => 'text/plain'][$ext];
            $files[$name] = [$content, $type . '; charset=UTF-8'];
        }
        return $files;
    }

    public static function verificationFile(string $name): ?array
    {
        return self::files()[$name] ?? null;
    }

    /** /ads.txt body: the AdSense line from ads_client, then the extra lines. Empty = no file. */
    public static function adsTxt(): string
    {
        $lines = [];
        if (($client = Ads::client()) !== '') {
            $lines[] = 'google.com, ' . substr($client, 3) . ', DIRECT, f08c47fec0942fa0';
        }
        foreach (preg_split('~\R~', self::setting('ads_txt_extra')) as $line) {
            $line = trim(strip_tags($line));
            if ($line !== '' && !in_array($line, $lines, true)) $lines[] = $line;
        }
        return $lines ? implode("\n", $lines) . "\n" : '';
    }
}
