<?php

namespace App\Services;

use App\Models\RgSetting;
use App\Support\Behavior;
use App\Support\SiteTags;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Reports over the rg_bh_* tables for the btc-check admin (TouristGuidePh > Visitor Behavior), served
 * as JSON by /bh/api/{report} (BehaviorApiController). Dates are Philippine days (Asia/Manila); the
 * tables hold UTC.
 *
 * Words used in the reports:
 *   engaged time   seconds the tab was in front and someone scrolled, moved, typed or tapped in the
 *                  last 30 seconds (a video playing in the page counts too)
 *   bounce         a visit of one page with under 10 engaged seconds
 *   read           a page view with 30+ engaged seconds and 50%+ of the page scrolled
 *   interest       0 to 100: engaged time (45%, full marks at 60 s), scroll depth (35%), read rate (20%)
 */
class BehaviorReports
{
    public const TZ = 'Asia/Manila';
    private const OFFSET = 8; // hours, Manila has no daylight saving

    private Carbon $from;   // UTC
    private Carbon $to;     // UTC
    private string $fromDate;
    private string $toDate;

    public function __construct(?string $from = null, ?string $to = null)
    {
        $today = Carbon::now(self::TZ)->startOfDay();
        $f = $this->date($from) ?? $today->copy()->subDays(27);
        $t = $this->date($to) ?? $today->copy();
        if ($f->gt($t)) [$f, $t] = [$t, $f];
        if ($f->diffInDays($t) > 731) $f = $t->copy()->subDays(731);
        $this->fromDate = $f->toDateString();
        $this->toDate = $t->toDateString();
        $this->from = $f->copy()->startOfDay()->utc();
        $this->to = $t->copy()->endOfDay()->utc();
    }

    private function date(?string $v): ?Carbon
    {
        if (!$v || !preg_match('~^\d{4}-\d{2}-\d{2}$~', $v)) return null;
        try { return Carbon::createFromFormat('Y-m-d', $v, self::TZ)->startOfDay(); } catch (\Throwable) { return null; }
    }

    private function range(): array
    {
        return [$this->from->toDateTimeString(), $this->to->toDateTimeString()];
    }

    /** The same number of days just before the range. */
    private function previous(): self
    {
        $days = (int) round(abs(Carbon::parse($this->fromDate)->diffInDays(Carbon::parse($this->toDate)))) + 1;
        $pt = Carbon::parse($this->fromDate, self::TZ)->subDay();
        return new self($pt->copy()->subDays($days - 1)->toDateString(), $pt->toDateString());
    }

    private static function local(string $col): string
    {
        return 'DATE_ADD(' . $col . ', INTERVAL ' . self::OFFSET . ' HOUR)';
    }

    private function meta(): array
    {
        return ['from' => $this->fromDate, 'to' => $this->toDate, 'tz' => self::TZ];
    }

    private function views()
    {
        return DB::table('rg_bh_views')->whereBetween('created_at', $this->range());
    }

    private function sessions()
    {
        return DB::table('rg_bh_sessions')->whereBetween('started_at', $this->range());
    }

    public static function interestSql(string $eng = 'avg(v.engaged_s)', string $scroll = 'avg(v.scroll_pct)', string $reads = 'sum(case when v.engaged_s >= 30 and v.scroll_pct >= 50 then 1 else 0 end) / count(*)'): string
    {
        return "round(100 * (0.45 * least(coalesce($eng, 0) / 60, 1) + 0.35 * coalesce($scroll, 0) / 100 + 0.20 * coalesce($reads, 0)))";
    }

    private static function interest(float $avgS, float $avgScroll, float $readRate): int
    {
        return (int) round(100 * (0.45 * min($avgS / 60, 1) + 0.35 * $avgScroll / 100 + 0.20 * $readRate));
    }

    // ------------------------------------------------------------------ overview

    public function overview(): array
    {
        $k = $this->kpis();
        $p = $this->previous()->kpis();

        $days = [];
        foreach (CarbonPeriod::create($this->fromDate, $this->toDate) as $d) {
            $days[$d->toDateString()] = ['d' => $d->toDateString(), 'visitors' => 0, 'sessions' => 0, 'views' => 0, 'avg_s' => 0, 'avg_scroll' => 0];
        }
        $dayS = self::local('started_at');
        foreach ($this->sessions()->selectRaw("DATE($dayS) d, count(*) sessions, count(distinct vid) visitors")->groupBy('d')->get() as $r) {
            if (isset($days[$r->d])) { $days[$r->d]['sessions'] = (int) $r->sessions; $days[$r->d]['visitors'] = (int) $r->visitors; }
        }
        $dayV = self::local('created_at');
        foreach ($this->views()->selectRaw("DATE($dayV) d, count(*) views, avg(engaged_s) avg_s, avg(scroll_pct) avg_scroll")->groupBy('d')->get() as $r) {
            if (isset($days[$r->d])) { $days[$r->d]['views'] = (int) $r->views; $days[$r->d]['avg_s'] = round((float) $r->avg_s, 1); $days[$r->d]['avg_scroll'] = round((float) $r->avg_scroll, 1); }
        }

        $sessionsTotal = max(1, $k['sessions']);
        $bounce = 'sum(case when views <= 1 and engaged_s < 10 then 1 else 0 end)';
        $sources = $this->sessions()
            ->selectRaw("source, source_name, count(*) sessions, avg(engaged_s) avg_s, avg(views) pages, $bounce bounces")
            ->groupBy('source', 'source_name')->orderByDesc('sessions')->limit(25)->get()
            ->map(fn ($r) => ['source' => $r->source, 'name' => $r->source_name, 'sessions' => (int) $r->sessions, 'share' => round($r->sessions / $sessionsTotal * 100, 1), 'avg_s' => round((float) $r->avg_s), 'pages' => round((float) $r->pages, 1), 'bounce' => round($r->bounces / max(1, $r->sessions) * 100, 1)]);
        $channels = $this->sessions()->selectRaw('source, count(*) sessions')->groupBy('source')->orderByDesc('sessions')->get()
            ->map(fn ($r) => ['source' => $r->source, 'sessions' => (int) $r->sessions]);

        $group = fn (string $col, int $limit) => $this->sessions()->selectRaw("$col k, count(*) sessions, avg(engaged_s) avg_s")
            ->groupBy('k')->orderByDesc('sessions')->limit($limit)->get()
            ->map(fn ($r) => ['k' => $r->k, 'sessions' => (int) $r->sessions, 'share' => round($r->sessions / $sessionsTotal * 100, 1), 'avg_s' => round((float) $r->avg_s)]);

        $hours = array_fill(0, 7, array_fill(0, 24, 0));
        $loc = self::local('created_at');
        foreach ($this->views()->selectRaw("DAYOFWEEK($loc) - 1 dw, HOUR($loc) h, count(*) n")->groupBy('dw', 'h')->get() as $r) {
            $hours[(int) $r->dw][(int) $r->h] = (int) $r->n;
        }

        return [
            'meta' => $this->meta(),
            'kpis' => $k,
            'previous' => $p,
            'days' => array_values($days),
            'channels' => $channels,
            'sources' => $sources,
            'devices' => $group('device', 5),
            'browsers' => $group('browser', 8),
            'os' => $group('os', 8),
            'countries' => $group('country', 12),
            'hours' => $hours,
            'top_pages' => $this->pageRows(['sort' => 'views', 'per' => 12])['rows'],
            'landing' => $this->landing(10),
            'page_types' => $this->pageTypes(),
            'events' => $this->eventTotals(16),
            'live' => $this->liveCount(),
        ];
    }

    private function kpis(): array
    {
        $s = $this->sessions()->selectRaw('count(*) sessions, count(distinct vid) visitors, count(distinct case when is_new = 1 then vid end) new_visitors, avg(engaged_s) avg_session_s, avg(views) pages, sum(case when views <= 1 and engaged_s < 10 then 1 else 0 end) bounces, sum(member) members')->first();
        $v = $this->views()->selectRaw('count(*) views, avg(engaged_s) avg_view_s, avg(scroll_pct) avg_scroll, sum(case when engaged_s >= 30 and scroll_pct >= 50 then 1 else 0 end) read_n, sum(engaged_s) engaged_total, avg(load_ms) avg_load')->first();
        $sessions = (int) ($s->sessions ?? 0);
        $views = (int) ($v->views ?? 0);
        $readRate = $views ? $v->read_n / $views : 0;
        return [
            'visitors' => (int) ($s->visitors ?? 0),
            'new_visitors' => (int) ($s->new_visitors ?? 0),
            'returning_visitors' => max(0, (int) ($s->visitors ?? 0) - (int) ($s->new_visitors ?? 0)),
            'sessions' => $sessions,
            'views' => $views,
            'pages_per_session' => $sessions ? round($views / $sessions, 2) : 0,
            'avg_session_s' => round((float) ($s->avg_session_s ?? 0)),
            'avg_view_s' => round((float) ($v->avg_view_s ?? 0)),
            'engaged_hours' => round(((int) ($v->engaged_total ?? 0)) / 3600, 1),
            'bounce_rate' => $sessions ? round($s->bounces / $sessions * 100, 1) : 0,
            'avg_scroll' => round((float) ($v->avg_scroll ?? 0), 1),
            'read_rate' => round($readRate * 100, 1),
            'interest' => $views ? self::interest((float) $v->avg_view_s, (float) $v->avg_scroll, $readRate) : 0,
            'member_sessions' => (int) ($s->members ?? 0),
            'avg_load_ms' => $v->avg_load ? (int) round($v->avg_load) : null,
        ];
    }

    private function landing(int $limit)
    {
        return $this->sessions()
            ->selectRaw('landing_path path, count(*) sessions, sum(case when views <= 1 and engaged_s < 10 then 1 else 0 end) bounces, avg(engaged_s) avg_s, avg(views) pages')
            ->groupBy('landing_path')->orderByDesc('sessions')->limit($limit)->get()
            ->map(fn ($r) => ['path' => $r->path, 'sessions' => (int) $r->sessions, 'bounce' => round($r->bounces / max(1, $r->sessions) * 100, 1), 'avg_s' => round((float) $r->avg_s), 'pages' => round((float) $r->pages, 1)]);
    }

    private function pageTypes()
    {
        $i = self::interestSql('avg(engaged_s)', 'avg(scroll_pct)', 'sum(case when engaged_s >= 30 and scroll_pct >= 50 then 1 else 0 end) / count(*)');
        return $this->views()->selectRaw("coalesce(page_type, 'other') t, count(*) views, avg(engaged_s) avg_s, avg(scroll_pct) avg_scroll, $i interest")
            ->groupBy('t')->orderByDesc('views')->get()
            ->map(fn ($r) => ['type' => $r->t, 'views' => (int) $r->views, 'avg_s' => round((float) $r->avg_s), 'avg_scroll' => round((float) $r->avg_scroll, 1), 'interest' => (int) $r->interest]);
    }

    private function eventTotals(int $limit)
    {
        return DB::table('rg_bh_events')->whereBetween('created_at', $this->range())
            ->selectRaw('name, count(*) n, count(distinct session_id) sessions')
            ->groupBy('name')->orderByDesc('n')->limit($limit)->get()
            ->map(fn ($r) => ['name' => $r->name, 'n' => (int) $r->n, 'sessions' => (int) $r->sessions]);
    }

    private function liveCount(): int
    {
        return DB::table('rg_bh_sessions')->where('last_at', '>=', now()->subMinutes(5))->count();
    }

    // ------------------------------------------------------------------ pages

    public function pages(array $o): array
    {
        return ['meta' => $this->meta()] + $this->pageRows($o);
    }

    private function pageRows(array $o): array
    {
        $per = max(5, min(200, (int) ($o['per'] ?? 50)));
        $page = max(1, (int) ($o['page'] ?? 1));
        $sorts = ['views', 'visitors', 'avg_s', 'avg_scroll', 'read_rate', 'interest', 'exit_rate', 'entries', 'clicks_per_view'];
        $sort = in_array($o['sort'] ?? '', $sorts, true) ? $o['sort'] : 'views';
        $dir = ($o['dir'] ?? 'desc') === 'asc' ? 'asc' : 'desc';
        $min = max(1, (int) ($o['min'] ?? ($sort === 'views' || $sort === 'visitors' ? 1 : 5)));

        $exits = DB::table('rg_bh_views')->selectRaw('max(id) mid')->whereBetween('created_at', $this->range())->groupBy('session_id');
        $q = DB::table('rg_bh_views as v')
            ->join('rg_bh_sessions as s', 's.id', '=', 'v.session_id')
            ->leftJoinSub($exits, 'x', 'x.mid', '=', 'v.id')
            ->whereBetween('v.created_at', $this->range())
            ->when(!empty($o['type']), fn ($w) => $w->where('v.page_type', $o['type']))
            ->when(!empty($o['q']), fn ($w) => $w->where(fn ($x) => $x->where('v.path', 'like', '%' . $o['q'] . '%')->orWhere('v.title', 'like', '%' . $o['q'] . '%')))
            ->groupBy('v.path')
            ->havingRaw('count(*) >= ?', [$min])
            ->selectRaw('v.path, max(v.title) title, max(v.page_type) page_type, count(*) views, count(distinct s.vid) visitors,
                avg(v.engaged_s) avg_s, avg(v.scroll_pct) avg_scroll,
                sum(case when v.engaged_s >= 30 and v.scroll_pct >= 50 then 1 else 0 end) / count(*) * 100 read_rate,
                sum(case when v.seq = 1 then 1 else 0 end) entries,
                sum(case when x.mid is not null then 1 else 0 end) / count(*) * 100 exit_rate,
                sum(v.clicks) / count(*) clicks_per_view, ' . self::interestSql() . ' interest');
        $total = DB::query()->fromSub($q, 't')->count();
        $rows = (clone $q)->orderBy($sort, $dir)->orderByDesc('views')->offset(($page - 1) * $per)->limit($per)->get()
            ->map(fn ($r) => [
                'path' => $r->path, 'title' => $r->title, 'type' => $r->page_type,
                'views' => (int) $r->views, 'visitors' => (int) $r->visitors,
                'avg_s' => round((float) $r->avg_s), 'avg_scroll' => round((float) $r->avg_scroll, 1),
                'read_rate' => round((float) $r->read_rate, 1), 'entries' => (int) $r->entries,
                'exit_rate' => round((float) $r->exit_rate, 1), 'clicks_per_view' => round((float) $r->clicks_per_view, 2),
                'interest' => (int) $r->interest,
            ]);
        return ['rows' => $rows, 'total' => $total, 'page' => $page, 'per' => $per, 'sort' => $sort, 'dir' => $dir, 'types' => $this->typeList()];
    }

    private function typeList(): array
    {
        return $this->views()->whereNotNull('page_type')->distinct()->orderBy('page_type')->pluck('page_type')->all();
    }

    /** Paths for the heatmap picker: the most viewed, or those matching q. */
    public function paths(?string $q): array
    {
        $rows = $this->views()
            ->when($q, fn ($w) => $w->where(fn ($x) => $x->where('path', 'like', "%$q%")->orWhere('title', 'like', "%$q%")))
            ->selectRaw('path, max(title) title, count(*) views, sum(clicks) clicks')
            ->groupBy('path')->orderByDesc('views')->limit(40)->get();
        return ['meta' => $this->meta(), 'rows' => $rows->map(fn ($r) => ['path' => $r->path, 'title' => $r->title, 'views' => (int) $r->views, 'clicks' => (int) $r->clicks])];
    }

    // ------------------------------------------------------------------ one page

    public function page(string $path): array
    {
        $path = Behavior::normalizePath($path);
        $v = $this->views()->where('path', $path);
        $k = (clone $v)->selectRaw('count(*) views, count(distinct session_id) sessions, avg(engaged_s) avg_s, avg(scroll_pct) avg_scroll,
            sum(case when engaged_s >= 30 and scroll_pct >= 50 then 1 else 0 end) read_n, sum(case when seq = 1 then 1 else 0 end) entries,
            sum(clicks) clicks, avg(load_ms) avg_load, max(title) title, max(page_type) page_type')->first();
        $views = (int) $k->views;
        $visitors = (int) DB::table('rg_bh_views as v')->join('rg_bh_sessions as s', 's.id', '=', 'v.session_id')
            ->where('v.path', $path)->whereBetween('v.created_at', $this->range())->distinct()->count('s.vid');
        $exits = (int) DB::table('rg_bh_views as v')
            ->joinSub(DB::table('rg_bh_views')->selectRaw('max(id) mid')->whereBetween('created_at', $this->range())->groupBy('session_id'), 'x', 'x.mid', '=', 'v.id')
            ->where('v.path', $path)->count();
        $bounces = (int) DB::table('rg_bh_sessions')->whereBetween('started_at', $this->range())->where('landing_path', $path)->where('views', '<=', 1)->where('engaged_s', '<', 10)->count();
        $title = (clone $v)->whereNotNull('title')->orderByDesc('id')->value('title') ?: $k->title;
        $readRate = $views ? $k->read_n / $views : 0;

        $days = [];
        foreach (CarbonPeriod::create($this->fromDate, $this->toDate) as $d) $days[$d->toDateString()] = ['d' => $d->toDateString(), 'views' => 0, 'avg_s' => 0, 'avg_scroll' => 0];
        $dayV = self::local('created_at');
        foreach ((clone $v)->selectRaw("DATE($dayV) d, count(*) views, avg(engaged_s) avg_s, avg(scroll_pct) avg_scroll")->groupBy('d')->get() as $r) {
            if (isset($days[$r->d])) $days[$r->d] = ['d' => $r->d, 'views' => (int) $r->views, 'avg_s' => round((float) $r->avg_s, 1), 'avg_scroll' => round((float) $r->avg_scroll, 1)];
        }

        $sources = DB::table('rg_bh_sessions')->whereBetween('started_at', $this->range())->where('landing_path', $path)
            ->selectRaw('source, source_name, count(*) n')->groupBy('source', 'source_name')->orderByDesc('n')->limit(12)->get();
        $prev = (clone $v)->selectRaw("coalesce(prev_path, '') p, count(*) n")->groupBy('p')->orderByDesc('n')->limit(12)->get()
            ->map(fn ($r) => ['path' => $r->p === '' ? null : $r->p, 'n' => (int) $r->n]);
        $next = DB::table('rg_bh_views as v')->join('rg_bh_views as n', fn ($j) => $j->on('n.session_id', '=', 'v.session_id')->whereRaw('n.seq = v.seq + 1'))
            ->where('v.path', $path)->whereBetween('v.created_at', $this->range())
            ->selectRaw('n.path, count(*) n')->groupBy('n.path')->orderByDesc('n')->limit(12)->get()
            ->map(fn ($r) => ['path' => $r->path, 'n' => (int) $r->n]);
        $devices = (clone $v)->selectRaw('device k, count(*) n, avg(engaged_s) avg_s, avg(scroll_pct) avg_scroll')->groupBy('k')->orderByDesc('n')->get()
            ->map(fn ($r) => ['k' => $r->k, 'n' => (int) $r->n, 'avg_s' => round((float) $r->avg_s), 'avg_scroll' => round((float) $r->avg_scroll, 1)]);
        $events = DB::table('rg_bh_events')->whereBetween('created_at', $this->range())->where('path', $path)
            ->selectRaw('name, label, count(*) n')->groupBy('name', 'label')->orderByDesc('n')->limit(30)->get();

        return [
            'meta' => $this->meta() + ['path' => $path],
            'title' => $title,
            'type' => $k->page_type,
            'kpis' => [
                'views' => $views, 'visitors' => $visitors, 'sessions' => (int) $k->sessions,
                'avg_s' => round((float) $k->avg_s), 'avg_scroll' => round((float) $k->avg_scroll, 1),
                'read_rate' => round($readRate * 100, 1), 'entries' => (int) $k->entries,
                'exit_rate' => $views ? round($exits / $views * 100, 1) : 0,
                'bounce_rate' => $k->entries ? round($bounces / $k->entries * 100, 1) : 0,
                'clicks_per_view' => $views ? round($k->clicks / $views, 2) : 0,
                'interest' => $views ? self::interest((float) $k->avg_s, (float) $k->avg_scroll, $readRate) : 0,
                'avg_load_ms' => $k->avg_load ? (int) round($k->avg_load) : null,
            ],
            'days' => array_values($days),
            'scroll' => $this->reach($path, null),
            'sections' => $this->sectionStats($path, null),
            'elements' => $this->elements($path, null, 25),
            'events' => $events,
            'sources' => $sources,
            'prev' => $prev,
            'next' => $next,
            'devices' => $devices,
        ];
    }

    /** Share of views (%) that scrolled at least d% of the page, d = 0..100. */
    private function reach(string $path, ?string $device): array
    {
        $rows = $this->views()->where('path', $path)->when($device, fn ($w) => $w->where('device', $device))
            ->selectRaw('scroll_pct p, count(*) n')->groupBy('p')->pluck('n', 'p')->all();
        $total = array_sum($rows);
        $out = [];
        $acc = 0;
        for ($d = 100; $d >= 0; $d--) {
            $acc += (int) ($rows[$d] ?? 0);
            $out[$d] = $total ? round($acc / $total * 100, 1) : 0;
        }
        ksort($out);
        return array_values($out);
    }

    /** Sections of the page (by their heading): average seconds read, share of views that reached them. */
    private function sectionStats(string $path, ?string $device): array
    {
        $rows = $this->views()->where('path', $path)->when($device, fn ($w) => $w->where('device', $device))
            ->whereNotNull('sections')->orderByDesc('id')->limit(3000)->pluck('sections');
        $n = $rows->count();
        if (!$n) return ['views' => 0, 'rows' => []];
        $agg = [];
        $order = 0;
        foreach ($rows as $json) {
            $list = json_decode((string) $json, true);
            if (!is_array($list)) continue;
            foreach ($list as $i => $s) {
                if (!is_array($s) || !isset($s[0])) continue;
                $label = (string) $s[0];
                if (!isset($agg[$label])) $agg[$label] = ['label' => $label, 'sec' => 0, 'reached' => 0, 'pos' => 0, 'seen' => 0, 'first' => $order++];
                $agg[$label]['sec'] += (int) ($s[1] ?? 0);
                $agg[$label]['reached'] += !empty($s[2]) ? 1 : 0;
                $agg[$label]['pos'] += $i;
                $agg[$label]['seen']++;
            }
        }
        $totalSec = max(1, array_sum(array_column($agg, 'sec')));
        $out = array_map(fn ($a) => [
            'label' => $a['label'],
            'avg_s' => round($a['sec'] / $n, 1),
            'share' => round($a['sec'] / $totalSec * 100, 1),
            'reach' => round($a['reached'] / $n * 100, 1),
            'pos' => $a['pos'] / max(1, $a['seen']),
        ], $agg);
        // sections that are on the page now (seen in many views) in page order; rare ones after
        usort($out, fn ($a, $b) => $a['pos'] <=> $b['pos']);
        return ['views' => $n, 'rows' => array_map(fn ($r) => array_diff_key($r, ['pos' => 1]), array_values($out))];
    }

    /** Most clicked elements. */
    private function elements(string $path, ?string $device, int $limit): array
    {
        $total = DB::table('rg_bh_clicks')->where('path', $path)->whereBetween('created_at', $this->range())
            ->when($device, fn ($w) => $w->where('device', $device))->count();
        $rows = DB::table('rg_bh_clicks')->where('path', $path)->whereBetween('created_at', $this->range())
            ->when($device, fn ($w) => $w->where('device', $device))
            ->selectRaw("coalesce(sel, concat('@', round(x / 40), ',', round(y / 40))) k, max(sel) sel, max(text) text, max(href) href, max(tag) tag, count(*) n, count(distinct view_id) views, sum(rage) rage")
            ->groupBy('k')->orderByDesc('n')->limit($limit)->get()
            ->map(fn ($r) => ['sel' => $r->sel, 'text' => $r->text, 'href' => $r->href, 'tag' => $r->tag, 'n' => (int) $r->n, 'views' => (int) $r->views, 'rage' => (int) $r->rage, 'share' => $total ? round($r->n / $total * 100, 1) : 0]);
        return ['total' => $total, 'rows' => $rows];
    }

    // ------------------------------------------------------------------ heatmap

    public function heatmap(string $path, string $device): array
    {
        $path = Behavior::normalizePath($path);
        $device = in_array($device, ['desktop', 'tablet', 'mobile'], true) ? $device : 'desktop';
        $points = DB::table('rg_bh_clicks')->where('path', $path)->where('device', $device)->whereBetween('created_at', $this->range())
            ->orderByDesc('id')->limit(8000)->get(['sel', 'rx', 'ry', 'x', 'y', 'vw', 'doc_h', 'rage'])
            ->map(fn ($c) => [$c->sel, $c->rx, $c->ry, (int) $c->x, (int) $c->y, (int) $c->vw, (int) $c->doc_h, (int) $c->rage])->all();
        $v = $this->views()->where('path', $path)->where('device', $device)
            ->selectRaw('count(*) views, avg(vh) vh, avg(doc_h) doc_h, avg(engaged_s) avg_s, avg(scroll_pct) avg_scroll')->first();
        $counts = $this->views()->where('path', $path)->selectRaw('device, count(*) n')->groupBy('device')->pluck('n', 'device');
        return [
            'meta' => $this->meta() + ['path' => $path, 'device' => $device],
            'views' => (int) $v->views,
            'by_device' => ['desktop' => (int) ($counts['desktop'] ?? 0), 'tablet' => (int) ($counts['tablet'] ?? 0), 'mobile' => (int) ($counts['mobile'] ?? 0)],
            'fold' => $v->vh ? (int) round($v->vh) : null,
            'doc_h' => $v->doc_h ? (int) round($v->doc_h) : null,
            'avg_s' => round((float) $v->avg_s),
            'avg_scroll' => round((float) $v->avg_scroll, 1),
            'points' => $points,
            'scroll' => $this->reach($path, $device),
            'sections' => $this->sectionStats($path, $device),
            'elements' => $this->elements($path, $device, 30),
        ];
    }

    // ------------------------------------------------------------------ visits

    public function sessionList(array $o): array
    {
        $per = 30;
        $page = max(1, (int) ($o['page'] ?? 1));
        $q = $this->sessions()
            ->when(!empty($o['source']), fn ($w) => $w->where('source', $o['source']))
            ->when(!empty($o['device']), fn ($w) => $w->where('device', $o['device']))
            ->when(!empty($o['country']), fn ($w) => $w->where('country', strtoupper((string) $o['country'])))
            ->when(!empty($o['returning']), fn ($w) => $w->where('is_new', 0))
            ->when(!empty($o['min_views']), fn ($w) => $w->where('views', '>=', (int) $o['min_views']))
            ->when(!empty($o['path']), fn ($w) => $w->whereExists(fn ($x) => $x->from('rg_bh_views')->whereColumn('rg_bh_views.session_id', 'rg_bh_sessions.id')->where('rg_bh_views.path', Behavior::normalizePath((string) $o['path']))))
            ->when(!empty($o['event']), fn ($w) => $w->whereExists(fn ($x) => $x->from('rg_bh_events')->whereColumn('rg_bh_events.session_id', 'rg_bh_sessions.id')->where('rg_bh_events.name', $o['event'])));
        $total = (clone $q)->count();
        $rows = $q->orderByDesc('started_at')->offset(($page - 1) * $per)->limit($per)
            ->get(['id', 'vid', 'is_new', 'started_at', 'last_at', 'landing_path', 'source', 'source_name', 'referrer_host', 'utm_campaign', 'device', 'os', 'browser', 'country', 'member', 'views', 'engaged_s', 'events']);
        $paths = DB::table('rg_bh_views')->whereIn('session_id', $rows->pluck('id'))->orderBy('seq')->get(['session_id', 'path'])->groupBy('session_id');
        $rows = $rows->map(function ($r) use ($paths) {
            $a = (array) $r;
            $a['paths'] = ($paths[$r->id] ?? collect())->pluck('path')->take(8)->values()->all();
            $a['vid'] = substr($r->vid, 0, 6);
            return $a;
        });
        return ['meta' => $this->meta(), 'rows' => $rows, 'total' => $total, 'page' => $page, 'per' => $per];
    }

    public function session(int $id): array
    {
        $s = DB::table('rg_bh_sessions')->where('id', $id)->first();
        if (!$s) return ['missing' => true];
        $views = DB::table('rg_bh_views')->where('session_id', $id)->orderBy('seq')
            ->get(['id', 'seq', 'path', 'title', 'page_type', 'created_at', 'updated_at', 'engaged_s', 'scroll_pct', 'clicks', 'device', 'vw', 'load_ms', 'sections']);
        $events = DB::table('rg_bh_events')->where('session_id', $id)->orderBy('id')->limit(400)->get(['view_id', 'name', 'label', 'value', 'created_at']);
        $clicks = DB::table('rg_bh_clicks')->whereIn('view_id', $views->pluck('id'))->orderBy('id')->limit(400)->get(['view_id', 'text', 'href', 'tag', 'rage', 'created_at']);
        $history = DB::table('rg_bh_sessions')->where('vid', $s->vid)->orderByDesc('started_at')->limit(20)
            ->get(['id', 'started_at', 'landing_path', 'source', 'source_name', 'views', 'engaged_s']);
        $s = (array) $s;
        $s['vid'] = substr($s['vid'], 0, 6);
        unset($s['sid']);
        return [
            'session' => $s,
            'views' => $views->map(function ($v) {
                $a = (array) $v;
                $a['sections'] = $v->sections ? json_decode($v->sections, true) : [];
                return $a;
            }),
            'events' => $events,
            'clicks' => $clicks,
            'history' => $history,
        ];
    }

    // ------------------------------------------------------------------ actions

    public function events(): array
    {
        $ev = fn () => DB::table('rg_bh_events')->whereBetween('created_at', $this->range());
        $top = fn (string $name, int $limit = 15) => $ev()->where('name', $name)->selectRaw('label, count(*) n, count(distinct session_id) sessions')
            ->groupBy('label')->orderByDesc('n')->limit($limit)->get();

        $funnel = [];
        $steps = $ev()->where('name', 'planner_step')->selectRaw('value, count(distinct session_id) n')->groupBy('value')->pluck('n', 'value');
        $plannerViews = $this->views()->where('page_type', 'planner')->distinct()->count('session_id');
        $funnel[] = ['step' => 'Opened the planner', 'n' => (int) $plannerViews];
        // the first step: a trail, a hero, markers, food, beaches, nature or a custom trip (trail, hero and marker trips skip Destination and Interests)
        $funnel[] = ['step' => 'Picked a kind of trip', 'n' => (int) $ev()->where('name', 'planner_kind')->distinct()->count('session_id')];
        foreach ([0 => 'Starting point', 1 => 'Destination', 2 => 'Days and pace', 3 => 'Interests', 4 => 'Your route', 5 => 'Preview'] as $i => $label) {
            $funnel[] = ['step' => $label, 'n' => (int) ($steps[$i] ?? 0)];
        }
        $funnel[] = ['step' => 'Trip created', 'n' => (int) $ev()->where('name', 'trip_created')->distinct()->count('session_id')];

        $ctaByPage = $ev()->whereIn('name', ['plan_trip_click', 'sign_up_click', 'list_business_click', 'save_to_trip', 'inquiry_submit'])
            ->selectRaw('name, path, count(*) n')->groupBy('name', 'path')->orderByDesc('n')->limit(30)->get();
        $rage = DB::table('rg_bh_clicks')->whereBetween('created_at', $this->range())->where('rage', 1)
            ->selectRaw('path, max(text) text, max(sel) sel, count(*) n')->groupBy('path', 'sel')->orderByDesc('n')->limit(20)->get();

        return [
            'meta' => $this->meta(),
            'totals' => $this->eventTotals(60),
            'searches' => $top('search', 30),
            'no_results' => $top('search_no_results', 20),
            'search_picks' => $top('search_select', 20),
            'outbound' => $top('outbound', 20),
            'videos' => $top('video_play', 15),
            'map' => $top('map_province', 15),
            'saved' => $top('save_to_trip', 15),
            'destinations' => $top('planner_destination', 15),
            'kinds' => $top('planner_kind', 20),
            'funnel' => $funnel,
            'cta' => $ctaByPage,
            'rage' => $rage,
        ];
    }

    // ------------------------------------------------------------------ flows

    public function flows(): array
    {
        $transitions = $this->views()->where('seq', '>', 1)->whereNotNull('prev_path')
            ->selectRaw('prev_path a, path b, count(*) n')->groupBy('a', 'b')->orderByDesc('n')->limit(40)->get();
        $exitIds = DB::table('rg_bh_views')->selectRaw('max(id) mid')->whereBetween('created_at', $this->range())->groupBy('session_id');
        $exits = DB::table('rg_bh_views as v')->joinSub($exitIds, 'x', 'x.mid', '=', 'v.id')
            ->selectRaw('v.path, count(*) n')->groupBy('v.path')->orderByDesc('n')->limit(20)->get();
        $viewsBy = $this->views()->whereIn('path', $exits->pluck('path'))->selectRaw('path, count(*) n')->groupBy('path')->pluck('n', 'path');
        $exits = $exits->map(fn ($r) => ['path' => $r->path, 'exits' => (int) $r->n, 'views' => (int) ($viewsBy[$r->path] ?? 0), 'rate' => ($viewsBy[$r->path] ?? 0) ? round($r->n / $viewsBy[$r->path] * 100, 1) : 0]);

        $journeys = [];
        DB::table('rg_bh_views as v')->join('rg_bh_sessions as s', 's.id', '=', 'v.session_id')
            ->whereBetween('s.started_at', $this->range())->where('v.seq', '<=', 4)
            ->orderBy('v.session_id')->orderBy('v.seq')->limit(60000)
            ->get(['v.session_id', 'v.path'])
            ->groupBy('session_id')
            ->each(function ($rows) use (&$journeys) {
                $k = implode(' › ', $rows->pluck('path')->all());
                $journeys[$k] = ($journeys[$k] ?? 0) + 1;
            });
        arsort($journeys);
        $journeys = array_slice($journeys, 0, 25, true);

        return [
            'meta' => $this->meta(),
            'transitions' => $transitions,
            'landing' => $this->landing(20),
            'exits' => $exits,
            'journeys' => collect($journeys)->map(fn ($n, $k) => ['steps' => explode(' › ', $k), 'n' => $n])->values(),
        ];
    }

    // ------------------------------------------------------------------ live

    public function live(): array
    {
        $since = now()->subMinutes(5);
        $active = DB::table('rg_bh_sessions')->where('last_at', '>=', $since)->orderByDesc('last_at')->limit(100)
            ->get(['id', 'started_at', 'last_at', 'landing_path', 'source', 'source_name', 'device', 'country', 'views', 'engaged_s', 'is_new']);
        $last = DB::table('rg_bh_views')->whereIn('id', DB::table('rg_bh_views')->selectRaw('max(id)')->whereIn('session_id', $active->pluck('id'))->groupBy('session_id'))
            ->get(['session_id', 'path', 'title'])->keyBy('session_id');
        $perMinute = DB::table('rg_bh_views')->where('created_at', '>=', now()->subMinutes(30))
            ->selectRaw("DATE_FORMAT(created_at, '%Y-%m-%d %H:%i') m, count(*) n")->groupBy('m')->pluck('n', 'm');
        $minutes = [];
        for ($i = 29; $i >= 0; $i--) {
            $m = now()->subMinutes($i)->format('Y-m-d H:i');
            $minutes[] = ['m' => now()->subMinutes($i)->setTimezone(self::TZ)->format('H:i'), 'n' => (int) ($perMinute[$m] ?? 0)];
        }
        return [
            'now' => now()->setTimezone(self::TZ)->toDateTimeString(),
            'active' => $active->map(fn ($s) => (array) $s + ['path' => $last[$s->id]->path ?? $s->landing_path, 'title' => $last[$s->id]->title ?? null]),
            'minutes' => $minutes,
        ];
    }

    // ------------------------------------------------------------------ status

    public static function status(): array
    {
        $tables = collect(Behavior::TABLES)->every(fn ($t) => Schema::hasTable($t));
        $last = $tables ? DB::table('rg_bh_views')->max('created_at') : null;
        $ga4 = SiteTags::gtagIds();
        return [
            'app_env' => app()->environment(),
            'url' => rtrim((string) config('app.url'), '/'),
            'collecting' => Behavior::collecting(),
            'tables' => $tables,
            'last_view_at' => $last,
            'views_24h' => $tables ? DB::table('rg_bh_views')->where('created_at', '>=', now()->subDay())->count() : 0,
            'sessions_24h' => $tables ? DB::table('rg_bh_sessions')->where('started_at', '>=', now()->subDay())->count() : 0,
            'analytics_enabled' => (bool) RgSetting::get('analytics_enabled', true),
            'behavior_enabled' => (bool) RgSetting::get('behavior_enabled', true),
            'ga4' => array_values(array_filter($ga4, fn ($id) => str_starts_with($id, 'G-'))),
            'gtm' => SiteTags::gtmId(),
            'clarity' => SiteTags::clarityId(),
            'pixel' => SiteTags::pixelId(),
            'verify_google' => count(SiteTags::codes(SiteTags::setting('verify_google'))) > 0 || collect(array_keys(SiteTags::files()))->contains(fn ($f) => str_starts_with($f, 'google')),
            'verify_bing' => count(SiteTags::codes(SiteTags::setting('verify_bing'))) > 0 || isset(SiteTags::files()['BingSiteAuth.xml']),
            'canonical_host' => (string) config('rg.canonical_host'),
            'sitemap' => url('/sitemap.xml'),
        ];
    }
}
