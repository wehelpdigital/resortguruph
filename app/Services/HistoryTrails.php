<?php

namespace App\Services;

use App\Support\GuideHtml;
use App\Support\GuideLinks;

/**
 * "Trace Philippine History" (/trace-philippine-history and /trace-philippine-history/{slug}):
 * historical trails on a map. Each trail is database/data/history/{slug}.json (researched with
 * tools/history-research/HISTORY.md): a `journey` (stops in the order of events, joined by a line)
 * or a set of `places` on one theme. The hub's own text and the order of the trails are in
 * database/data/history/_hub.json.
 *
 * The maps are drawn from the province shapes of the interactive map (database/data/ph_map.json,
 * Web Mercator), so a stop's lat/lng is projected the same way.
 */
class HistoryTrails
{
    public const PATH = 'trace-philippine-history';

    /** Trail colours for the hub map, by slug (fallbacks cycle through PALETTE). */
    private const PALETTE = ['#0f6fa8', '#c0392b', '#15803d', '#b45309', '#7c3aed', '#be185d', '#0e7490', '#8b5e34', '#475569', '#9a3412'];

    private static ?array $pages = null;
    private static ?array $map = null;

    /** All trails, keyed by slug, in the hub's order. */
    public static function pages(): array
    {
        if (self::$pages !== null) return self::$pages;
        $order = array_flip(array_values((array) (self::hub()['order'] ?? [])));
        $colors = (array) (self::hub()['colors'] ?? []);
        $out = [];
        foreach (glob(database_path('data/history/*.json')) ?: [] as $file) {
            if (str_starts_with(basename($file), '_')) continue;
            $p = json_decode((string) file_get_contents($file), true);
            if (!is_array($p) || empty($p['slug']) || empty($p['stops'])) continue;
            $p['kind'] = ($p['kind'] ?? '') === 'journey' ? 'journey' : 'places';
            // dates from database/data/content_dates.json (App\Support\ContentDates), not the file time
            $p['modified'] = \App\Support\ContentDates::modified($file);
            $p['published'] = \App\Support\ContentDates::published($file);
            $p['order'] = $order[$p['slug']] ?? 99;
            $out[$p['slug']] = $p;
        }
        uasort($out, fn ($a, $b) => [$a['order'], $a['slug']] <=> [$b['order'], $b['slug']]);
        $i = 0;
        foreach ($out as $slug => &$p) {
            $p['color'] = (string) ($colors[$slug] ?? self::PALETTE[$i % count(self::PALETTE)]);
            $i++;
        }
        unset($p);
        return self::$pages = $out;
    }

    public static function page(string $slug): ?array
    {
        return self::pages()[$slug] ?? null;
    }

    public static function hub(): array
    {
        static $hub = null;
        if ($hub !== null) return $hub;
        $file = database_path('data/history/_hub.json');
        $hub = is_file($file) ? (json_decode((string) file_get_contents($file), true) ?: []) : [];
        $hub['modified'] = \App\Support\ContentDates::modified($file);
        $hub['published'] = \App\Support\ContentDates::published($file);
        return $hub;
    }

    /**
     * The trails under the hub's `groups` headings ([{label, trails: [slug]}]), in the hub's order;
     * trails no group names go under a last unlabelled group.
     */
    public static function groups(): array
    {
        $pages = self::pages();
        $out = [];
        $seen = [];
        foreach ((array) (self::hub()['groups'] ?? []) as $g) {
            $items = [];
            foreach ((array) ($g['trails'] ?? []) as $slug) {
                if (isset($pages[$slug]) && !isset($seen[$slug])) {
                    $items[$slug] = $pages[$slug];
                    $seen[$slug] = true;
                }
            }
            uasort($items, fn ($a, $b) => $a['order'] <=> $b['order']);
            if ($items) $out[] = ['label' => (string) ($g['label'] ?? ''), 'pages' => $items];
        }
        $rest = array_diff_key($pages, $seen);
        if ($rest) $out[] = ['label' => $out ? 'More trails' : '', 'pages' => $rest];
        return $out;
    }

    /** Trails to suggest under a trail: its neighbours in the hub's order, nearest first. */
    public static function related(string $slug, int $limit = 6): array
    {
        $slugs = array_keys(self::pages());
        $at = array_search($slug, $slugs, true);
        if ($at === false) return array_slice(self::pages(), 0, $limit);
        $n = count($slugs);
        $pick = [];
        for ($d = 1; $d < $n && count($pick) < $limit; $d++) {
            foreach ([$at + $d, $at - $d] as $i) {
                $j = (($i % $n) + $n) % $n;
                if ($j !== $at && !isset($pick[$slugs[$j]]) && count($pick) < $limit) $pick[$slugs[$j]] = $j;
            }
        }
        asort($pick);
        return array_values(array_map(fn ($s) => self::pages()[$s], array_keys($pick)));
    }

    /** The stop a trail link points at ("/trace-philippine-history/{slug}#stop-3"), with its position, or null. */
    public static function stopAt(string $url): ?array
    {
        if (!preg_match('~/' . preg_quote(self::PATH, '~') . '/([a-z0-9-]+)#stop-(\d+)$~', $url, $m)) return null;
        $s = array_values(self::page($m[1])['stops'] ?? [])[(int) $m[2] - 1] ?? null;
        return $s && isset($s['lat'], $s['lng']) ? $s : null;
    }

    public static function url(?string $slug = null): string
    {
        return '/' . self::PATH . ($slug ? '/' . $slug : '');
    }

    /** Newest modification time of the hub and its trails (sitemap lastmod). */
    public static function modified(): ?int
    {
        $times = array_filter(array_merge([self::hub()['modified'] ?? null], array_column(self::pages(), 'modified')));
        return $times ? max($times) : null;
    }

    /**
     * A photo with its credit, or null: only a usable file whose credit names a free licence, and
     * only once per page (GuideHtml::startPage() must run first; without $claim it is only looked up).
     */
    public static function photo(?string $src, bool $claim = true): ?array
    {
        $src = trim((string) $src);
        if ($src === '' || !GuideHtml::usable($src)) return null;
        $meta = GuideHtml::mediaMeta($src) ?: [];
        $credit = trim((string) ($meta['credit'] ?? ''));
        $sourceUrl = trim((string) ($meta['source_url'] ?? ''));
        if (!preg_match('~wikimedia|commons|cc[ -]?by|cc0|public domain|pexels|unsplash|pixabay~i', $credit . ' ' . $sourceUrl)) return null;
        if ($claim && !GuideHtml::claim($src)) return null;
        return [
            'src' => $src,
            'caption' => trim((string) ($meta['caption'] ?? '')),
            'credit' => preg_replace('~^Photo:\s*~i', '', $credit),
            'source_url' => $sourceUrl,
        ];
    }

    /** Our guide to the stop's town (else its province), or null. */
    public static function guide(array $stop): ?array
    {
        $links = GuideLinks::forPlace((string) ($stop['town'] ?? ''), (string) ($stop['province'] ?? ''));
        return $links[0] ?? null;
    }

    // ---- map ---------------------------------------------------------------------------------

    /** The province shapes of the interactive map (w, h, proj, credit, provinces). */
    public static function map(): array
    {
        if (self::$map === null) {
            $f = database_path('data/ph_map.json');
            self::$map = is_file($f) ? (json_decode((string) file_get_contents($f), true) ?: []) : [];
        }
        return self::$map;
    }

    /** [x, y] on the province map for a latitude and longitude (Web Mercator, as build_ph_map.php). */
    public static function project(float $lat, float $lng): array
    {
        $p = self::map()['proj'] ?? ['lon0' => 116.9, 'lat1' => 21.15, 'k' => 5876.490206];
        $top = log(tan(M_PI / 4 + $p['lat1'] * M_PI / 360));
        return [
            round(($lng - $p['lon0']) * M_PI / 180 * $p['k'], 2),
            round(($top - log(tan(M_PI / 4 + deg2rad($lat) / 2))) * $p['k'], 2),
        ];
    }

    /**
     * The stops of a trail for the map: position, number, anchor id and the lines that lead into
     * each stop. A stop's `route_from` (1-based stop numbers, [] for none) overrides "the stop
     * before" for journeys: a second column of marchers, a fleet that sailed on from an earlier port.
     */
    public static function mapStops(array $p): array
    {
        $out = [];
        foreach (array_values($p['stops']) as $i => $s) {
            if (!isset($s['lat'], $s['lng'])) continue;
            [$x, $y] = self::project((float) $s['lat'], (float) $s['lng']);
            $from = [];
            if ($p['kind'] === 'journey') {
                $from = array_key_exists('route_from', $s) ? array_map(fn ($n) => (int) $n - 1, (array) $s['route_from']) : ($i > 0 ? [$i - 1] : []);
                $from = array_values(array_filter($from, fn ($n) => $n >= 0 && $n < $i));
            }
            $out[] = [
                'i' => $i,
                'n' => $i + 1,
                'id' => 'stop-' . ($i + 1),
                'x' => $x,
                'y' => $y,
                'title' => (string) ($s['title'] ?? $s['name']),
                'name' => (string) $s['name'],
                'place' => implode(', ', array_filter([(string) ($s['town'] ?? ''), (string) ($s['province'] ?? '')])),
                'date' => (string) ($s['date'] ?? ''),
                'from' => $from,
                'approx' => !empty($s['approx']),
            ];
        }
        return $out;
    }

    /** Bounding box [x0, y0, x1, y1] of map points. */
    public static function bbox(array $pts): array
    {
        $xs = array_column($pts, 'x');
        $ys = array_column($pts, 'y');
        if (!$xs) return [0, 0, 1000, 1753];
        return [min($xs), min($ys), max($xs), max($ys)];
    }

    /** A box grown by $frac of its size on every side, and to at least $min units across. */
    public static function grow(array $b, float $frac, float $min): array
    {
        $w = max($b[2] - $b[0], $min);
        $h = max($b[3] - $b[1], $min);
        $cx = ($b[0] + $b[2]) / 2;
        $cy = ($b[1] + $b[3]) / 2;
        $w *= 1 + 2 * $frac;
        $h *= 1 + 2 * $frac;
        return [round($cx - $w / 2, 1), round($cy - $h / 2, 1), round($cx + $w / 2, 1), round($cy + $h / 2, 1)];
    }

    /**
     * Land inside a box: the outlines of the provinces that touch it as one path, and a label per
     * province (its name at the centre of its largest part, with that part's width so the map can
     * hide labels of provinces too small on screen).
     */
    public static function land(array $box): array
    {
        $d = '';
        $labels = [];
        foreach (self::map()['provinces'] ?? [] as $pr) {
            $b = $pr['b'];
            if ($b[2] < $box[0] || $b[0] > $box[2] || $b[3] < $box[1] || $b[1] > $box[3]) continue;
            $d .= $pr['d'];
            $w = $b[2] - $b[0];
            $key = (string) $pr['key'];
            if (!isset($labels[$key]) || $labels[$key][3] < $w) $labels[$key] = [$key, $pr['c'][0], $pr['c'][1], round($w, 1)];
        }
        return ['d' => $d, 'labels' => array_values($labels)];
    }

    /** Words of a trail's own text (reading time, Article wordCount). */
    public static function words(array $p): int
    {
        $t = (string) ($p['intro'] ?? '');
        foreach ($p['stops'] as $s) $t .= ' ' . ($s['title'] ?? '') . ' ' . ($s['story'] ?? '') . ' ' . ($s['leg'] ?? '') . ' ' . ($s['today'] ?? '');
        foreach ($p['sections'] ?? [] as $s) $t .= ' ' . ($s['heading'] ?? '') . ' ' . ($s['body'] ?? '');
        foreach ($p['visit_tips'] ?? [] as $s) $t .= ' ' . $s;
        foreach ($p['faq'] ?? [] as $f) $t .= ' ' . ($f['q'] ?? '') . ' ' . ($f['a'] ?? '');
        return str_word_count(strip_tags($t));
    }

    /** Paragraphs of a text field (blank lines between them) as escaped <p> elements. */
    public static function paras(string $t): string
    {
        $parts = array_filter(array_map('trim', preg_split('~\n\s*\n~', trim($t)) ?: []), fn ($x) => $x !== '');
        return implode('', array_map(fn ($x) => '<p>' . e($x) . '</p>', $parts));
    }
}
