<?php

namespace App\Support;

use App\Models\RgSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

/**
 * First-party visitor behavior: public/js/rg-bh.js measures each page view (engaged time, scroll
 * depth, the sections read, clicks, key actions) and posts it to /bh/c (BehaviorCollectController,
 * stored by App\Services\BehaviorRecorder in the rg_bh_* tables). The btc-check admin reads the
 * reports from /bh/api (BehaviorApiController, App\Services\BehaviorReports) with a shared key and
 * draws its heatmaps over the live page opened with ?_hm=1 (public/js/rg-bh-heat.js).
 *
 * No cookies, no IP addresses, no account ids: a visitor is a random id in local storage and a
 * visit ends after 30 idle minutes. The same script forwards the actions to GA4, Tag Manager and
 * Clarity when those are set (App\Support\SiteTags). Anyone can stop it for their own browser with
 * ?rg_notrack=1 (back on with ?rg_notrack=0).
 */
final class Behavior
{
    public const TABLES = ['rg_bh_sessions', 'rg_bh_views', 'rg_bh_clicks', 'rg_bh_events'];

    /** Collector and heatmap script versions (bump with the files). */
    public const VERSION = 2;

    /** route name pattern => page type, first match wins */
    private const TYPES = [
        'home' => 'home',
        'keyword.show' => 'guide',
        'blog.*' => 'blog',
        'fiestas.*' => 'fiesta',
        'foods.index' => 'hub', 'buys.index' => 'hub', 'activities.index' => 'hub', 'cultures.index' => 'hub', 'food-trip.index' => 'hub',
        'foods.item' => 'hub_item', 'buys.item' => 'hub_item', 'activities.item' => 'hub_item', 'cultures.item' => 'hub_item',
        'destinations.*' => 'destinations',
        'history.*' => 'history',
        'markers.*' => 'markers',
        'heroes.*' => 'heroes',
        'trivia.*' => 'trivia',
        'map.*' => 'map',
        'travel.*' => 'travel',
        'trips.share.show' => 'shared_trip',
        'dashboard.trips.create' => 'planner',
        'dashboard.*' => 'member',
        'about' => 'info', 'about.logo' => 'info', 'contact' => 'info', 'terms' => 'info', 'privacy' => 'info',
        'business.inquiry' => 'business', 'partner-directory' => 'business', 'become-a-partner' => 'business', 'resort.show' => 'business', 'business.show' => 'business',
        'login' => 'account', 'register' => 'account',
        'create-your-adventure' => 'landing',
        'sitemap.page' => 'info',
    ];

    /** Never measured: sign-in links with tokens, the admin, block previews. */
    private const SKIP_PATHS = ['admin', 'admin/*', '_preview/*', 'password/*', 'logout', 'auth/*'];

    /** Recording is on: the live site (or RG_ANALYTICS_EVERYWHERE) and the behavior_enabled setting. */
    public static function collecting(): bool
    {
        if (!app()->environment('production') && !config('rg.analytics_everywhere')) return false;
        return (bool) RgSetting::get('behavior_enabled', true);
    }

    /** The heatmap view of a page, opened by the btc-check admin in a frame (?_hm=1). */
    public static function heatmapMode(?Request $req = null): bool
    {
        return (string) ($req ?? request())->query('_hm') === '1';
    }

    /** Whether rg-bh.js loads on this page: to record (first-party) or to pass actions on to GA4 / Clarity. */
    public static function scriptOn(): bool
    {
        $req = request();
        if (self::heatmapMode($req)) return true;
        if ($req->has('_lt') || $req->is(...self::SKIP_PATHS)) return false;
        return self::collecting() || SiteTags::trackingOn();
    }

    /** Page type of the current request: a view's @section('rg_page_type'), else the route name. */
    public static function pageType(): string
    {
        $forced = trim((string) app('view')->yieldContent('rg_page_type'));
        if ($forced !== '') return Str::limit($forced, 24, '');
        $name = (string) optional(Route::current())->getName();
        if ($name === 'keyword.show' && str_starts_with(request()->path(), 'tourist-spots-in-')) return 'town_guide';
        foreach (self::TYPES as $pattern => $type) {
            if ($name !== '' && Str::is($pattern, $name)) return $type;
        }
        return 'other';
    }

    /** Script tags for the layouts (public and dashboard). */
    public static function tags(): string
    {
        if (!self::scriptOn()) return '';
        $req = request();
        $hm = self::heatmapMode($req);
        $cfg = [
            'k' => self::pageType(),
            'm' => auth('owner')->check() ? 1 : 0,
        ];
        if ($hm) {
            $cfg['hm'] = 1;
        } elseif (self::collecting()) {
            $cfg['u'] = '/bh/c';
            // member pages: clicks are kept without the clicked text, and nothing is forwarded to GA4
            if ($req->is('dashboard', 'dashboard/*', 'trip/*')) $cfg['p'] = 1;
        }
        $v = self::VERSION . '.' . self::fileTime('js/rg-bh.js');
        $out = '<script>window.RGBH=' . json_encode($cfg, JSON_HEX_TAG | JSON_UNESCAPED_SLASHES)
            . ';window.rgTrack=window.rgTrack||function(){(window.rgTrackQ=window.rgTrackQ||[]).push(arguments)};</script>'
            . "\n" . '<script defer src="/js/rg-bh.js?v=' . $v . '"></script>';
        if ($hm) {
            $out .= "\n" . '<script defer src="/js/rg-bh-heat.js?v=' . self::VERSION . '.' . self::fileTime('js/rg-bh-heat.js') . '"></script>';
        }
        return $out;
    }

    private static function fileTime(string $rel): int
    {
        $f = public_path($rel);
        return is_file($f) ? (int) filemtime($f) : 0;
    }

    /** Origins allowed to frame ?_hm=1 pages: RG_ADMIN_ORIGINS, else the origin of RG_MOTHER_INQUIRY_URL. */
    public static function adminOrigins(): array
    {
        $list = array_filter(array_map('trim', explode(',', (string) config('rg.admin_origins'))));
        if (!$list && ($u = (string) config('rg.mother_inquiry_url')) !== '') {
            $p = parse_url($u);
            if (!empty($p['scheme']) && !empty($p['host'])) $list[] = $p['scheme'] . '://' . $p['host'] . (isset($p['port']) ? ':' . $p['port'] : '');
        }
        return array_values(array_filter($list, fn ($o) => preg_match('~^https?://[a-z0-9.-]+(:\d+)?$~i', $o)));
    }

    /** The key the btc-check admin sends to /bh/api: RG_INSIGHTS_KEY, else the inquiry key both sides share. */
    public static function apiKey(): string
    {
        return (string) (config('rg.insights_key') ?: config('rg.mother_inquiry_key') ?: '');
    }

    // ------------------------------------------------------------------ parsing helpers

    public static function isBot(?string $ua): bool
    {
        if (!$ua || strlen($ua) < 20) return true;
        return (bool) preg_match('~bot\b|bot/|crawl|spider|slurp|mediapartners|adsbot|bingpreview|facebookexternalhit|facebookcatalog|embedly|quora link|whatsapp|telegrambot|skypeuripreview|headless|lighthouse|pagespeed|chrome-lighthouse|gtmetrix|pingdom|uptime|statuscake|python|curl/|wget|httpclient|okhttp|java/|go-http|axios|node-fetch|undici|phantomjs|selenium|playwright|puppeteer|google-inspectiontool|ahrefs|semrush|mj12|dotbot|petalbot|bytespider|gptbot|claudebot|perplexitybot|ccbot|yandex|baiduspider|applebot|duckduckbot|preview~i', $ua);
    }

    /** Path as stored: no query, no trailing slash, tokens and record ids folded. */
    public static function normalizePath(string $u): string
    {
        $p = (string) (parse_url($u, PHP_URL_PATH) ?: '/');
        $p = '/' . trim($p, '/');
        $p = preg_replace('~^/trip/[^/]+~', '/trip/*', $p);
        $p = preg_replace('~^/password/reset/[^/]+~', '/password/reset/*', $p);
        if (str_starts_with($p, '/dashboard')) $p = preg_replace('~/\d+(?=/|$)~', '/{id}', $p);
        $p = preg_replace('~[^\x21-\x7E]~', '', $p);
        return substr($p, 0, 255) ?: '/';
    }

    /** mobile | tablet | desktop, from the user agent and the screen width. */
    public static function device(string $ua, ?int $screenW): string
    {
        if (preg_match('~iPad|Tablet|PlayBook|Silk|Kindle|Android(?!.*Mobile)~i', $ua)) return 'tablet';
        if (preg_match('~Mobi|iPhone|iPod|Android|Windows Phone|Opera Mini~i', $ua)) return 'mobile';
        // iPadOS reports a Mac user agent: a touch Mac screen narrower than a laptop is a tablet
        if ($screenW && $screenW < 768) return 'mobile';
        return 'desktop';
    }

    /** Device bucket of a viewport width (heatmaps compare like with like). */
    public static function widthBucket(?int $vw): string
    {
        if (!$vw) return 'desktop';
        return $vw < 768 ? 'mobile' : ($vw < 1024 ? 'tablet' : 'desktop');
    }

    public static function os(string $ua): ?string
    {
        foreach (['Android' => 'Android', 'iPhone|iPad|iPod' => 'iOS', 'CrOS' => 'ChromeOS', 'Windows' => 'Windows', 'Mac OS X|Macintosh' => 'macOS', 'Linux' => 'Linux'] as $re => $name) {
            if (preg_match('~' . $re . '~', $ua)) return $name;
        }
        return null;
    }

    public static function browser(string $ua): ?string
    {
        foreach ([
            'FBAN|FBAV|FB_IAB|FBIOS' => 'Facebook app', 'Instagram' => 'Instagram app', 'Line/' => 'LINE app', 'TikTok|musical_ly|BytedanceWebview' => 'TikTok app',
            'Edg/|EdgA/|EdgiOS/' => 'Edge', 'OPR/|Opera' => 'Opera', 'SamsungBrowser' => 'Samsung Internet', 'UCBrowser' => 'UC Browser',
            'Firefox/|FxiOS/' => 'Firefox', 'Chrome/|CriOS/' => 'Chrome', 'Safari/' => 'Safari',
        ] as $re => $name) {
            if (preg_match('~' . $re . '~', $ua)) return $name;
        }
        return null;
    }

    /** [source, source name] of a visit from its referrer and campaign tags. */
    public static function source(?string $refHost, string $ownHost, array $utm, bool $gclid, bool $fbclid): array
    {
        $medium = strtolower((string) ($utm['utm_medium'] ?? ''));
        $src = strtolower((string) ($utm['utm_source'] ?? ''));
        if ($gclid || preg_match('~^(cpc|ppc|paid|paidsearch|paid_social|paidsocial|display|cpm)$~', $medium)) {
            return ['paid', $src !== '' ? $src : ($gclid ? 'google ads' : null)];
        }
        if ($medium === 'email' || $medium === 'newsletter') return ['email', $src ?: null];
        $h = strtolower((string) $refHost);
        $h = preg_replace('~^(www\.|m\.|l\.|lm\.|mobile\.)~', '', $h);
        if ($h !== '' && ($h === strtolower($ownHost) || $h === preg_replace('~^www\.~', '', strtolower($ownHost)))) return ['internal', null];
        $groups = [
            'ai' => ['chatgpt.com' => 'chatgpt', 'chat.openai.com' => 'chatgpt', 'perplexity.ai' => 'perplexity', 'claude.ai' => 'claude', 'gemini.google.com' => 'gemini', 'copilot.microsoft.com' => 'copilot', 'you.com' => 'you.com', 'phind.com' => 'phind', 'meta.ai' => 'meta ai', 'deepseek.com' => 'deepseek', 'chat.deepseek.com' => 'deepseek'],
            'search' => ['google.' => 'google', 'bing.com' => 'bing', 'search.yahoo.' => 'yahoo', 'yahoo.' => 'yahoo', 'duckduckgo.com' => 'duckduckgo', 'yandex.' => 'yandex', 'baidu.com' => 'baidu', 'ecosia.org' => 'ecosia', 'search.brave.com' => 'brave', 'naver.com' => 'naver', 'startpage.com' => 'startpage', 'qwant.com' => 'qwant', 'aol.com' => 'aol'],
            'social' => ['facebook.com' => 'facebook', 'fb.com' => 'facebook', 'messenger.com' => 'messenger', 'instagram.com' => 'instagram', 't.co' => 'x', 'twitter.com' => 'x', 'x.com' => 'x', 'tiktok.com' => 'tiktok', 'youtube.com' => 'youtube', 'youtu.be' => 'youtube', 'pinterest.' => 'pinterest', 'reddit.com' => 'reddit', 'linkedin.com' => 'linkedin', 'lnkd.in' => 'linkedin', 'threads.net' => 'threads', 'threads.com' => 'threads', 'quora.com' => 'quora', 'tumblr.com' => 'tumblr', 'viber.com' => 'viber'],
            'email' => ['mail.google.com' => 'gmail', 'outlook.live.com' => 'outlook', 'outlook.office.com' => 'outlook', 'mail.yahoo.com' => 'yahoo mail'],
        ];
        if ($h !== '') {
            foreach (['ai', 'email', 'search', 'social'] as $g) {
                foreach ($groups[$g] as $needle => $name) {
                    $hit = str_ends_with($needle, '.') ? (str_starts_with($h, $needle) || str_contains($h, '.' . $needle)) : ($h === $needle || str_ends_with($h, '.' . $needle));
                    if ($hit) return [$g, $name];
                }
            }
        }
        if ($fbclid) return ['social', 'facebook'];
        if ($src !== '') {
            foreach (['social' => '~facebook|fb|instagram|ig|tiktok|twitter|x\b|youtube|pinterest|reddit|linkedin|threads|messenger|viber~', 'ai' => '~chatgpt|openai|perplexity|claude|gemini|copilot~'] as $g => $re) {
                if (preg_match($re, $src)) return [$g, $src];
            }
            return ['campaign', $src];
        }
        if ($h !== '') return ['referral', substr($h, 0, 60)];
        return ['direct', null];
    }
}
