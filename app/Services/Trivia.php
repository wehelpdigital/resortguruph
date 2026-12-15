<?php

namespace App\Services;

use App\Support\GuideHtml;
use App\Support\GuideLinks;

/**
 * "Philippines trivia" pages (/philippines-trivia and /philippines-trivia/{slug}): the Michelin
 * Guide, world rankings of Filipino food, Guinness records, wonders and similar lists. Each page is
 * database/data/trivia/{slug}.json (researched with tools/trivia-research/TRIVIA.md); the hub's own
 * text is database/data/trivia/_hub.json.
 *
 * Items can carry a checked `photo` (a /storage path); it is shown only when the file exists, its
 * credit names a free licence, and it is not already used on the page.
 */
class Trivia
{
    public const PATH = 'philippines-trivia';

    /** The header's "Why PH?" menu groups the lists; a list not named here goes under the last group. */
    public const MENU_GROUPS = [
        'Food and drink' => ['michelin-guide-philippines', 'filipino-food-world-rankings', 'filipino-food-trivia', 'philippine-food-capitals', 'philippine-fruits', 'philippine-coffee-and-cacao'],
        'Nature and places' => ['philippine-biodiversity', 'wonders-of-the-philippines', 'philippines-nature-world-records', 'philippines-geography-facts', 'oldest-places-in-the-philippines', 'philippines-travel-awards'],
        'Culture and rankings' => ['philippine-national-symbols', 'filipino-words-and-languages', 'filipino-inventions', 'guinness-world-records-philippines', 'philippines-worlds-50-best'],
    ];

    /** The lists for the header menu, grouped: [group => [[label, url, photo]]]. */
    public static function menuGroups(): array
    {
        $groups = array_fill_keys(array_keys(self::MENU_GROUPS), []);
        $last = array_key_last($groups);
        foreach (self::pages() as $slug => $p) {
            $g = $last;
            foreach (self::MENU_GROUPS as $name => $slugs) if (in_array($slug, $slugs, true)) { $g = $name; break; }
            $groups[$g][] = ['label' => (string) ($p['card_title'] ?? $p['h1']), 'url' => url(self::url($slug)), 'photo' => (string) ($p['hero_photo'] ?? '')];
        }
        return array_filter($groups);
    }

    private static ?array $pages = null;

    /** All pages, keyed by slug, in hub order. */
    public static function pages(): array
    {
        if (self::$pages !== null) return self::$pages;
        $out = [];
        foreach (glob(database_path('data/trivia/*.json')) ?: [] as $file) {
            if (str_starts_with(basename($file), '_')) continue;
            $p = json_decode((string) file_get_contents($file), true);
            if (!is_array($p) || empty($p['slug']) || empty($p['sections'])) continue;
            // dates from database/data/content_dates.json (App\Support\ContentDates), not the file time
            $p['modified'] = \App\Support\ContentDates::modified($file);
            $p['published'] = \App\Support\ContentDates::published($file);
            $out[$p['slug']] = $p;
        }
        uasort($out, fn ($a, $b) => [(int) ($a['order'] ?? 99), $a['slug']] <=> [(int) ($b['order'] ?? 99), $b['slug']]);
        return self::$pages = $out;
    }

    public static function page(string $slug): ?array
    {
        return self::pages()[$slug] ?? null;
    }

    public static function hub(): array
    {
        $file = database_path('data/trivia/_hub.json');
        $hub = is_file($file) ? (json_decode((string) file_get_contents($file), true) ?: []) : [];
        $hub['modified'] = \App\Support\ContentDates::modified($file);
        $hub['published'] = \App\Support\ContentDates::published($file);
        return $hub;
    }

    public static function url(?string $slug = null): string
    {
        return '/' . self::PATH . ($slug ? '/' . $slug : '');
    }

    /** Newest modification time of the hub and its pages (sitemap lastmod). */
    public static function modified(): ?int
    {
        $times = array_filter(array_merge([self::hub()['modified'] ?? null], array_column(self::pages(), 'modified')));
        return $times ? max($times) : null;
    }

    /** Anchor id for an item ("item-" + slug of its name), unique within the page. */
    public static function anchor(string $name, array &$used): string
    {
        $base = 'item-' . (\Illuminate\Support\Str::slug($name) ?: 'x');
        $id = $base;
        $n = 2;
        while (isset($used[$id])) $id = $base . '-' . $n++;
        $used[$id] = true;
        return $id;
    }

    /**
     * The item's photo with its credit, or null: the checked `photo` only, once per page, and only
     * with a free licence (house rule: uncredited photos are not spread to new pages).
     */
    public static function photo(array $item): ?array
    {
        $src = trim((string) ($item['photo'] ?? ''));
        if ($src === '' || !GuideHtml::usable($src)) return null;
        $meta = GuideHtml::mediaMeta($src) ?: [];
        $credit = trim((string) ($meta['credit'] ?? ''));
        $sourceUrl = trim((string) ($meta['source_url'] ?? ''));
        if (!preg_match('~wikimedia|commons|cc[ -]?by|cc0|public domain|pexels|unsplash|pixabay~i', $credit . ' ' . $sourceUrl)) return null;
        if (!GuideHtml::claim($src)) return null;
        return ['src' => $src, 'credit' => preg_replace('~^Photo:\s*~i', '', $credit), 'source_url' => $sourceUrl];
    }

    /**
     * Our own page about the item, if there is one: the dish's food page (foods hub), else the
     * guide to the town or province in `where` ("Town, Province").
     */
    public static function link(array $item): ?array
    {
        $kind = (string) ($item['kind'] ?? '');
        $name = trim((string) preg_replace('~\(.*?\)~', '', (string) ($item['name'] ?? '')));
        if (in_array($kind, ['dish', 'drink'], true) && $name !== '') {
            $key = GuideHtml::nameKey($name);
            foreach (['foods', 'buys'] as $hub) {
                foreach (HubItems::categories($hub) as $cat) {
                    foreach ($cat['items'] ?? [] as $it) {
                        if (GuideHtml::nameKey((string) ($it['name'] ?? '')) === $key && HubItems::written($hub, (string) $it['slug'])) {
                            return ['url' => HubItems::url($hub, (string) $it['slug']), 'label' => 'Our ' . $it['name'] . ' guide'];
                        }
                    }
                }
            }
        }
        $where = trim((string) preg_replace('~\s*\(.*?\)~', '', (string) ($item['where'] ?? '')));
        // several places ("Manila; Paoay, Ilocos Norte; ...") have no single guide to point to
        if ($where === '' || str_contains($where, ';') || in_array($kind, ['person', 'award'], true)) return null;
        $parts = array_map('trim', explode(',', $where));
        $prov = count($parts) > 1 ? end($parts) : '';
        $town = count($parts) > 1 ? $parts[count($parts) - 2] : $parts[0];
        if ($prov === '' && $town !== '') { $prov = $town; $town = ''; }
        $links = GuideLinks::forPlace($town, $prov);
        if (!$links) return null;
        return ['url' => $links[0]['url'], 'label' => $links[0]['label']];
    }

    /** Words of the page's own text (for the reading time and the Article wordCount). */
    public static function words(array $p): int
    {
        $t = ($p['intro'] ?? '') . ' ' . implode(' ', (array) ($p['did_you_know'] ?? []));
        foreach ($p['sections'] ?? [] as $s) {
            $t .= ' ' . ($s['heading'] ?? '') . ' ' . ($s['intro'] ?? '');
            foreach ($s['items'] ?? [] as $it) $t .= ' ' . ($it['name'] ?? '') . ' ' . ($it['detail'] ?? '');
        }
        foreach ($p['faq'] ?? [] as $f) $t .= ' ' . ($f['q'] ?? '') . ' ' . ($f['a'] ?? '');
        return str_word_count(strip_tags($t));
    }
}
