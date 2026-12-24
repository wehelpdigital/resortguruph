<?php

namespace App\Http\Controllers;

use App\Services\MapExplorer;

/**
 * The interactive Philippines map (/philippines-map): a clickable province map whose modal shows
 * what there is to see and do in the province (App\Services\MapExplorer, shapes from
 * database/data/ph_map.json, per-province data from database/data/map/ via `rg:map-data`).
 */
class MapController extends Controller
{
    public function index(MapExplorer $map)
    {
        $shapes = $map->shapes();
        abort_unless(!empty($shapes['provinces']), 404);

        return view('map.index', [
            'shapes' => $shapes,
            'rows' => $map->index(),
            'url' => url(route('map.index', [], false)),
        ]);
    }

    /** One province's modal data, as JSON (fetched when the province is clicked). */
    public function province(MapExplorer $map, string $slug)
    {
        $key = $map->keyFor($slug);
        abort_unless($key, 404);

        // the smallest WebP copy that fills a card (640) or the modal's cover (1280)
        $d = $map->province($key);
        $fit = function (?array $p, int $w) { if ($p && !empty($p['src'])) $p['img'] = \App\Support\Img::best($p['src'], $w); return $p; };
        $d['cover'] = $fit($d['cover'] ?? null, 1280);
        foreach (['places', 'fiestas', 'foods'] as $list) {
            foreach ($d[$list] ?? [] as $i => $row) {
                $d[$list][$i]['photo'] = $fit($row['photo'] ?? null, 640);
                // a guide merged after the data was built: link to the page that replaced it
                if (is_string($row['url'] ?? null) && str_starts_with($row['url'], '/') && ($to = \App\Support\Redirects::target($row['url']))) $d[$list][$i]['url'] = $to;
            }
        }

        return response()->json($d)
            ->header('Cache-Control', 'public, max-age=3600')
            ->header('X-Robots-Tag', 'noindex');
    }
}
