<?php

namespace App\Services;

use App\Support\ContentDates;
use App\Support\GuideHtml;

/**
 * Historical markers of the Philippines (/philippine-historical-markers): every extant marker of the
 * National Historical Commission of the Philippines (and the National Historical Institute before it)
 * that Wikidata maps, the data the Encyclopedia of Philippine Heritage map uses.
 *
 * Data (tools/markers, brief MARKERS.md):
 *   database/data/markers/index.json            every marker, light (map, lists, slugs), build.php
 *   database/data/markers/provinces/{slug}.json the full records of a province (inscriptions...)
 *   database/data/markers/written/{qid}.json    the researched write-up of a marker (apply.php)
 *
 * A marker page with a write-up is indexed and in the sitemap; one with the inscription only is
 * `noindex, follow` until it is researched.
 */
class HistoricalMarkers
{
    public const PATH = 'philippine-historical-markers';
    public const ABROAD = 'outside-the-philippines';
    /** The photo of the header's Things to Do card (under storage/rg-media). */
    public const MENU_PHOTO = 'markers/q44807646.jpg';
    /** Its province (the Fall of Bataan marker), whose pages show that photo or its thumbnail, and the card's photo there. */
    public const MENU_PHOTO_PROVINCE = 'bataan';
    public const MENU_PHOTO_ALT = 'markers/q24733593.jpg';
    /** The marker whose photo heads the hub (Ang Basilika ng Taal, 1986). */
    public const HUB_HERO = 'Q24733593';

    private static ?array $index = null;
    private static array $prov = [];
    private static ?array $written = null;
    private static array $writeCache = [];

    public static function dir(): string
    {
        return database_path('data/markers');
    }

    public static function index(): array
    {
        if (self::$index === null) {
            $f = self::dir() . '/index.json';
            self::$index = is_file($f) ? (json_decode((string) file_get_contents($f), true) ?: []) : [];
        }
        return self::$index;
    }

    /** slug => ['name', 'region', 'count'] */
    public static function provinces(): array
    {
        return self::index()['provinces'] ?? [];
    }

    /** Every marker (light records), in province, town and name order. */
    public static function all(): array
    {
        return self::index()['markers'] ?? [];
    }

    public static function count(): int
    {
        return (int) (self::index()['count'] ?? 0);
    }

    /** The full records of a province, keyed by Wikidata id. */
    public static function inProvince(string $prov): array
    {
        if (!isset(self::$prov[$prov])) {
            $f = self::dir() . '/provinces/' . basename($prov) . '.json';
            self::$prov[$prov] = is_file($f) ? (json_decode((string) file_get_contents($f), true) ?: []) : [];
        }
        return self::$prov[$prov];
    }

    /** The Things to Do menu card photo, never one the page itself shows. */
    public static function menuPhoto(): string
    {
        $path = '/' . trim(request()->path(), '/');
        if (str_starts_with($path . '/', self::url(self::MENU_PHOTO_PROVINCE) . '/')) return self::MENU_PHOTO_ALT;
        return \App\Support\GuideHtml::seen('/storage/' . self::MENU_PHOTO) ? self::MENU_PHOTO_ALT : self::MENU_PHOTO;
    }

    public static function find(string $prov, string $slug): ?array
    {
        foreach (self::inProvince($prov) as $m) if (($m['slug'] ?? '') === $slug) return $m;
        return null;
    }

    /** Where a marker page moved to ("province/slug"), when a rebuild corrected its province. */
    public static function movedTo(string $prov, string $slug): ?string
    {
        $to = self::index()['moved'][$prov . '/' . $slug] ?? null;
        return is_string($to) ? $to : null;
    }

    /** Wikidata ids with a researched write-up (verdict ok). */
    public static function writtenIds(): array
    {
        if (self::$written === null) {
            self::$written = [];
            foreach (glob(self::dir() . '/written/*.json') ?: [] as $f) self::$written[basename($f, '.json')] = true;
        }
        return self::$written;
    }

    public static function isWritten(string $qid): bool
    {
        return isset(self::writtenIds()[$qid]);
    }

    /** The write-up of a marker, normalised, or null. */
    public static function written(string $qid): ?array
    {
        if (array_key_exists($qid, self::$writeCache)) return self::$writeCache[$qid];
        $f = self::dir() . '/written/' . basename($qid) . '.json';
        $w = is_file($f) ? json_decode((string) file_get_contents($f), true) : null;
        if (!is_array($w) || ($w['verdict'] ?? 'ok') !== 'ok') return self::$writeCache[$qid] = null;
        $str = fn ($v) => is_string($v) ? trim($v) : '';
        $sections = [];
        foreach ((array) ($w['sections'] ?? []) as $s) {
            if (is_array($s) && $str($s['body'] ?? '') !== '') $sections[] = ['heading' => $str($s['heading'] ?? ''), 'body' => $str($s['body'])];
        }
        // optional: 'lead' (heading, body, and optional points {label: text} and photo {src, alt}), a short answer
        // above the inscription, and 'faq' ([{q, a}])
        $lead = is_array($w['lead'] ?? null) && $str($w['lead']['heading'] ?? '') !== '' && $str($w['lead']['body'] ?? '') !== ''
            ? ['heading' => $str($w['lead']['heading']), 'body' => $str($w['lead']['body']),
                'points' => array_filter(array_map($str, (array) ($w['lead']['points'] ?? []))),
                'photo' => $str($w['lead']['photo']['src'] ?? '') !== '' ? ['src' => $str($w['lead']['photo']['src']), 'alt' => $str($w['lead']['photo']['alt'] ?? '')] : null] : null;
        $faq = [];
        foreach ((array) ($w['faq'] ?? []) as $q) {
            if (is_array($q) && $str($q['q'] ?? '') !== '' && $str($q['a'] ?? '') !== '') $faq[] = ['q' => $str($q['q']), 'a' => $str($q['a'])];
        }
        return self::$writeCache[$qid] = [
            'title_en' => $str($w['title_en'] ?? ''),
            // optional: the search title and description, when the ones made from the title and summary will not do
            'meta_title' => $str($w['meta_title'] ?? ''),
            'meta_description' => $str($w['meta_description'] ?? ''),
            'summary' => $str($w['summary'] ?? ''),
            'lead' => $lead,
            'translation' => $str($w['translation'] ?? ''),
            'sections' => $sections,
            'visit_heading' => $str($w['visit_heading'] ?? ''),
            'visit' => $str($w['visit'] ?? ''),
            'faq' => $faq,
            'sources' => array_values(array_filter((array) ($w['sources'] ?? []), fn ($u) => is_string($u) && preg_match('~^https?://~', $u))),
            'checked' => $str($w['checked'] ?? ''),
            'modified' => ContentDates::modified($f),
            'published' => ContentDates::published($f),
        ];
    }

    public static function url(?string $prov = null, ?string $slug = null): string
    {
        return '/' . self::PATH . ($prov ? '/' . $prov : '') . ($prov && $slug ? '/' . $slug : '');
    }

    /** The page's English name: the researched title, else the Wikidata name. */
    public static function title(array $m, ?array $w = null): string
    {
        return ($w['title_en'] ?? '') !== '' ? $w['title_en'] : (string) $m['name'];
    }

    /**
     * What tells a marker from another marker whose page has the same title (two plaques at one church, cast in
     * 1953 and 2024): its year, else its language. '' when no other marker shares the title.
     */
    public static function twinTag(array $m, string $title): string
    {
        $others = array_values(array_filter(self::titleTwins()[mb_strtolower(trim($title))] ?? [], fn ($t) => $t['qid'] !== ($m['qid'] ?? '')));
        if (!$others) return '';
        $year = self::year($m['date'] ?? null);
        if ($year !== '' && !in_array($year, array_column($others, 'year'), true)) return $year;
        $lang = ['tl' => 'Tagalog', 'en' => 'English', 'es' => 'Spanish', 'ceb' => 'Cebuano', 'ilo' => 'Ilocano', 'hil' => 'Hiligaynon', 'pam' => 'Kapampangan', 'bik' => 'Bikol', 'war' => 'Waray'][$m['lang'] ?? ''] ?? '';
        if ($lang !== '' && !in_array($m['lang'], array_column($others, 'lang'), true)) return $lang;
        return $year;
    }

    /** Page titles (lower case) that more than one marker has: title => [['qid', 'year', 'lang']]. */
    private static function titleTwins(): array
    {
        return array_filter(self::titleIndex(), fn ($v) => count($v) > 1);
    }

    /**
     * Whether the page title of another marker starts with $cut: a long title cut short ("The Mansion, Baguio")
     * must still name only this marker.
     */
    public static function titleClash(string $cut, string $qid): bool
    {
        $cut = mb_strtolower(trim($cut));
        foreach (self::titleIndex() as $t => $list) {
            if (!str_starts_with($t, $cut)) continue;
            foreach ($list as $o) if ($o['qid'] !== $qid) return true;
        }
        return false;
    }

    /** Every marker's page title (lower case): title => [['qid', 'year', 'lang']]. */
    private static function titleIndex(): array
    {
        static $index = null;
        if ($index !== null) return $index;
        $build = function () {
            $map = [];
            foreach (self::all() as $m) {
                if (empty($m['qid'])) continue;
                $w = self::isWritten($m['qid']) ? self::written($m['qid']) : null;
                $map[mb_strtolower(trim(self::title($m, $w)))][] = ['qid' => $m['qid'], 'year' => self::year($m['date'] ?? null), 'lang' => (string) ($m['lang'] ?? '')];
            }
            return $map;
        };
        // keyed by the index and write-up folder times: a rebuild or a new write-up is picked up
        $sig = md5(@filemtime(self::dir() . '/index.json') . ':' . @filemtime(self::dir() . '/written') . ':' . count(self::writtenIds()));
        try {
            return $index = \Illuminate\Support\Facades\Cache::remember('rg.marker_titles.v1.' . $sig, 86400 * 30, $build);
        } catch (\Throwable $e) {
            return $index = $build();
        }
    }

    /** The title cast on the plaque (first language), when it differs from the page title. */
    public static function plaqueTitle(array $m, string $pageTitle): ?string
    {
        $t = (string) ($m['titles'][0]['text'] ?? '');
        return $t !== '' && mb_strtolower($t) !== mb_strtolower($pageTitle) ? $t : null;
    }

    /** "Malolos, Bulacan" / "Ermita, Manila" / "Paris, France". */
    public static function place(array $m): string
    {
        if (($m['province'] ?? '') === self::ABROAD) return trim(implode(', ', array_filter([$m['town'] ?? null, $m['country'] ?? null])), ', ');
        $prov = $m['province_name'] ?? (self::provinces()[$m['province']]['name'] ?? '');
        $town = $m['town'] ?? null;
        if ($prov === 'Metro Manila') return $town ? $town . ', Metro Manila' : 'Metro Manila';
        return implode(', ', array_filter([$town, $prov]));
    }

    /** 2025-03-17 -> 17 March 2025, 2025-03 -> March 2025, 2025 -> 2025. */
    public static function dateLabel(?string $d): string
    {
        if (!$d) return '';
        if (preg_match('~^(\d{4})-(\d\d)-(\d\d)$~', $d, $m)) return (int) $m[3] . ' ' . date('F', mktime(0, 0, 0, (int) $m[2], 1)) . ' ' . $m[1];
        if (preg_match('~^(\d{4})-(\d\d)$~', $d, $m)) return date('F', mktime(0, 0, 0, (int) $m[2], 1)) . ' ' . $m[1];
        return $d;
    }

    public static function year(?string $d): string
    {
        return $d ? substr($d, 0, 4) : '';
    }

    /** The marker's photo, when its file is there: src, thumb (200 px, for lists), alt, credit line, file page, licence. */
    public static function photo(array $m, ?string $title = null): ?array
    {
        $p = $m['photo'] ?? null;
        if (!is_array($p) || empty($p['src']) || !GuideHtml::usable($p['src'])) return null;
        $title ??= (string) $m['name'];
        $thumb = str_replace('/rg-media/markers/', '/rg-media/markers/thumbs/', $p['src']);
        // Commons artists often start with "Photo:" themselves
        $p['author'] = trim((string) preg_replace('~^\s*Photo:\s*~i', '', (string) ($p['author'] ?? ''))) ?: 'Unknown author';
        // year ranges and asides in Commons author names read with a hyphen, not a long dash
        $p['author'] = (string) preg_replace(['~(\d)\s*[\x{2013}\x{2014}]\s*(\d)~u', '~\s*[\x{2013}\x{2014}]\s*~u'], ['$1-$2', ', '], $p['author']);
        return $p + [
            'thumb' => GuideHtml::usable($thumb) ? $thumb : $p['src'],
            'alt' => ($p['kind'] ?? '') === 'vicinity' ? 'The site of the ' . $title . ' historical marker, ' . self::place($m) : 'The ' . $title . ' historical marker, ' . self::place($m),
            'credit' => 'Photo: ' . ($p['author'] ?? 'Unknown author') . ', ' . ($p['license'] ?? '') . ', via Wikimedia Commons',
        ];
    }

    /** ImageObject for JSON-LD. */
    public static function imageObject(array $photo): array
    {
        return array_filter([
            '@type' => 'ImageObject',
            'url' => url($photo['src']),
            'contentUrl' => url($photo['src']),
            'caption' => $photo['alt'] ?? null,
            'creditText' => $photo['author'] ?? null,
            'creator' => !empty($photo['author']) ? ['@type' => 'Person', 'name' => $photo['author']] : null,
            'license' => ($photo['license_url'] ?? '') !== '' ? $photo['license_url'] : null,
            'acquireLicensePage' => $photo['source'] ?? null,
        ]);
    }

    /** Distance in km. */
    public static function km(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $r = 6371;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;
        return 2 * $r * asin(min(1, sqrt($a)));
    }

    /** The nearest other markers (light records + km), closest first. */
    public static function nearby(array $m, int $n = 6, float $maxKm = 60): array
    {
        $out = [];
        foreach (self::all() as $o) {
            if ($o['qid'] === $m['qid']) continue;
            $d = self::km((float) $m['lat'], (float) $m['lng'], (float) $o['lat'], (float) $o['lng']);
            if ($d <= $maxKm) $out[] = $o + ['km' => $d];
        }
        usort($out, fn ($a, $b) => $a['km'] <=> $b['km']);
        return array_slice($out, 0, $n);
    }

    /** Provinces grouped by region (north to south), the markers abroad last. */
    public static function byRegion(): array
    {
        $order = [];
        foreach (HistoryTrails::map()['provinces'] ?? [] as $pr) {
            $r = (string) ($pr['region'] ?? '');
            $order[$r] = min($order[$r] ?? INF, (float) $pr['c'][1]);
        }
        $groups = [];
        foreach (self::provinces() as $slug => $p) {
            $r = $slug === self::ABROAD ? 'Outside the Philippines' : ((string) ($p['region'] ?? '') ?: 'Other');
            $groups[$r][$slug] = $p;
        }
        uksort($groups, fn ($a, $b) => ($order[$a] ?? 1e9) <=> ($order[$b] ?? 1e9));
        foreach ($groups as &$g) uasort($g, fn ($a, $b) => strcmp($a['name'], $b['name']));
        return $groups;
    }

    /** The pins of a map: [x, y, name, place, url, year, written, photo] per marker with a position. */
    public static function pins(?string $prov = null): array
    {
        $provs = self::provinces();
        $w = self::writtenIds();
        $out = [];
        foreach (self::all() as $m) {
            if ($m['x'] === null || ($prov !== null && $m['province'] !== $prov)) continue;
            $pn = $provs[$m['province']]['name'] ?? '';
            $out[] = [
                round((float) $m['x'], 2), round((float) $m['y'], 2), (string) $m['name'],
                $pn === 'Metro Manila' ? trim(($m['town'] ?? '') . ', Metro Manila', ', ') : implode(', ', array_filter([$m['town'], $pn])),
                self::url($m['province'], $m['slug']), self::year($m['date']), isset($w[$m['qid']]) ? 1 : 0, (string) ($m['photo'] ?? ''),
            ];
        }
        return $out;
    }

    /** Newest change of the data or a write-up (sitemap lastmod of the hub). */
    public static function modified(): ?int
    {
        $t = [];
        $f = self::dir() . '/index.json';
        if (is_file($f)) $t[] = ContentDates::modified($f);
        foreach (array_keys(self::writtenIds()) as $q) $t[] = ContentDates::modified(self::dir() . "/written/$q.json");
        $t = array_filter($t);
        return $t ? max($t) : null;
    }

    /** A province page is indexed when it lists at least three markers or a researched one. */
    public static function provinceIndexable(string $prov): bool
    {
        if (($p = self::provinces()[$prov] ?? null) === null) return false;
        if ($p['count'] >= 3) return true;
        foreach (self::all() as $m) if ($m['province'] === $prov && self::isWritten($m['qid'])) return true;
        return false;
    }

    /** Paragraphs of plain text (blank lines between them) as <p> elements, escaped. */
    public static function paras(string $t): string
    {
        $out = '';
        foreach (preg_split("~\n\s*\n~", trim($t)) as $p) {
            $p = trim($p);
            if ($p !== '') $out .= '<p>' . nl2br(e($p), false) . '</p>';
        }
        return $out;
    }
}
