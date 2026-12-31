<?php

namespace App\Http\Controllers;

use App\Models\RgAdventureListing;
use App\Models\RgAuthor;
use App\Models\RgContentBlock;
use App\Models\RgDestinationReview;
use Illuminate\Support\Facades\Auth;
use App\Models\RgKeyword;
use App\Models\RgListing;
use App\Models\RgRestaurantListing;
use App\Models\RgSeoPage;
use App\Models\RgSetting;
use App\Services\BlockRenderer;
use App\Services\SchemaGenerator;
use App\Support\LiveEditToken;
use Illuminate\Http\Request;

/**
 * Renders a published SEO page. Each keyword can have multiple pages;
 * each page has its own slug and is independently rankable. Listings
 * are filtered by keyword_id so paid bids surface on every page of
 * the same keyword.
 */
class KeywordPageController extends Controller
{
    public function show(Request $request, RgSeoPage $page, BlockRenderer $renderer, SchemaGenerator $schema)
    {
        if (!$page->is_published) abort(404);
        $keyword = RgKeyword::find($page->keyword_id);
        if (!$keyword) abort(404);
        // Local only: ?preview_listings=1 also shows expired listings and the
        // seeded sample properties, so the listings design can be checked
        // without editing listing data.
        $previewListings = app()->isLocal() && $request->boolean('preview_listings');

        $listingsPerPage = (int) RgSetting::get('listings_per_page_default', 10);

        $listings = RgListing::query()
            ->where('keyword_id', $keyword->id)
            ->where('status', 'active')
            ->where(function ($q) use ($previewListings) {
                if ($previewListings) return;
                $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->with(['resort' => fn($q) => $q->where('status', 'published')])
            ->whereHas('resort', fn ($q) => $previewListings ? $q->where('status', 'published') : $q->where('status', 'published')->real())
            ->orderByDesc('bid_gp')
            ->orderBy('last_bid_at')
            ->paginate($listingsPerPage)
            ->withQueryString();

        // Live-edit mode: an HMAC-signed token from the mother
        // super-admin enables admin chrome on the rendered page.
        // The token is slug-scoped and short-lived. When valid we
        // pass `live_edit=true` into the BlockRenderer so each
        // block's output gets wrapped in a `data-rg-block` element
        // the iframe-side JS can find.
        $liveEdit = LiveEditToken::valid($page->slug, $request->query('_lt'));
        // the seeded "Local Picks" titles and "honest takes" descriptions say what the page has instead
        // (App\Support\KeywordPlaces; text written in the admin is kept). Not saved: the page is only read here.
        if (!$liveEdit) {
            $places = \App\Support\KeywordPlaces::forPage($page->slug);
            \App\Support\KeywordPlaces::meta($page, $keyword, $places);
            // hand-written search titles (database/data/page_meta.php) replace the template ones
            \App\Support\PageMeta::apply((string) $page->slug, $page);
            // "SM Calamba Restaurants List 2027: ..." for the mall guides still on the template title
            \App\Support\KeywordPlaces::listTitle($page, $places);
            if ($keyword->category === 'food') \App\Support\PageMeta::currentYear($page);
        }
        // sections written in database/data/guide_extras.php; the page's "Updated" date follows them (not saved)
        $extras = $liveEdit ? null : \App\Support\GuideExtras::forPage((string) $page->slug);
        $extrasAt = $extras ? \App\Support\GuideExtras::changed((string) $page->slug) : null;
        if ($extrasAt && (!$page->updated_at || $extrasAt->gt($page->updated_at))) $page->updated_at = $extrasAt;

        $allBlocks = RgContentBlock::forOwner('seo_page', $page->id);
        // no writer byline on guides (SHOW_AUTHOR); the live editor still shows the block so it can be edited
        if (!self::SHOW_AUTHOR && !$liveEdit) $allBlocks = $allBlocks->reject(fn ($b) => $b->block_type === 'author')->values();
        $hasListingSlot = $allBlocks->contains(fn($b) => $b->block_type === 'listing_slot');
        // The page hero (keyword-page.blade.php) shows the hero_slider photos,
        // the subtitle intro and share buttons, so those blocks leave the
        // content stream. The live editor keeps every block in the stream.
        $hero = $this->heroData($allBlocks);
        $blocks = $liveEdit ? $allBlocks : $allBlocks->reject(fn($b) => in_array($b->block_type, self::HERO_BLOCKS, true))->values();
        // Blocks are rendered once at the end of this method, when the
        // listings / reviews context the bands need has been loaded.

        $faqs = $renderer->extractFaqs('seo_page', $page->id);
        if (empty($faqs) && $page->faq_json) {
            $decoded = json_decode($page->faq_json, true);
            if (is_array($decoded)) $faqs = $decoded;
        }
        // the extra sections show on the designed layout only, so their questions join the FAQPage data only there
        $designed = !$liveEdit && RgSetting::get('guide_layout', 'designed') !== 'classic';
        if ($designed) $faqs = \App\Support\GuideExtras::faqs($faqs, $extras);

        // Sibling pages for the same keyword (for "Other pages" cross-links)
        $siblingPages = RgSeoPage::where('keyword_id', $keyword->id)
            ->where('id', '<>', $page->id)
            ->where('is_published', true)
            ->orderByDesc('is_primary')
            ->orderBy('id')
            ->get(['id', 'slug', 'title', 'is_primary']);

        self::countView($request, $page);

        $cluster = DestinationsController::clusterMetadata()[$keyword->cluster_tag] ?? null;
        $related = collect();
        if ($keyword->cluster_tag) {
            // Related keywords must share the same category — resort pages
            // cross-link to other resort pages, food pages to other food
            // pages. Mixing them would confuse search engines and visitors.
            $related = $this->relatedKeywords($keyword, 8);
        }

        // the trail, shared by the page hero and the BreadcrumbList (App\Support\GuideCrumbs)
        $guideCrumbs = \App\Support\GuideCrumbs::forPage($page, $keyword, $cluster);
        // the URL the page answers for: a near-twin page canonicalised to another one
        // (tools/content-audit/duplicate_canonicals.php) names that one, as its <link rel="canonical"> does
        $canonical = url($page->canonical_url ?: $page->slug);

        // without a byline on the page the Article's author is the site itself (SchemaGenerator::publisher)
        $author = self::SHOW_AUTHOR && $page->author_id ? RgAuthor::find($page->author_id) : null;
        $heroImageUrl = $page->og_image_path
            ? (preg_match('#^https?://#i', $page->og_image_path) ? $page->og_image_path : asset('storage/' . ltrim($page->og_image_path, '/')))
            : null;

        // Destination reviews: scoped to this keyword, plus globally-scoped reviews
        $reviews = RgDestinationReview::query()
            ->where('status', 'published')
            ->where(function ($q) use ($keyword) {
                $q->where('keyword_id', $keyword->id)->orWhereNull('keyword_id');
            })
            ->orderByDesc('is_featured')
            ->orderBy('sort_order')
            ->orderByDesc('review_date')
            ->limit(12)
            ->get();

        // no og image set: the guide's first usable hero photo stands in (Article and TouristDestination image)
        if (!$heroImageUrl) {
            foreach ($hero['slides'] ?? [] as $sl) {
                $s = trim((string) ($sl['src'] ?? ''));
                if ($s !== '' && \App\Support\GuideHtml::usable($s)) { $heroImageUrl = $s; break; }
            }
        }
        $jsonldParts = [
            $schema->emit($schema->breadcrumb(\App\Support\GuideCrumbs::schema($guideCrumbs))),
            // a guide with no photo of its own has no Article image (the site's default card image only
            // stands in as its og:image: an image must show what the page is about)
            $schema->emit($schema->article($page, $author, $heroImageUrl, $canonical)),
        ];
        // town and province guides: the place itself, with its map position (database/data/trip_geo.json)
        if ($dest = $schema->touristDestination($page, $canonical, $heroImageUrl)) $jsonldParts[] = $schema->emit($dest);
        if (!empty($faqs)) $jsonldParts[] = $schema->emit($schema->faqPage($faqs));
        if ($listings->count() > 0) $jsonldParts[] = $schema->emit($schema->itemList(collect($listings->items()), $keyword));
        // No AggregateRating: the reviews on a guide are about a destination (and the site-wide ones
        // about no page in particular), which Google does not take for review snippets, and the
        // same stars on hundreds of pages would be a rating of the site, not of the page.
        if ($page->schema_json) {
            $decoded = json_decode($page->schema_json, true);
            if (is_array($decoded)) $jsonldParts[] = $schema->emit($decoded);
        }
        $jsonld = implode('', $jsonldParts);

        // Per-listing photo gallery. Listings stay in bid order. No ratings or
        // reviews are made up for a business: the cards show a score or a quote
        // only when real ones are passed in (none are collected yet).
        $listingGalleries = [];
        $listingRatings = [];
        $listingReviews = [];
        foreach ($listings as $listing) {
            $listingGalleries[$listing->id] = $this->buildListingGallery($listing, $keyword->cluster_tag);
        }

        // Restaurant listings: appear on BOTH food + resort keyword pages.
        // (food page = primary; resort page = "Restaurant Recommendations" section)
        $restaurantListings = RgRestaurantListing::query()
            ->where('keyword_id', $keyword->id)
            ->where('status', 'active')
            ->where(function ($q) use ($previewListings) {
                if ($previewListings) return;
                $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->with(['restaurant' => fn($q) => $q->where('status', 'published')])
            // real restaurants only (App\Support\DemoBusinesses); ?preview_listings=1 shows the samples locally
            ->whereHas('restaurant', fn ($q) => $previewListings ? $q->where('status', 'published') : $q->where('status', 'published')->real())
            ->orderByDesc('bid_gp')
            ->orderBy('last_bid_at')
            ->limit(8)
            ->get()
            ->filter(fn($l) => $l->restaurant)
            ->values();

        // Adventure listings + restaurant listings need to be computed
        // BEFORE the second renderBlocks pass so the new block-based
        // sections (restaurant_recs_band, adventures_band) can read
        // them from context. Reviews are already in $reviews above.
        $adventureListings = $keyword->category === 'food'
            ? collect()
            : RgAdventureListing::query()
                ->where('keyword_id', $keyword->id)
                ->where('status', 'active')
                ->where(function ($q) use ($previewListings) {
                    if ($previewListings) return;
                    $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
                })
                ->with(['adventure' => fn($q) => $q->where('status', 'published')])
                ->whereHas('adventure', fn ($q) => $previewListings ? $q->where('status', 'published') : $q->where('status', 'published')->real())
                ->orderByDesc('bid_gp')
                ->orderBy('last_bid_at')
                ->limit(6)
                ->get()
                ->filter(fn($l) => $l->adventure)
                ->values();

        // areaForCta: the food-page location used by the listings band CTA.
        $areaForCta = null;
        if (($keyword->category ?? null) === 'food') {
            $stripped = preg_replace(
                '/^(affordable|best|top(?:\s+10)?|famous|fast\s+food|fine(?:\s+dining)?|floating|good\s+taste|hotel|michelin\s+star|new|overlooking|seafood|steak|sushi|filipino|japanese|korean|chinese|italian|mexican|spanish|mediterranean|24\s+hours?|buffet)\s+/i',
                '', $keyword->phrase
            );
            if (preg_match('/(?:restaurant|to\s+eat)\s+(?:in|at|near)\s+(.+)$/i', $stripped, $m)) {
                $areaForCta = trim(preg_replace('/\s+(philippines|with\s+view)$/i', '', $m[1]));
            } elseif (preg_match('/^where\s+to\s+eat\s+(.+)$/i', $stripped, $m)) {
                $areaForCta = trim($m[1]);
            }
            if ($areaForCta) {
                $areaForCta = ucwords(strtolower($areaForCta));
            }
        }

        $blockCtx = [
            'keyword_id' => $keyword->id,
            'keyword' => $keyword,
            'page' => $page,
            'listings' => collect($listings->items()),
            'restaurantListings' => $restaurantListings,
            'adventureListings' => $adventureListings,
            'reviews' => $reviews,
            'listingGalleries' => $listingGalleries ?? [],
            'listingRatings' => $listingRatings ?? [],
            'listingReviews' => $listingReviews ?? [],
            'areaForCta' => $areaForCta,
            'live_edit' => $liveEdit,
        ];

        // Designed guide layout (keyword-guide.blade.php): blocks are placed in
        // their own sections. The live editor and rg_settings.guide_layout =
        // classic keep the single block stream (keyword-page.blade.php).
        if (!$liveEdit && \App\Models\RgSetting::get('guide_layout', 'designed') !== 'classic') {
            // spot cards reuse the page's own attraction photos for the same place
            $attrPhotos = [];
            foreach ($allBlocks->where('block_type', 'attractions') as $ab) {
                foreach ((array) (json_decode((string) $ab->payload_json, true)['items'] ?? []) as $it) {
                    $ph = \App\Support\GuideHtml::attractionPhoto((array) $it);
                    if (!empty($it['name']) && $ph !== '') $attrPhotos[(string) $it['name']] = $ph;
                }
            }
            // the hero's town photos belong to the hero: content blocks with the same picture are dropped
            $generic = fn ($src) => (bool) preg_match('~/rg-media/(destinations|food-locations|landmarks)/~', (string) $src);
            // "Tourist Spots in Alaminos, Laguna": the province keeps a namesake town's places off the page
            $province = preg_match('~,\s*([^,:]+?)\s*(?::|$)~', (string) $page->h1, $pm) ? $pm[1] : '';
            $render = function (?string $heroSrc) use ($attrPhotos, $hero, $generic, $renderer, $allBlocks, $blockCtx, $province) {
                \App\Support\GuideHtml::startPage($province); // each photo shows once per guide
                \App\Support\GuideHtml::preferPhotos($attrPhotos);
                foreach ($hero['slides'] as $sl) if ($generic($sl['src'])) \App\Support\GuideHtml::claim((string) $sl['src']);
                if ($heroSrc !== null) \App\Support\GuideHtml::heroPhoto($heroSrc);
                return $renderer->renderEach($allBlocks->reject(fn ($b) => $b->block_type === 'social_share')->values(), $blockCtx, self::GUIDE_DATA_ONLY);
            };
            $parts = $render(null);
            // a place photo already shown in a card leaves the hero; repeated slides go too (one slide minimum)
            $keep = []; $ids = [];
            $attrIds = [];
            foreach ($attrPhotos as $ap) $attrIds[\App\Support\GuideHtml::photoId(preg_match('~^(https?:)?//|^/~', $ap) ? $ap : '/storage/' . ltrim($ap, '/'))] = true;
            foreach ($hero['slides'] as $sl) {
                $pid = \App\Support\GuideHtml::photoId((string) $sl['src']);
                if (isset($ids[$pid]) || (!$generic($sl['src']) && (\App\Support\GuideHtml::seen((string) $sl['src']) || isset($attrIds[$pid])))) continue;
                $ids[$pid] = true;
                $keep[] = $sl;
            }
            if (!$keep && $hero['slides']) {
                // every hero photo is also a card photo: the hero keeps one (the last slide, whose card is
                // the least prominent) and that card shows its text only, so no photo appears twice
                $pick = end($hero['slides']);
                $parts = $render((string) $pick['src']);
                $keep = [$pick];
            }
            $hero['slides'] = $keep;
            // "Recommended near ...": local businesses the AI placed on this guide (never mixed with the sponsored listings)
            $bizRecs = app(\App\Services\BusinessRecs::class)->forPage((int) $page->id);
            // links to guides with extra sections take the first cards of the "More of ..." band (still 8 at most)
            $extraLinks = \App\Support\GuideExtras::linksFrom((string) $page->slug);
            if ($extraLinks) {
                $linked = array_column($extraLinks, 'slug');
                $related = $related->reject(fn ($k) => in_array($k->slug, $linked, true))->take(8 - count($extraLinks))->values();
            }
            return view('keyword-guide', compact(
                'keyword', 'page', 'listings', 'faqs', 'cluster', 'related', 'parts',
                'jsonld', 'reviews', 'restaurantListings', 'hero', 'guideCrumbs', 'bizRecs', 'extras', 'extraLinks'
            ));
        }

        $renderedBlocks = $renderer->renderBlocks($blocks, $blockCtx);
        $bizRecs = app(\App\Services\BusinessRecs::class)->forPage((int) $page->id);

        return view('keyword-page', compact(
            'keyword', 'page', 'listings', 'listingGalleries', 'listingRatings', 'listingReviews',
            'faqs', 'cluster', 'related',
            'renderedBlocks', 'hasListingSlot', 'siblingPages', 'jsonld', 'author', 'reviews',
            'restaurantListings', 'adventureListings', 'liveEdit', 'hero', 'guideCrumbs', 'bizRecs'
        ));
    }

    /** Blocks the page hero takes over from the content stream. */
    private const HERO_BLOCKS = ['hero_slider', 'subtitle_intro', 'social_share'];

    /** Blocks keyword-guide.blade.php draws from their payload (no block HTML needed). */
    /** Guides carry no "Written by" band: the site has many writers and the guide speaks for the site. */
    public const SHOW_AUTHOR = false;

    private const GUIDE_DATA_ONLY = ['hero_slider', 'subtitle_intro', 'tldr_card', 'wwww_card', 'editor_rating', 'facts_list', 'quick_facts', 'attractions', 'how_to_get_to', 'map_embed', 'faq', 'author', 'local_tip'];

    /** Photos, intro line and rating for the page hero, read from the page's blocks. */
    /**
     * The "More of {region}" band: up to $max published pages of the same region and kind. Pages about
     * the same place come first (half the band), then the pages that follow this one A to Z, so every
     * page of a region gets links from its neighbours. The old pick (the eight highest search volumes)
     * gave every page the same eight links and left most food guides with no link pointing to them.
     */
    private function relatedKeywords(RgKeyword $keyword, int $max = 8)
    {
        $pool = RgKeyword::where('cluster_tag', $keyword->cluster_tag)
            ->where('category', $keyword->category)
            ->where('id', '<>', $keyword->id)
            // a twin page that names another page as canonical is not linked (duplicate_canonicals.php)
            ->whereHas('seoPages', fn ($q) => $q->where('is_published', true)->where(fn ($w) => $w->whereNull('canonical_url')->orWhere('canonical_url', '')))
            ->orderBy('phrase')
            ->get()
            // a merged page (database/data/redirects.php) only redirects: no link to it
            ->reject(fn ($k) => \App\Support\Redirects::target((string) $k->slug) !== null)
            ->values();
        if ($pool->count() <= $max) return $pool->sortByDesc('search_volume_monthly')->values();
        $generic = ['restaurant', 'restaurants', 'resort', 'resorts', 'hotel', 'hotels', 'where', 'what', 'to', 'eat', 'in', 'at', 'near', 'the', 'of',
            'a', 'and', 'best', 'top', 'cheap', 'affordable', 'good', 'famous', 'beach', 'food', 'tourist', 'spot', 'spots', 'city', 'mall', 'sm', 'place',
            'places', 'stay', 'airbnb', 'with', 'pool', 'private', 'family', 'philippines', 'buffet', 'seafood', 'fine', 'dining', 'japanese', 'chinese'];
        $words = fn (string $p) => array_values(array_diff(preg_split('~[^a-z0-9]+~', mb_strtolower($p), -1, PREG_SPLIT_NO_EMPTY), $generic));
        $mine = $words($keyword->phrase);
        $picked = collect();
        if ($mine) {
            $picked = $pool->map(fn ($k) => [$k, count(array_intersect($mine, $words($k->phrase)))])
                ->filter(fn ($x) => $x[1] > 0)
                ->sortByDesc(fn ($x) => $x[1] * 1000000 + (int) $x[0]->search_volume_monthly)
                ->take(intdiv($max, 2))->map(fn ($x) => $x[0])->values();
        }
        $sorted = $pool->values();
        $start = $sorted->search(fn ($k) => strcmp(mb_strtolower($k->phrase), mb_strtolower($keyword->phrase)) > 0);
        $start = $start === false ? 0 : $start;
        $ids = $picked->pluck('id')->flip();
        for ($i = 0; $i < $sorted->count() && $picked->count() < $max; $i++) {
            $k = $sorted[($start + $i) % $sorted->count()];
            if (!isset($ids[$k->id])) { $picked->push($k); $ids[$k->id] = true; }
        }
        return $picked->values();
    }

    private function heroData($blocks): array
    {
        $slides = [];
        $lede = '';
        $rating = null;
        foreach ($blocks as $b) {
            $p = $b->payload ?? [];
            if ($b->block_type === 'hero_slider' && !$slides) {
                foreach ($p['images'] ?? [] as $img) {
                    if (empty($img['src']) || \App\Support\GuideHtml::isPlaceholder((string) $img['src'])) continue;
                    $slides[] = [
                        'src' => $img['src'],
                        'title' => $img['caption_title'] ?? '',
                        'caption' => $img['caption'] ?? '',
                        'credit_url' => $img['credit_url'] ?? '',
                    ];
                }
            } elseif ($b->block_type === 'subtitle_intro' && $lede === '') {
                $lede = trim((string) ($p['text'] ?? ''));
            } elseif ($b->block_type === 'editor_rating' && $rating === null && isset($p['overall']) && \App\Services\BlockRenderer::SHOW_EDITOR_SCORES) {
                $rating = round((float) $p['overall'], 1);
            }
        }
        return ['slides' => $slides, 'lede' => $lede, 'rating' => $rating];
    }

    /**
     * Returns 6 image URLs for a listing's photo strip carousel. Sources:
     * (1) resort.hero_path if set, (2) any rg_resort_media records, then
     * (3) cluster-level destination images, (4) cluster landmark — in that
     * priority order — until 6 unique paths are collected.
     */
    private function buildListingGallery($listing, ?string $cluster): array
    {
        $out = [];
        $resort = $listing->resort;
        if ($resort && $resort->hero_path) {
            $out[] = asset('storage/' . ltrim($resort->hero_path, '/'));
        }

        // Cluster-based fallback pool from rg-media/destinations/{cluster}-*
        $clusterKey = $cluster ?: 'visayas';
        $clusterCity = $resort ? strtolower(\Illuminate\Support\Str::slug($resort->city ?: '')) : '';
        $disk = storage_path('app/public/rg-media/');

        // Try city/spots images first if we have a city
        if ($clusterCity) {
            $matches = glob($disk . 'spots/' . $clusterCity . '-*.jpg');
            foreach ($matches as $abs) {
                if (count($out) >= 6) break;
                $url = '/storage/rg-media/spots/' . basename($abs);
                if (!in_array($url, $out)) $out[] = $url;
            }
        }

        // Pad with cluster-level destination images
        $destMatches = glob($disk . 'destinations/' . $clusterCity . '-*.jpg');
        foreach ($destMatches as $abs) {
            if (count($out) >= 6) break;
            $url = '/storage/rg-media/destinations/' . basename($abs);
            if (!in_array($url, $out)) $out[] = $url;
        }

        // Cluster landmark catch-all
        if (count($out) < 6) {
            $lm = $disk . 'landmarks/' . $clusterKey . '.jpg';
            if (is_file($lm)) {
                $url = '/storage/rg-media/landmarks/' . $clusterKey . '.jpg';
                if (!in_array($url, $out)) $out[] = $url;
            }
        }

        // Final fallback: pull random spots from any cluster so the strip
        // always has 6 entries (avoids blank cells in the fading strips).
        if (count($out) < 6) {
            $any = glob($disk . 'spots/*.jpg');
            shuffle($any);
            foreach (array_slice($any, 0, 6 - count($out)) as $abs) {
                $url = '/storage/rg-media/spots/' . basename($abs);
                if (!in_array($url, $out)) $out[] = $url;
            }
        }

        return array_slice($out, 0, 6);
    }

    /**
     * Member-only review submission for a destination/keyword page. New
     * reviews default to status='pending' so admin moderates before they go
     * live. Public review form on the keyword page is gated by auth:owner.
     */
    public function storeReview(Request $request)
    {
        if (!Auth::guard('owner')->check()) abort(403);

        $data = $request->validate([
            'keyword_id' => 'required|integer|exists:rg_keywords,id',
            'rating' => 'required|integer|min:1|max:5',
            'review_text' => 'required|string|min:20|max:2000',
            'redirect_to' => 'nullable|string|max:200',
        ]);

        $user = \Illuminate\Support\Facades\Auth::guard('owner')->user();
        RgDestinationReview::create([
            'keyword_id' => $data['keyword_id'],
            'reviewer_name' => $user->name,
            'reviewer_location' => null,
            'reviewer_avatar' => $user->avatar_path ? asset('storage/' . ltrim($user->avatar_path, '/')) : null,
            'rating' => $data['rating'],
            'review_text' => trim($data['review_text']),
            'review_date' => now()->format('Y-m-d'),
            'status' => 'draft',  // 'draft' acts as pending until admin publishes via the Reviews admin
            'is_featured' => false,
            'sort_order' => 0,
        ]);

        $redirect = $data['redirect_to'] ?? '/';
        return redirect($redirect)->with('review_status', 'Thanks. Your review was submitted and is waiting for moderation.');
    }

    /** One more view of the page (also called for a page served by App\Http\Middleware\GuidePageCache). */
    public static function countView(Request $request, RgSeoPage $page): void
    {
        if (self::isBot($request->userAgent()) || \App\Support\Behavior::heatmapMode($request)) return;
        // one query, and without touching updated_at: that is the sitemap's <lastmod>, which must
        // change when the content does, not on every visit
        \Illuminate\Support\Facades\DB::table($page->getTable())->where('id', $page->id)
            ->incrementEach(['pageviews_30d' => 1, 'pageviews_total' => 1]);
    }

    private static function isBot(?string $ua): bool
    {
        if (!$ua) return true;
        $bots = ['bot', 'crawler', 'spider', 'slurp', 'mediapartners', 'baidu', 'ahrefs', 'semrush', 'yandex'];
        $ua = strtolower($ua);
        foreach ($bots as $b) {
            if (str_contains($ua, $b)) return true;
        }
        return false;
    }
}
