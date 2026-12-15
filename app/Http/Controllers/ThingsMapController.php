<?php

namespace App\Http\Controllers;

use App\Services\HistoryTrails;
use App\Services\ThingsMap;

/**
 * Data of the Things to Do maps (partials/things-map), fetched when the map scrolls into view so the
 * hub pages do not carry it in their HTML: the province outlines (shared by every map, cached by the
 * browser for a day) and each page's places.
 */
class ThingsMapController extends Controller
{
    public const KINDS = ['activities', 'buys', 'cultures', 'foods', 'fiestas'];

    public function land()
    {
        $land = HistoryTrails::land([-100, -100, 1200, 1900]);
        return response()->json(['d' => $land['d'], 'labels' => $land['labels']], 200, [
            'Cache-Control' => 'public, max-age=86400',
            'X-Robots-Tag' => 'noindex',
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    public function data(ThingsMap $maps, string $kind)
    {
        abort_unless(in_array($kind, self::KINDS, true), 404);
        $map = $kind === 'fiestas' ? $maps->fiestas() : $maps->hub($kind);
        return response()->json([
            'filters' => $map['filters'],
            'items' => $map['items'],
            'places' => $map['places'],
            'bbox' => $map['bbox'],
            'noun' => (ThingsMap::TEXT[$kind] ?? ThingsMap::TEXT['activities'])['noun'],
        ], 200, [
            'Cache-Control' => 'public, max-age=600',
            'X-Robots-Tag' => 'noindex',
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
}
