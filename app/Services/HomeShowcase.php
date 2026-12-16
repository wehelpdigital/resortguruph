<?php

namespace App\Services;

use App\Http\Controllers\DestinationsController;
use App\Support\RegionResolver;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Data for the hand-designed homepage (resources/views/home/showcase.blade.php).
 * Everything is cached for 10 minutes; content still comes from the DB so
 * admin edits (pages, fiestas, reviews, blog) show up automatically.
 */
class HomeShowcase
{
    /** Destinations featured in the "Trending" row: label => [phrase match, photo]. */
    private const TRENDING = [
        // the fourth entry: other photos of the place for the header menu on a page that shows the first
        'El Nido' => ['el nido', 'destinations/el-nido-3.jpg', 'Palawan', ['spots/el-nido-big-lagoon-tour-a.jpg', 'destinations/el-nido-1.jpg']],
        'Boracay' => ['boracay', 'destinations/boracay-2.jpg', 'Aklan', ['spots/boracay-white-beach-stations-1-2-3.jpg', 'destinations/boracay-1.jpg']],
        'Bohol' => ['bohol', 'food-locations/bohol.jpg', 'Central Visayas', ['places/chocolate-hills-complex-carmen.jpg', 'spots/panglao-alona-beach.jpg']],
        'Cebu' => ['cebu', 'spots/cebu-city-magellans-cross-and-basilica-del-santo-nino.jpg', 'Central Visayas', ['destinations/cebu-city-3.jpg', 'spots/cebu-city-tops-lookout.jpg']],
        'Coron' => ['coron', 'food-locations/coron-2.jpg', 'Palawan'],
        'Vigan' => ['vigan', 'destinations/vigan-2.jpg', 'Ilocos Sur'],
        'Baguio' => ['baguio', 'food-locations/baguio.jpg', 'Benguet'],
        'Tagaytay' => ['tagaytay', 'food-locations/tagaytay.jpg', 'Cavite'],
        'La Union' => ['la union', 'spots/la-union-san-juan-surf-beach-urbiztondo.jpg', 'Ilocos Region'],
    ];

    public function data(): array
    {
        return Cache::remember('home_showcase_v9', 600, function () {
            $d = [
                'stats' => $this->stats(),
                'trending' => $this->trending(),
                'styles' => $this->styles(),
                'fiestas' => $this->fiestas(),
                'regions' => $this->regions(),
                'reviews' => $this->reviews(),
                'history' => $this->history(),
            ];
            // the blog row skips posts whose cover is already a destination or style photo above
            $used = [];
            foreach (['trending', 'styles', 'fiestas', 'regions'] as $k) foreach ($d[$k] as $row) if (!empty($row['image'])) $used[\App\Support\GuideHtml::photoId((string) $row['image'])] = true;
            $d['posts'] = $this->posts($used);
            $d['faqs'] = $this->faqs();
            return $d;
        });
    }

    private function stats(): array
    {
        $has = fn ($t) => Schema::hasTable($t);
        return [
            'guides' => $has('rg_seo_pages') ? DB::table('rg_seo_pages')->where('is_published', 1)->count() : 0,
            // published reviews only (the generated ones are drafts, never shown or counted)
            'reviews' => $has('rg_destination_reviews') ? DB::table('rg_destination_reviews')->where('status', 'published')->count() : 0,
            'rating' => $has('rg_destination_reviews') ? round((float) DB::table('rg_destination_reviews')->where('status', 'published')->avg('rating'), 1) : 0,
            'spots' => $has('rg_tourist_spots') ? DB::table('rg_tourist_spots')->count() : 0,
            'fiestas' => $has('rg_fiestas') ? DB::table('rg_fiestas')->where('is_published', 1)->count() : 0,
            'posts' => $has('rg_blog_posts') ? DB::table('rg_blog_posts')->where('status', 'published')->count() : 0,
        ];
    }

    private function trending(): array
    {
        $out = [];
        foreach (self::TRENDING as $label => $row) {
            [$match, $img, $area, $alts] = $row + [3 => []];
            $base = DB::table('rg_keywords as k')->join('rg_seo_pages as p', 'p.keyword_id', '=', 'k.id')
                ->where('p.is_published', 1)->where('k.phrase', 'like', "%{$match}%");
            // link the page itself, not a near-twin that points its canonical at another page
            $page = (clone $base)->where(fn ($q) => $q->whereNull('p.canonical_url')->orWhere('p.canonical_url', '')->orWhereRaw("p.canonical_url = concat('/', p.slug)"))
                ->orderByRaw("k.category = 'resort' desc")->orderByDesc('k.search_volume_monthly')->first(['k.slug']);
            if (!$page) continue;
            $out[] = [
                'name' => $label,
                'area' => $area,
                'url' => url($page->slug),
                'image' => '/storage/rg-media/' . $img,
                'alts' => array_map(fn ($a) => '/storage/rg-media/' . $a, $alts),
                'guides' => (clone $base)->count(),
            ];
        }
        return $out;
    }

    private function styles(): array
    {
        $img = fn ($p) => '/storage/rg-media/' . $p;
        return [
            ['title' => 'Beaches and islands', 'text' => 'Lagoons, sandbars and island hopping', 'url' => route('destinations.index'), 'image' => $img('spots/el-nido-small-lagoon-tour-a.jpg'), 'c' => '#13669c'],
            ['title' => 'Filipino dishes', 'text' => 'Adobo, sisig, kakanin and more', 'url' => route('foods.index'), 'image' => $img('foods/adobo-1.jpg'), 'c' => '#c0392b'],
            ['title' => 'Adventures', 'text' => 'Treks, dives, falls and surf', 'url' => route('activities.index'), 'image' => $img('adventures/mt-pinatubo-crater-trek.jpg'), 'c' => '#4338ca'],
            ['title' => 'Festivals', 'text' => 'A fiesta somewhere every month', 'url' => route('fiestas.index'), 'image' => $img('fiestas/masskara.jpg'), 'c' => '#be185d'],
            ['title' => 'History trails', 'text' => 'From Magellan to EDSA, stop by stop', 'url' => route('history.index'), 'image' => $img('places/aguinaldo-shrine-kawit.jpg'), 'c' => '#b45309'],
            ['title' => 'Pasalubong', 'text' => 'What to bring home and where', 'url' => route('buys.index'), 'image' => $img('buys/guimaras-mangoes-2.jpg'), 'c' => '#7c3aed'],
        ];
    }

    private function fiestas(): array
    {
        if (!Schema::hasTable('rg_fiestas')) return ['month' => '', 'items' => []];
        $m = (int) now()->format('n');
        $pick = function (int $month) {
            return DB::table('rg_fiestas')->where('is_published', 1)->where('month', $month)->whereNotNull('cover_image_path')
                ->orderByDesc('pageviews_30d')->limit(8)->get(['slug', 'name', 'city_or_town', 'province', 'date_label', 'cover_image_path'])
                ->filter(fn ($f) => \App\Support\GuideHtml::usable('/storage/' . ltrim($f->cover_image_path, '/')))->take(4)->values()->all();
        };
        $items = $pick($m);
        $month = $m;
        if (count($items) < 3) {
            $next = $m === 12 ? 1 : $m + 1;
            $items = array_slice(array_merge($items, $pick($next)), 0, 4);
            $month = count($pick($m)) ? $m : $next;
        }
        return [
            'month' => date('F', mktime(0, 0, 0, $month, 1)),
            'items' => array_map(fn ($f) => [
                'name' => preg_replace('/\s*\(.*\)$/', '', $f->name),
                'place' => trim(($f->city_or_town ?: '') . ($f->province ? ', ' . $f->province : ''), ', '),
                'when' => $f->date_label,
                'url' => route('fiestas.show', $f->slug),
                'image' => '/storage/' . ltrim($f->cover_image_path, '/'),
            ], $items),
        ];
    }

    /** Journeys drawn on the homepage history map, in drawing order (slugs of database/data/history). */
    private const HISTORY_TRAILS = [
        'magellan-expedition-philippines-1521',
        'legazpi-expedition-founding-of-manila-1565-1571',
        'capitals-of-the-philippines-1565-1976',
        'jose-rizal-trail',
        'first-republic-aguinaldo-trail-1898-1901',
        'bataan-death-march-route',
    ];
    /** The historical marker on the markers card (Fort Santiago, Manila), then a spare. */
    private const HISTORY_MARKERS = ['Q40314993', 'Q24733593'];
    /** The people on the heroes card, in the hub's order. */
    private const HISTORY_HEROES = ['lapulapu', 'gabriela-silang', 'jose-rizal', 'andres-bonifacio', 'melchora-aquino', 'apolinario-mabini'];

    /**
     * The history band: a few journeys as curved lines on the map of the islands (positions from
     * HistoryTrails::mapStops, the viewBox of public/images/ph-map-outline.svg), the stops of the
     * other trails as faint dots, a historical marker photo and some heroes with their portraits.
     */
    private function history(): array
    {
        $pages = \App\Services\HistoryTrails::pages();
        if (!$pages) return [];
        $curve = function (array $a, array $b): string {
            // the same bend as the trail maps (history/engine)
            $dx = $b['x'] - $a['x']; $dy = $b['y'] - $a['y'];
            $len = hypot($dx, $dy) ?: 1; $bend = .14 * $len;
            return sprintf('M%.1f %.1fQ%.1f %.1f %.1f %.1f', $a['x'], $a['y'], ($a['x'] + $b['x']) / 2 - $dy / $len * $bend, ($a['y'] + $b['y']) / 2 + $dx / $len * $bend, $b['x'], $b['y']);
        };

        $trails = [];
        foreach (self::HISTORY_TRAILS as $slug) {
            $p = $pages[$slug] ?? null;
            if (!$p || $p['kind'] !== 'journey') continue;
            $ms = \App\Services\HistoryTrails::mapStops($p);
            $byI = array_column($ms, null, 'i');
            // the line is drawn edge by edge at an even speed: a stop's pin shows when the line reaches it
            $d = '';
            $run = 0.0;
            $reach = [];
            foreach ($ms as $s) {
                foreach ($s['from'] as $f) {
                    if (!isset($byI[$f])) continue;
                    $d .= $curve($byI[$f], $s);
                    $run += hypot($s['x'] - $byI[$f]['x'], $s['y'] - $byI[$f]['y']) * 1.03;
                    $reach[$s['i']] ??= $run;
                }
            }
            if ($d === '' || $run <= 0) continue;
            $pins = [];
            foreach ($ms as $s) $pins[round($s['x']) . ',' . round($s['y'])] ??= [round($s['x'], 1), round($s['y'], 1), round(($reach[$s['i']] ?? 0) / $run, 3)];
            $trails[] = [
                'slug' => $slug,
                'title' => (string) ($p['card_title'] ?? $p['h1']),
                'period' => (string) ($p['period'] ?? ''),
                'color' => $p['color'],
                'url' => url(\App\Services\HistoryTrails::url($slug)),
                'd' => $d,
                'pins' => array_values($pins),
            ];
        }

        // every other trail's stops, faint, one dot per spot
        $dots = [];
        foreach ($pages as $slug => $p) {
            if (in_array($slug, self::HISTORY_TRAILS, true)) continue;
            foreach (\App\Services\HistoryTrails::mapStops($p) as $s) $dots[round($s['x'] / 6) . ',' . round($s['y'] / 6)] = [round($s['x']), round($s['y'])];
        }

        $marker = null;
        $byQid = array_column(\App\Services\HistoricalMarkers::all(), null, 'qid');
        foreach (self::HISTORY_MARKERS as $q) {
            $m = isset($byQid[$q]) ? (\App\Services\HistoricalMarkers::inProvince($byQid[$q]['province'])[$q] ?? null) : null;
            $ph = $m ? \App\Services\HistoricalMarkers::photo($m) : null;
            if ($ph) { $marker = ['src' => $ph['src'], 'alt' => $ph['alt']]; break; }
        }

        $heroes = [];
        foreach (self::HISTORY_HEROES as $slug) {
            $p = \App\Services\Heroes::page($slug);
            if (!$p) continue;
            $heroes[] = [
                'name' => (string) $p['name'],
                'url' => url(\App\Services\Heroes::url($slug)),
                'portrait' => \App\Services\Heroes::portrait($p)['src'] ?? null,
                'years' => \App\Services\Heroes::years($p),
            ];
        }

        return ['trails' => $trails, 'dots' => array_values($dots), 'marker' => $marker, 'heroes' => $heroes];
    }

    private function regions(): array
    {
        $meta = DestinationsController::clusterMetadata();
        $counts = DB::table('rg_keywords as k')->join('rg_seo_pages as p', 'p.keyword_id', '=', 'k.id')->where('p.is_published', 1)
            ->get(['k.cluster_tag', 'k.phrase'])->groupBy(fn ($k) => RegionResolver::resolve($k->cluster_tag, $k->phrase))->map->count();
        $order = ['palawan', 'visayas', 'north-luzon', 'bicol', 'mindanao', 'batangas', 'cavite', 'rizal', 'laguna', 'metro-manila', 'pampanga', 'quezon', 'bulacan'];
        $out = [];
        foreach ($order as $slug) {
            if (!isset($meta[$slug])) continue;
            $out[] = ['name' => $meta[$slug]['name'], 'url' => route('destinations.cluster', $slug), 'count' => (int) ($counts[$slug] ?? 0), 'image' => '/storage/rg-media/landmarks/' . $slug . '.jpg'];
        }
        return $out;
    }

    private function reviews(): array
    {
        if (!Schema::hasTable('rg_destination_reviews')) return [];
        $rows = DB::table('rg_destination_reviews as r')->leftJoin('rg_keywords as k', 'k.id', '=', 'r.keyword_id')
            ->where('r.rating', '>=', 5)->where('r.status', 'published')
            ->whereRaw('char_length(r.review_text) between 140 and 280')
            ->orderByDesc('r.is_featured')->orderBy('r.id')->limit(60)
            ->get(['r.reviewer_name', 'r.reviewer_location', 'r.reviewer_avatar', 'r.rating', 'r.review_text', 'k.phrase', 'k.slug']);
        $seen = []; $out = [];
        foreach ($rows as $r) {
            // seeded reviews share templates: skip repeats of the same opening words or reviewer
            // the same template with another place name ("Drove down to Boracay / Bacolod ...") counts as a repeat too
            $words = preg_split('/\s+/', trim(strtolower(preg_replace('/[^a-z ]/i', '', $r->review_text))));
            $sig = implode(' ', array_slice($words, 0, 3));
            $end = implode(' ', array_slice($words, -5));
            if (isset($seen[$r->reviewer_name]) || isset($seen['sig:' . $sig]) || isset($seen['end:' . $end])) continue;
            $seen[$r->reviewer_name] = true; $seen['sig:' . $sig] = true; $seen['end:' . $end] = true;
            $av = (string) $r->reviewer_avatar;
            $out[] = [
                'name' => $r->reviewer_name, 'from' => $r->reviewer_location, 'rating' => (int) $r->rating, 'text' => $r->review_text,
                'about' => $r->phrase ? ucwords($r->phrase) : null, 'url' => $r->slug ? url($r->slug) : null,
                'avatar' => $av === '' ? \App\Support\Avatar::initials($r->reviewer_name) : (preg_match('#^https?://#', $av) ? $av : '/storage/' . ltrim($av, '/')),
            ];
            if (count($out) >= 6) break;
        }
        return $out;
    }

    private function posts(array $usedPhotos = []): array
    {
        if (!Schema::hasTable('rg_blog_posts')) return [];
        return DB::table('rg_blog_posts')->where('status', 'published')->whereNotNull('cover_path')
            ->orderByDesc('published_at')->limit(12)->get(['slug', 'title', 'excerpt', 'cover_path', 'published_at'])
            ->reject(fn ($p) => isset($usedPhotos[\App\Support\GuideHtml::photoId('/storage/' . ltrim($p->cover_path, '/'))]))
            ->take(3)->map(fn ($p) => ['title' => $p->title, 'excerpt' => $p->excerpt, 'url' => route('blog.show', $p->slug), 'image' => '/storage/' . ltrim($p->cover_path, '/'), 'date' => $p->published_at ? date('M j, Y', strtotime($p->published_at)) : ''])
            ->all();
    }

    private function faqs(): array
    {
        $home = DB::table('rg_static_pages')->where('slug', 'home')->value('id');
        $raw = $home ? DB::table('rg_content_blocks')->where('owner_type', 'static_page')->where('owner_id', $home)->where('block_type', 'home_faq')->value('payload_json') : null;
        $p = $raw ? json_decode($raw, true) : [];
        $items = $p['items'] ?? $p['faqs'] ?? [];
        if (is_string($items)) $items = json_decode($items, true) ?: [];
        $out = [];
        foreach ((array) $items as $it) {
            $q = trim((string) ($it['q'] ?? $it['question'] ?? '')); $a = trim((string) ($it['a'] ?? $it['answer'] ?? ''));
            if ($q !== '' && $a !== '') $out[] = ['q' => $q, 'a' => $a];
        }
        return array_slice($out, 0, 8);
    }
}
