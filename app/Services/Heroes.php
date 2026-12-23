<?php

namespace App\Services;

use App\Support\ContentDates;
use App\Support\GuideHtml;

/**
 * Philippine heroes (/philippine-heroes and /philippine-heroes/{slug}): one page per person, with
 * the path of their life on the map, the places a traveler can visit that are tied to them, the
 * historical markers that remember them and the history trails they appear on. Each page is
 * database/data/heroes/{slug}.json (researched with tools/heroes-research/HEROES.md); the hub's own
 * text and the order of the people are in database/data/heroes/_hub.json.
 *
 * Maps are drawn like the Trace History pages (HistoryTrails::project, history/map, history/engine).
 */
class Heroes
{
    public const PATH = 'philippine-heroes';

    /** Page colours, by slug from the hub's `colors` (fallbacks cycle through PALETTE). */
    private const PALETTE = ['#0f6fa8', '#c0392b', '#15803d', '#b45309', '#7c3aed', '#be185d', '#0e7490', '#8b5e34', '#475569', '#9a3412'];

    private static ?array $pages = null;
    private static ?array $hub = null;

    /** All people, keyed by slug, in the hub's order. */
    public static function pages(): array
    {
        if (self::$pages !== null) return self::$pages;
        $order = array_flip(array_values((array) (self::hub()['order'] ?? [])));
        $out = [];
        foreach (glob(database_path('data/heroes/*.json')) ?: [] as $file) {
            if (str_starts_with(basename($file), '_')) continue;
            $p = json_decode((string) file_get_contents($file), true);
            if (!is_array($p) || empty($p['slug']) || empty($p['name']) || empty($p['life'])) continue;
            $p['life'] = array_values(array_filter((array) $p['life'], 'is_array'));
            $p['places'] = array_values(array_filter((array) ($p['places'] ?? []), 'is_array'));
            $p['markers'] = array_values(array_unique(array_filter((array) ($p['markers'] ?? []), 'is_string')));
            $p['modified'] = ContentDates::modified($file);
            $p['published'] = ContentDates::published($file);
            $p['order'] = $order[$p['slug']] ?? 99;
            $out[$p['slug']] = $p;
        }
        uasort($out, fn ($a, $b) => [$a['order'], $a['slug']] <=> [$b['order'], $b['slug']]);
        $colors = (array) (self::hub()['colors'] ?? []);
        $i = 0;
        foreach ($out as $slug => &$p) $p['color'] = (string) ($colors[$slug] ?? self::PALETTE[$i++ % count(self::PALETTE)]);
        unset($p);
        return self::$pages = $out;
    }

    public static function page(string $slug): ?array
    {
        return self::pages()[$slug] ?? null;
    }

    public static function hub(): array
    {
        if (self::$hub !== null) return self::$hub;
        $file = database_path('data/heroes/_hub.json');
        $hub = is_file($file) ? (json_decode((string) file_get_contents($file), true) ?: []) : [];
        $hub['modified'] = ContentDates::modified($file);
        $hub['published'] = ContentDates::published($file);
        return self::$hub = $hub;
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

    /** People to suggest under a page: its neighbours in the hub's order, nearest first. */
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

    /** Photos for the Things to Do menu card (under storage/rg-media), best first. */
    private const MENU_PHOTOS = ['places/bonifacio-monument-monumento-caloocan.jpg', 'places/aguinaldo-shrine-kawit.jpg', 'places/fort-santiago-manila.jpg'];

    /** The menu card photo: the first that the page itself does not show (the header renders after the page). */
    public static function menuPhoto(): string
    {
        foreach (self::MENU_PHOTOS as $p) if (!GuideHtml::seen('/storage/rg-media/' . $p)) return $p;
        return self::MENU_PHOTOS[0];
    }

    /** The page of the person a historical marker is about (the first in the hub's order), or null. */
    public static function forMarker(string $qid): ?array
    {
        static $by = null;
        if ($by === null) {
            $by = [];
            foreach (self::pages() as $p) foreach ($p['markers'] as $q) $by[$q] ??= $p['slug'];
        }
        return isset($by[$qid]) ? self::page($by[$qid]) : null;
    }

    /** The page of a person named in a history trail stop's `people`, or null. */
    public static function forName(string $name): ?array
    {
        static $by = null;
        if ($by === null) {
            $by = [];
            foreach (self::pages() as $p) {
                foreach (array_filter([$p['name'], $p['full_name'] ?? null, ...(array) ($p['also_known_as'] ?? [])]) as $n) $by[self::fold($n)] = $p['slug'];
            }
        }
        $slug = $by[self::fold($name)] ?? null;
        return $slug ? self::page($slug) : null;
    }

    public static function fold(string $s): string
    {
        $s = strtr(mb_strtolower(trim($s)), ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ñ' => 'n', 'ü' => 'u']);
        return trim((string) preg_replace('~[^a-z0-9]+~', ' ', $s));
    }

    /** "1861 to 1896" from the born and died dates, or "". */
    public static function years(array $p): string
    {
        $y = fn ($d) => preg_match('~(\d{3,4})(?!.*\d{3,4})~', (string) $d, $m) ? $m[1] : '';
        $b = $y($p['born']['date'] ?? '');
        $d = $y($p['died']['date'] ?? '');
        return $b !== '' && $d !== '' ? $b . ' to ' . $d : ($b !== '' ? 'Born ' . $b : '');
    }

    /** A life stop that is outside the Philippines (listed, not drawn on the map). */
    public static function abroad(array $s): bool
    {
        $c = trim((string) ($s['country'] ?? ''));
        return $c !== '' && strcasecmp($c, 'Philippines') !== 0;
    }

    // ---- markers, trails and photos ------------------------------------------------------------

    /** The light records (HistoricalMarkers::all) of the page's markers, oldest marker first. */
    public static function markers(array $p): array
    {
        if (!$p['markers']) return [];
        static $byQid = null;
        if ($byQid === null) {
            $byQid = [];
            foreach (HistoricalMarkers::all() as $m) $byQid[$m['qid']] = $m;
        }
        $out = [];
        foreach ($p['markers'] as $q) if (isset($byQid[$q])) $out[] = $byQid[$q];
        usort($out, fn ($a, $b) => [(string) ($a['date'] ?? '9999'), $a['name']] <=> [(string) ($b['date'] ?? '9999'), $b['name']]);
        return $out;
    }

    /** The full record of a marker (with its photo credit), or null. */
    public static function marker(string $qid): ?array
    {
        foreach (HistoricalMarkers::all() as $m) {
            if ($m['qid'] === $qid) return HistoricalMarkers::inProvince($m['province'])[$qid] ?? null;
        }
        return null;
    }

    /**
     * Our history trails the person appears on: [{page, stops: [[n, name]]}], the page's own `trail`
     * first. A stop counts when its `people` names the person.
     */
    public static function trails(array $p): array
    {
        $names = array_map([self::class, 'fold'], array_filter([$p['name'], $p['full_name'] ?? null, ...(array) ($p['also_known_as'] ?? [])]));
        $out = [];
        foreach (HistoryTrails::pages() as $slug => $t) {
            $stops = [];
            foreach (array_values($t['stops']) as $i => $s) {
                $people = array_map([self::class, 'fold'], (array) ($s['people'] ?? []));
                if (array_intersect($names, $people)) $stops[] = [$i + 1, (string) $s['name']];
            }
            if ($stops || $slug === ($p['trail'] ?? '')) $out[$slug] = ['page' => $t, 'stops' => $stops, 'own' => $slug === ($p['trail'] ?? '')];
        }
        uasort($out, fn ($a, $b) => [$b['own'], count($b['stops'])] <=> [$a['own'], count($a['stops'])]);
        return array_values($out);
    }

    /**
     * The photo of a life stop or place, with its credit, or null: its own reviewed `image`, else the listed marker's photo, else
     * the checked photo of the `photo_name` subject, else the `photo` path. Free licences only and
     * once per page (GuideHtml::startPage() must run first). Without $claim (the trip planner) it is only looked up.
     */
    public static function photo(array $item, bool $claim = true): ?array
    {
        // a reviewed photo of the place itself (tools/heroes-research/place_photos.php) before the marker plaque
        $im = $item['image'] ?? null;
        if (is_array($im) && !empty($im['src']) && preg_match('~^(CC[ -]BY(-SA)?[ -]\d|CC0|Public domain|PD\b|PD-|No restrictions)~i', trim((string) ($im['license'] ?? ''))) && GuideHtml::usable((string) $im['src']) && (!$claim || GuideHtml::claim((string) $im['src']))) {
            return [
                'src' => (string) $im['src'],
                'caption' => (string) ($im['caption'] ?? ''),
                'credit' => implode(', ', array_filter([trim((string) ($im['author'] ?? '')), trim((string) $im['license'])])) . ', via Wikimedia Commons',
                'source_url' => (string) ($im['source'] ?? ''),
            ];
        }
        $q = trim((string) ($item['marker'] ?? ''));
        if ($q !== '' && ($m = self::marker($q))) {
            $ph = HistoricalMarkers::photo($m);
            if ($ph && (!$claim || GuideHtml::claim($ph['src']))) {
                return ['src' => $ph['src'], 'caption' => $ph['alt'], 'credit' => preg_replace('~^Photo:\s*~', '', $ph['credit']), 'source_url' => (string) ($ph['source'] ?? '')];
            }
        }
        $key = trim((string) ($item['photo_name'] ?? ''));
        if ($key !== '' && ($src = self::subjectSrc($key)) && ($ph = HistoryTrails::photo($src, $claim))) return $ph;
        return HistoryTrails::photo($item['photo'] ?? null, $claim);
    }

    /** The checked photo of a `photo_name` subject key ("name|town"), or null. */
    private static function subjectSrc(string $key): ?string
    {
        static $subjects = null;
        $subjects ??= (json_decode((string) @file_get_contents(database_path('data/subject_photos.json')), true) ?: [])['place'] ?? [];
        $src = $subjects[$key] ?? null;
        return is_string($src) && $src !== '' ? $src : null;
    }

    /**
     * The page's top photo: `hero_photo` is a storage path (a checked place photo) or the Q-id of one
     * of the listed markers (its Commons photo). Claimed first, so the cards below skip it.
     */
    public static function heroPhoto(array $p): ?array
    {
        $h = trim((string) ($p['hero_photo'] ?? ''));
        if (preg_match('~^Q\d+$~', $h)) {
            $m = self::marker($h);
            $ph = $m ? HistoricalMarkers::photo($m) : null;
            if (!$ph || !GuideHtml::claim($ph['src'])) return null;
            return ['src' => $ph['src'], 'caption' => $ph['alt'], 'credit' => preg_replace('~^Photo:\s*~', '', $ph['credit']), 'source_url' => (string) ($ph['source'] ?? ''), 'marker' => $h];
        }
        return HistoryTrails::photo($h);
    }

    /**
     * A small square face for the History menu's hero list: rg-media/heroes/faces/{slug}.jpg (a few KB,
     * made by tools/heroes-research/faces.php from the portrait), else the portrait itself, else null.
     */
    public static function face(array $p): ?string
    {
        if (!self::portrait($p)) return null;
        $face = '/storage/rg-media/heroes/faces/' . $p['slug'] . '.jpg';
        return GuideHtml::usable($face) ? $face : (string) $p['portrait']['src'];
    }

    /**
     * The person's portrait (`portrait` in the page file: a checked, freely licensed picture from
     * Commons, saved by tools/heroes-research/portraits.php), or null. With $claim it is taken for
     * the page (and null when the page already shows it); without, it is only looked up.
     */
    public static function portrait(array $p, bool $claim = false): ?array
    {
        $pt = $p['portrait'] ?? null;
        if (!is_array($pt) || empty($pt['src']) || !GuideHtml::usable((string) $pt['src'])) return null;
        if ($claim && !GuideHtml::claim((string) $pt['src'])) return null;
        $lic = trim((string) ($pt['license'] ?? ''));
        return [
            'src' => (string) $pt['src'],
            'caption' => (string) ($pt['caption'] ?? $p['name']),
            'credit' => implode(', ', array_filter([trim((string) ($pt['author'] ?? '')), $lic])) . ', via Wikimedia Commons',
            'source_url' => (string) ($pt['source'] ?? ''),
        ];
    }

    /** Whether a life stop or place without a photo of its own is the one the top photo shows. */
    public static function pictured(array $item, ?array $hero): bool
    {
        if (!$hero) return false;
        if (!empty($hero['marker'])) return trim((string) ($item['marker'] ?? '')) === $hero['marker'];
        $key = trim((string) ($item['photo_name'] ?? ''));
        return in_array($hero['src'], array_filter([trim((string) ($item['image']['src'] ?? '')), trim((string) ($item['photo'] ?? '')), $key !== '' ? self::subjectSrc($key) : null]), true);
    }

    // ---- map ---------------------------------------------------------------------------------

    /**
     * The life stops in the Philippines for the map: position, number (the stop's place in the
     * whole list, abroad stops included) and the line from the mapped stop before.
     */
    public static function lifeStops(array $p): array
    {
        $out = [];
        foreach ($p['life'] as $i => $s) {
            if (self::abroad($s) || !isset($s['lat'], $s['lng']) || !is_numeric($s['lat']) || !is_numeric($s['lng'])) continue;
            [$x, $y] = HistoryTrails::project((float) $s['lat'], (float) $s['lng']);
            $out[] = [
                'i' => $i,
                'n' => $i + 1,
                'x' => $x,
                'y' => $y,
                'title' => (string) ($s['title'] ?? $s['name']),
                'name' => (string) $s['name'],
                'place' => implode(', ', array_filter([(string) ($s['town'] ?? ''), (string) ($s['province'] ?? '')])),
                'date' => (string) ($s['date'] ?? ''),
                'from' => $out ? [count($out) - 1] : [],
                'approx' => !empty($s['approx']),
            ];
        }
        return $out;
    }

    /** The places with a position, for the numbered map: [index in places => [x, y, name]]. */
    public static function placePoints(array $p): array
    {
        $out = [];
        foreach ($p['places'] as $i => $s) {
            if (!isset($s['lat'], $s['lng']) || !is_numeric($s['lat']) || !is_numeric($s['lng'])) continue;
            [$x, $y] = HistoryTrails::project((float) $s['lat'], (float) $s['lng']);
            $out[$i] = ['x' => $x, 'y' => $y, 'name' => (string) $s['name']];
        }
        return $out;
    }

    /** Words of a page's own text (reading time, Article wordCount). */
    public static function words(array $p): int
    {
        $t = (string) ($p['intro'] ?? '');
        foreach ($p['life'] as $s) $t .= ' ' . ($s['title'] ?? '') . ' ' . ($s['story'] ?? '') . ' ' . ($s['today'] ?? '');
        foreach ($p['places'] as $s) $t .= ' ' . ($s['name'] ?? '') . ' ' . ($s['what'] ?? '') . ' ' . ($s['today'] ?? '');
        foreach ($p['sections'] ?? [] as $s) $t .= ' ' . ($s['heading'] ?? '') . ' ' . ($s['body'] ?? '');
        foreach ($p['visit_tips'] ?? [] as $s) $t .= ' ' . $s;
        foreach ($p['faq'] ?? [] as $f) $t .= ' ' . ($f['q'] ?? '') . ' ' . ($f['a'] ?? '');
        return str_word_count(strip_tags($t));
    }

    /** An ISO date ("1861-06-19", "1861-06", "1861") from "19 June 1861", or null. */
    public static function iso(?string $d): ?string
    {
        $d = trim((string) $d);
        if (preg_match('~^(\d{1,2}) (January|February|March|April|May|June|July|August|September|October|November|December) (\d{4})$~', $d, $m)) {
            return $m[3] . '-' . sprintf('%02d', (int) date('n', strtotime($m[2] . ' 1 2000'))) . '-' . sprintf('%02d', (int) $m[1]);
        }
        if (preg_match('~^(January|February|March|April|May|June|July|August|September|October|November|December) (\d{4})$~', $d, $m)) {
            return $m[2] . '-' . sprintf('%02d', (int) date('n', strtotime($m[1] . ' 1 2000')));
        }
        return preg_match('~^\d{4}$~', $d) ? $d : null;
    }
}
