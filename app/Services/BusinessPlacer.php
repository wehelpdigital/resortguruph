<?php

namespace App\Services;

use App\Models\RgBusiness;
use App\Models\RgBusinessPlacement;
use App\Support\KeywordPlaces;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Where a published business is recommended (rg_business_placements):
 *  - keyword pages: the published SEO pages near it (same town, same province, or within PAGE_KM) whose topic
 *    fits what it offers. Claude picks among them with a score and a reason (BusinessAi::place); without a key,
 *    or when the call fails, the rules in rules() do it.
 *  - trip builder: whether travelers would add it as a stop, and for which towns (its own and close ones).
 * Runs after each save (deferred, App\Services\BusinessPublisher) and every night (rg:place-businesses); a run is
 * skipped when nothing it reads changed. Placements an admin removed stay removed.
 */
class BusinessPlacer
{
    /** Pages farther than this (km) are not candidates, unless in the same province. */
    public const PAGE_KM = 30;

    /** Towns this close (km, same province) may offer the business in the trip builder too. */
    public const TRIP_KM = 15;

    public const MIN_SCORE = 50;
    public const MAX_PAGES = 12;

    /** How well a page topic fits each business type (1 = exactly what the page is about). */
    public const FIT = [
        'resort' => ['stay' => 1.0, 'guide' => 0.8, 'tour' => 0.5],
        'hotel' => ['stay' => 1.0, 'guide' => 0.75],
        'inn' => ['stay' => 1.0, 'guide' => 0.75],
        'restaurant' => ['eat' => 1.0, 'guide' => 0.8],
        'cafe' => ['eat' => 1.0, 'guide' => 0.75],
        'food_stall' => ['eat' => 1.0, 'guide' => 0.75],
        'pasalubong' => ['shop' => 1.0, 'guide' => 0.85, 'eat' => 0.6],
        'store' => ['shop' => 1.0, 'guide' => 0.6],
        'tour' => ['tour' => 1.0, 'guide' => 0.9, 'stay' => 0.4],
        'activity' => ['tour' => 1.0, 'guide' => 0.9],
        'transport' => ['guide' => 0.6, 'tour' => 0.5],
        'spa' => ['guide' => 0.6, 'stay' => 0.5],
        'other' => ['guide' => 0.6],
    ];

    /** Types travelers add as stops in the trip builder (the fallback rules; the AI decides with a key). */
    public const TRIP_TYPES = ['resort', 'hotel', 'inn', 'restaurant', 'cafe', 'food_stall', 'pasalubong', 'tour', 'activity', 'spa'];

    public const TOPIC_LABEL = ['stay' => 'places to stay', 'eat' => 'where to eat', 'guide' => 'things to do', 'shop' => 'shopping and pasalubong', 'tour' => 'tours and activities', 'other' => 'travel tips'];

    public function __construct(private TravelGeo $geo, private PlaceLocator $locator, private BusinessAi $ai)
    {
    }

    // ------------------------------------------------------------------ the pages and where they are

    /** Every published keyword page with a place: id => [id, slug, title, topic, scope, prov, town_key, ll, label, views]. */
    public function pageIndex(): array
    {
        return Cache::remember('biz_page_geo_v1', 43200, fn () => $this->buildPageIndex());
    }

    public static function forgetPageIndex(): void
    {
        Cache::forget('biz_page_geo_v1');
    }

    public function buildPageIndex(): array
    {
        $kp = KeywordPlaces::index()['pages'] ?? [];
        $out = [];
        DB::table('rg_seo_pages as p')->join('rg_keywords as k', 'k.id', '=', 'p.keyword_id')
            ->where('p.is_published', true)
            // a twin page that names another page as canonical is not a target (its canonical one is)
            ->where(fn ($q) => $q->whereNull('p.canonical_url')->orWhere('p.canonical_url', ''))
            ->orderBy('p.id')
            ->select(['p.id', 'p.slug', 'p.h1', 'p.title', 'p.pageviews_30d', 'k.phrase'])
            ->chunk(500, function ($rows) use (&$out, $kp) {
                foreach ($rows as $r) {
                    $row = $this->pageGeo((array) $r, $kp[$r->slug] ?? null);
                    if ($row) $out[(int) $r->id] = $row;
                }
            });
        return $out;
    }

    /** Topic and place of one page: from the keyword-places index when it has the page, else from its H1 or phrase. */
    public function pageGeo(array $r, ?string $kpKey): ?array
    {
        $title = trim((string) ($r['h1'] ?: $r['title'] ?: $r['phrase']));
        $topic = self::topic(($r['phrase'] ?? '') . ' ' . $title);
        $loc = null;
        if ($kpKey && preg_match('~^(stay|eat)\|[^|]*\|(town|prov|site):(.+)$~', $kpKey, $m)) {
            $topic = $m[1];
            if ($m[2] === 'town' && str_contains($m[3], '|')) {
                [$prov, $tk] = explode('|', $m[3], 2);
                $t = $this->geo->town($prov, $tk);
                if ($t && !empty($t['ll'])) $loc = ['ll' => $t['ll'], 'scope' => 'town', 'prov' => $prov, 'town_key' => $prov . '|' . $t['k'], 'label' => $t['n']];
            } elseif ($m[2] === 'prov') {
                $p = $this->geo->province($m[3]);
                if ($p && !empty($p['ll'])) $loc = ['ll' => $p['ll'], 'scope' => 'prov', 'prov' => $m[3], 'town_key' => null, 'label' => $m[3]];
            }
        }
        if (!$loc) {
            $place = null;
            foreach ([$title, (string) ($r['phrase'] ?? '')] as $text) {
                if (preg_match('~\b(?:in|at|near|around)\s+(?:the\s+)?(.+?)\s*$~i', $text, $m)) { $place = $m[1]; break; }
            }
            $hit = $place ? $this->locator->locate($place) : null;
            if ($hit && !empty($hit['ll'])) {
                $scope = $hit['level'] === 'province' ? 'prov' : ($hit['level'] === 'site' ? 'site' : 'town');
                $tk = str_starts_with((string) $hit['key'], 'town:') ? substr((string) $hit['key'], 5) : null;
                $loc = ['ll' => array_map('floatval', $hit['ll']), 'scope' => $scope, 'prov' => $hit['prov'] ?? null, 'town_key' => $tk, 'label' => $hit['label']];
            }
        }
        if (!$loc) return null;
        return ['id' => (int) $r['id'], 'slug' => (string) $r['slug'], 'title' => $title, 'topic' => $topic, 'views' => (int) ($r['pageviews_30d'] ?? 0)] + $loc;
    }

    /** What a page is about, from its words. */
    public static function topic(string $text): string
    {
        $t = mb_strtolower($text);
        if (preg_match('~\b(tourist spots?|things to do|what to do|places to (visit|go|see)|itinerary|travel guide|attractions?|day trips?|sightseeing)\b~', $t)) return 'guide';
        if (preg_match('~\b(restaurants?|food|foods|eat|eats|eating|cafes?|coffee|dining|buffet|grill|seafood|lechon|samgyup\w*|pizza|ramen|breakfast|brunch|lunch|dinner|bakery|bakeries|desserts?|milk ?tea|bars?|carinderia|kainan|unli\w*)\b~', $t)) return 'eat';
        if (preg_match('~\b(resorts?|hotels?|inns?|airbnb|staycation|accommodations?|transient|homestays?|villas?|glamping|camping|lodges?|hostels?|beach ?house|private pool|where to stay|apartelle|pension)\b~', $t)) return 'stay';
        if (preg_match('~\b(pasalubong|souvenirs?|markets?|shops?|shopping|malls?)\b~', $t)) return 'shop';
        if (preg_match('~\b(tours?|island hopping|diving|dive|snorkel\w*|surf\w*|hiking|hike|trek\w*|adventures?|zipline|kayak\w*|canyoneering|activities)\b~', $t)) return 'tour';
        return 'other';
    }

    // ------------------------------------------------------------------ where the business is

    /** [lat, lng] of the business: its map pin, else its town. */
    public function pointOf(RgBusiness $b): ?array
    {
        if ($b->lat !== null && $b->lng !== null && ($b->lat != 0 || $b->lng != 0)) return [(float) $b->lat, (float) $b->lng];
        $t = $this->townOf($b);
        return $t['ll'] ?? null;
    }

    public function townOf(RgBusiness $b): ?array
    {
        if ($b->town_key && str_contains($b->town_key, '|')) {
            [$p, $k] = explode('|', $b->town_key, 2);
            if ($t = $this->geo->town($p, $k)) return $t;
        }
        return $b->town ? $this->geo->findTown($b->town, $b->province) : null;
    }

    // ------------------------------------------------------------------ candidates and the rules

    /** Pages near the business, the closest and best-fitting first: id => page row + km, geo (town|near|province|nearby). */
    public function candidates(RgBusiness $b, int $limit = 40): array
    {
        $ll = $this->pointOf($b);
        $out = [];
        foreach ($this->pageIndex() as $id => $p) {
            $km = ($ll && !empty($p['ll'])) ? round(TravelGeo::km($ll, $p['ll']), 1) : null;
            $sameProv = $p['prov'] && $b->province && $p['prov'] === $b->province;
            if ($p['scope'] === 'town' && $p['town_key'] && $b->town_key && $p['town_key'] === $b->town_key) $geo = 'town';
            elseif ($p['scope'] === 'site' && $km !== null && $km <= 8) $geo = 'near';
            elseif ($p['scope'] === 'prov' && $sameProv) $geo = 'province';
            elseif ($p['scope'] !== 'prov' && $km !== null && $km <= self::PAGE_KM) $geo = 'nearby';
            elseif ($sameProv && $p['scope'] !== 'prov' && $km !== null && $km <= self::PAGE_KM * 2) $geo = 'nearby';
            else continue;
            $out[$id] = $p + ['km' => $km, 'geo' => $geo, 'rule' => $this->ruleScore($b, $p + ['km' => $km, 'geo' => $geo])];
        }
        uasort($out, fn ($a, $c) => [$c['rule'], $c['geo'] === 'town', -($a['km'] ?? 99), $c['views']] <=> [$a['rule'], $a['geo'] === 'town', -($c['km'] ?? 99), $a['views']]);
        return array_slice($out, 0, $limit, true);
    }

    /** The fallback score of one candidate page (0 when the topic does not fit). */
    public function ruleScore(RgBusiness $b, array $p): int
    {
        $fit = self::FIT[$b->type][$p['topic']] ?? 0;
        if ($fit <= 0) return 0;
        $km = $p['km'] ?? null;
        $geo = match ($p['geo']) {
            'town' => 100,
            'near' => $km !== null && $km <= 3 ? 95 : 80,
            'province' => 70,
            default => $km === null ? 0 : max(0, 85 - 2 * $km),
        };
        return (int) round($geo * $fit);
    }

    /** Placements by the rules: [target rows], trip fit, trip reason. */
    public function rules(RgBusiness $b, array $cands): array
    {
        $rows = [];
        foreach ($cands as $p) {
            if ($p['rule'] < self::MIN_SCORE) continue;
            $rows[] = $this->pageRow($p, $p['rule'], $this->ruleReason($b, $p), 'rules');
            if (count($rows) >= self::MAX_PAGES) break;
        }
        $fit = in_array($b->type, self::TRIP_TYPES, true);
        $towns = $fit ? array_slice($this->nearbyTowns($b), 0, 5) : [];
        foreach ($towns as $t) {
            $rows[] = $this->tripRow($b, $t, $t['km'] <= 1 ? 85 : max(50, (int) round(70 - 2 * $t['km'])),
                $t['km'] <= 1 ? 'Offered as a stop to travelers planning a trip through ' . $t['name'] . '.' : 'Offered to travelers planning a trip through ' . $t['name'] . ', about ' . self::kmLabel($t['km']) . ' away.', 'rules');
        }
        $reason = $fit ? 'Travelers often add a ' . mb_strtolower($b->typeLabel()) . ' as a stop on a trip.' : 'A ' . mb_strtolower($b->typeLabel()) . ' is not usually a stop on a trip, so it shows on guide pages only.';
        return [$rows, $fit && $towns, $reason];
    }

    private function ruleReason(RgBusiness $b, array $p): string
    {
        $where = $p['label'] ?? 'this area';
        $topic = self::TOPIC_LABEL[$p['topic']] ?? 'travel tips';
        return match ($p['geo']) {
            'town' => 'In ' . $where . ', the town this guide covers, and the guide is about ' . $topic . '.',
            'near' => 'Close to ' . $where . ' (' . self::kmLabel((float) $p['km']) . '), on a guide about ' . $topic . '.',
            'province' => 'In ' . $where . ', the province this guide covers, and the guide is about ' . $topic . '.',
            default => 'About ' . self::kmLabel((float) $p['km']) . ' from ' . $where . ', on a guide about ' . $topic . '.',
        };
    }

    public static function kmLabel(float $km): string
    {
        return $km < 1 ? 'less than a kilometer' : (round($km) == 1 ? '1 km' : round($km) . ' km');
    }

    /** The business's own town first, then towns of the same province within TRIP_KM: [key, name, km]. */
    public function nearbyTowns(RgBusiness $b): array
    {
        $own = $this->townOf($b);
        $ll = $this->pointOf($b);
        if (!$b->province || !$ll) return [];
        $out = [];
        if ($own) $out[$b->province . '|' . $own['k']] = ['key' => $b->province . '|' . $own['k'], 'name' => $own['n'], 'km' => 0.0];
        foreach ($this->geo->townsOf($b->province) as $k => $t) {
            $key = $b->province . '|' . $k;
            if (isset($out[$key]) || empty($t['ll'])) continue;
            $km = round(TravelGeo::km($ll, $t['ll']), 1);
            if ($km <= self::TRIP_KM) $out[$key] = ['key' => $key, 'name' => $t['n'], 'km' => $km];
        }
        $list = array_values($out);
        usort($list, fn ($a, $c) => $a['km'] <=> $c['km']);
        return $list;
    }

    private function pageRow(array $p, int $score, string $reason, string $source): array
    {
        return ['target_type' => 'page', 'target_key' => 'page:' . $p['id'], 'page_id' => $p['id'], 'page_slug' => $p['slug'], 'province' => $p['prov'],
            'town_key' => $p['town_key'], 'label' => mb_substr($p['title'], 0, 200), 'score' => $score, 'reason' => mb_substr($reason, 0, 255), 'source' => $source,
            'distance_km' => $p['km']];
    }

    private function tripRow(RgBusiness $b, array $t, int $score, string $reason, string $source): array
    {
        return ['target_type' => 'trip', 'target_key' => 'trip:' . $t['key'], 'page_id' => null, 'page_slug' => null, 'province' => $b->province,
            'town_key' => $t['key'], 'label' => 'Trip builder: ' . $t['name'], 'score' => $score, 'reason' => mb_substr($reason, 0, 255), 'source' => $source,
            'distance_km' => $t['km']];
    }

    // ------------------------------------------------------------------ the run

    /**
     * Place one business (skipped when it is not published, or nothing it reads changed since the last run).
     *
     * @return array{status: string, source?: string, pages?: int, towns?: int}
     */
    public function place(RgBusiness $b, bool $force = false): array
    {
        if (!$b->isPublished()) return ['status' => 'not published'];
        $cands = $this->candidates($b);
        $hash = sha1(json_encode([$b->name, $b->type, $b->short_description, $b->description, $b->town_key, $b->lat, $b->lng,
            (array) $b->amenities, $b->products()->pluck('name')->all(), array_keys($cands), $this->ai->enabled()]));
        if (!$force && $b->placement_hash === $hash && $b->placed_at) return ['status' => 'unchanged'];

        $ai = $this->ai->enabled() ? $this->askAi($b, $cands) : null;
        if ($ai) {
            [$rows, $tripFit, $tripReason] = $ai;
            $source = 'ai';
        } else {
            [$rows, $tripFit, $tripReason] = $this->rules($b, $cands);
            $source = 'rules';
        }
        $this->save($b, $rows);
        $b->forceFill(['trip_fit' => (bool) $tripFit, 'trip_reason' => mb_substr($tripReason, 0, 255), 'placement_source' => $source,
            'placement_hash' => $hash, 'placed_at' => now()])->saveQuietly();
        BusinessRecs::flush();
        $pages = count(array_filter($rows, fn ($r) => $r['target_type'] === 'page'));
        return ['status' => 'placed', 'source' => $source, 'pages' => $pages, 'towns' => count($rows) - $pages];
    }

    /** Claude's placement, checked against the candidates; null when the AI is off or failed. */
    private function askAi(RgBusiness $b, array $cands): ?array
    {
        $towns = array_slice($this->nearbyTowns($b), 0, 12);
        $pages = array_map(fn ($p) => ['id' => $p['id'], 'title' => $p['title'], 'topic' => self::TOPIC_LABEL[$p['topic']] ?? $p['topic'],
            'place' => $p['label'], 'km' => $p['km']], array_values($cands));
        $res = $this->ai->place($b, app(BusinessCheck::class)->brief($b), $pages, array_map(fn ($t) => ['key' => $t['key'], 'name' => $t['name'], 'km' => $t['km']], $towns));
        if (!$res) return null;
        $rows = [];
        $seen = [];
        foreach ($res['pages'] as $p) {
            $c = $cands[$p['id']] ?? null;
            if (!$c || isset($seen[$p['id']]) || $p['score'] < 40) continue;
            $seen[$p['id']] = true;
            $rows[] = $this->pageRow($c, $p['score'], $p['reason'] ?: $this->ruleReason($b, $c), 'ai');
            if (count($rows) >= self::MAX_PAGES + 3) break;
        }
        $byKey = [];
        foreach ($towns as $t) $byKey[$t['key']] = $t;
        $tripFit = (bool) $res['trip']['fit'];
        if ($tripFit) {
            $keys = array_values(array_unique(array_filter($res['trip']['towns'], fn ($k) => isset($byKey[$k]))));
            if ($towns && $towns[0]['km'] <= 1 && !in_array($towns[0]['key'], $keys, true)) array_unshift($keys, $towns[0]['key']);
            foreach (array_slice($keys, 0, 6) as $k) {
                $t = $byKey[$k];
                $rows[] = $this->tripRow($b, $t, $t['km'] <= 1 ? 85 : max(50, (int) round(70 - 2 * $t['km'])),
                    ($res['trip']['reason'] ?: 'Offered as a stop to travelers planning a trip') . ($t['km'] <= 1 ? '' : ' (' . $t['name'] . ', about ' . self::kmLabel($t['km']) . ' away)'), 'ai');
            }
        }
        return [$rows, $tripFit && array_filter($rows, fn ($r) => $r['target_type'] === 'trip'), $res['trip']['reason'] ?: ''];
    }

    /** Write the placements: update what is there, add what is new, drop what is gone; removed ones stay removed. */
    public function save(RgBusiness $b, array $rows): void
    {
        DB::transaction(function () use ($b, $rows) {
            $existing = RgBusinessPlacement::where('business_id', $b->id)->get()->keyBy('target_key');
            $keep = [];
            foreach ($rows as $r) {
                $keep[$r['target_key']] = true;
                $old = $existing[$r['target_key']] ?? null;
                if ($old && $old->status === 'removed') continue;
                if ($old) $old->fill($r)->save();
                else RgBusinessPlacement::create($r + ['business_id' => $b->id, 'status' => 'active']);
            }
            $gone = $existing->filter(fn ($p) => $p->status === 'active' && !isset($keep[$p->target_key]))->pluck('id');
            if ($gone->isNotEmpty()) RgBusinessPlacement::whereIn('id', $gone)->delete();
        });
    }
}
