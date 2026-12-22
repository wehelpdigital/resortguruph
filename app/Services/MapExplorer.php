<?php

namespace App\Services;

use App\Support\GuideHtml;
use App\Support\Redirects;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Data for the interactive Philippines map (/philippines-map).
 *
 * Shapes come from database/data/ph_map.json (tools/map/build_ph_map.php). What a province
 * holds comes from the same sources as the town guides and the trip planner: the photographed
 * spots (TripRecommender::candidates), the published town and province guides, the researched
 * fiestas, the town research dishes and the hub item pages that name the province. Only photos
 * with a known free licence are shown, each with its credit.
 */
class MapExplorer
{
    private const CACHE = 'map_explorer_v1_';
    private const LICENSED = '~wikimedia|commons|cc[ -]?by|cc0|public domain|pexels|unsplash|pixabay~i';

    /** Spot types grouped the way the trip builder groups its cards. */
    public const GROUP_OF = [
        'market' => 'food', 'farm' => 'food', 'beach' => 'sea', 'island' => 'sea', 'dive site' => 'sea', 'resort area' => 'sea',
        'waterfall' => 'water', 'lake' => 'water', 'river' => 'water', 'spring' => 'water', 'mountain' => 'hills', 'cave' => 'hills',
        'viewpoint' => 'hills', 'park' => 'parks', 'church' => 'church', 'museum' => 'heritage', 'heritage' => 'heritage', 'landmark' => 'heritage',
    ];
    public const GROUP_LABEL = [
        'sea' => 'Beaches and islands', 'water' => 'Waterfalls, lakes and rivers', 'hills' => 'Mountains, caves and viewpoints',
        'heritage' => 'Museums and heritage', 'church' => 'Churches', 'parks' => 'Parks and plazas', 'food' => 'Markets and farms', 'other' => 'More places',
    ];

    private static ?array $shapes = null;

    public function __construct(private TravelGeo $geo, private TripRecommender $trips) {}

    public function shapes(): array
    {
        if (self::$shapes === null) {
            $f = base_path('database/data/ph_map.json');
            self::$shapes = is_file($f) ? (json_decode((string) file_get_contents($f), true) ?: []) : [];
        }
        return self::$shapes;
    }

    public static function slug(string $prov): string
    {
        return Str::slug($prov);
    }

    /** province key by its slug, or null */
    public function keyFor(string $slug): ?string
    {
        foreach ($this->geo->provinces() as $p) if (self::slug($p) === $slug) return $p;
        return null;
    }

    /**
     * The built data lives in database/data/map/ (`php artisan rg:map-data`, committed like the other
     * generated data): checking every photo of a province takes seconds, too slow for a click.
     */
    public static function dir(): string
    {
        return base_path('database/data/map');
    }

    /** The list for the map's side panel and the hover cards: one row per province. */
    public function index(): array
    {
        $f = self::dir() . '/index.json';
        if (is_file($f)) return json_decode((string) file_get_contents($f), true) ?: [];
        return Cache::remember(self::CACHE . 'index', 3600, fn () => $this->buildIndex());
    }

    public function buildIndex(): array
    {
        $regions = [];
        foreach ($this->shapes()['provinces'] ?? [] as $s) $regions[$s['key']] ??= ['region' => $s['region'], 'rcode' => $s['rcode']];
        $rows = [];
        foreach ($regions as $key => $r) {
            $d = $this->province($key);
            $rows[] = [
                'key' => $key, 'slug' => self::slug($key), 'name' => $key, 'region' => $r['region'], 'rcode' => $r['rcode'],
                'island' => $this->islandGroup($key, $r['rcode']),
                'places' => count($d['places']), 'towns' => count($d['towns']), 'fiestas' => count($d['fiestas']), 'foods' => count($d['foods']),
                'photo' => $d['cover']['src'] ?? null, 'blurb' => Str::limit($d['summary'], 140), 'guide' => $d['guide'] ?? null,
            ];
        }
        usort($rows, fn ($a, $b) => strcmp($a['name'], $b['name']));
        return $rows;
    }

    /** Everything the modal shows for one province. */
    public function province(string $prov): array
    {
        $f = self::dir() . '/' . self::slug($prov) . '.json';
        if (is_file($f)) return json_decode((string) file_get_contents($f), true) ?: [];
        return Cache::remember(self::CACHE . 'p_' . md5($prov), 3600, fn () => $this->build($prov));
    }

    public function build(string $prov): array
    {
        $shape = collect($this->shapes()['provinces'] ?? [])->firstWhere('key', $prov) ?: [];
        $redirects = Redirects::map();
        $live = fn (string $slug) => !isset($redirects['/' . $slug]);

        // the province guide
        $guide = null;
        $pslug = Str::slug('tourist spots in ' . $prov);
        $page = DB::table('rg_seo_pages')->where('slug', $pslug)->where('is_published', 1)->first(['slug', 'meta_description', 'h1']);
        if ($page && $live($page->slug)) $guide = '/' . $page->slug;

        // town guides of the province
        $towns = [];
        $townRows = $this->geo->townsOf($prov);
        $slugs = [];
        foreach ($townRows as $k => $t) {
            $tn = preg_replace('~ City$~', '', (string) $t['n']);
            foreach (array_unique([$t['n'], $tn]) as $nm) {
                $slugs[Str::slug('tourist spots in ' . (strcasecmp($nm, $prov) === 0 ? "$nm Town" : $nm) . ' ' . $prov)] = $k;
            }
        }
        if ($slugs) {
            $pages = DB::table('rg_seo_pages')->whereIn('slug', array_keys($slugs))->where('is_published', 1)->get(['slug', 'meta_description']);
            foreach ($pages as $pg) {
                if (!$live($pg->slug)) continue;
                $k = $slugs[$pg->slug];
                if (isset($towns[$k])) continue;
                $t = $townRows[$k];
                $towns[$k] = ['name' => (string) $t['n'], 'url' => '/' . $pg->slug, 'll' => $t['ll'] ?? null, 'blurb' => Str::limit((string) $pg->meta_description, 120), 'spots' => 0];
            }
        }

        // places with a photo (the trip planner's cards, one per place)
        $cands = $this->trips->candidates($prov);
        $places = [];
        foreach ($cands as $c) {
            // the planner's hero, marker and Things to Do cards have pages of their own: the map shows the places
            if ($c['kind'] !== 'place' || !empty($c['origin'])) continue;
            $photo = $this->photo((string) ($c['image'] ?? ''));
            $type = (string) ($c['type'] ?? 'other');
            if (!empty($c['town']) && isset($towns[$c['town']])) $towns[$c['town']]['spots']++;
            $places[] = [
                'title' => (string) $c['title'], 'town' => (string) ($c['place'] ?? ''), 'type' => $type,
                'label' => TravelGeo::TYPE_LABEL[$type] ?? 'Place', 'group' => self::GROUP_OF[$type] ?? 'other',
                'photo' => $photo, 'url' => $c['url'] ?? (isset($towns[$c['town'] ?? '']) ? $towns[$c['town']]['url'] : null),
                'blurb' => (string) ($c['blurb'] ?? ''), 'll' => $c['ll'] ?? null, 'featured' => (bool) ($c['featured'] ?? false),
            ];
        }
        // well-known places first, then the ones with a photo
        usort($places, fn ($a, $b) => [$b['featured'], (bool) $b['photo']] <=> [$a['featured'], (bool) $a['photo']]);

        // festivals (all published ones, with or without a photo)
        $fiestas = [];
        if (Schema::hasTable('rg_fiestas')) {
            foreach (DB::table('rg_fiestas')->where('is_published', 1)->where('province', $prov)->orderBy('month')->orderBy('name')
                ->get(['name', 'slug', 'month', 'date_label', 'city_or_town', 'summary', 'cover_image_path']) as $f) {
                $cover = $f->cover_image_path ? '/storage/' . ltrim((string) $f->cover_image_path, '/') : '';
                $fiestas[] = [
                    'title' => (string) $f->name, 'town' => (string) $f->city_or_town, 'month' => (int) $f->month,
                    'when' => (string) ($f->date_label ?: ''), 'url' => route('fiestas.show', $f->slug, false),
                    'blurb' => Str::limit((string) $f->summary, 140), 'photo' => $cover !== '' ? $this->photo($cover) : null,
                ];
            }
        }

        // dishes from the town research (one per name), with the hub page when there is one
        $hubFoods = $this->hubIndex('foods');
        $foods = []; $seen = [];
        foreach ($this->geo->foods($prov) as $f) {
            $n = trim((string) $f['n']);
            $nk = GuideHtml::nameKey($n);
            if ($n === '' || isset($seen[$nk]) || !self::isDish($n)) continue;
            $seen[$nk] = true;
            $src = GuideHtml::subjectPhoto('food', $n);
            $foods[] = [
                'title' => $n, 'town' => (string) ($f['town'] ?? ''), 'blurb' => Str::limit((string) ($f['d'] ?? ''), 150),
                'where' => Str::limit(trim((string) ($f['w'] ?? '')), 160), 'url' => $hubFoods[$nk] ?? null,
                'photo' => $src !== '' && GuideHtml::usable($src) ? $this->photo($src) : null,
            ];
        }
        usort($foods, fn ($a, $b) => [(bool) $b['url'], (bool) $b['photo']] <=> [(bool) $a['url'], (bool) $a['photo']]);

        // hub pages that name the province (activities, dishes, crafts, cultures)
        $known = [];
        foreach (['activities' => 'Activity', 'foods' => 'Dish', 'buys' => 'Pasalubong', 'cultures' => 'Culture'] as $hub => $label) {
            foreach ($this->hubWhere($hub) as $row) {
                if (!self::placeMatches($row['places'], $prov)) continue;
                $known[] = ['title' => $row['name'], 'url' => $row['url'], 'kind' => $label];
                if (count($known) >= 24) break 2;
            }
        }

        // the cover: a well-known beach, island, waterfall or hill first (a landscape reads better
        // as a banner than a facade), then any well-known place, then any photo
        $cover = null;
        $tries = [
            fn ($p) => $p['featured'] && in_array($p['group'], ['sea', 'water', 'hills'], true),
            fn ($p) => $p['featured'],
            fn ($p) => in_array($p['group'], ['sea', 'water', 'hills'], true),
            fn ($p) => true,
        ];
        foreach ($tries as $ok) {
            foreach ($places as $p) if ($p['photo'] && $ok($p)) { $cover = $p['photo']; break 2; }
        }
        if (!$cover) foreach ($fiestas as $f) if ($f['photo']) { $cover = $f['photo']; break; }

        $region = (string) ($shape['region'] ?? '');
        $summary = $prov . ($region !== '' ? ' is in ' . ($region === 'Metro Manila' ? 'the National Capital Region' : $region) : '') . '.';
        $names = array_slice(array_column($places, 'title'), 0, 3);
        if ($names) {
            $last = array_pop($names);
            $summary .= ' Places in our guides include ' . ($names ? implode(', ', $names) . ' and ' : '') . $last . '.';
        } elseif (!$towns && !$fiestas) {
            $summary .= ' Our guides for it are still being written.';
        }

        return [
            'key' => $prov, 'slug' => self::slug($prov), 'name' => $prov, 'region' => $region, 'rcode' => (string) ($shape['rcode'] ?? ''),
            'summary' => $summary, 'guide' => $guide, 'cover' => $cover,
            'places' => array_slice($places, 0, 60), 'towns' => array_values($towns), 'fiestas' => $fiestas,
            'foods' => array_slice($foods, 0, 40), 'known' => $known,
        ];
    }

    /** ['src', 'credit', 'source_url'] for a library photo with a known free licence, or null. */
    private function photo(string $src): ?array
    {
        if ($src === '' || !GuideHtml::usable($src)) return null;
        $m = GuideHtml::mediaMeta($src) ?: [];
        $credit = trim((string) ($m['credit'] ?? ''));
        $url = trim((string) ($m['source_url'] ?? ''));
        if (!preg_match(self::LICENSED, $credit . ' ' . $url)) return null;
        return ['src' => $src, 'credit' => trim((string) preg_replace('~^Photo:\s*~i', '', $credit)), 'source_url' => $url];
    }

    /** Leaves out produce, crafts and generic lines ("Fresh fish", "Mangoes", "Bamboo crafts"). */
    private static function isDish(string $n): bool
    {
        return !preg_match('~\b(crafts?|cloth|weav|mats?|baskets?|products|produce|vegetables|fruits?|mangoes|bananas|strawberries|salt|vinegar|garlic|onions|coffee beans|fresh (fish|catch|seafood)|catch of the day|farm|eggs|milk)\b~i', $n);
    }

    /** nameKey => hub item URL, for the written hub pages */
    private function hubIndex(string $hub): array
    {
        $out = [];
        foreach ($this->hubWhere($hub) as $row) {
            $out[GuideHtml::nameKey($row['name'])] = $row['url'];
            foreach ($row['alt'] as $a) $out[GuideHtml::nameKey($a)] ??= $row['url'];
        }
        return $out;
    }

    /** Written hub items with the places their "where" list names. */
    private function hubWhere(string $hub): array
    {
        static $memo = [];
        if (isset($memo[$hub])) return $memo[$hub];
        $ctl = [
            'activities' => \App\Http\Controllers\ActivitiesController::class, 'foods' => \App\Http\Controllers\FoodsController::class,
            'buys' => \App\Http\Controllers\BuysController::class, 'cultures' => \App\Http\Controllers\CulturesController::class,
        ][$hub];
        $rows = [];
        foreach (app($ctl)->categories() as $cat) {
            foreach ($cat['items'] ?? [] as $it) {
                $slug = (string) ($it['slug'] ?? '');
                if ($slug === '' || !empty($it['is_festival_card']) || !HubItems::written($hub, $slug)) continue;
                $c = HubItems::content($hub, $slug);
                $name = trim((string) preg_replace('~\s*\(.*?\)~', '', (string) $it['name']));
                $rows[] = [
                    'name' => $name, 'url' => HubItems::url($hub, $slug),
                    'alt' => array_map('trim', preg_split('~\s*/\s*~', $name) ?: []),
                    'places' => array_map(fn ($w) => (string) $w['place'] . ' ' . (string) $w['note'], $c['where'] ?? []),
                ];
            }
        }
        return $memo[$hub] = $rows;
    }

    private static function placeMatches(array $places, string $prov): bool
    {
        $names = [$prov];
        if ($prov === 'Metro Manila') $names = ['Metro Manila', 'Manila', 'Quezon City', 'Makati', 'Taguig', 'Pasig', 'Binondo'];
        if ($prov === 'Cotabato') return (bool) preg_grep('~\b(North )?Cotabato\b(?! City)~', $places) && !preg_grep('~South Cotabato~', $places);
        foreach ($places as $p) foreach ($names as $n) {
            if (preg_match('~\b' . preg_quote($n, '~') . '\b~', $p)) {
                // "Davao del Sur" is not "Davao"; "South Cotabato" is not "Cotabato"
                if ($n === $prov && preg_match('~\b' . preg_quote($n, '~') . ' (del|de) ~', $p) && !str_contains($prov, ' del ')) continue;
                return true;
            }
        }
        return false;
    }

    private function islandGroup(string $prov, string $rcode): string
    {
        if (in_array($rcode, ['VI', 'VII', 'VIII', 'NIR'], true)) return 'Visayas';
        if (in_array($rcode, ['IX', 'X', 'XI', 'XII', 'XIII', 'BARMM'], true)) return 'Mindanao';
        return 'Luzon';
    }
}
