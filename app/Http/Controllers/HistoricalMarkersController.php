<?php

namespace App\Http\Controllers;

use App\Services\HistoricalMarkers;
use App\Services\HistoryTrails;

/**
 * Historical markers of the Philippines (App\Services\HistoricalMarkers): the hub with every marker
 * on one map, a page per province and a page per marker.
 */
class HistoricalMarkersController extends Controller
{
    public function index()
    {
        abort_unless(HistoricalMarkers::count() > 0, 404);

        return view('markers.index', ['url' => url(HistoricalMarkers::url())]);
    }

    /** The pins of the hub map (fetched when the map nears the screen). */
    public function pins()
    {
        return response()->json(['pins' => HistoricalMarkers::pins()])
            ->header('Cache-Control', 'public, max-age=3600')
            ->header('X-Robots-Tag', 'noindex');
    }

    public function province(string $province)
    {
        $p = HistoricalMarkers::provinces()[$province] ?? null;
        abort_unless($p, 404);

        return view('markers.province', [
            'slug' => $province,
            'prov' => $p,
            'markers' => HistoricalMarkers::inProvince($province),
            'url' => url(HistoricalMarkers::url($province)),
        ]);
    }

    public function show(string $province, string $slug)
    {
        $m = HistoricalMarkers::find($province, $slug);
        if (!$m && ($to = HistoricalMarkers::movedTo($province, $slug))) {
            [$p, $s] = explode('/', $to, 2);
            return redirect(HistoricalMarkers::url($p, $s), 301);
        }
        abort_unless($m, 404);

        return view('markers.show', [
            'm' => $m,
            'w' => HistoricalMarkers::written($m['qid']),
            'prov' => HistoricalMarkers::provinces()[$province],
            'nearby' => HistoricalMarkers::nearby($m, 8),
            'url' => url(HistoricalMarkers::url($province, $slug)),
        ]);
    }
}
