<?php

namespace App\Services;

use App\Models\RgBusiness;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The traffic of the store owners' business pages, for the btc-check admin (TouristGuidePh > Store traffic),
 * served as JSON by /bh/api/stores and /bh/api/store (BehaviorApiController). Per business, its page
 * (/business/{slug}) as the visitor behavior recording saw it (rg_bh_*: visits, visitors, engaged time,
 * scroll, where they came from, their country and device, new or back again, signed in or not, the hours),
 * and its own counters (rg_business_stats: the page views the server counted, the contact taps, how often its
 * card was shown and clicked on the guides and in the trip builder, trip adds).
 *
 * Same words as BehaviorReports (engaged time, read, bounce, interest). No personal data: no IPs, no account
 * ids, no names; a visitor is the recording's random id. Plain SQL that MySQL and SQLite both run: the
 * Philippine days and hours are put together here in PHP (Manila has no daylight saving). rg_bh_* hold UTC;
 * rg_business_stats keeps the site's own (UTC) days.
 */
class StoreTraffic
{
    public const TZ = 'Asia/Manila';
    private const OFFSET = 8 * 3600;

    /** Page views read for one store's report (the newest first), so a busy page stays quick. */
    public const MAX_VIEWS = 50000;

    /** Businesses in the list at most. */
    public const MAX_STORES = 2000;

    public const SORTS = ['views', 'visitors', 'avg_s', 'contacts', 'page_views', 'impressions', 'clicks', 'name', 'published'];

    private Carbon $from;   // UTC
    private Carbon $to;     // UTC
    private string $fromDate;
    private string $toDate;

    public function __construct(?string $from = null, ?string $to = null)
    {
        $today = Carbon::now(self::TZ)->startOfDay();
        $f = self::date($from) ?? $today->copy()->subDays(27);
        $t = self::date($to) ?? $today->copy();
        if ($f->gt($t)) [$f, $t] = [$t, $f];
        if ($f->diffInDays($t) > 731) $f = $t->copy()->subDays(731);
        $this->fromDate = $f->toDateString();
        $this->toDate = $t->toDateString();
        $this->from = $f->copy()->startOfDay()->utc();
        $this->to = $t->copy()->endOfDay()->utc();
    }

    private static function date(?string $v): ?Carbon
    {
        if (!$v || !preg_match('~^\d{4}-\d{2}-\d{2}$~', $v)) return null;
        try { return Carbon::createFromFormat('Y-m-d', $v, self::TZ)->startOfDay(); } catch (\Throwable) { return null; }
    }

    private function range(): array
    {
        return [$this->from->toDateTimeString(), $this->to->toDateTimeString()];
    }

    private function meta(): array
    {
        return ['from' => $this->fromDate, 'to' => $this->toDate, 'tz' => self::TZ];
    }

    /** The business page's address as the recording keeps it. */
    public static function path(string $slug): string
    {
        return '/business/' . $slug;
    }

    /** Seconds since 1970 in Philippine time, for gmdate(). */
    private static function local(?string $utc): int
    {
        return (int) strtotime((string) $utc . ' UTC') + self::OFFSET;
    }

    private static function iso(?string $utc): ?string
    {
        return $utc ? Carbon::parse($utc, 'UTC')->toIso8601String() : null;
    }

    private static function interest(float $avgS, float $avgScroll, float $readRate): int
    {
        return (int) round(100 * (0.45 * min($avgS / 60, 1) + 0.35 * $avgScroll / 100 + 0.20 * $readRate));
    }

    private static function typeLabel(?string $type): string
    {
        return RgBusiness::TYPES[$type][0] ?? 'Business';
    }

    // ------------------------------------------------------------------ every store

    /**
     * Every business (or one owner's), with its page's numbers and its counters in the dates.
     * Options: q (name, address, town, province, owner name or email), owner (id), status
     * (published | draft | hidden), sort (SORTS), dir, page, per.
     */
    public function stores(array $o): array
    {
        $per = max(5, min(200, (int) ($o['per'] ?? 50)));
        $page = max(1, (int) ($o['page'] ?? 1));
        $sort = in_array($o['sort'] ?? '', self::SORTS, true) ? $o['sort'] : 'views';
        $dir = in_array($o['dir'] ?? '', ['asc', 'desc'], true) ? $o['dir'] : ($sort === 'name' ? 'asc' : 'desc');
        $ownerId = max(0, (int) ($o['owner'] ?? 0));
        $out = ['meta' => $this->meta(), 'rows' => [], 'total' => 0, 'page' => $page, 'per' => $per, 'sort' => $sort, 'dir' => $dir,
            'totals' => self::storeTotals(collect(), 0), 'owner' => null, 'ready' => Schema::hasTable('rg_businesses')];
        if (!$out['ready']) return $out;

        if ($ownerId > 0 && Schema::hasTable('rg_owners')) {
            $ow = DB::table('rg_owners')->where('id', $ownerId)->first(['id', 'name', 'email']);
            $out['owner'] = $ow ? ['id' => (int) $ow->id, 'name' => (string) $ow->name, 'email' => (string) $ow->email] : ['id' => $ownerId, 'name' => null, 'email' => null, 'missing' => true];
        }

        $q = trim((string) ($o['q'] ?? ''));
        $status = in_array($o['status'] ?? '', ['published', 'draft', 'hidden'], true) ? $o['status'] : '';
        $businesses = DB::table('rg_businesses as b')
            ->leftJoin('rg_owners as o', 'o.id', '=', 'b.owner_id')
            ->when($ownerId > 0, fn ($w) => $w->where('b.owner_id', $ownerId))
            ->when($status !== '', fn ($w) => $w->where('b.status', $status))
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('b.name', 'like', "%$q%")->orWhere('b.slug', 'like', "%$q%")
                ->orWhere('b.town', 'like', "%$q%")->orWhere('b.province', 'like', "%$q%")
                ->orWhere('o.name', 'like', "%$q%")->orWhere('o.email', 'like', "%$q%")))
            ->orderBy('b.name')->limit(self::MAX_STORES)
            ->get(['b.id', 'b.slug', 'b.name', 'b.type', 'b.town', 'b.province', 'b.status', 'b.published_at', 'b.created_at', 'b.owner_id', 'o.name as owner_name', 'o.email as owner_email']);

        $paths = $businesses->mapWithKeys(fn ($b) => [(int) $b->id => self::path((string) $b->slug)]);
        $pageNums = $this->pageTotals($paths->values()->all());
        $counts = $this->statTotals($paths->keys()->all());

        $rows = $businesses->map(function ($b) use ($paths, $pageNums, $counts) {
            $p = $paths[(int) $b->id];
            $h = $pageNums[$p] ?? null;
            $c = $counts[(int) $b->id] ?? self::counts(null);
            return [
                'id' => (int) $b->id,
                'name' => (string) $b->name,
                'slug' => (string) $b->slug,
                'path' => $p,
                'url' => url($p),
                'type' => self::typeLabel($b->type),
                'place' => implode(', ', array_filter([$b->town, $b->province])),
                'status' => (string) $b->status,
                'published_at' => self::iso($b->published_at),
                'created_at' => self::iso($b->created_at),
                'owner' => ['id' => (int) $b->owner_id, 'name' => $b->owner_name, 'email' => $b->owner_email],
                'views' => (int) ($h->views ?? 0),
                'visitors' => (int) ($h->visitors ?? 0),
                'avg_s' => round((float) ($h->avg_s ?? 0)),
                'avg_scroll' => round((float) ($h->avg_scroll ?? 0), 1),
            ] + $c;
        });

        $sign = $dir === 'asc' ? 1 : -1;
        $rows = $rows->sort(function ($a, $b) use ($sort, $sign) {
            $c = match ($sort) {
                'name' => strcasecmp($a['name'], $b['name']),
                'published' => strcmp((string) $a['published_at'], (string) $b['published_at']),
                default => $a[$sort] <=> $b[$sort],
            };
            return $c !== 0 ? $c * $sign : strcasecmp($a['name'], $b['name']);
        })->values();

        $out['rows'] = $rows->forPage($page, $per)->values()->all();
        $out['total'] = $rows->count();
        $out['totals'] = self::storeTotals($rows, $this->visitorsOn($paths->values()->all()));
        $out['capped'] = $businesses->count() >= self::MAX_STORES;
        return $out;
    }

    private static function storeTotals(Collection $rows, int $visitors): array
    {
        return [
            'stores' => $rows->count(),
            'published' => $rows->where('status', 'published')->count(),
            'owners' => $rows->pluck('owner.id')->unique()->count(),
            'views' => (int) $rows->sum('views'),
            'visitors' => $visitors,
            'page_views' => (int) $rows->sum('page_views'),
            'contacts' => (int) $rows->sum('contacts'),
            'impressions' => (int) $rows->sum('impressions'),
            'clicks' => (int) $rows->sum('clicks'),
            'trip_adds' => (int) $rows->sum('trip_adds'),
        ];
    }

    /** Per page address: views, visitors, engaged seconds, scroll. */
    private function pageTotals(array $paths): array
    {
        if (!$paths) return [];
        $out = [];
        foreach (array_chunk($paths, 500) as $chunk) {
            $rows = DB::table('rg_bh_views as v')->join('rg_bh_sessions as s', 's.id', '=', 'v.session_id')
                ->whereIn('v.path', $chunk)->whereBetween('v.created_at', $this->range())
                ->groupBy('v.path')
                ->selectRaw('v.path, count(*) views, count(distinct s.vid) visitors, avg(v.engaged_s) avg_s, avg(v.scroll_pct) avg_scroll')
                ->get();
            foreach ($rows as $r) $out[$r->path] = $r;
        }
        return $out;
    }

    /** Different visitors over all these pages (one who saw two stores counts once). */
    private function visitorsOn(array $paths): int
    {
        if (!$paths) return 0;
        $vids = [];
        foreach (array_chunk($paths, 500) as $chunk) {
            foreach (DB::table('rg_bh_views as v')->join('rg_bh_sessions as s', 's.id', '=', 'v.session_id')
                ->whereIn('v.path', $chunk)->whereBetween('v.created_at', $this->range())->distinct()->pluck('s.vid') as $vid) {
                $vids[$vid] = true;
            }
        }
        return count($vids);
    }

    /** The counters of each business in the dates. */
    private function statTotals(array $ids): array
    {
        if (!$ids || !Schema::hasTable('rg_business_stats')) return [];
        $out = [];
        foreach (array_chunk($ids, 500) as $chunk) {
            $rows = DB::table('rg_business_stats')->whereIn('business_id', $chunk)->whereBetween('day', [$this->fromDate, $this->toDate])
                ->groupBy('business_id')->selectRaw('business_id, ' . self::sums())->get();
            foreach ($rows as $r) $out[(int) $r->business_id] = self::counts($r);
        }
        return $out;
    }

    private static function sums(): string
    {
        return implode(', ', array_map(fn ($c) => "sum($c) as $c", BusinessStats::COUNTERS));
    }

    /** One row of rg_business_stats sums as numbers, with contacts (every kind) and the card's click rate. */
    private static function counts(?object $r): array
    {
        $c = [];
        foreach (BusinessStats::COUNTERS as $k) $c[$k] = (int) ($r->$k ?? 0);
        $c['contacts'] = array_sum(array_map(fn ($k) => $c[$k], BusinessStats::CONTACTS));
        $c['ctr'] = $c['impressions'] ? round($c['clicks'] / $c['impressions'] * 100, 1) : 0.0;
        return $c;
    }

    // ------------------------------------------------------------------ one store

    public function store(int $id): array
    {
        if ($id <= 0 || !Schema::hasTable('rg_businesses')) return ['missing' => true];
        $b = DB::table('rg_businesses as b')->leftJoin('rg_owners as o', 'o.id', '=', 'b.owner_id')->where('b.id', $id)
            ->first(['b.*', 'o.name as owner_name', 'o.email as owner_email']);
        if (!$b) return ['missing' => true];
        $path = self::path((string) $b->slug);

        $count = fn (string $table) => Schema::hasTable($table) ? (int) DB::table($table)->where('business_id', $id)->count() : 0;
        $cover = RgBusiness::mediaUrl($b->cover_path ?: $b->logo_path);
        $stats = $this->statReport($id);
        $shownOn = $this->shownOn($id, $stats['keys']);
        unset($stats['keys']);

        return [
            'meta' => $this->meta() + ['path' => $path],
            'store' => [
                'id' => (int) $b->id,
                'name' => (string) $b->name,
                'slug' => (string) $b->slug,
                'path' => $path,
                'url' => url($path),
                'type' => self::typeLabel($b->type),
                'place' => implode(', ', array_filter([$b->town, $b->province])),
                'status' => (string) $b->status,
                'hidden_reason' => $b->hidden_reason,
                'published_at' => self::iso($b->published_at),
                'created_at' => self::iso($b->created_at),
                'updated_at' => self::iso($b->updated_at),
                'cover' => $cover ? (str_starts_with($cover, '/') ? url($cover) : $cover) : null,
                'products' => $count('rg_business_products'),
                'photos' => $count('rg_business_photos'),
                'videos' => $count('rg_business_videos'),
                'owner' => ['id' => (int) $b->owner_id, 'name' => $b->owner_name, 'email' => $b->owner_email],
            ],
            'stats' => $stats,
            'previous' => $this->previousTotals($id, $path),
            'shown_on' => $shownOn,
            // the pages a heatmap may be drawn for: the store's page, then the guides it is shown on
            'paths' => array_values(array_unique(array_merge([$path], array_values(array_filter(array_column($shownOn['guides'], 'path')))))),
        ] + $this->behavior($path);
    }

    /** The counters: totals, a row a day, per surface, and the guides and provinces behind the card numbers. */
    private function statReport(int $id): array
    {
        $days = [];
        foreach (CarbonPeriod::create($this->fromDate, $this->toDate) as $d) $days[$d->toDateString()] = ['d' => $d->toDateString()] + self::counts(null);
        $empty = ['totals' => self::counts(null), 'days' => array_values($days), 'surfaces' => [], 'keys' => []];
        if (!Schema::hasTable('rg_business_stats')) return $empty;

        $base = fn () => DB::table('rg_business_stats')->where('business_id', $id)->whereBetween('day', [$this->fromDate, $this->toDate]);
        $totals = self::counts($base()->selectRaw(self::sums())->first());
        foreach ($base()->selectRaw('day, ' . self::sums())->groupBy('day')->get() as $r) {
            $d = substr((string) $r->day, 0, 10);
            if (isset($days[$d])) $days[$d] = ['d' => $d] + self::counts($r);
        }
        $surfaces = [];
        foreach ($base()->selectRaw('surface, ' . self::sums())->groupBy('surface')->get() as $r) $surfaces[$r->surface] = self::counts($r);
        $keys = [];
        foreach ($base()->where('page_key', '!=', '')->selectRaw('page_key, sum(impressions) impressions, sum(clicks) clicks, sum(trip_adds) trip_adds')->groupBy('page_key')->get() as $r) {
            $keys[(string) $r->page_key] = ['impressions' => (int) $r->impressions, 'clicks' => (int) $r->clicks, 'trip_adds' => (int) $r->trip_adds];
        }

        return ['totals' => $totals, 'days' => array_values($days), 'surfaces' => $surfaces, 'keys' => $keys];
    }

    /**
     * Where the store's card is shown: the guide pages (its placements, and pages that showed it in the dates
     * whose placement was taken away since) and the trip builder's provinces, each with what its card got.
     */
    private function shownOn(int $id, array $keys): array
    {
        $placements = Schema::hasTable('rg_business_placements')
            ? DB::table('rg_business_placements')->where('business_id', $id)->where('status', 'active')->orderByDesc('score')->get()
            : collect();

        $pageIds = $placements->where('target_type', 'page')->pluck('page_id')->filter()->map(fn ($v) => (int) $v)->all();
        foreach (array_keys($keys) as $k) {
            if (preg_match('~^page:(\d+)$~', $k, $m)) $pageIds[] = (int) $m[1];
        }
        $pageIds = array_values(array_unique($pageIds));
        $pages = $pageIds && Schema::hasTable('rg_seo_pages')
            ? DB::table('rg_seo_pages')->whereIn('id', $pageIds)->get(['id', 'slug', 'h1', 'title', 'is_published'])->keyBy('id')
            : collect();

        $guides = [];
        foreach ($placements->where('target_type', 'page') as $p) {
            $pid = (int) $p->page_id;
            $pg = $pages[$pid] ?? null;
            $slug = $pg->slug ?? $p->page_slug;
            $k = $keys['page:' . $pid] ?? ['impressions' => 0, 'clicks' => 0, 'trip_adds' => 0];
            $guides[$pid] = [
                'page_id' => $pid,
                'title' => (string) (($pg->h1 ?? '') ?: ($pg->title ?? '') ?: $p->label),
                'path' => $slug ? '/' . ltrim((string) $slug, '/') : null,
                'url' => $slug ? url('/' . ltrim((string) $slug, '/')) : null,
                'live' => $pg ? (bool) $pg->is_published : false,
                'placed' => true,
                'score' => (int) $p->score,
                'source' => (string) $p->source,
                'reason' => $p->reason,
                'impressions' => $k['impressions'],
                'clicks' => $k['clicks'],
                'ctr' => $k['impressions'] ? round($k['clicks'] / $k['impressions'] * 100, 1) : 0.0,
            ];
        }
        foreach ($keys as $key => $k) {
            if (!preg_match('~^page:(\d+)$~', $key, $m) || isset($guides[(int) $m[1]])) continue;
            $pg = $pages[(int) $m[1]] ?? null;
            $guides[(int) $m[1]] = [
                'page_id' => (int) $m[1],
                'title' => (string) (($pg->h1 ?? '') ?: ($pg->title ?? '') ?: 'Guide page ' . $m[1]),
                'path' => $pg ? '/' . ltrim((string) $pg->slug, '/') : null,
                'url' => $pg ? url('/' . ltrim((string) $pg->slug, '/')) : null,
                'live' => $pg ? (bool) $pg->is_published : false,
                'placed' => false,
                'score' => 0, 'source' => '', 'reason' => null,
                'impressions' => $k['impressions'],
                'clicks' => $k['clicks'],
                'ctr' => $k['impressions'] ? round($k['clicks'] / $k['impressions'] * 100, 1) : 0.0,
            ];
        }
        $guides = array_values($guides);
        usort($guides, fn ($a, $b) => [$b['placed'], $b['impressions'], $b['score']] <=> [$a['placed'], $a['impressions'], $a['score']]);

        $trips = [];
        foreach ($placements->where('target_type', 'trip') as $p) {
            $prov = (string) $p->province;
            if ($prov === '') continue;
            $trips[$prov] ??= ['province' => $prov, 'places' => [], 'placed' => true, 'impressions' => 0, 'clicks' => 0, 'trip_adds' => 0];
            $trips[$prov]['places'][] = (string) $p->label;
        }
        foreach ($keys as $key => $k) {
            if (!str_starts_with($key, 'prov:')) continue;
            $prov = substr($key, 5);
            $trips[$prov] ??= ['province' => $prov, 'places' => [], 'placed' => false, 'impressions' => 0, 'clicks' => 0, 'trip_adds' => 0];
            $trips[$prov]['impressions'] += $k['impressions'];
            $trips[$prov]['clicks'] += $k['clicks'];
            $trips[$prov]['trip_adds'] += $k['trip_adds'];
        }
        $trips = array_values($trips);
        usort($trips, fn ($a, $b) => [$b['placed'], $b['impressions']] <=> [$a['placed'], $a['impressions']]);

        return ['guides' => $guides, 'trips' => $trips];
    }

    /** The same number of days just before the dates: the main numbers, for the changes. */
    private function previousTotals(int $id, string $path): array
    {
        $days = (int) round(abs(Carbon::parse($this->fromDate)->diffInDays(Carbon::parse($this->toDate)))) + 1;
        $pt = Carbon::parse($this->fromDate, self::TZ)->subDay();
        $prev = new self($pt->copy()->subDays($days - 1)->toDateString(), $pt->toDateString());
        $h = $prev->pageTotals([$path])[$path] ?? null;
        $c = $prev->statTotals([$id])[$id] ?? self::counts(null);
        return ['from' => $prev->fromDate, 'to' => $prev->toDate, 'views' => (int) ($h->views ?? 0), 'visitors' => (int) ($h->visitors ?? 0),
            'avg_s' => round((float) ($h->avg_s ?? 0))] + $c;
    }

    /** The store page as the recording saw it. */
    private function behavior(string $path): array
    {
        $views = DB::table('rg_bh_views')->where('path', $path)->whereBetween('created_at', $this->range())
            ->orderByDesc('id')->limit(self::MAX_VIEWS)
            ->get(['id', 'session_id', 'seq', 'title', 'created_at', 'engaged_s', 'scroll_pct', 'prev_path', 'device', 'clicks']);
        $sids = $views->pluck('session_id')->map(fn ($v) => (int) $v)->unique()->values();
        $sessions = collect();
        foreach ($sids->chunk(500) as $chunk) {
            foreach (DB::table('rg_bh_sessions')->whereIn('id', $chunk->all())
                ->get(['id', 'vid', 'is_new', 'landing_path', 'source', 'source_name', 'referrer_host', 'utm_campaign', 'device', 'os', 'browser', 'country', 'member', 'views', 'engaged_s']) as $s) {
                $sessions[(int) $s->id] = $s;
            }
        }

        $n = $views->count();
        $vidOf = fn ($v) => $sessions[(int) $v->session_id]->vid ?? null;
        $vids = $views->map($vidOf)->filter()->unique();
        $newVids = $sessions->filter(fn ($s) => (int) $s->is_new === 1)->pluck('vid')->unique();
        $reads = $views->filter(fn ($v) => (int) $v->engaged_s >= 30 && (int) $v->scroll_pct >= 50)->count();
        $entries = $views->filter(fn ($v) => (int) $v->seq === 1);
        $bounces = $entries->filter(function ($v) use ($sessions, $path) {
            $s = $sessions[(int) $v->session_id] ?? null;
            return $s && $s->landing_path === $path && (int) $s->views <= 1 && (int) $s->engaged_s < 10;
        })->count();
        $avgS = $n ? (float) $views->avg('engaged_s') : 0.0;
        $avgScroll = $n ? (float) $views->avg('scroll_pct') : 0.0;
        $readRate = $n ? $reads / $n : 0.0;
        $clicks = (int) $views->sum('clicks');

        $kpis = [
            'views' => $n,
            'visitors' => $vids->count(),
            'sessions' => $sessions->count(),
            'new_visitors' => $newVids->count(),
            'returning_visitors' => max(0, $vids->count() - $newVids->count()),
            'member_sessions' => $sessions->filter(fn ($s) => (int) $s->member === 1)->count(),
            'avg_s' => round($avgS),
            'avg_scroll' => round($avgScroll, 1),
            'read_rate' => round($readRate * 100, 1),
            'entries' => $entries->count(),
            'bounce_rate' => $entries->count() ? round($bounces / $entries->count() * 100, 1) : 0.0,
            'clicks' => $clicks,
            'clicks_per_view' => $n ? round($clicks / $n, 2) : 0.0,
            'interest' => $n ? self::interest($avgS, $avgScroll, $readRate) : 0,
        ];

        // a row a Philippine day, and the hours of the week (0 = Sunday)
        $days = [];
        foreach (CarbonPeriod::create($this->fromDate, $this->toDate) as $d) $days[$d->toDateString()] = ['d' => $d->toDateString(), 'views' => 0, 'visitors' => 0];
        $dayVids = [];
        $hours = array_fill(0, 7, array_fill(0, 24, 0));
        foreach ($views as $v) {
            $ts = self::local($v->created_at);
            $hours[(int) gmdate('w', $ts)][(int) gmdate('G', $ts)]++;
            $d = gmdate('Y-m-d', $ts);
            if (!isset($days[$d])) continue;
            $days[$d]['views']++;
            if ($vid = $vidOf($v)) $dayVids[$d][$vid] = true;
        }
        foreach ($dayVids as $d => $set) $days[$d]['visitors'] = count($set);

        // who: per visit (a visit is counted once however often it opened the page)
        $total = max(1, $sessions->count());
        $group = function (callable $key, int $limit, bool $known = false) use ($sessions, $total) {
            $c = [];
            foreach ($sessions as $s) {
                $k = $key($s);
                $k = $k === null || $k === '' ? '' : (string) $k;
                if ($known && $k === '') continue;
                $c[$k] = ($c[$k] ?? 0) + 1;
            }
            arsort($c);
            $out = [];
            foreach (array_slice($c, 0, $limit, true) as $k => $n) $out[] = ['k' => $k === '' ? null : (string) $k, 'n' => $n, 'share' => round($n / $total * 100, 1)];
            return $out;
        };
        $sources = [];
        foreach ($sessions as $s) {
            $k = $s->source . '|' . ($s->source_name ?? '');
            $sources[$k] ??= ['source' => (string) $s->source, 'name' => $s->source_name, 'n' => 0];
            $sources[$k]['n']++;
        }
        usort($sources, fn ($a, $b) => $b['n'] <=> $a['n']);
        $sources = array_map(fn ($r) => $r + ['share' => round($r['n'] / $total * 100, 1)], array_slice($sources, 0, 15));

        // the pages before (on this site) and after this one
        $prev = [];
        $straight = 0;
        foreach ($views as $v) {
            if ((int) $v->seq === 1 || !$v->prev_path) { $straight++; continue; }
            $prev[$v->prev_path] = ($prev[$v->prev_path] ?? 0) + 1;
        }
        arsort($prev);
        $want = [];
        foreach ($views as $v) $want[(int) $v->session_id . ':' . ((int) $v->seq + 1)] = true;
        $next = [];
        $nextN = 0;
        foreach ($sids->chunk(500) as $chunk) {
            foreach (DB::table('rg_bh_views')->whereIn('session_id', $chunk->all())->where('seq', '>', 1)->get(['session_id', 'seq', 'path']) as $r) {
                if (!isset($want[(int) $r->session_id . ':' . (int) $r->seq])) continue;
                $next[$r->path] = ($next[$r->path] ?? 0) + 1;
                $nextN++;
            }
        }
        arsort($next);
        $titles = $this->titles(array_merge(array_slice(array_keys($prev), 0, 12), array_slice(array_keys($next), 0, 12)));
        $pathRows = fn (array $counts) => array_map(fn ($p, $n) => ['path' => (string) $p, 'title' => $titles[$p] ?? null, 'n' => $n], array_keys(array_slice($counts, 0, 12, true)), array_slice($counts, 0, 12, true));

        // how far down the page: the share of views that got at least that far
        $reach = [];
        foreach ([25, 50, 75, 90, 100] as $pct) $reach[] = ['pct' => $pct, 'share' => $n ? round($views->filter(fn ($v) => (int) $v->scroll_pct >= $pct)->count() / $n * 100, 1) : 0.0];

        $events = DB::table('rg_bh_events')->where('path', $path)->whereBetween('created_at', $this->range())
            ->selectRaw('name, label, count(*) n, count(distinct session_id) sessions')->groupBy('name', 'label')->orderByDesc('n')->limit(30)->get()
            ->map(fn ($r) => ['name' => $r->name, 'label' => $r->label, 'n' => (int) $r->n, 'sessions' => (int) $r->sessions])->all();
        $clickTotal = (int) DB::table('rg_bh_clicks')->where('path', $path)->whereBetween('created_at', $this->range())->count();
        $elements = DB::table('rg_bh_clicks')->where('path', $path)->whereBetween('created_at', $this->range())->whereNotNull('sel')
            ->selectRaw('sel, max(text) text, max(href) href, max(tag) tag, count(*) n, sum(rage) rage')->groupBy('sel')->orderByDesc('n')->limit(20)->get()
            ->map(fn ($r) => ['sel' => $r->sel, 'text' => $r->text, 'href' => $r->href, 'tag' => $r->tag, 'n' => (int) $r->n, 'rage' => (int) $r->rage,
                'share' => $clickTotal ? round($r->n / $clickTotal * 100, 1) : 0.0])->all();

        return [
            'title' => $views->first(fn ($v) => !empty($v->title))->title ?? null,
            'kpis' => $kpis,
            'capped' => $n >= self::MAX_VIEWS,
            'days' => array_values($days),
            'hours' => $hours,
            'who' => [
                'countries' => $group(fn ($s) => $s->country, 15),
                'devices' => $group(fn ($s) => $s->device, 5),
                'browsers' => $group(fn ($s) => $s->browser, 8),
                'os' => $group(fn ($s) => $s->os, 8),
                'new' => ['new' => $sessions->filter(fn ($s) => (int) $s->is_new === 1)->count(), 'returning' => $sessions->filter(fn ($s) => (int) $s->is_new !== 1)->count()],
                'members' => ['members' => $kpis['member_sessions'], 'guests' => $sessions->count() - $kpis['member_sessions']],
            ],
            'sources' => $sources,
            'referrers' => $group(fn ($s) => $s->referrer_host, 12, true),
            'campaigns' => $group(fn ($s) => $s->utm_campaign, 10, true),
            'came_from' => ['straight' => $straight, 'rows' => $pathRows($prev)],
            'went_next' => ['left' => max(0, $n - $nextN), 'rows' => $pathRows($next)],
            'reach' => $reach,
            'events' => $events,
            'elements' => ['total' => $clickTotal, 'rows' => $elements],
        ];
    }

    /** The newest title the recording saw for each address (in the dates). */
    private function titles(array $paths): array
    {
        $paths = array_values(array_unique(array_filter($paths)));
        if (!$paths) return [];
        return DB::table('rg_bh_views')->whereIn('path', $paths)->whereBetween('created_at', $this->range())->whereNotNull('title')
            ->groupBy('path')->selectRaw('path, max(title) title')->pluck('title', 'path')->all();
    }
}
