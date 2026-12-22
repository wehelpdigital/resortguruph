<?php

namespace App\Services;

use App\Models\RgBusiness;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * The free recommendations shown to visitors: "Recommended near {place}" on a keyword page, and the local
 * businesses the trip builder offers for a province. Published businesses only, best score first; businesses
 * with similar scores (the same band of 10) take turns at the top, so no one profile always leads.
 * One query per page, cached for 10 minutes; any placement or business change flushes the cache (flush()).
 * Never mixed with sponsored or paid listings.
 */
class BusinessRecs
{
    public const CARD_COLUMNS = ['b.id', 'b.slug', 'b.name', 'b.type', 'b.short_description', 'b.town', 'b.province', 'b.town_key', 'b.lat', 'b.lng',
        'b.cover_path', 'b.logo_path', 'b.price_range'];

    public static function flush(): void
    {
        Cache::forever('biz_recs_ver', (string) microtime(true));
    }

    private static function ver(): string
    {
        return (string) Cache::get('biz_recs_ver', '0');
    }

    /** Cards for one keyword page (rg_seo_pages.id). */
    public function forPage(int $pageId, int $limit = 6): array
    {
        if ($pageId <= 0 || !\App\Support\Phase::businessesOpen()) return [];
        try {
            $rows = Cache::remember('biz_recs_p' . $pageId . '_' . self::ver(), 600, fn () => DB::table('rg_business_placements as pl')
                ->join('rg_businesses as b', 'b.id', '=', 'pl.business_id')
                ->where('pl.target_type', 'page')->where('pl.page_id', $pageId)->where('pl.status', 'active')
                ->where('b.status', 'published')
                ->orderByDesc('pl.score')->limit(30)
                ->get(array_merge(self::CARD_COLUMNS, ['pl.score']))
                ->map(fn ($r) => (array) $r)->all());
        } catch (\Throwable $e) {
            return []; // tables not migrated yet
        }
        return array_map([self::class, 'card'], self::rotate($rows, $limit));
    }

    /** Businesses the trip builder offers in a province: one row per business, with the towns it is offered in. */
    public function forProvince(string $prov, int $limit = 40): array
    {
        if ($prov === '' || !\App\Support\Phase::businessesOpen()) return [];
        try {
            $rows = Cache::remember('biz_recs_t' . md5($prov) . '_' . self::ver(), 600, function () use ($prov) {
                $out = [];
                $q = DB::table('rg_business_placements as pl')
                    ->join('rg_businesses as b', 'b.id', '=', 'pl.business_id')
                    ->where('pl.target_type', 'trip')->where('pl.status', 'active')->where('pl.province', $prov)
                    ->where('b.status', 'published')
                    ->orderByDesc('pl.score')->limit(400)
                    ->get(array_merge(self::CARD_COLUMNS, ['pl.score', 'pl.town_key as offered_in', 'b.description', 'b.amenities']));
                foreach ($q as $r) {
                    $r = (array) $r;
                    $id = (int) $r['id'];
                    if (!isset($out[$id])) { $r['towns'] = []; $out[$id] = $r; }
                    $out[$id]['towns'][] = $r['offered_in'];
                    $out[$id]['score'] = max((int) $out[$id]['score'], (int) $r['score']);
                }
                return array_values($out);
            });
        } catch (\Throwable $e) {
            return [];
        }
        return self::rotate($rows, $limit);
    }

    /** Best first; within a band of 10 points the order is shuffled, so similar businesses take turns. */
    public static function rotate(array $rows, int $limit): array
    {
        $bands = [];
        foreach ($rows as $r) $bands[intdiv((int) $r['score'], 10)][] = $r;
        krsort($bands);
        $out = [];
        foreach ($bands as $band) {
            shuffle($band);
            foreach ($band as $r) $out[] = $r;
        }
        return array_slice($out, 0, $limit);
    }

    /** What a card shows. */
    public static function card(array $r): array
    {
        return [
            'id' => (int) $r['id'],
            'name' => (string) $r['name'],
            'type' => (string) $r['type'],
            'type_label' => RgBusiness::TYPES[$r['type']][0] ?? 'Business',
            'blurb' => (string) ($r['short_description'] ?? ''),
            'place' => implode(', ', array_filter([$r['town'] ?? null, $r['province'] ?? null])),
            'town' => (string) ($r['town'] ?? ''),
            'image' => RgBusiness::mediaUrl($r['cover_path'] ?: $r['logo_path']),
            'logo' => RgBusiness::mediaUrl($r['logo_path']),
            'price' => isset(RgBusiness::PRICE_RANGES[$r['price_range'] ?? '']) ? RgBusiness::PRICE_RANGES[$r['price_range']][1] : null,
            'url' => route('business.show', $r['slug']),
            'score' => (int) ($r['score'] ?? 0),
        ];
    }
}
