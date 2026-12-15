<?php

namespace App\Http\Controllers;

use App\Services\HubItems;
use Illuminate\Http\Request;

/**
 * One item page of a hub: /{hub path}/{item slug}, e.g.
 * /filipino-food-dishes-what-to-eat/adobo. The route passes the hub key as a
 * default (see routes/web.php). Unknown slugs are a 404. Items without written
 * content (database/data/hub_items/{hub}.json) still get a page, marked noindex.
 */
class HubItemController extends Controller
{
    public function show(Request $request, string $item)
    {
        // the hub key is a route default (appended after {item}, so read it by name)
        $hub = (string) $request->route('hub');
        $cfg = HubItems::cfg($hub);
        $found = $cfg ? HubItems::find($hub, $item) : null;
        abort_unless($found, 404);

        $it = $found['item'];
        $cat = $found['category'];
        $content = HubItems::content($hub, $item);
        $written = (bool) ($content['written'] ?? false);

        return view('hubs.item', [
            'hub' => $hub,
            'cfg' => $cfg,
            'item' => $it,
            'category' => $cat,
            'content' => $content,
            'written' => $written,
            'photos' => HubItems::photos($hub, $it),
            'related' => HubItems::related($hub, $cat, $item, 8),
            'towns' => HubItems::towns($hub, $it, $content, 12),
            'url' => url(HubItems::url($hub, $item)),
            'hubUrl' => url(HubItems::hubUrl($hub)),
            'modified' => HubItems::itemModified($hub, $item),
            'published' => HubItems::itemPublished($hub, $item),
        ]);
    }
}
