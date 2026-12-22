<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/**
 * Daily counts per business, surface (keyword | trip | business | search) and page (rg_business_stats):
 * impressions, clicks, page views, contact clicks by kind, trip adds. add() takes many rows and writes one
 * upsert that adds to what is already there. Read by the owner's Insights page and the admin.
 */
class BusinessStats
{
    public const SURFACES = ['keyword', 'trip', 'business', 'search'];

    public const COUNTERS = ['impressions', 'clicks', 'page_views', 'contact_call', 'contact_website', 'contact_facebook', 'contact_directions', 'contact_email', 'trip_adds'];

    public const CONTACTS = ['call' => 'contact_call', 'website' => 'contact_website', 'facebook' => 'contact_facebook', 'directions' => 'contact_directions', 'email' => 'contact_email'];

    /** One counter up by $n. */
    public static function bump(int $businessId, string $surface, string $pageKey, string $counter, int $n = 1): void
    {
        self::add([[$businessId, $surface, $pageKey, [$counter => $n]]]);
    }

    /**
     * @param array<int, array{0: int, 1: string, 2: string, 3: array<string, int>}> $rows [business id, surface, page key, [counter => n]]
     */
    public static function add(array $rows, ?string $day = null): void
    {
        $day ??= now()->toDateString();
        $merged = [];
        foreach ($rows as [$bid, $surface, $page, $counts]) {
            if ($bid <= 0 || !in_array($surface, self::SURFACES, true)) continue;
            $k = $bid . '|' . $surface . '|' . $page;
            $merged[$k] ??= ['business_id' => $bid, 'day' => $day, 'surface' => $surface, 'page_key' => mb_substr($page, 0, 190)] + array_fill_keys(self::COUNTERS, 0);
            foreach ($counts as $c => $n) if (in_array($c, self::COUNTERS, true)) $merged[$k][$c] += max(0, (int) $n);
        }
        if (!$merged) return;
        $driver = DB::connection()->getDriverName();
        $ref = fn ($c) => in_array($driver, ['sqlite', 'pgsql'], true) ? 'excluded.' . $c : 'values(' . $c . ')';
        $update = [];
        foreach (self::COUNTERS as $c) $update[$c] = DB::raw($c . ' + ' . $ref($c));
        try {
            DB::table('rg_business_stats')->upsert(array_values($merged), ['business_id', 'day', 'surface', 'page_key'], $update);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('BusinessStats add failed: ' . $e->getMessage());
        }
    }

    /**
     * Totals and a daily series for some businesses over the last $days days.
     *
     * @return array{totals: array, daily: array, surfaces: array, pages: array}
     */
    public static function report(array $businessIds, int $days): array
    {
        $from = now()->subDays($days - 1)->toDateString();
        $base = DB::table('rg_business_stats')->whereIn('business_id', $businessIds ?: [0])->where('day', '>=', $from);
        $sum = implode(', ', array_map(fn ($c) => "SUM($c) as $c", self::COUNTERS));
        $totals = (array) ((clone $base)->selectRaw($sum)->first() ?? []);
        $totals = array_map('intval', array_merge(array_fill_keys(self::COUNTERS, 0), array_filter($totals, fn ($v) => $v !== null)));
        $totals['contacts'] = array_sum(array_map(fn ($c) => $totals[$c], self::CONTACTS));
        $totals['ctr'] = $totals['impressions'] ? round($totals['clicks'] / $totals['impressions'] * 100, 1) : 0.0;

        $daily = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $d = now()->subDays($i)->toDateString();
            $daily[$d] = array_fill_keys(self::COUNTERS, 0) + ['contacts' => 0];
        }
        foreach ((clone $base)->selectRaw('day, ' . $sum)->groupBy('day')->get() as $r) {
            $d = substr((string) $r->day, 0, 10);
            if (!isset($daily[$d])) continue;
            foreach (self::COUNTERS as $c) $daily[$d][$c] = (int) $r->$c;
            $daily[$d]['contacts'] = array_sum(array_map(fn ($c) => (int) $r->$c, self::CONTACTS));
        }

        $surfaces = [];
        foreach ((clone $base)->selectRaw('surface, ' . $sum)->groupBy('surface')->get() as $r) {
            $surfaces[$r->surface] = array_map('intval', array_intersect_key((array) $r, array_flip(self::COUNTERS)));
        }

        $pages = (clone $base)->where('surface', 'keyword')->where('page_key', '!=', '')
            ->selectRaw('page_key, business_id, SUM(impressions) as impressions, SUM(clicks) as clicks')
            ->groupBy('page_key', 'business_id')->orderByDesc('impressions')->limit(50)->get()
            ->map(fn ($r) => ['page_key' => $r->page_key, 'business_id' => (int) $r->business_id, 'impressions' => (int) $r->impressions, 'clicks' => (int) $r->clicks])->all();

        return compact('totals', 'daily', 'surfaces', 'pages');
    }
}
