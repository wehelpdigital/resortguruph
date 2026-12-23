<?php

namespace App\Services;

use App\Support\GuideHtml;
use App\Support\Img;
use Illuminate\Support\Str;

/**
 * The kinds of trip the planner offers first ("What kind of trip?"): follow a history trail, a hero's
 * places, historical markers, food, beaches, nature, or a custom trip. A trail, a hero and markers also
 * fix the province. Which provinces hold the stops of each comes from database/data/trip_themes.json,
 * built by `php artisan rg:trip-themes` from the planner's own cards (TripRecommender::candidates() takes
 * seconds per province, too slow to work out on a click). The builder matches the cards the same way as
 * matches() below.
 */
class TripThemes
{
    public const FILE = 'data/trip_themes.json';

    /** The interest each kind turns on in the builder. */
    public const INTEREST = ['trail' => 'heritage', 'hero' => 'heritage', 'markers' => 'heritage', 'food' => 'food', 'beaches' => 'beaches', 'nature' => 'nature'];

    /** Kinds that pick their province themselves (the destination step is skipped). */
    public const FIXED = ['trail', 'hero', 'markers'];

    /** A province is offered for a markers trip with this many marker stops or more. */
    public const MIN_MARKERS = 3;

    private static ?array $index = null;

    /**
     * Whether a planner card belongs to a theme. A trail or hero card names the page in its tags
     * ("/trace-philippine-history/{slug}#stop-2", "/philippine-heroes/{slug}#place-1" or the page itself).
     */
    public static function matches(array $c, string $kind, string $url = ''): bool
    {
        $place = ($c['kind'] ?? '') === 'place';
        return match ($kind) {
            'trail' => self::tagged($c['trails'] ?? null, $url),
            'hero' => self::tagged($c['heroes'] ?? null, $url),
            'markers' => $place && (($c['type'] ?? '') === 'marker' || !empty($c['markers'])),
            'food' => ($c['kind'] ?? '') === 'eat' || ($place && in_array('food', (array) ($c['tags'] ?? []), true)),
            'beaches', 'nature' => $place && in_array($kind, (array) ($c['tags'] ?? []), true),
            default => false,
        };
    }

    private static function tagged(?array $tags, string $url): bool
    {
        if ($url === '') return false;
        foreach ((array) $tags as $t) {
            $u = (string) ($t['u'] ?? '');
            if ($u === $url || str_starts_with($u, $url . '#')) return true;
        }
        return false;
    }

    /** The slug a trail or hero tag points at ("/trace-philippine-history/jose-rizal-trail#stop-3"). */
    private static function slugOf(string $u, string $base): ?string
    {
        return preg_match('~^' . preg_quote($base, '~') . '/([a-z0-9-]+)(?:#|$)~', $u, $m) ? $m[1] : null;
    }

    /**
     * Counts, per province the planner covers: the theme stops of each kind, and the cards of each trail
     * and hero. Slow (every province's cards are worked out): run by rg:trip-themes.
     */
    public static function build(TripRecommender $rec, ?callable $each = null): array
    {
        $trailBase = HistoryTrails::url();
        $heroBase = Heroes::url();
        $out = [];
        foreach ($rec->destinations() as $d) {
            $p = $d['p'];
            $t = microtime(true);
            $row = ['places' => 0, 'markers' => 0, 'food' => 0, 'beaches' => 0, 'nature' => 0, 'trails' => [], 'heroes' => []];
            foreach ($rec->candidates($p) as $c) {
                if ($c['kind'] === 'place') $row['places']++;
                foreach (['markers', 'food', 'beaches', 'nature'] as $k) if (self::matches($c, $k)) $row[$k]++;
                // one count per card, however many stops of the trail it carries
                foreach (['trails' => $trailBase, 'heroes' => $heroBase] as $list => $base) {
                    $seen = [];
                    foreach ((array) ($c[$list] ?? []) as $tag) {
                        $slug = self::slugOf((string) ($tag['u'] ?? ''), $base);
                        if ($slug === null || isset($seen[$slug])) continue;
                        $seen[$slug] = true;
                        $row[$list][$slug] = ($row[$list][$slug] ?? 0) + 1;
                    }
                }
            }
            arsort($row['trails']);
            arsort($row['heroes']);
            $out[$p] = $row;
            if ($each) $each($p, $row, microtime(true) - $t);
        }
        ksort($out);
        return ['built' => now()->toDateString(), 'provinces' => $out];
    }

    public static function path(): string
    {
        return database_path(self::FILE);
    }

    /** The built index (empty until rg:trip-themes has run). */
    public static function index(): array
    {
        if (self::$index !== null) return self::$index;
        $f = self::path();
        $d = is_file($f) ? json_decode((string) file_get_contents($f), true) : null;
        return self::$index = is_array($d) ? $d : [];
    }

    /**
     * What the builder's first step shows: the trails and heroes with the provinces that hold their
     * stops (most stops first), the provinces with markers, and per province the food, beach and nature
     * stops (to sort the destinations for those trips). Only provinces in $provinces (the planner's
     * destinations) are named.
     */
    public static function forBuilder(array $provinces): array
    {
        $rows = array_intersect_key((array) (self::index()['provinces'] ?? []), array_flip($provinces));
        $provsOf = function (string $list, string $slug) use ($rows): array {
            $out = [];
            foreach ($rows as $p => $r) if (($n = (int) ($r[$list][$slug] ?? 0)) > 0) $out[] = [$p, $n];
            usort($out, fn ($a, $b) => [$b[1], $a[0]] <=> [$a[1], $b[0]]);
            return $out;
        };
        $era = [];
        foreach (HistoryTrails::groups() as $g) foreach (array_keys($g['pages']) as $slug) $era[$slug] = $g['label'];

        $trails = [];
        foreach (HistoryTrails::pages() as $slug => $tp) {
            $provs = $provsOf('trails', $slug);
            if (!$provs) continue;
            $trails[] = [
                'slug' => $slug, 't' => (string) ($tp['card_title'] ?? $tp['h1']),
                'period' => (string) ($tp['period'] ?? ''), 'era' => $era[$slug] ?? '', 'u' => HistoryTrails::url($slug),
                'img' => self::thumb((string) ($tp['hero_photo'] ?? ''), array_column((array) $tp['stops'], 'photo')),
                'provs' => $provs, 'n' => array_sum(array_column($provs, 1)),
            ];
        }
        $heroes = [];
        foreach (Heroes::pages() as $slug => $hp) {
            $provs = $provsOf('heroes', $slug);
            if (!$provs) continue;
            $pt = Heroes::portrait($hp);
            $heroes[] = [
                'slug' => $slug, 't' => (string) $hp['name'], 'short' => (string) ($hp['short_name'] ?? $hp['name']), 'years' => Heroes::years($hp),
                'role' => (string) ($hp['role'] ?? ''), 'u' => Heroes::url($slug), 'img' => $pt ? Img::best($pt['src'], 640) : '',
                'provs' => $provs, 'n' => array_sum(array_column($provs, 1)),
            ];
        }
        $markers = [];
        $counts = [];
        foreach ($rows as $p => $r) {
            // with the province's page of markers, when there is one
            $ms = Str::slug($p);
            if (($r['markers'] ?? 0) >= self::MIN_MARKERS) $markers[] = [$p, (int) $r['markers'], isset(HistoricalMarkers::provinces()[$ms]) ? HistoricalMarkers::url($ms) : ''];
            $counts[$p] = ['food' => (int) ($r['food'] ?? 0), 'beaches' => (int) ($r['beaches'] ?? 0), 'nature' => (int) ($r['nature'] ?? 0)];
        }
        usort($markers, fn ($a, $b) => [$b[1], $a[0]] <=> [$a[1], $b[0]]);
        return ['trails' => $trails, 'heroes' => $heroes, 'markers' => $markers, 'counts' => $counts];
    }

    /** The province with the most stops of a trail or hero ('trail' / 'hero'), for links from their pages. */
    public static function bestProvince(string $kind, string $slug, array $provinces): ?string
    {
        $list = $kind === 'hero' ? 'heroes' : 'trails';
        $best = null;
        foreach ((array) (self::index()['provinces'] ?? []) as $p => $r) {
            if (!in_array($p, $provinces, true) || ($n = (int) ($r[$list][$slug] ?? 0)) < 1) continue;
            if (!$best || $n > $best[1]) $best = [$p, $n];
        }
        return $best[0] ?? null;
    }

    /** A card photo: the page's own photo, else the first usable stop photo, at the smaller width. */
    private static function thumb(string $src, array $more): string
    {
        foreach (array_merge([$src], $more) as $s) {
            $s = trim((string) $s);
            if ($s !== '' && GuideHtml::usable($s)) return Img::best($s, 640);
        }
        return '';
    }
}
