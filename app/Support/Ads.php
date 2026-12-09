<?php

namespace App\Support;

use App\Models\RgSetting;

/**
 * Ad units, ready for Google AdSense.
 *
 * Views place a unit with
 *   @include('partials.ad-slot', ['format' => 'leaderboard'|'rectangle'|'halfpage'|'inarticle'|'responsive', 'slot' => 'name'])
 * and long HTML (a guide's full guide, a blog body, a block page) gets in-content units from
 * Ads::weave() / Ads::before(). Call those two from inside a Blade view (they render the partial).
 *
 * Settings (rg_settings, cached 5 minutes by RgSetting::get):
 *   ads_mode     placeholder (default): a reserved box marked "Advertisement", no external request
 *                adsense: real units (ads_client + a slot id per format), the AdSense script loads once, async
 *                off: nothing
 *   ads_client   AdSense publisher id, "ca-pub-" + digits (or a pasted snippet holding it). adsense mode without
 *                it shows nothing. Once set, the head carries <meta name="google-adsense-account"> (SiteTags) and
 *                /ads.txt the Google line, in every mode, so AdSense can check the site before ads go live.
 *   ads_auto     Auto ads: the AdSense script on every page that may carry ads (adsense mode), see autoAds().
 *   ads_slot_leaderboard, ads_slot_rectangle, ads_slot_halfpage, ads_slot_responsive: the data-ad-slot id
 *                of each display unit (or the pasted unit code); a format without its own id uses ads_slot_default.
 *   ads_slot_inarticle: an In-article unit id; without it in-article places get a responsive display unit
 *                (ads_slot_default). A format with no usable id is left out in adsense mode.
 * Never on private pages (sign in, dashboard, admin, previews), the inquiry form or in the live editor (?_lt=).
 */
final class Ads
{
    public const FORMATS = ['leaderboard', 'rectangle', 'halfpage', 'inarticle', 'responsive'];

    /** Size hints shown on placeholders: [desktop, phone]. */
    public const HINTS = [
        'leaderboard' => ['728 × 90', '320 × 100'],
        'rectangle' => ['300 × 250', '300 × 250'],
        'halfpage' => ['300 × 600', '300 × 600'],
        'inarticle' => ['In-article · fluid', 'In-article · fluid'],
        'responsive' => ['Responsive', 'Responsive'],
    ];

    /** Pages that never carry ads, on top of Phase::PRIVATE_PATHS. */
    private const NO_AD_PATHS = ['list-your-business', 'list-your-business/*', 'search-suggest'];

    public static function format(?string $format): string
    {
        return in_array($format, self::FORMATS, true) ? $format : 'responsive';
    }

    /** placeholder | adsense | off, for the current request. */
    public static function mode(): string
    {
        $mode = strtolower(trim((string) RgSetting::get('ads_mode', 'placeholder')));
        if (!in_array($mode, ['placeholder', 'adsense', 'off'], true)) $mode = 'placeholder';
        if ($mode === 'adsense' && self::client() === '') return 'off';
        if ($mode !== 'off' && self::blockedHere()) return 'off';
        return $mode;
    }

    public static function on(): bool
    {
        return self::mode() !== 'off';
    }

    /** The publisher id: "ca-pub-" + digits, also found inside a pasted AdSense snippet; "pub-..." gets its "ca-". */
    public static function client(): string
    {
        $c = trim((string) RgSetting::get('ads_client', ''));
        if (preg_match('~\bca-pub-\d{8,20}\b~', $c, $m)) return $m[0];
        return preg_match('~^pub-\d{8,20}$~', $c) ? 'ca-' . $c : '';
    }

    /**
     * Auto ads (ads_auto): in adsense mode the AdSense script goes on every page that may carry ads, so the
     * Auto ads switched on in the AdSense account can place units by themselves. The layout prints it.
     */
    public static function autoAds(): bool
    {
        return self::mode() === 'adsense' && (bool) RgSetting::get('ads_auto', false);
    }

    /** The AdSense library tag (once per page: the layout with Auto ads, else the first unit). */
    public static function libraryTag(): string
    {
        $c = self::client();
        return $c === '' ? '' : '<script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=' . e($c) . '" crossorigin="anonymous"></script>';
    }

    /** The AdSense attributes of a unit, or null when adsense mode has no slot id for it. */
    public static function unit(string $format): ?array
    {
        $format = self::format($format);
        $own = self::slotSetting('ads_slot_' . $format);
        $id = $own !== '' ? $own : self::slotSetting('ads_slot_default');
        if ($id === '') return null;
        $attrs = match (true) {
            $format === 'inarticle' && $own !== '' => ['data-ad-layout' => 'in-article', 'data-ad-format' => 'fluid'],
            $format === 'leaderboard' => ['data-ad-format' => 'horizontal', 'data-full-width-responsive' => 'false'],
            $format === 'rectangle' => ['data-ad-format' => 'rectangle', 'data-full-width-responsive' => 'false'],
            $format === 'halfpage' => ['data-ad-format' => 'vertical', 'data-full-width-responsive' => 'false'],
            default => ['data-ad-format' => 'auto', 'data-full-width-responsive' => 'true'],
        };
        return ['data-ad-client' => self::client(), 'data-ad-slot' => $id] + $attrs;
    }

    /** Whether a unit of this format renders on this request. */
    public static function shows(string $format): bool
    {
        $mode = self::mode();
        return $mode === 'placeholder' || ($mode === 'adsense' && self::unit($format) !== null);
    }

    /** The rendered unit (empty string when it does not show). Call from inside a view. */
    public static function html(string $format, string $slot = '', string $class = ''): string
    {
        if (!self::shows($format)) return '';
        return view('partials.ad-slot', ['format' => $format, 'slot' => $slot, 'ad_class' => $class])->render();
    }

    /**
     * In-content units between the top-level blocks of an HTML stream: the first once `first`
     * characters of text and `minBlocks` blocks have gone by, then one every `gap` characters, at
     * most `max`. Never straight after a heading and never near the end (`tail` characters of text
     * must follow, and `tailShare` of the whole text: the sidebar's half-page unit covers the last
     * third of a long column). Blocks are never split, so cards, lists and figures stay whole.
     */
    public static function weave(string $html, string $slot, array $o = []): string
    {
        $o += ['format' => 'inarticle', 'first' => 1200, 'gap' => 2500, 'max' => 2, 'minBlocks' => 2, 'tail' => 900, 'tailShare' => 0.0, 'class' => 'not-prose'];
        if (trim($html) === '' || $o['max'] < 1 || !self::shows($o['format'])) return $html;
        $blocks = self::topLevel($html);
        $n = count($blocks);
        if ($n < 2) return $html;
        $total = array_sum(array_column($blocks, 'text'));
        $o['tail'] = max($o['tail'], (int) round($total * $o['tailShare']));
        $acc = 0; $since = 0; $cuts = [];
        for ($i = 0; $i < $n - 1 && count($cuts) < $o['max']; $i++) {
            $acc += $blocks[$i]['text']; $since += $blocks[$i]['text'];
            if ($since < ($cuts ? $o['gap'] : $o['first'])) continue;
            if (!$cuts && $i + 1 < $o['minBlocks']) continue;
            if ($blocks[$i]['heading']) continue;
            if ($total - $acc < $o['tail']) break;
            $cuts[] = $blocks[$i]['end'];
            $since = 0;
        }
        foreach (array_reverse($cuts, true) as $k => $pos) {
            $ad = self::html($o['format'], $slot . '-' . ($k + 1), $o['class']);
            $html = substr($html, 0, $pos) . $ad . substr($html, $pos);
        }
        return $html;
    }

    /**
     * A unit right before the nth match (1-based) of a pattern, for block pages whose sections
     * share a marker (hub category grids). Missing matches are skipped.
     */
    public static function before(string $html, string $pattern, array $nth, string $slot, string $format = 'leaderboard', string $class = ''): string
    {
        if ($html === '' || !self::shows($format) || !preg_match_all($pattern, $html, $m, PREG_OFFSET_CAPTURE)) return $html;
        $cuts = [];
        foreach (array_values(array_unique($nth)) as $k => $i) {
            if (isset($m[0][$i - 1])) $cuts[$k + 1] = $m[0][$i - 1][1];
        }
        arsort($cuts);
        foreach ($cuts as $k => $pos) {
            $html = substr($html, 0, $pos) . self::html($format, $slot . '-' . $k, $class) . substr($html, $pos);
        }
        return $html;
    }

    /**
     * Top-level elements of an HTML fragment: [end offset, text length, heading?]. Text between
     * elements counts toward the element before it. Unclosed <p>/<li> are closed the way browsers do.
     */
    private static function topLevel(string $html): array
    {
        $void = ['area', 'base', 'br', 'col', 'embed', 'hr', 'img', 'input', 'link', 'meta', 'source', 'track', 'wbr'];
        $re = '~<!--.*?-->|<(script|style|textarea|template)\b[^>]*>.*?</\1\s*>|<(/?)([a-zA-Z][a-zA-Z0-9-]*)\b[^>]*>~s';
        if (!preg_match_all($re, $html, $mm, PREG_SET_ORDER | PREG_OFFSET_CAPTURE)) return [];
        $blocks = []; $stack = []; $start = null; $openTag = '';
        foreach ($mm as $t) {
            $full = $t[0][0]; $off = $t[0][1];
            if (!isset($t[3]) || $t[3][0] === '') {
                // a comment, script or style at the top level is its own (textless) block
                if (!$stack && !str_starts_with($full, '<!--')) $blocks[] = ['end' => $off + strlen($full), 'start' => $off, 'tag' => 'script'];
                continue;
            }
            $tag = strtolower($t[3][0]); $closing = $t[2][0] === '/';
            if (!$closing) {
                if (in_array($tag, ['p', 'li', 'div', 'section', 'ul', 'ol', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'figure', 'table', 'blockquote'], true) && end($stack) === 'p') array_pop($stack);
                if ($tag === 'li' && end($stack) === 'li') array_pop($stack);
                if (!$stack) { $start = $off; $openTag = $full; }
                if (in_array($tag, $void, true) || str_ends_with($full, '/>')) {
                    if (!$stack) $blocks[] = ['end' => $off + strlen($full), 'start' => $off, 'tag' => $tag, 'open' => $full];
                    continue;
                }
                $stack[] = $tag;
                continue;
            }
            $pos = array_search($tag, array_reverse($stack, true), true);
            if ($pos === false) continue;
            array_splice($stack, $pos);
            if (!$stack && $start !== null) {
                $blocks[] = ['end' => $off + strlen($full), 'start' => $start, 'tag' => strtolower(preg_replace('~^<([a-zA-Z0-9-]+).*$~s', '$1', $openTag)), 'open' => $openTag];
                $start = null;
            }
        }
        // an element left open runs to the end of the fragment: the blocks before it are still usable
        foreach ($blocks as $i => &$b) {
            $from = $b['start'];
            $to = $blocks[$i + 1]['start'] ?? strlen($html);
            $chunk = substr($html, $from, $to - $from);
            $text = trim((string) preg_replace('~\s+~u', ' ', html_entity_decode(strip_tags((string) preg_replace('~<(script|style)\b.*?</\1>~is', '', $chunk)), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
            $b['text'] = mb_strlen($text);
            $b['heading'] = (bool) preg_match('~^h[1-6]$~', $b['tag'])
                || str_contains($b['open'] ?? '', 'sechead')
                || ($b['text'] < 140 && preg_match('~<h[23]\b~i', $chunk));
        }
        unset($b);
        return $blocks;
    }

    /** Visible text length of an HTML fragment (scripts and styles left out), to size placements by. */
    public static function textLength(string $html): int
    {
        $html = (string) preg_replace('~<(script|style|template)\b.*?</\1\s*>~is', ' ', $html);
        return mb_strlen(trim((string) preg_replace('~\s+~u', ' ', html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8'))));
    }

    private static function slotSetting(string $key): string
    {
        $id = trim((string) RgSetting::get($key, ''));
        // a pasted ad unit code: keep its data-ad-slot number
        if (preg_match('~data-ad-slot\s*=\s*["\']?(\d{6,20})~i', $id, $m)) $id = $m[1];
        return preg_match('~^\d{6,20}$~', $id) ? $id : '';
    }

    private static function blockedHere(): bool
    {
        if (app()->runningInConsole() && !app()->runningUnitTests()) return false;
        $req = request();
        if ($req->query('_lt')) return true;
        if ($req->is(...Phase::PRIVATE_PATHS) || $req->is(...self::NO_AD_PATHS)) return true;
        $name = optional($req->route())->getName();
        return is_string($name) && (str_starts_with($name, 'builder.') || str_starts_with($name, 'dashboard.'));
    }
}
