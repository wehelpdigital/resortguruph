<?php

namespace App\Http\Controllers;

use App\Models\RgFiesta;
use App\Models\RgContentBlock;
use App\Services\BlockRenderer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class FiestaController extends Controller
{
    /**
     * GET /fiestas — list page, grouped by region cluster.
     *
     * Renders the published fiestas sorted alphabetically inside each
     * region. The grouping order on the page follows REGION_LABELS in
     * the model so the geographic flow matches the user's mental map
     * (north-to-south Luzon then Visayas-Mindanao then offshore).
     */
    public function index()
    {
        // Cache the grouping query — fiesta data changes infrequently
        // and the join + group-by is otherwise repeated on every hit.
        $grouped = Cache::remember('fiesta-list-by-region', 600, function () {
            $rows = RgFiesta::query()
                ->where('is_published', true)
                ->orderBy('name')
                ->get();
            $byRegion = [];
            foreach (array_keys(RgFiesta::REGION_LABELS) as $regionKey) {
                $byRegion[$regionKey] = $rows->where('region_cluster', $regionKey)->values();
            }
            return $byRegion;
        });

        return view('fiestas.index', [
            'grouped' => $grouped,
            'totalCount' => array_sum(array_map(fn ($c) => $c->count(), $grouped)),
        ]);
    }

    /**
     * GET /fiestas/{slug} — single fiesta page.
     *
     * The content blocks attach polymorphically via
     * (owner_type='fiesta', owner_id=$fiesta->id), so the existing
     * BlockRenderer service can render the page with zero adapter
     * code on its side.
     */
    public function show(Request $request, RgFiesta $fiesta)
    {
        if (!$fiesta->is_published) abort(404);

        // Best-effort pageview bump — same bot-filter approach the
        // keyword pages use so traffic figures stay roughly honest.
        $this->incrementPageviews($fiesta, (string) $request->userAgent());

        // hand-written search titles (database/data/page_meta.php) replace the template ones; not saved
        \App\Support\PageMeta::apply('fiestas/' . $fiesta->slug, $fiesta);

        $blocks = RgContentBlock::forOwner('fiesta', $fiesta->id);

        // "More festivals" band, always four cards (a short row left empty columns): same month
        // first, then same region, then the nearest months. Each photo once, not the page's own.
        $base = fn () => RgFiesta::query()->where('is_published', 1)->where('id', '<>', $fiesta->id)->whereNotNull('cover_image_path');
        $more = collect();
        $seen = [$fiesta->coverUrl() => true];
        $take = function ($rows) use (&$more, &$seen) {
            foreach ($rows as $f) {
                if ($more->count() >= 4) return;
                $u = $f->coverUrl();
                if ($u === '' || isset($seen[$u])) continue;
                $seen[$u] = true;
                $more->push($f);
            }
        };
        $take($base()->where(fn ($q) => $q->where('month', $fiesta->month)->orWhere('region_cluster', $fiesta->region_cluster))
            ->orderByRaw('month = ? desc', [(int) $fiesta->month])
            ->orderByDesc('pageviews_30d')
            ->limit(16)->get());
        if ($more->count() < 4 && (int) $fiesta->month > 0) {
            $m = (int) $fiesta->month;
            $take($base()->whereNotIn('id', $more->pluck('id'))->whereBetween('month', [1, 12])
                ->orderByRaw('LEAST(ABS(CAST(month AS SIGNED) - ?), 12 - ABS(CAST(month AS SIGNED) - ?))', [$m, $m])
                ->orderByDesc('pageviews_30d')
                ->limit(24)->get());
        }
        if ($more->count() < 4) {
            $take($base()->whereNotIn('id', $more->pluck('id'))->orderByDesc('pageviews_30d')->limit(24)->get());
        }

        return view('fiestas.show', [
            'fiesta' => $fiesta,
            'blocks' => $blocks,
            'renderer' => app(BlockRenderer::class),
            'more' => $more,
        ]);
    }

    /**
     * Skip the pageview bump when the request looks like a bot. Same
     * UA list KeywordPageController uses so the two verticals stay in
     * sync without copying duplicate logic.
     */
    private function incrementPageviews(RgFiesta $fiesta, string $userAgent): void
    {
        $botPatterns = ['Googlebot', 'Bingbot', 'AhrefsBot', 'SemrushBot', 'MJ12bot', 'DotBot', 'YandexBot'];
        foreach ($botPatterns as $pattern) {
            if (stripos($userAgent, $pattern) !== false) return;
        }
        if (\App\Support\Behavior::heatmapMode()) return;
        // query builder, not Eloquent: a visit must not bump updated_at (the sitemap's <lastmod>)
        \Illuminate\Support\Facades\DB::table($fiesta->getTable())->where('id', $fiesta->id)->increment('pageviews_30d');
    }
}
