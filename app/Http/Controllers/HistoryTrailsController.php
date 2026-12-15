<?php

namespace App\Http\Controllers;

use App\Services\HistoryTrails;

/**
 * Trace Philippine History: the hub (/trace-philippine-history) and one map page per trail
 * (/trace-philippine-history/{slug}), from database/data/history/*.json (App\Services\HistoryTrails).
 */
class HistoryTrailsController extends Controller
{
    public function index()
    {
        $pages = HistoryTrails::pages();
        abort_unless($pages, 404);

        return view('history.index', [
            'hub' => HistoryTrails::hub(),
            'pages' => $pages,
            'url' => url(HistoryTrails::url()),
        ]);
    }

    public function show(string $slug)
    {
        $page = HistoryTrails::page($slug);
        abort_unless($page, 404);

        return view('history.show', [
            'page' => $page,
            'others' => array_values(array_filter(HistoryTrails::pages(), fn ($p) => $p['slug'] !== $slug)),
            'url' => url(HistoryTrails::url($slug)),
            'hubUrl' => url(HistoryTrails::url()),
        ]);
    }
}
