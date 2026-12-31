<?php

namespace App\Http\Controllers;

use App\Models\RgBlogPost;
use App\Models\RgFiesta;
use App\Models\RgKeyword;
use App\Models\RgResort;
use App\Models\RgSeoPage;
use Illuminate\Support\Facades\Cache;

class SitemapController extends Controller
{
    /** The finished sitemap is kept a week and made again once it is an hour old (see index() and warm()). */
    private const KEEP = 604800;
    private const FRESH = 3600;

    /**
     * Building the list reads every page and photo and can take longer than a crawler waits, so a crawler gets the
     * stored copy at once; when that is over an hour old a new one is made after the answer has been sent.
     */
    public function index()
    {
        $host = request()->getHost();
        $hit = Cache::get(self::key($host));
        if (is_array($hit) && !empty($hit['xml'])) {
            $xml = $hit['xml'];
            // one visitor at a time makes the new copy
            if (time() - (int) $hit['at'] > self::FRESH && Cache::add(self::key($host) . '.busy', 1, 600)) {
                \Illuminate\Support\defer(fn () => $this->store($host));
            }
        } else {
            $xml = $this->store($host);
        }
        return response($xml, 200)->header('Content-Type', 'application/xml');
    }

    /** Run by the scheduler (routes/console.php): the copy for the site's own address is ready before a crawler asks. */
    public static function warm(): void
    {
        $host = preg_replace('~^https?://~', '', rtrim(strtolower((string) config('rg.canonical_host')), '/'));
        if ($host === '') return;
        $hit = Cache::get(self::key($host));
        if (is_array($hit) && time() - (int) $hit['at'] < self::FRESH - 600) return;
        \Illuminate\Support\Facades\URL::forceRootUrl('https://' . $host);
        \Illuminate\Support\Facades\URL::forceScheme('https');
        try {
            (new self)->store($host);
        } finally {
            \Illuminate\Support\Facades\URL::forceRootUrl(null);
            \Illuminate\Support\Facades\URL::forceScheme(null);
        }
    }

    private static function key(string $host): string
    {
        return 'rg.sitemap.v27.' . $host;
    }

    private function store(string $host): string
    {
        @set_time_limit(300);
        $xml = $this->build();
        Cache::put(self::key($host), ['at' => time(), 'xml' => $xml], self::KEEP);
        Cache::forget(self::key($host) . '.busy');
        return $xml;
    }

    private function build(): string
    {
            $guideImages = $this->guideImages();
            $photo = fn ($path) => ($path = trim((string) $path)) !== '' && \App\Support\GuideHtml::usable($p = preg_match('~^(https?:)?//|^/~', $path) ? $path : '/storage/' . ltrim($path, '/')) ? [\App\Support\Img::absolute($p)] : [];
            // lastmod only where the date is real: the newest edit of what a listing page shows, a static
            // page's own edit date; none for pages built from code (a date that changes on every
            // rebuild makes search engines ignore lastmod for the whole site)
            $newest = function ($query) {
                $v = $query->max('updated_at');
                return $v ? \Illuminate\Support\Carbon::parse($v)->toAtomString() : null;
            };
            $pagesAt = $newest(RgSeoPage::where('is_published', true));
            $postsAt = $newest(RgBlogPost::where('status', 'published'));
            $fiestasAt = $newest(RgFiesta::where('is_published', true));
            $siteAt = collect([$pagesAt, $postsAt, $fiestasAt])->filter()->map(fn ($d) => \Illuminate\Support\Carbon::parse($d))->max()?->toAtomString();
            // the page's own edit, or the day its text in the view changed (database/data/page_meta.php) when later
            $staticAt = fn (string $slug) => \App\Support\PageMeta::lastmod($slug, \App\Models\RgStaticPage::where('slug', $slug)->where('is_published', true)->first()?->updated_at);
            $urls = [
                ['loc' => route('home'), 'lastmod' => $siteAt, 'priority' => '1.0'],
                ['loc' => route('destinations.index'), 'lastmod' => $pagesAt, 'priority' => '0.9'],
                ['loc' => route('activities.index'), 'lastmod' => null, 'priority' => '0.9'],
                ['loc' => route('foods.index'), 'lastmod' => null, 'priority' => '0.9'],
                ['loc' => route('buys.index'), 'lastmod' => null, 'priority' => '0.9'],
                ['loc' => route('cultures.index'), 'lastmod' => null, 'priority' => '0.9'],
                ['loc' => route('fiestas.index'), 'lastmod' => $fiestasAt, 'priority' => '0.85'],
                ['loc' => route('blog.index'), 'lastmod' => $postsAt, 'priority' => '0.6'],
                ['loc' => route('travel.index'), 'lastmod' => null, 'priority' => '0.7'],
                ['loc' => route('about'), 'lastmod' => $staticAt('about'), 'priority' => '0.4'],
                ['loc' => route('contact'), 'lastmod' => $staticAt('contact'), 'priority' => '0.4'],
                ['loc' => route('terms'), 'lastmod' => $staticAt('terms'), 'priority' => '0.2'],
                ['loc' => route('privacy'), 'lastmod' => $staticAt('privacy'), 'priority' => '0.2'],
                // linked from every page's header or footer
                ['loc' => route('food-trip.index'), 'lastmod' => null, 'priority' => '0.7'],
                ['loc' => route('business.inquiry'), 'lastmod' => \App\Support\PageMeta::lastmod('list-your-business', null), 'priority' => '0.3'],
                ['loc' => route('guide.hundred-islands'), 'lastmod' => \App\Support\PageMeta::lastmod('hundred-islands-alaminos-pangasinan', null), 'priority' => '0.8',
                    'images' => $photo('rg-media/spots/alaminos-hundred-islands-hundred-islands-national-park.jpg')],
                ['loc' => route('guide.baguio'), 'lastmod' => \App\Support\PageMeta::lastmod('tourist-spots-in-baguio', null), 'priority' => '0.8',
                    'images' => $photo('rg-media/places/burnham-park-baguio-city.jpg')],
                ['loc' => route('guide.picnic-grove'), 'lastmod' => \App\Support\PageMeta::lastmod('tagaytay-picnic-grove', null), 'priority' => '0.8',
                    'images' => array_merge($photo('rg-media/places/picnic-grove-tagaytay-city.jpg'), $photo('rg-media/places/taal-volcano-viewpoint-at-picnic-grove-tagaytay.jpg'),
                        $photo('rg-media/places/taal-lake-and-volcano-view-from-the-ridge-tagaytay-city.jpg'))],
                ['loc' => route('guide.panabo'), 'lastmod' => \App\Support\PageMeta::lastmod('tourist-spots-in-panabo', null), 'priority' => '0.8'],
                ['loc' => route('guide.sindangan'), 'lastmod' => \App\Support\PageMeta::lastmod('tourist-spots-in-sindangan', null), 'priority' => '0.8',
                    'images' => $photo('rg-media/places/port-of-sindangan-sindangan.jpg')],
                ['loc' => route('about.logo'), 'lastmod' => null, 'priority' => '0.2'],
                ['loc' => route('sitemap.page'), 'lastmod' => null, 'priority' => '0.2'],
            ];

            // Travel essentials guides
            foreach (array_keys((require database_path('data/travel_essentials.php'))['guides']) as $slug) {
                $urls[] = ['loc' => route('travel.show', $slug), 'lastmod' => null, 'priority' => '0.7'];
            }

            // Philippines trivia: the hub and its lists (database/data/trivia)
            if (\App\Services\Trivia::pages()) {
                $tm = \App\Services\Trivia::modified();
                $urls[] = ['loc' => route('trivia.index'), 'lastmod' => $tm ? date(DATE_ATOM, $tm) : null, 'priority' => '0.8'];
                foreach (\App\Services\Trivia::pages() as $tp) {
                    $urls[] = ['loc' => route('trivia.show', $tp['slug']), 'lastmod' => !empty($tp['modified']) ? date(DATE_ATOM, $tp['modified']) : null, 'priority' => '0.75'];
                }
            }

            // Trace Philippine History: the hub and its trails (database/data/history)
            if (\App\Services\HistoryTrails::pages()) {
                $hm = \App\Services\HistoryTrails::modified();
                $urls[] = ['loc' => route('history.index'), 'lastmod' => $hm ? date(DATE_ATOM, $hm) : null, 'priority' => '0.8'];
                foreach (\App\Services\HistoryTrails::pages() as $hp) {
                    $urls[] = ['loc' => route('history.show', $hp['slug']), 'lastmod' => !empty($hp['modified']) ? date(DATE_ATOM, $hp['modified']) : null, 'priority' => '0.75'];
                }
            }

            // Philippine heroes: the hub and one page per person (database/data/heroes)
            if (\App\Services\Heroes::pages()) {
                $rm = \App\Services\Heroes::modified();
                $urls[] = ['loc' => route('heroes.index'), 'lastmod' => $rm ? date(DATE_ATOM, $rm) : null, 'priority' => '0.8'];
                foreach (\App\Services\Heroes::pages() as $rp) {
                    $urls[] = ['loc' => route('heroes.show', $rp['slug']), 'lastmod' => !empty($rp['modified']) ? date(DATE_ATOM, $rp['modified']) : null, 'priority' => '0.75'];
                }
            }

            // Historical markers: the hub, the province pages that are indexed and the markers with a
            // write-up (database/data/markers); the other marker pages are noindex
            if (\App\Services\HistoricalMarkers::count()) {
                $HM = \App\Services\HistoricalMarkers::class;
                $mm = $HM::modified();
                $urls[] = ['loc' => route('markers.index'), 'lastmod' => $mm ? date(DATE_ATOM, $mm) : null, 'priority' => '0.8'];
                $provLast = [];
                foreach ($HM::all() as $mk) {
                    if (!$HM::isWritten($mk['qid']) || !($w = $HM::written($mk['qid']))) continue;
                    $full = $HM::find($mk['province'], $mk['slug']);
                    $ph = $full ? $HM::photo($full) : null;
                    $urls[] = ['loc' => route('markers.show', [$mk['province'], $mk['slug']]), 'lastmod' => !empty($w['modified']) ? date(DATE_ATOM, $w['modified']) : null, 'priority' => '0.6',
                        'images' => $ph ? [\App\Support\Img::absolute($ph['src'])] : []];
                    if (!empty($w['modified'])) $provLast[$mk['province']] = max($provLast[$mk['province']] ?? 0, $w['modified']);
                }
                foreach (array_keys($HM::provinces()) as $ps) {
                    if ($HM::provinceIndexable($ps)) $urls[] = ['loc' => route('markers.province', $ps), 'lastmod' => !empty($provLast[$ps]) ? date(DATE_ATOM, $provLast[$ps]) : null, 'priority' => '0.65'];
                }
            }

            // the interactive map (database/data/ph_map.json + database/data/map)
            $mf = \App\Services\MapExplorer::dir() . '/index.json';
            $urls[] = ['loc' => route('map.index'), 'lastmod' => is_file($mf) ? date(DATE_ATOM, filemtime($mf)) : null, 'priority' => '0.8'];

            // Hub item pages with a written guide (database/data/hub_items); the others are noindex
            foreach (\App\Services\HubItems::writtenPages() as $hp) {
                // only photos with a known licence go into the image sitemap
                $found = \App\Services\HubItems::find($hp['hub'], $hp['slug']);
                $licensed = $found ? array_values(array_filter(\App\Services\HubItems::photos($hp['hub'], $found['item']), fn ($ph) => $ph['licensed'])) : [];
                $urls[] = ['loc' => url($hp['url']), 'lastmod' => $hp['modified'] ? date(DATE_ATOM, $hp['modified']) : null, 'priority' => '0.7',
                    'images' => array_map(fn ($ph) => \App\Support\Img::absolute($ph['src']), array_slice($licensed, 0, 3))];
            }

            // Individual fiesta pages
            RgFiesta::where('is_published', true)->orderBy('id')->each(function ($f) use (&$urls, $photo) {
                $urls[] = [
                    'loc' => route('fiestas.show', $f->slug),
                    'lastmod' => \App\Support\PageMeta::lastmod('fiestas/' . $f->slug, $f->updated_at),
                    'priority' => '0.65',
                    'images' => $photo($f->cover_image_path),
                ];
            });

            // Cluster hub pages
            $clusterMeta = \App\Http\Controllers\DestinationsController::clusterMetadata();
            $activeClusterSlugs = RgKeyword::query()
                ->whereHas('seoPages', fn($q) => $q->where('is_published', true))
                ->distinct()
                ->pluck('cluster_tag')
                ->filter()
                ->all();
            foreach ($activeClusterSlugs as $slug) {
                if (!isset($clusterMeta[$slug])) continue;
                $urls[] = [
                    'loc' => route('destinations.cluster', $slug),
                    'lastmod' => $pagesAt,
                    'priority' => '0.85',
                ];
            }

            // Iterate ALL published SEO pages (a keyword can have many)
            RgSeoPage::where('is_published', true)
                ->orderByDesc('is_primary')
                ->orderBy('id')
                ->each(function ($page) use (&$urls, $guideImages) {
                    // twin pages that name another page as canonical (tools/content-audit/duplicate_canonicals.php) stay
                    // out; checked on the model, where the canonical of a merged page follows its redirect
                    $canonical = trim((string) $page->canonical_url);
                    if ($canonical !== '' && $canonical !== '/' . $page->slug) return;
                    $urls[] = [
                        'loc' => url($page->slug),
                        'lastmod' => \App\Support\PageMeta::lastmod((string) $page->slug, $page->updated_at),
                        'priority' => $page->is_primary ? '0.9' : '0.7',
                        'images' => $guideImages[$page->id] ?? [],
                    ];
                });

            // Resort detail pages
            RgResort::where('status', 'published')->real()->orderBy('id')->each(function ($r) use (&$urls) {
                $urls[] = [
                    'loc' => route('resort.show', $r->slug),
                    'lastmod' => optional($r->updated_at)->toAtomString(),
                    'priority' => '0.7',
                ];
            });

            // Free business profiles (App\Models\RgBusiness): published ones only; drafts and hidden ones are noindex
            if (\App\Support\Phase::businessesOpen()) {
                try {
                    \App\Models\RgBusiness::published()->orderBy('id')->each(function ($b) use (&$urls, $photo) {
                        $urls[] = [
                            'loc' => route('business.show', $b->slug),
                            'lastmod' => optional($b->updated_at)->toAtomString(),
                            'priority' => '0.6',
                            'images' => $photo($b->cover_path ?: $b->logo_path),
                        ];
                    });
                } catch (\Throwable $e) {
                    // table not migrated yet
                }
            }

            // Blog posts
            RgBlogPost::where('status', 'published')->orderBy('id')->each(function ($p) use (&$urls, $photo) {
                $urls[] = [
                    'loc' => route('blog.show', $p->slug),
                    'lastmod' => \App\Support\PageMeta::lastmod('blog/' . $p->slug, $p->updated_at),
                    'priority' => '0.5',
                    'images' => $photo($p->cover_path),
                ];
            });

            $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
            $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">' . "\n";
            foreach ($urls as $u) {
                // a merged page that was published again still redirects: keep it out
                if (\App\Support\Redirects::isRedirected($u['loc'])) continue;
                $xml .= "  <url>\n";
                $xml .= "    <loc>" . htmlspecialchars($u['loc']) . "</loc>\n";
                if (!empty($u['lastmod'])) $xml .= "    <lastmod>" . $u['lastmod'] . "</lastmod>\n";
                $xml .= "    <priority>" . $u['priority'] . "</priority>\n";
                foreach ($u['images'] ?? [] as $img) {
                    $xml .= "    <image:image><image:loc>" . htmlspecialchars($img, ENT_XML1 | ENT_QUOTES, 'UTF-8') . "</image:loc></image:image>\n";
                }
                $xml .= "  </url>\n";
            }
            $xml .= '</urlset>';
            return $xml;
    }

    /**
     * page id => absolute URLs of the photos a published guide shows (image sitemap): the hero
     * slides first, then attraction and spot photos and figures, read from the page's blocks.
     * Placeholders, blocked photos (subject_photos.json _blocked), files not on disk and the
     * generic town photos the spot cards no longer use are left out; 30 per page at most.
     */
    private function guideImages(): array
    {
        $pages = RgSeoPage::where('is_published', true)->pluck('id')->flip();
        $out = [];
        $order = ['hero_slider' => 0, 'attractions' => 1, 'image' => 2, 'image_text_pair' => 2, 'gallery' => 2, 'custom_html' => 3];
        $rows = \Illuminate\Support\Facades\DB::table('rg_content_blocks')->where('owner_type', 'seo_page')
            ->whereIn('block_type', array_keys($order))->orderBy('owner_id')->orderBy('sort_order')
            ->select(['owner_id', 'block_type', 'payload_json'])->cursor();
        $found = [];
        $heroDone = [];
        foreach ($rows as $r) {
            if (!isset($pages[$r->owner_id])) continue;
            $json = str_replace('\\/', '/', (string) $r->payload_json);
            // the hero: the first slider's slides (page-hero shows six); attraction cards: the photo the card shows
            if ($r->block_type === 'hero_slider' || $r->block_type === 'attractions') {
                $p = json_decode((string) $r->payload_json, true) ?: [];
                if ($r->block_type === 'hero_slider') {
                    if (isset($heroDone[$r->owner_id])) continue;
                    $heroDone[$r->owner_id] = true;
                    $srcs = array_slice(array_map(fn ($im) => (string) ($im['src'] ?? ''), (array) ($p['images'] ?? [])), 0, 6);
                } else {
                    $srcs = array_map(fn ($it) => \App\Support\GuideHtml::attractionPhoto((array) $it), (array) ($p['items'] ?? []));
                }
                $json = implode(' ', array_map(fn ($s) => preg_match('~^(https?:)?//|^/~', $s) ? $s : '/storage/' . ltrim($s, '/'), array_filter($srcs)));
            }
            // seeded spot lists: a spot with a checked photo shows that one (GuideHtml::spotPhoto), not the seeded file
            if ($r->block_type === 'custom_html') $json = (string) ((json_decode((string) $r->payload_json, true) ?: [])['html'] ?? $json);
            if ($r->block_type === 'custom_html' && str_contains($json, 'Tourist spots') && preg_match('~Tourist spots (?:in|near|around) ([^<"]+)</h2>~i', $json, $pm)) {
                $json = preg_replace_callback('~<article\b.*?</article>~is', function ($a) use ($pm) {
                    if (!preg_match('~<h3[^>]*>(.*?)</h3>~is', $a[0], $h)) return $a[0];
                    $checked = \App\Support\GuideHtml::subjectPhoto('place', trim(strip_tags($h[1])), trim($pm[1]));
                    return $checked !== '' ? preg_replace('~src="[^"]*"~', 'src="' . $checked . '"', $a[0], 1) : $a[0];
                }, $json) ?? $json;
            }
            if (!preg_match_all('~(?:https?://[^/"\s]+)?/storage/((?:rg-media|rg-blocks)/[^"\'\s<>)?#\\\\]+\.(?:jpe?g|png|webp))~i', $json, $m)) continue;
            foreach ($m[1] as $rel) {
                if ($r->block_type === 'custom_html' && str_contains($rel, 'rg-media/destinations/')) continue;
                $found[$r->owner_id][$order[$r->block_type]][] = '/storage/' . rawurldecode($rel);
            }
        }
        foreach ($found as $id => $groups) {
            ksort($groups);
            $list = [];
            $sizes = []; // the same picture under two file names shows once on the page (same byte size taken as same file)
            foreach ($groups as $srcs) {
                foreach ($srcs as $src) {
                    if (isset($list[$src]) || !\App\Support\GuideHtml::usable($src)) continue;
                    $bytes = (int) @filesize(storage_path('app/public/' . substr($src, 9)));
                    if ($bytes && isset($sizes[$bytes])) continue;
                    $sizes[$bytes] = true;
                    $list[$src] = \App\Support\Img::absolute($src);
                    if (count($list) >= 30) break 2;
                }
            }
            $out[$id] = array_values($list);
        }
        return $out;
    }

    /**
     * Human-readable HTML sitemap at /sitemap. Every public URL, grouped and
     * ordered, for both visitors and crawlers. Cached 1 hour; content is fully
     * dynamic (regions, keyword pages, fiestas, resorts, blog).
     */
    public function page()
    {
        $sections = Cache::remember('rg.sitemap.page.v11', 3600, function () {
            $sections = [];

            $sections[] = ['group' => 'Explore', 'title' => 'Main pages', 'links' => [
                ['label' => 'Home', 'url' => route('home'), 'strong' => true],
                ['label' => 'All Destinations', 'url' => route('destinations.index'), 'strong' => true],
                ['label' => 'Food Trip', 'url' => route('foods.index')],
                ['label' => 'Things to Do', 'url' => route('activities.index')],
                ['label' => 'What to Buy', 'url' => route('buys.index')],
                ['label' => 'Culture', 'url' => route('cultures.index')],
                ['label' => 'Fiestas & Festivals', 'url' => route('fiestas.index')],
                ['label' => 'Philippines Trivia', 'url' => route('trivia.index')],
                ['label' => 'Philippines Map', 'url' => route('map.index')],
                ['label' => 'Trace Philippine History', 'url' => route('history.index')],
                ['label' => 'Historical Markers', 'url' => route('markers.index')],
                ['label' => 'Philippine Heroes', 'url' => route('heroes.index')],
                ['label' => 'Hundred Islands Guide', 'url' => route('guide.hundred-islands')],
                ['label' => 'Tourist Spots in Baguio City', 'url' => route('guide.baguio')],
                ['label' => 'Tagaytay Picnic Grove Guide', 'url' => route('guide.picnic-grove')],
                ['label' => 'Tourist Spots in Panabo', 'url' => route('guide.panabo')],
                ['label' => 'Tourist Spots in Sindangan', 'url' => route('guide.sindangan')],
                ['label' => 'Blog', 'url' => route('blog.index')],
            ]];

            // Destination keyword pages, grouped by resolved region.
            $meta = \App\Http\Controllers\DestinationsController::clusterMetadata();
            RgKeyword::query()
                ->where('category', 'resort')
                ->whereHas('seoPage', fn ($q) => $q->where('is_published', true))
                ->orderByDesc('search_volume_monthly')
                ->get(['phrase', 'slug', 'cluster_tag'])
                ->reject(fn ($k) => \App\Support\Redirects::target((string) $k->slug) !== null) // merged pages
                ->groupBy(fn ($k) => \App\Support\RegionResolver::resolve($k->cluster_tag, $k->phrase))
                ->sortKeys()
                ->each(function ($kws, $regionKey) use (&$sections, $meta) {
                    if (!isset($meta[$regionKey])) {
                        return;
                    }
                    $links = [['label' => 'All resorts in ' . $meta[$regionKey]['name'], 'url' => route('destinations.cluster', $regionKey), 'strong' => true]];
                    foreach ($kws as $k) {
                        $links[] = ['label' => \App\Support\PageKit::titleCase($k->phrase), 'url' => url($k->slug)];
                    }
                    $sections[] = ['group' => 'Destinations by region', 'title' => $meta[$regionKey]['name'], 'links' => $links];
                });

            // Food keyword pages.
            $foodKws = RgKeyword::query()
                ->where('category', 'food')
                ->whereHas('seoPage', fn ($q) => $q->where('is_published', true))
                ->orderByDesc('search_volume_monthly')
                ->get(['phrase', 'slug'])
                ->reject(fn ($k) => \App\Support\Redirects::target((string) $k->slug) !== null) // merged pages
                ->values();
            if ($foodKws->isNotEmpty()) {
                $sections[] = ['group' => 'Food & experiences', 'title' => 'Food finds', 'links' => $foodKws->map(fn ($k) => ['label' => \App\Support\PageKit::titleCase($k->phrase), 'url' => url($k->slug)])->all()];
            }

            // Fiestas.
            $fiestas = RgFiesta::where('is_published', true)->orderBy('name')->get(['name', 'slug']);
            if ($fiestas->isNotEmpty()) {
                $sections[] = ['group' => 'Food & experiences', 'title' => 'Fiestas & festivals', 'links' => $fiestas->map(fn ($f) => ['label' => $f->name, 'url' => route('fiestas.show', $f->slug)])->all()];
            }

            // Published resorts.
            $resorts = RgResort::where('status', 'published')->real()->orderBy('name')->get(['name', 'slug']);
            if ($resorts->isNotEmpty()) {
                $sections[] = ['group' => 'Stays', 'title' => 'Resorts', 'links' => $resorts->map(fn ($r) => ['label' => $r->name, 'url' => route('resort.show', $r->slug)])->all()];
            }

            // Blog posts.
            $posts = RgBlogPost::where('status', 'published')->orderByDesc('id')->get(['title', 'slug']);
            if ($posts->isNotEmpty()) {
                $sections[] = ['group' => 'Reading', 'title' => 'Blog articles', 'links' => $posts->map(fn ($p) => ['label' => $p->title, 'url' => route('blog.show', $p->slug)])->all()];
            }

            // Company + legal.
            $sections[] = ['group' => 'Company', 'title' => 'About & legal', 'links' => [
                ['label' => 'About', 'url' => route('about')],
                ['label' => 'Contact', 'url' => route('contact')],
                ['label' => 'Terms of Service', 'url' => route('terms')],
                ['label' => 'Privacy Policy', 'url' => route('privacy')],
                ['label' => 'XML Sitemap', 'url' => route('sitemap')],
            ]];

            return $sections;
        });

        return view('sitemap', ['sections' => $sections]);
    }

    public function robots()
    {
        // sign in, sign up, member and admin areas are never crawled, nor the trip planner and partner
        // sign-up pages while those features are switched off
        $paths = \App\Support\Phase::hiddenPaths();
        // the header search's JSON endpoint is not a page
        $paths[] = 'search-suggest';
        $rules = collect($paths)->map(fn ($p) => '/' . rtrim(str_replace('*', '', $p), '/') . (str_ends_with($p, '/*') ? '/' : ''))->unique();
        // "/dashboard" already covers "/dashboard/"
        $rules = $rules->reject(fn ($p) => str_ends_with($p, '/') && $rules->contains(rtrim($p, '/')));
        $disallow = $rules->map(fn ($p) => "Disallow: {$p}")->implode("\n");
        // the link-preview bots of the chat and social apps may read a shared trip plan, so a shared trip
        // link shows its title and photo there (the page itself stays noindex)
        $preview = $rules->reject(fn ($p) => $p === '/trip/')->map(fn ($p) => "Disallow: {$p}")->implode("\n");
        $bots = collect(['facebookexternalhit', 'Facebot', 'Twitterbot', 'LinkedInBot', 'Slackbot', 'Discordbot', 'TelegramBot', 'WhatsApp'])
            ->map(fn ($b) => "User-agent: {$b}")->implode("\n");
        $txt = "User-agent: *\n{$disallow}\nAllow: /\n\n{$bots}\n{$preview}\nAllow: /\n\nSitemap: " . route('sitemap') . "\n";
        return response($txt, 200)->header('Content-Type', 'text/plain');
    }
}
