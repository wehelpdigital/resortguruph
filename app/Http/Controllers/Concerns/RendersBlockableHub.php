<?php

namespace App\Http\Controllers\Concerns;

use App\Models\RgContentBlock;
use App\Services\BlockRenderer;
use App\Support\LiveEditToken;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Shared block-render logic for the 4 hub-page controllers
 * (FoodsController, ActivitiesController, BuysController,
 * CulturesController). Each hub has a corresponding
 * rg_static_pages row keyed by slug; when blocks are attached
 * the controller's index() renders the block stream + passes
 * categories context. Otherwise the controller falls through to
 * its legacy hardcoded view.
 *
 * Backwards-compatible: a hub with zero blocks renders unchanged.
 * Live Editor support: the request's _lt query is validated
 * against the static_page slug and live_edit is passed into
 * BlockRenderer context.
 */
trait RendersBlockableHub
{
    protected function renderHubBlocks(string $slug, array $hubData = [])
    {
        $page = DB::table('rg_static_pages')->where('slug', $slug)->where('is_published', 1)->first();
        if (!$page) return null;

        $blocks = RgContentBlock::forOwner('static_page', $page->id);
        if ($blocks->isEmpty()) return null;

        $liveEdit = false;
        $request = request();
        if ($request instanceof Request && $request->query('_lt')) {
            $liveEdit = LiveEditToken::valid($slug, $request->query('_lt'));
        }

        $renderer = app(BlockRenderer::class);
        $parts = $renderer->renderEach($blocks, array_merge([
            'static_page_id' => $page->id,
            'hub_slug' => $slug,
            'live_edit' => $liveEdit,
        ], $hubData));

        // the hub's map (App\Services\ThingsMap) goes before the first category grid; not in the live editor
        $mapHtml = '';
        if (!$liveEdit && isset(\App\Services\HubItems::HUBS[$slug])) {
            try {
                $mapHtml = view('partials.things-map', ['map' => app(\App\Services\ThingsMap::class)->hub($slug), 'kind' => $slug])->render();
            } catch (\Throwable $e) {
                report($e);
            }
        }
        $rendered = '';
        foreach ($parts as $part) {
            if ($mapHtml !== '' && $part['type'] === 'hub_category_grid') {
                $rendered .= $mapHtml;
                $mapHtml = '';
            }
            $rendered .= $part['html'];
        }
        $rendered .= $mapHtml;

        return view('hubs.blocks', [
            'page' => $page,
            'hub' => $slug,
            'renderedBlocks' => $rendered,
            'liveEdit' => $liveEdit,
            'hubItemList' => $liveEdit ? [] : $this->hubItemList($slug, $rendered),
        ]);
    }

    /**
     * The item pages the rendered hub links to, in page order ([['name', 'url']]), for the
     * CollectionPage ItemList: only written pages, and only those whose card is on the page.
     */
    protected function hubItemList(string $hub, string $html): array
    {
        $base = \App\Services\HubItems::hubUrl($hub);
        if ($base === '' || !preg_match_all('~href="' . preg_quote($base, '~') . '/([a-z0-9-]+)"~', $html, $m)) return [];
        $out = [];
        foreach (array_unique($m[1]) as $slug) {
            $found = \App\Services\HubItems::find($hub, $slug);
            if (!$found || !\App\Services\HubItems::written($hub, $slug)) continue;
            $name = trim((string) ($found['item']['name'] ?? ''));
            if ($name === '') continue;
            $out[] = ['name' => $name, 'url' => url(\App\Services\HubItems::url($hub, $slug))];
        }
        return $out;
    }
}
