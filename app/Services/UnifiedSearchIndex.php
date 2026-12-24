<?php

namespace App\Services;

use App\Models\RgBlogPost;
use App\Models\RgKeyword;
use App\Models\RgResort;
use App\Models\RgTouristSpot;
use App\Http\Controllers\DestinationsController;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Builds the flat, type-tagged JSON index that powers the unified
 * homepage typeahead search. Sources scanned (each contributes a
 * group of items with type / label / sub / url / haystack / volume
 * / image fields):
 *
 *   - destination  → published keyword pages (food + resort cats)
 *   - resort       → published rg_resorts (proper listings)
 *   - restaurant   → published rg_restaurants
 *   - spot         → published rg_tourist_spots
 *   - blog         → published rg_blog_posts
 *   - region       → destination clusters (Luzon, Visayas, etc.)
 *
 * Cached 1 hour (the underlying data changes slowly + the JSON is
 * shipped inline on every homepage hit). Cache key includes a row-
 * count fingerprint so adding/removing content invalidates within
 * the hour.
 */
class UnifiedSearchIndex
{
    private const CACHE_TTL = 600;

    private ?array $keywordImageMap = null;

    public function build(): array
    {
        $fingerprint = $this->fingerprint();
        // v4: festivals, towns covered in a province guide, places of search_places.php; v3: every published guide, labels without search volume; v2: the seeded sample restaurants are left out (App\Support\DemoBusinesses)
        return Cache::remember("rg.unified_search.v4.{$fingerprint}", self::CACHE_TTL, function () {
            return array_merge(
                $this->regions(),
                $this->destinations(),
                $this->resorts(),
                $this->restaurants(),
                $this->spots(),
                $this->blog(),
                $this->fiestas(),
                $this->places(),
                $this->towns(),
            );
        });
    }

    /**
     * Host-relative /storage URL so search thumbnails load on whatever
     * host the site is viewed from (matching how the rest of the site
     * references media), not the absolute APP_URL that asset() would emit.
     */
    private function mediaUrl(string $path): string
    {
        return '/storage/' . ltrim($path, '/');
    }

    /**
     * Map of keyword_id => representative image URL, taken from the first
     * published tourist spot (then a restaurant) attached to that keyword.
     * Lets destination + region results borrow a real photo instead of a
     * flat icon. Memoized for the build.
     */
    private function keywordImages(): array
    {
        if ($this->keywordImageMap !== null) {
            return $this->keywordImageMap;
        }
        $map = [];
        if (Schema::hasTable('rg_tourist_spots')) {
            $spots = RgTouristSpot::query()
                ->where('status', 'published')
                ->whereNotNull('keyword_id')
                ->with('media')
                ->get();
            foreach ($spots as $s) {
                if (!isset($map[$s->keyword_id]) && $s->media) {
                    $map[$s->keyword_id] = $this->mediaUrl($s->media->path);
                }
            }
        }
        if (Schema::hasTable('rg_restaurant_listings') && Schema::hasTable('rg_restaurants')) {
            $rows = DB::table('rg_restaurant_listings')
                ->join('rg_restaurants', 'rg_restaurant_listings.restaurant_id', '=', 'rg_restaurants.id')
                ->where('rg_restaurants.status', 'published')
                ->where(fn ($q) => \App\Support\DemoBusinesses::whereRealEmail($q, 'rg_restaurants.email'))
                ->whereNotNull('rg_restaurants.hero_path')
                ->select('rg_restaurant_listings.keyword_id', 'rg_restaurants.hero_path')
                ->get();
            foreach ($rows as $r) {
                if ($r->keyword_id !== null && !isset($map[$r->keyword_id]) && $r->hero_path) {
                    $map[$r->keyword_id] = $this->mediaUrl($r->hero_path);
                }
            }
        }
        return $this->keywordImageMap = $map;
    }

    /**
     * Row-count fingerprint so the cache invalidates when content
     * is added/removed without needing a manual flush.
     */
    private function fingerprint(): string
    {
        // Count + latest updated_at per source table (incl. rg_media, where
        // tourist-spot photos live) so the cache invalidates not just when
        // rows are added/removed but whenever an item — including its image —
        // is edited in the backend. Keeps search thumbnails in sync with edits.
        $tables = [
            'rg_keywords', 'rg_resorts', 'rg_restaurants',
            'rg_tourist_spots', 'rg_blog_posts', 'rg_media',
        ];
        $parts = [];
        foreach ($tables as $table) {
            if (!Schema::hasTable($table)) {
                $parts[] = '-';
                continue;
            }
            if (Schema::hasColumn($table, 'updated_at')) {
                $row = DB::table($table)->selectRaw('COUNT(*) AS c, MAX(updated_at) AS u')->first();
                $parts[] = ((int) ($row->c ?? 0)) . ':' . ((string) ($row->u ?? ''));
            } else {
                $parts[] = (string) DB::table($table)->count();
            }
        }
        return md5(implode('|', $parts));
    }

    private function regions(): array
    {
        $clusters = DestinationsController::clusterMetadata();
        $byCluster = RgKeyword::query()
            ->whereIn('category', ['resort', 'food'])
            ->whereHas('seoPages', fn($q) => $q->where('is_published', true))
            ->get()
            ->groupBy('cluster_tag');

        $kwImg = $this->keywordImages();
        $items = [];
        foreach ($clusters as $slug => $meta) {
            $count = isset($byCluster[$slug]) ? $byCluster[$slug]->count() : 0;
            if ($count === 0) continue;
            $img = null;
            foreach ($byCluster[$slug] as $kw) {
                if (!empty($kwImg[$kw->id])) {
                    $img = $kwImg[$kw->id];
                    break;
                }
            }
            $items[] = [
                'type' => 'region',
                'label' => (string) $meta['name'],
                'sub' => $count . ' destinations and food pages',
                'url' => route('destinations.index') . '#cluster-' . $slug,
                'haystack' => mb_strtolower($meta['name'] . ' ' . ($meta['tagline'] ?? '')),
                'volume' => 0,
                'image' => $img,
            ];
        }
        return $items;
    }

    private function destinations(): array
    {
        $clusters = DestinationsController::clusterMetadata();
        // every published guide (the researched town guides have no search volume, so a top-800 cut left them all
        // out), except near-twin pages whose canonical points at another guide
        $keywords = RgKeyword::query()
            ->whereIn('category', ['resort', 'food'])
            ->whereHas('seoPages', fn($q) => $q->where('is_published', true)
                ->where(fn ($c) => $c->whereNull('canonical_url')->orWhere('canonical_url', '')->orWhereRaw("canonical_url = CONCAT('/', rg_seo_pages.slug)")))
            ->with(['seoPages' => fn ($q) => $q->where('is_published', true)->select('id', 'keyword_id', 'h1')])
            ->orderByDesc('search_volume_monthly')
            ->get(['id', 'phrase', 'slug', 'category', 'cluster_tag', 'search_volume_monthly', 'notes']);
        $small = ['in', 'of', 'the', 'and', 'near', 'at', 'to', 'for', 'a', 'on', 'del', 'de'];
        $title = fn (string $s) => implode(' ', array_map(fn ($w, $i) => $i > 0 && in_array($w, $small, true) ? $w : mb_strtoupper(mb_substr($w, 0, 1)) . mb_substr($w, 1), $ws = explode(' ', mb_strtolower(trim($s))), array_keys($ws)));

        $kwImg = $this->keywordImages();
        // Cluster-level fallback: first available keyword image per cluster,
        // so a destination without its own attached spot still shows a real
        // photo from the same region instead of a flat icon.
        $clusterImg = [];
        foreach ($keywords as $kw) {
            if (!isset($clusterImg[$kw->cluster_tag]) && !empty($kwImg[$kw->id])) {
                $clusterImg[$kw->cluster_tag] = $kwImg[$kw->id];
            }
        }
        $items = [];
        foreach ($keywords as $kw) {
            $clusterName = $clusters[$kw->cluster_tag]['name'] ?? ucfirst($kw->cluster_tag);
            $town = ($kw->notes ?? '') === 'town-research';
            $h1 = (string) optional($kw->seoPages->first())->h1;
            // the researched town guides read best by their H1 ("Tourist Spots in General Luna, Surigao del Norte");
            // the keyword guides by their phrase in title case. Search volume stays a ranking tiebreak, never shown.
            $label = $town && $h1 !== '' ? $h1 : $title((string) $kw->phrase);
            $kind = $town ? 'Town guide' : ($kw->category === 'food' ? 'Food guide' : 'Travel guide');
            $items[] = [
                'type' => 'destination',
                'label' => $label,
                'sub' => $clusterName . ' · ' . $kind,
                'url' => url('/' . $kw->slug),
                'haystack' => mb_strtolower($kw->phrase . ' ' . $label . ' ' . $clusterName),
                'volume' => (int) $kw->search_volume_monthly,
                'image' => $kwImg[$kw->id] ?? ($clusterImg[$kw->cluster_tag] ?? null),
            ];
        }
        return $items;
    }

    private function resorts(): array
    {
        if (!Schema::hasTable('rg_resorts')) return [];
        $rows = RgResort::query()
            ->where('status', 'published')->real()
            ->orderByDesc('updated_at')
            ->limit(400)
            ->get(['id', 'name', 'slug', 'city', 'province', 'tagline', 'hero_path']);
        $items = [];
        foreach ($rows as $r) {
            $loc = trim(($r->city ?? '') . (($r->city && $r->province) ? ', ' : '') . ($r->province ?? ''));
            $items[] = [
                'type' => 'resort',
                'label' => $r->name,
                'sub' => $loc !== '' ? $loc : ($r->tagline ?? 'Resort'),
                'url' => url('/listing/' . $r->slug),
                'haystack' => mb_strtolower($r->name . ' ' . $loc . ' ' . ($r->tagline ?? '')),
                'volume' => 0,
                'image' => $r->hero_path ? $this->mediaUrl($r->hero_path) : null,
            ];
        }
        return $items;
    }

    private function restaurants(): array
    {
        if (!Schema::hasTable('rg_restaurants')) return [];
        $rows = DB::table('rg_restaurants')
            ->leftJoin('rg_restaurant_listings', 'rg_restaurants.id', '=', 'rg_restaurant_listings.restaurant_id')
            ->leftJoin('rg_keywords', 'rg_restaurant_listings.keyword_id', '=', 'rg_keywords.id')
            ->where('rg_restaurants.status', 'published')
            ->where(fn ($q) => \App\Support\DemoBusinesses::whereRealEmail($q, 'rg_restaurants.email'))
            ->select(
                'rg_restaurants.id',
                'rg_restaurants.name',
                'rg_restaurants.city',
                'rg_restaurants.cuisine',
                'rg_restaurants.hero_path',
                'rg_keywords.slug as keyword_slug'
            )
            ->orderBy('rg_restaurants.name')
            ->limit(800)
            ->get();
        $items = [];
        $seen = [];
        foreach ($rows as $r) {
            if (isset($seen[$r->id])) continue;
            $seen[$r->id] = true;
            $url = $r->keyword_slug ? url('/' . $r->keyword_slug) : url('/food-trip');
            $items[] = [
                'type' => 'restaurant',
                'label' => $r->name,
                'sub' => trim(($r->cuisine ?? '') . (($r->cuisine && $r->city) ? ' · ' : '') . ($r->city ?? '')),
                'url' => $url,
                'haystack' => mb_strtolower(($r->name ?? '') . ' ' . ($r->city ?? '') . ' ' . ($r->cuisine ?? '')),
                'volume' => 0,
                'image' => $r->hero_path ? $this->mediaUrl($r->hero_path) : null,
            ];
        }
        return $items;
    }

    private function spots(): array
    {
        if (!Schema::hasTable('rg_tourist_spots')) return [];
        $rows = RgTouristSpot::query()
            ->where('status', 'published')
            ->whereNotNull('keyword_id')
            ->with(['media', 'keyword'])
            ->limit(800)
            ->get();
        $items = [];
        foreach ($rows as $s) {
            $url = $s->keyword ? url('/' . $s->keyword->slug) : route('destinations.index');
            $loc = $s->location ?: ($s->region_label ?? '');
            $items[] = [
                'type' => 'spot',
                'label' => $s->name,
                'sub' => $loc !== '' ? $loc : 'Tourist spot',
                'url' => $url,
                'haystack' => mb_strtolower(($s->name ?? '') . ' ' . $loc . ' ' . ($s->region_label ?? '')),
                'volume' => 0,
                'image' => $s->media ? $this->mediaUrl($s->media->path) : null,
            ];
        }
        return $items;
    }

    private function fiestas(): array
    {
        if (!Schema::hasTable('rg_fiestas')) return [];
        $items = [];
        foreach (DB::table('rg_fiestas')->where('is_published', true)->orderBy('name')->get(['name', 'slug', 'city_or_town', 'province']) as $f) {
            $loc = implode(', ', array_filter([trim((string) $f->city_or_town), trim((string) $f->province)]));
            $items[] = [
                'type' => 'fiesta',
                'label' => (string) $f->name,
                'sub' => $loc !== '' ? $loc : 'Festival',
                'url' => route('fiestas.show', $f->slug),
                'haystack' => mb_strtolower($f->name . ' ' . $loc),
                'volume' => 0,
                'image' => null,
            ];
        }
        return $items;
    }

    /** Places people search for that we cover inside another guide (database/data/search_places.php). */
    private function places(): array
    {
        $items = [];
        foreach ((require database_path('data/search_places.php'))['places'] as $p) {
            foreach (\App\Support\GuideExtras::live($p['links']) as $l) {
                $items[] = ['type' => 'destination', 'label' => $l['label'], 'sub' => $p['sub'], 'url' => url('/' . $l['slug']),
                    'haystack' => $p['names'], 'volume' => 0, 'image' => null];
            }
        }
        return $items;
    }

    /** Every town without a guide of its own, leading to the guide of its province ("Panabo City, Davao del Norte"). */
    private function towns(): array
    {
        $guides = \App\Support\GuideLinks::index();
        $have = [];
        foreach ($guides['towns'] as $t) $have[\App\Support\GuideLinks::norm($t['prov']) . '|' . TravelGeo::townKey($t['town'])] = true;
        $items = [];
        foreach (app(TravelGeo::class)->origins() as [$key, $name, $prov]) {
            $np = \App\Support\GuideLinks::norm($prov);
            $guide = $guides['provinces'][$np] ?? null;
            if (!$guide || isset($have[$np . '|' . substr($key, strpos($key, '|') + 1)])) continue;
            $items[] = [
                'type' => 'town',
                'label' => $name . ', ' . $guide['prov'],
                'sub' => 'See our ' . $guide['prov'] . ' guide',
                'url' => url($guide['url']),
                'haystack' => mb_strtolower($name . ' ' . $guide['prov']),
                'volume' => 0,
                'image' => null,
            ];
        }
        return $items;
    }

    private function blog(): array
    {
        if (!Schema::hasTable('rg_blog_posts')) return [];
        $rows = RgBlogPost::query()
            ->where('status', 'published')
            ->orderByDesc('published_at')
            ->limit(60)
            ->get(['id', 'title', 'slug', 'excerpt', 'cover_path']);
        $items = [];
        foreach ($rows as $p) {
            $items[] = [
                'type' => 'blog',
                'label' => $p->title,
                'sub' => $p->excerpt ? mb_substr(strip_tags($p->excerpt), 0, 80) : 'Blog post',
                'url' => url('/blog/' . $p->slug),
                'haystack' => mb_strtolower($p->title . ' ' . ($p->excerpt ?? '')),
                'volume' => 0,
                'image' => $p->cover_path ? $this->mediaUrl($p->cover_path) : null,
            ];
        }
        return $items;
    }
}
