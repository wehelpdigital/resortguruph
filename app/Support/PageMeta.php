<?php

namespace App\Support;

use Illuminate\Support\Carbon;

/**
 * Search titles and descriptions written in database/data/page_meta.php for pages stored in the database
 * (keyword guides and fiestas). An entry is used only while the page still has the title it replaces, so a
 * title written in the admin always wins. Set on the model for this request only; nothing is saved.
 */
final class PageMeta
{
    /** The day the '{year}' wording went into the titles: a fixed date for lastmod, never the date of a new year. */
    private const YEAR_WORDING = '2026-12-31';

    private static ?array $map = null;

    /** The year in titles and headings ('{year}' in page_meta.php): 2027, then the current year in Manila from every 1 January. */
    public static function year(): string
    {
        return (string) max(2027, (int) now('Asia/Manila')->format('Y'));
    }

    private static function entry(string $path): ?array
    {
        if (self::$map === null) {
            $f = database_path('data/page_meta.php');
            self::$map = is_file($f) ? (array) (require $f) : [];
        }
        return self::$map[$path] ?? null;
    }

    /** True for a page that is its own canonical whatever the database says ('own_canonical' in its entry). */
    public static function ownCanonical(string $path): bool
    {
        return !empty(self::entry($path)['own_canonical']);
    }

    /** Give the page ($path without the first slash) its written title and description. */
    public static function apply(string $path, $page): void
    {
        $e = self::entry($path);
        if (!$e) return;
        if (isset($e['h1'])) {
            // the stored heading may carry a kicker in front ("Food guide ~~ Best Places to Eat in ...")
            $parts = explode(' ~~ ', trim((string) ($page->h1 ?: $page->title)), 2);
            $last = trim((string) end($parts));
            if (isset($e['h1_like']) ? preg_match($e['h1_like'], $last) : in_array($last, $e['h1_from'], true)) {
                $parts[count($parts) - 1] = str_replace('{year}', self::year(), $e['h1']);
                $page->h1 = implode(' ~~ ', $parts);
            }
        }
        if (!isset($e['title'])) return;
        $now = trim((string) $page->meta_title);
        $replaces = isset($e['from_like']) ? (bool) preg_match($e['from_like'], $now) : in_array($now, $e['from'], true);
        if (!$replaces) return;
        // '{n}' waits for the number of spots the page shows (townTitle)
        $title = str_replace('{year}', self::year(), $e['title']);
        if (str_contains($title, '{n}')) self::$counted[$path] = $title;
        $page->meta_title = str_replace('{n} ', '', $title);
        // an entry without a description keeps the page's own
        if (isset($e['description'])) $page->meta_description = $e['description'];
    }

    /** A restaurant guide whose stored title or heading still names an earlier year (2026 or later) shows this year. */
    public static function currentYear($page): void
    {
        foreach (['meta_title', 'h1'] as $field) {
            $now = (string) $page->$field;
            $new = (string) preg_replace_callback('~\b20\d\d\b~', fn ($m) => (int) $m[0] >= 2026 && $m[0] < self::year() ? self::year() : $m[0], $now);
            if ($new !== $now) $page->$field = $new;
        }
    }

    /** Titles written with '{n}', by path, for townTitle(). */
    private static array $counted = [];

    /**
     * The title of a town guide with the number of spots its list shows: "Tourist Spots in Lian, Batangas 2027:
     * 5 Places to Visit". Fills '{n}' in a written title, and replaces the seeded "Tourist Spots in X, Y: Things to Do
     * and Eat" titles, with a description that starts with the first spots. Any other title is kept.
     * $spotsHtml: the page's spot cards. $text: the page's other text (does it name fees, or the way from Manila?).
     */
    public static function townTitle(string $path, $page, string $spotsHtml, string $text, bool $getting, bool $food): void
    {
        $n = preg_match_all('~class="gh-spot__name">(.*?)</h3>~s', $spotsHtml, $m);
        if (isset(self::$counted[$path])) {
            if ($n > 1) $page->meta_title = str_replace('{n}', (string) $n, self::$counted[$path]);
            return;
        }
        if ($n < 2 || !$getting || !preg_match('~^Tourist Spots in (.+), ([^,:]+)$~', trim((string) $page->h1), $h)) return;
        [, $town, $prov] = $h;
        $full = $town . ', ' . $prov;
        $q = preg_quote($full, '~');
        $seeded = '~^$|^((Tourist Spots in ' . $q . '|' . $q . ' Tourist Spots)(: (Things to Do|Places to Visit|Where to Go)( (and|&|&amp;) (Local Food|Eat))?)?'
            . '|' . $q . ': (Best Tourist Spots, Food and Travel Tips|Top Tourist Spots and Day Trip Guide))( \| Tourist Guide Ph)?$~i';
        if (!preg_match($seeded, trim((string) $page->meta_title))) return;

        $text = html_entity_decode(strip_tags($spotsHtml . ' ' . $text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $fees = (bool) preg_match('~\b(fees?|admission|entrance is free|free entrance|free entry|free to enter)\b~i', $text);
        $y = self::year();
        // the province stays in as long as it fits: several towns share a name
        $titles = array_merge($fees ? [
            "Tourist Spots in $full $y: $n Places to Visit and Entrance Fees",
            "Tourist Spots in $full $y: $n Places to Visit and Fees",
        ] : [], [
            "Tourist Spots in $full $y: $n Places to Visit",
        ], $fees ? [
            "$full $y: $n Places to Visit and Entrance Fees",
            "$full $y: $n Places to Visit and Fees",
        ] : [], [
            "$full $y: $n Places to Visit",
            "$full: $n Places to Visit",
            "Tourist Spots in $town $y: $n Places to Visit",
        ]);
        $title = null;
        foreach ($titles as $t) if (mb_strlen($t) <= 60) { $title = $t; break; }
        if ($title === null) return;
        $page->meta_title = $title;

        $names = array_map(fn ($s) => trim((string) preg_replace('~\s*\(.*?\)~u', '', html_entity_decode(strip_tags($s), ENT_QUOTES | ENT_HTML5, 'UTF-8'))), $m[1]);
        $end = ($fees ? 'Entrance fees, how' : 'How') . ' to get there' . (stripos($text, 'from Manila') !== false ? ' from Manila' : '') . ($food ? ' and local food to try.' : '.');
        for ($k = min(3, $n); $k >= 1; $k--) {
            $some = array_slice($names, 0, $k);
            $last = array_pop($some);
            $desc = ($some ? implode(', ', $some) . ' and ' : '') . $last . ': where to go in ' . $town . '. ' . $end;
            if (mb_strlen($desc) <= 155) { $page->meta_description = $desc; return; }
        }
    }

    /**
     * The page's lastmod for the sitemap: its last edit, or the day its entry here or its extra sections
     * (App\Support\GuideExtras) were written when that is later.
     */
    public static function lastmod(string $path, $updatedAt): ?string
    {
        $e = self::entry($path);
        $last = $updatedAt ?: null;
        $dated = $e && str_contains(($e['title'] ?? '') . ($e['h1'] ?? ''), '{year}');
        foreach ([$e ? Carbon::parse($e['changed']) : null, $dated ? Carbon::parse(self::YEAR_WORDING) : null, GuideExtras::changed($path)] as $changed) {
            if ($changed && (!$last || $changed->gt($last))) $last = $changed;
        }
        return $last ? $last->toAtomString() : null;
    }
}
