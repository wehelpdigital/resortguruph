<?php

namespace App\Services;

use App\Models\RgContentBlock;
use App\Models\RgKeyword;
use App\Models\RgListing;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class BlockRenderer
{
    /** Shade over a photo behind centered white hero text: the whole photo dimmed, and darker again
     * behind the title and lede so busy or bright photos (eggs, signs, sky) cannot wash the words out. */
    private const HERO_SCRIM = 'radial-gradient(ellipse 70% 62% at 50% 46%,rgba(7,18,29,.56) 0%,rgba(7,18,29,.34) 55%,rgba(7,18,29,0) 82%),linear-gradient(180deg,rgba(7,18,29,.7) 0%,rgba(7,18,29,.56) 45%,rgba(7,18,29,.82) 100%)';

    /**
     * The seeded home_testimonials blocks (homepage, destinations, food trip and the four hubs)
     * carry made-up traveller quotes, names and star ratings. They render only when the payload
     * is marked "verified": true, i.e. the quotes are real and the people agreed to be quoted.
     */
    public const SHOW_UNVERIFIED_TESTIMONIALS = false;

    /**
     * The 750 seeded editor_rating blocks ("Editor's Score 4.6, Outstanding", with criteria such as
     * "Value for money 4.5") were generated, not scored by anyone. They stay in the table but are not
     * shown: not as a block, not as the guide's score card, not as the "4.2 · Excellent" hero chip.
     */
    public const SHOW_EDITOR_SCORES = false;

    /** Photos already shown on a hub page (hero and cards), so no card repeats one. */
    private array $hubShown = [];

    public function renderFor(string $ownerType, int $ownerId, array $context = []): string
    {
        $blocks = RgContentBlock::forOwner($ownerType, $ownerId);
        return $this->renderBlocks($blocks, $context);
    }

    /**
     * Render blocks one by one for layouts that place them in their own
     * sections (keyword-guide.blade.php). Types listed in $dataOnly are
     * returned with their payload but no HTML (the view draws them itself).
     */
    public function renderEach(Collection $blocks, array $context = [], array $dataOnly = []): array
    {
        $out = [];
        foreach ($blocks as $block) {
            $out[] = [
                'id' => (int) $block->id,
                'type' => (string) $block->block_type,
                'payload' => $block->payload ?? [],
                'html' => in_array($block->block_type, $dataOnly, true) ? '' : $this->renderBlock($block, $context),
            ];
        }
        return $out;
    }

    public function renderBlocks(Collection $blocks, array $context = []): string
    {
        $out = '';
        foreach ($blocks as $block) {
            $out .= $this->renderBlock($block, $context);
        }
        return $out;
    }

    /**
     * Render a destination-cluster block by delegating to its Blade partial
     * (resources/views/destinations/blocks/{name}.blade.php) with the block
     * payload as $p plus the full cluster context. Keeps the tested cluster
     * markup in Blade rather than duplicating it as PHP strings.
     */
    private function destclusterPartial(string $name, array $p, array $context): string
    {
        return view('destinations.blocks.' . $name, array_merge($context, ['p' => $p]))->render();
    }

    public function renderBlock(RgContentBlock $block, array $context = []): string
    {
        $p = $block->payload ?? [];
        $html = $this->renderBlockHtml($block, $p, $context);
        // every <img> of the block (templates and stored custom_html): width/height, WebP srcset, lazy
        // loading and a library alt when missing (App\Support\Img); a hero block's first photo is the LCP image
        $heroBlock = in_array($block->block_type, ['hero_slider', 'hub_hero', 'dest_hero_search', 'home_hero_centered', 'home_unified_search', 'destcluster_hero', 'partner_hero'], true);
        $html = \App\Support\Img::html($html, $heroBlock ? ['sizes' => 'hero', 'priority' => true] : ['sizes' => in_array($block->block_type, ['image', 'image_text_pair', 'gallery', 'custom_html', 'rich_text', 'text_section'], true) ? 'content' : 'card']);
        // Live-edit mode (driven by the mother super-admin's Live
        // Editor): wrap each block's rendered HTML in a container
        // that carries the block id, type, and sort order. The
        // iframe-side rg-live-edit.js uses these attributes to
        // attach hover toolbars and SortableJS drag-drop handles.
        if (!empty($context['live_edit'])) {
            $html = sprintf(
                '<div class="rg-live-block" data-rg-block-id="%d" data-rg-block-type="%s" data-rg-block-sort="%d">%s</div>',
                (int) $block->id,
                htmlspecialchars((string) $block->block_type, ENT_QUOTES),
                (int) ($block->sort_order ?? 0),
                $html
            );
        }
        return $html;
    }

    private function renderBlockHtml(RgContentBlock $block, array $p, array $context): string
    {
        return match ($block->block_type) {
            'heading' => $this->heading($p),
            'rich_text' => $this->richText($p),
            'image' => $this->image($p),
            'gallery' => $this->gallery($p),
            'video' => $this->video($p),
            'faq' => $this->faq($p),
            'cta' => $this->cta($p),
            'two_column' => $this->twoColumn($p),
            'listing_slot' => $this->listingSlot($p, $context),
            'quote' => $this->quote($p),
            'divider' => $this->divider($p),
            'custom_html' => $this->customHtml($p),
            // Custom Resort Guru elements.
            'hero_slider' => $this->heroSlider($p),
            'quick_facts' => $this->quickFacts($p),
            'editor_rating' => $this->editorRating($p),
            'listing_block' => $this->listingBlock($p, $context),
            'attractions' => !empty($context['fiesta']) ? $this->fiestaHighlights($p) : $this->attractions($p),
            'how_to_get_to' => $this->howToGetTo($p),
            'text_section' => $this->textSection($p),
            // New standardized templates covering the section patterns
            // that previously lived as raw custom_html on seeded pages.
            'short_version' => $this->shortVersion($p),
            'pros_cons' => $this->prosCons($p),
            'summary_accordion' => $this->summaryAccordion($p),
            'image_text_pair' => $this->imageTextPair($p),
            'traveler_reviews' => $this->travelerReviews($p),
            'map_embed' => $this->mapEmbed($p),
            'local_tip' => $this->localTip($p),
            'related_guides' => $this->relatedGuides($p),
            'data_table' => $this->dataTable($p),
            'section_header' => $this->sectionHeader($p),
            'subtitle_intro' => $this->subtitleIntro($p),
            'tldr_card' => $this->tldrCard($p),
            'wwww_card' => $this->wwwwCard($p),
            'social_share' => $this->socialShare($p, $context),
            'we_recommend_band' => $this->weRecommendBand($p, $context),
            'restaurant_recs_band' => $this->restaurantRecsBand($p, $context),
            'adventures_band' => $this->adventuresBand($p, $context),
            'reviews_band' => $this->reviewsBand($p, $context),
            'tag_pills' => $this->tagPills($p),
            'external_guides' => $this->externalGuides($p),
            'author' => $this->author($p),
            'nearby_destinations' => $this->nearbyDestinations($p),
            'related_blogs' => $this->relatedBlogs($p),
            'facts_list' => $this->factsList($p),
            'place_history' => $this->placeHistory($p),
            'foods_to_try' => $this->foodsToTry($p),
            // /destinations page custom block types — combo hero+search,
            // featured-spots slider, jump-to-region clusters. Each is
            // self-contained (CSS+JS inline) and reads its live data
            // from $context (orderedClusters / stats / featuredSpots /
            // searchIndex passed by DestinationsController).
            'dest_hero_search' => $this->destHeroSearch($p, $context),
            'dest_featured_slider' => $this->destFeaturedSlider($p, $context),
            'dest_region_clusters' => $this->destRegionClusters($p, $context),
            // Destination CLUSTER page blocks (render Blade partials with the
            // per-cluster context supplied by DestinationsController@cluster).
            'destcluster_hero' => $this->destclusterPartial('hero', $p, $context),
            'destcluster_whats_in' => $this->destclusterPartial('whats_in', $p, $context),
            'destcluster_featured_spots' => $this->destclusterPartial('featured_spots', $p, $context),
            'destcluster_testimonials' => $this->destclusterPartial('testimonials', $p, $context),
            'destcluster_explore_regions' => $this->destclusterPartial('explore_regions', $p, $context),
            'destcluster_hashtags' => $this->destclusterPartial('hashtags', $p, $context),
            // Homepage custom block types — each reads its live data
            // (featuredKeywords / regions / featuredResorts / latestPosts
            // / stats) from the HomeController context.
            'home_hero_centered' => $this->homeHeroCentered($p, $context),
            'home_keyword_grid' => $this->homeKeywordGrid($p, $context),
            'home_keyword_hashtags' => $this->homeKeywordHashtags($p, $context),
            'home_region_grid' => $this->homeRegionGrid($p, $context),
            'home_resort_grid' => $this->homeResortGrid($p, $context),
            'home_blog_strip' => $this->homeBlogStrip($p, $context),
            'home_cta_band' => $this->homeCtaBand($p, $context),
            // Phase-2 homepage blocks — editorial intro, experience
            // tiles, hub-link cards, seasonal guide, testimonials,
            // FAQ. Content seeded from Fable 5 content gen.
            'home_unified_search' => $this->homeUnifiedSearch($p, $context),
            'home_press_logos' => $this->homePressLogos($p, $context),
            'home_alt_features' => $this->homeAltFeatures($p, $context),
            'home_trust_strip' => $this->homeTrustStrip($p, $context),
            'home_top_destinations' => $this->homeTopDestinations($p, $context),
            'home_badge_explainer' => $this->homeBadgeExplainer($p, $context),
            'home_partner_perks' => $this->homePartnerPerks($p, $context),
            'home_values_grid' => $this->homeValuesGrid($p, $context),
            // Hub-page custom block types (foods/activities/buys/
            // cultures). Each reads category data from $context.
            'hub_hero' => $this->hubHero($p, $context),
            'hub_category_nav' => $this->hubCategoryNav($p, $context),
            'hub_category_grid' => $this->hubCategoryGrid($p, $context),
            'hub_footer_rail' => $this->hubFooterRail($p, $context),
            'partner_hero' => $this->partnerHero($p, $context),
            'partner_audience' => $this->partnerAudience($p, $context),
            'partner_steps' => $this->partnerSteps($p, $context),
            'partner_badge' => $this->partnerBadge($p, $context),
            'partner_perks' => $this->partnerPerks($p, $context),
            'home_editorial_intro' => $this->homeEditorialIntro($p, $context),
            'home_experience_grid' => $this->homeExperienceGrid($p, $context),
            'home_hub_links' => $this->homeHubLinks($p, $context),
            'home_season_guide' => $this->homeSeasonGuide($p, $context),
            'home_testimonials' => $this->homeTestimonials($p, $context),
            'home_faq' => $this->homeFaq($p, $context),
            'home_owner_inline_band' => $this->homeOwnerInlineBand($p, $context),
            'home_how_it_works' => $this->homeHowItWorks($p, $context),
            'home_category_accordion' => $this->homeCategoryAccordion($p, $context),
            default => '',
        };
    }

    public function extractFaqs(string $ownerType, int $ownerId): array
    {
        $out = [];
        foreach (RgContentBlock::forOwner($ownerType, $ownerId) as $block) {
            if ($block->block_type !== 'faq') continue;
            foreach (($block->payload['items'] ?? []) as $item) {
                if (!empty($item['question'])) $out[] = $item;
            }
        }
        return $out;
    }

    public function plainText(string $ownerType, int $ownerId): string
    {
        $parts = [];
        foreach (RgContentBlock::forOwner($ownerType, $ownerId) as $b) {
            $p = $b->payload ?? [];
            $parts[] = match ($b->block_type) {
                'heading' => $p['text'] ?? '',
                'rich_text' => strip_tags($p['html'] ?? ''),
                'two_column' => strip_tags(($p['left_html'] ?? '') . ' ' . ($p['right_html'] ?? '')),
                'quote' => $p['text'] ?? '',
                'cta' => ($p['headline'] ?? '') . ' ' . ($p['text'] ?? ''),
                'faq' => implode(' ', array_map(fn($i) => ($i['question'] ?? '') . ' ' . ($i['answer'] ?? ''), $p['items'] ?? [])),
                default => '',
            };
        }
        return trim(implode(' ', $parts));
    }

    // --- Block renderers ---

    private function e(string $s): string
    {
        return htmlspecialchars($s, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    /**
     * Build a ` title="..."` attribute for an image's SEO title, or an
     * empty string when none is set. Accepts the raw (unescaped) value;
     * escaping is applied here. Used across every block that outputs an
     * <img> so the admin-set image title attribute renders consistently.
     */
    private function titleAttr($title): string
    {
        $t = trim((string) $title);
        return $t !== '' ? ' title="' . $this->e($t) . '"' : '';
    }

    /**
     * Resolve an image's title from a payload row, trying the common
     * key shapes used across blocks (explicit `*_title`, `title`).
     */
    private function imgTitle(array $row, string ...$keys): string
    {
        foreach ($keys as $k) {
            if (isset($row[$k]) && trim((string) $row[$k]) !== '') return (string) $row[$k];
        }
        return '';
    }

    private function heading(array $p): string
    {
        $level = in_array($p['level'] ?? 'h2', ['h2', 'h3', 'h4'], true) ? $p['level'] : 'h2';
        $sizes = ['h2' => 'text-3xl md:text-4xl', 'h3' => 'text-2xl md:text-3xl', 'h4' => 'text-xl md:text-2xl'];
        $size = $sizes[$level] ?? 'text-2xl';
        return "<$level class=\"rg-h $size font-bold text-slate-900 mt-2 mb-3\">" . $this->e($p['text'] ?? '') . "</$level>";
    }

    private function richText(array $p): string
    {
        $html = $p['html'] ?? '';
        return '<div class="prose prose-slate max-w-none mb-5 text-slate-700 leading-relaxed">' . $html . '</div>';
    }

    private function image(array $p): string
    {
        $src = trim((string) ($p['src'] ?? ''));
        if ($src === '') return '';
        // a guide page shows each photo once (GuideHtml::startPage); repeats and
        // placeholder art are dropped there, the live editor still sees them
        if (!\App\Support\GuideHtml::claim($src) && (\App\Support\GuideHtml::tracking() || !\App\Support\GuideHtml::isPlaceholder($src))) return '';
        $align = $p['align'] ?? 'center';
        $alignClass = ['left' => 'mr-auto', 'right' => 'ml-auto', 'center' => 'mx-auto'][$align] ?? 'mx-auto';
        $alt = $this->e($p['alt'] ?? '');

        // Caption: the media library's place name + photo credit. Seeded captions
        // were Commons file names ("Alfonso,Cavitejf9645"), which stopped matching
        // once the photos were checked and replaced, so those are not shown.
        $place = ''; $credit = '';
        $meta = \App\Support\GuideHtml::mediaMeta($src);
        $cap = trim((string) ($p['caption'] ?? ''));
        if ($meta) {
            $place = trim((string) ($meta['caption'] ?? ''));
            $credit = trim((string) ($meta['credit'] ?? ''));
        }
        if ($cap !== '' && !\App\Support\GuideHtml::looksLikeFileName($cap)) {
            if (preg_match('~^photo\b|wikimedia|\bcc[ -]?(by|0)~i', $cap)) { if ($credit === '') $credit = $cap; }
            else $place = $cap;
        }
        $caption = ($place !== '' || $credit !== '')
            ? '<figcaption class="text-sm text-slate-500 mt-2 text-center">'
                . ($place !== '' ? '<span class="rg-fig__place">' . $this->e($place) . '</span>' : '')
                . ($credit !== '' ? '<span class="rg-fig__credit">' . $this->e($credit) . '</span>' : '')
                . '</figcaption>'
            : '';
        return '<figure class="rg-fig my-6"><img src="' . $this->e($src) . '" alt="' . $alt . '"' . $this->titleAttr($p['title'] ?? '') . ' class="rounded-lg max-w-full ' . $alignClass . '" loading="lazy">' . $caption . '</figure>';
    }

    private function gallery(array $p): string
    {
        $images = $p['images'] ?? [];
        if (!$images) return '';
        $cols = (int) ($p['columns'] ?? 3);
        $cols = min(max($cols, 2), 4);
        $gridClass = ['2' => 'grid-cols-2', '3' => 'grid-cols-2 md:grid-cols-3', '4' => 'grid-cols-2 md:grid-cols-4'][$cols] ?? 'grid-cols-3';
        $out = '<div class="grid ' . $gridClass . ' gap-3 my-6">';
        foreach ($images as $img) {
            if (empty($img['src'])) continue;
            $out .= '<img src="' . $this->e($img['src']) . '" alt="' . $this->e($img['alt'] ?? '') . '"' . $this->titleAttr($img['title'] ?? '') . ' class="rounded-lg w-full aspect-square object-cover" loading="lazy">';
        }
        $out .= '</div>';
        return $out;
    }

    private function video(array $p): string
    {
        if (!empty($p['youtube_id'])) {
            $yid = preg_replace('/[^a-zA-Z0-9_-]/', '', $p['youtube_id']);
            $caption = !empty($p['caption']) ? '<figcaption class="text-sm text-slate-500 mt-2 text-center">' . $this->e($p['caption']) . '</figcaption>' : '';
            return '<figure class="my-6"><div class="aspect-video"><iframe class="w-full h-full rounded-lg" src="https://www.youtube.com/embed/' . $yid . '" frameborder="0" loading="lazy" title="Video" allowfullscreen></iframe></div>' . $caption . '</figure>';
        }
        if (!empty($p['src'])) {
            return '<figure class="my-6"><video controls class="w-full rounded-lg"><source src="' . $this->e($p['src']) . '"></video></figure>';
        }
        return '';
    }

    private function faq(array $p): string
    {
        $items = array_values(array_filter($p['items'] ?? [], fn ($i) => !empty($i['question'])));
        if (!$items) return '';
        $headingText = $p['heading'] ?? 'Frequently Asked Questions';
        $out = '<section class="rg-faq not-prose my-12">';
        $out .= '<p class="pk-eyebrow">Good to know</p>';
        $out .= '<h2 class="text-2xl font-bold text-slate-900 mb-5">' . $this->e($headingText) . '</h2>';
        $out .= '<div class="rg-faq__list">';
        foreach ($items as $i => $item) {
            $out .= '<details class="rg-faq__item"' . ($i === 0 ? ' open' : '') . '>'
                . '<summary><span>' . $this->e($item['question']) . '</span><span class="rg-faq__icon" aria-hidden="true"></span></summary>'
                . '<div class="rg-faq__answer">' . nl2br($this->e($item['answer'] ?? '')) . '</div>'
                . '</details>';
        }
        return $out . '</div></section>';
    }

    private function cta(array $p): string
    {
        $headline = trim((string) ($p['headline'] ?? ''));
        $text = trim((string) ($p['text'] ?? ''));
        $style = $p['style'] ?? 'primary';
        $btn = $style === 'outline' ? 'rg-btn rg-btn--glass rg-btn--lg' : 'rg-btn rg-btn--coral rg-btn--lg';
        return '<section class="rg-cta not-prose my-10">'
            . '<div class="min-w-0">'
            . ($headline !== '' ? '<p class="rg-cta__title">' . $this->e($headline) . '</p>' : '')
            . ($text !== '' ? '<p class="rg-cta__text">' . $this->e($text) . '</p>' : '')
            . '</div>'
            . '<a href="' . $this->e($p['button_url'] ?? '#') . '" class="' . $btn . ' shrink-0">' . $this->e($p['button_text'] ?? 'Learn more') . '</a>'
            . '</section>';
    }

    private function twoColumn(array $p): string
    {
        return '<div class="grid md:grid-cols-2 gap-6 my-6">'
            . '<div class="prose prose-slate max-w-none">' . ($p['left_html'] ?? '') . '</div>'
            . '<div class="prose prose-slate max-w-none">' . ($p['right_html'] ?? '') . '</div>'
            . '</div>';
    }

    private function listingSlot(array $p, array $context): string
    {
        // Wrap the entire output in sentinel comments so the keyword-page
        // view can strip this block when listings are rendered above the
        // hero slider via the new row-based layout. Keeps backwards-compat
        // for any other view that still wants inline listing_slot output.
        $sentinelStart = '<!--LISTING_SLOT_START-->';
        $sentinelEnd = '<!--LISTING_SLOT_END-->';

        // No listings: nothing at all. The seeded fallback_html ("Listings coming soon, still being
        // curated...") promised a list that does not exist; the page's own business card invites owners.
        $keywordId = $context['keyword_id'] ?? null;
        if (!$keywordId) return $sentinelStart . $sentinelEnd;
        $listings = RgListing::where('keyword_id', $keywordId)
            ->where('status', 'active')
            ->whereHas('resort', fn ($q) => $q->where('status', 'published')->real())
            ->where(fn($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->orderByDesc('bid_gp')
            ->orderBy('last_bid_at')
            ->with('resort')
            ->limit(10)
            ->get();

        if ($listings->isEmpty()) {
            return $sentinelStart . $sentinelEnd;
        }

        $label = $this->e($p['slot_label'] ?? 'Featured Properties');
        $out = $sentinelStart . '<section class="my-8">';
        $out .= '<h2 class="text-2xl font-bold text-slate-900 mb-5">' . $label . '</h2>';
        $out .= '<div class="grid md:grid-cols-2 lg:grid-cols-3 gap-5">';
        foreach ($listings as $listing) {
            $resort = $listing->resort;
            if (!$resort) continue;
            $img = $resort->hero_path ? '/storage/' . ltrim($resort->hero_path, '/') : '/images/placeholder-stay.svg';
            $out .= '<a href="/listing/' . $this->e($resort->slug) . '" class="block bg-white rounded-xl shadow-sm hover:shadow-md transition overflow-hidden border border-slate-200">';
            $out .= '<img src="' . $this->e($img) . '" alt="' . $this->e($resort->name) . '" class="w-full h-44 object-cover" loading="lazy">';
            $out .= '<div class="p-4"><h3 class="font-bold text-slate-900 mb-1">' . $this->e($resort->name) . '</h3>';
            if ($resort->tagline) $out .= '<p class="text-sm text-slate-600 mb-2 line-clamp-2">' . $this->e($resort->tagline) . '</p>';
            $loc = trim(($resort->city ?? '') . ($resort->province ? ', ' . $resort->province : ''));
            if ($loc) $out .= '<p class="text-xs text-slate-500">📍 ' . $this->e($loc) . '</p>';
            $out .= '</div></a>';
        }
        $out .= '</div></section>' . $sentinelEnd;
        return $out;
    }

    private function quote(array $p): string
    {
        return '<blockquote class="my-6 border-l-4 border-brand-500 bg-brand-50 pl-5 py-4 italic text-slate-700">'
            . '<p class="mb-1">"' . $this->e($p['text'] ?? '') . '"</p>'
            . ($p['author'] ? '<footer class="text-sm text-slate-500 not-italic">' . $this->e($p['author']) . '</footer>' : '')
            . '</blockquote>';
    }

    private function divider(array $p): string
    {
        $style = $p['style'] ?? 'line';
        return match ($style) {
            'dots' => '<div class="text-center my-8 text-slate-300 text-2xl tracking-[1em]">• • •</div>',
            'thick' => '<hr class="my-8 border-t-4 border-slate-200">',
            default => '<hr class="my-8 border-t border-slate-200">',
        };
    }

    /**
     * Seeded custom HTML still carries placehold.co images ("?text=Spot name").
     * Show the real tourist-spot photo when one with that name exists,
     * otherwise the local placeholder.
     */
    private function swapPlaceholderImages(string $html): string
    {
        if (!str_contains($html, 'placehold.co')) return $html;
        static $photos = null;
        if ($photos === null) {
            $photos = [];
            if (\Illuminate\Support\Facades\Schema::hasTable('rg_tourist_spots')) {
                foreach (\Illuminate\Support\Facades\DB::table('rg_tourist_spots as s')->join('rg_media as m', 'm.id', '=', 's.media_id')
                    ->where('s.status', 'published')->get(['s.name', 'm.path']) as $r) {
                    $photos[mb_strtolower(trim($r->name))] = '/storage/' . ltrim($r->path, '/');
                }
            }
        }
        return preg_replace_callback('~https?://placehold\.co/[^"\'\s>]*~i', function ($m) use ($photos) {
            $name = '';
            if (preg_match('~[?&]text=([^&]+)~', html_entity_decode($m[0]), $t)) $name = urldecode(str_replace('+', ' ', $t[1]));
            $key = mb_strtolower(trim(preg_replace('/\s*\(.*\)\s*$/', '', $name)));
            return $photos[$key] ?? $photos[mb_strtolower(trim($name))] ?? '/images/placeholder-stay.svg';
        }, $html) ?? $html;
    }

    private function customHtml(array $p): string
    {
        $html = \App\Support\GuideHtml::transform($this->swapPlaceholderImages((string) ($p['html'] ?? '')));

        // Pattern detection: the seeder ships a "Tourist spots in X"
        // section as a custom_html block — a heading + an intro
        // paragraph + a `<div class="space-y-8">` wrapper holding 10+
        // <article> cards. We tag the wrapper with a CSS hook so the
        // sibling slider auto-wiring script (emitted once per page,
        // see bottom of this method) can convert the run of articles
        // into a swipeable autoplay slider at runtime. No DB
        // migration — purely a render-time injection.
        $isSpotsSection = (
            str_contains($html, 'Tourist spots in')
            && preg_match('#<div class="space-y-8">\s*<article#', $html) === 1
        );
        if ($isSpotsSection) {
            $html = preg_replace(
                '#<div class="space-y-8">#',
                '<div class="space-y-8" data-rg-spots-slider>',
                $html,
                1
            );
        }

        $out = '<div class="my-6">' . $html . '</div>';

        // Emit the slider CSS + auto-wiring JS exactly once per page.
        // Idempotent — `window.__rgSpotsSliderWired` guards re-execution
        // and the `data-rg-spots-inited` data attribute prevents
        // double-wrapping if multiple custom_html blocks on the same
        // page each match the pattern.
        if ($isSpotsSection) {
            $out .= '<style>'
                . '[data-rg-spots-slider]{position:relative}'
                // padding-bottom:2rem reserves a 32px clear zone at
                // the bottom of the slider so the progress-bar
                // overlay has room to sit without covering the cards.
                // align-items:flex-start so cards take their natural
                // height instead of stretching to the tallest. The
                // earlier flex-stretch behavior centered the content
                // div in over-sized cells (justify-center inside a
                // taller container created above + below whitespace
                // that read as "cut off on the bottom" on shorter
                // cards). Each card now sits at its own natural
                // height, no stretching, no whitespace artifacts.
                . '[data-rg-spots-slider].rg-spots-active{display:flex;align-items:flex-start;gap:1rem;overflow-x:auto;scroll-behavior:smooth;scroll-snap-type:x mandatory;padding-bottom:2rem;scrollbar-width:none;-ms-overflow-style:none;cursor:grab;}'
                . '[data-rg-spots-slider].rg-spots-active::-webkit-scrollbar{display:none}'
                . '[data-rg-spots-slider].rg-spots-active.is-dragging{cursor:grabbing;scroll-behavior:auto;user-select:none}'
                . '[data-rg-spots-slider].rg-spots-active.is-dragging img{pointer-events:none}'
                // One slide = one full-width article. The article's
                // own internal grid handles the 2-column image+text
                // layout INSIDE the slide. flex-basis 100% (not
                // calc-minus-gap) keeps the math clean: snap-mandatory
                // pins each slide to its own viewport without any
                // peek of the next card.
                . '[data-rg-spots-slider].rg-spots-active > article{flex:0 0 100%;width:100%;scroll-snap-align:start;scroll-snap-stop:always;margin-top:0;margin-bottom:0}'
                // Flex stretches every slide to match the tallest one.
                // The seeded card markup is <article> > <div class="grid
                // md:grid-cols-2"> > {image-link} + {text-div}, and the
                // inner grid has no h-full. On stretch-tall slides the
                // inner grid stays at its natural height which leaves a
                // white band at the bottom — the "image cut off"
                // look for short cards (the article extends below the
                // grid). Force the inner grid div + image link to
                // 100% of the article so the image cell stretches
                // with the slide. Applied at ALL breakpoints — earlier
                // version was md+ only which left mobile short-content
                // cards still showing the bottom gap.
                . '[data-rg-spots-slider].rg-spots-active > article > div{height:100%;display:grid}'
                . '[data-rg-spots-slider].rg-spots-active > article > div > a{height:100%;display:block}'
                . '[data-rg-spots-slider].rg-spots-active > article > div > a > img{height:100%;width:100%;object-fit:cover;object-position:center}'
                // Thin progress bar shown directly below the slider.
                // The bar fills from left to right over AUTOPLAY_MS,
                // restarts on every scroll-stop (autoplay or user
                // swipe), and pauses via animation-play-state in sync
                // with the existing pause flags.
                . '.rg-spots-progress{position:relative;height:3px;background:#e2e8f0;border-radius:999px;margin-top:14px;overflow:hidden}'
                . '.rg-spots-progress-bar{position:absolute;inset:0;background:linear-gradient(to right,#10b981,#34d399);border-radius:999px;transform-origin:left;transform:scaleX(0);animation:rgSpotsProgress 5500ms linear forwards}'
                . '@keyframes rgSpotsProgress{from{transform:scaleX(0)}to{transform:scaleX(1)}}'
                . '</style>'
                . '<script>(function(){'
                    . 'if(window.__rgSpotsSliderWired)return;window.__rgSpotsSliderWired=true;'
                    . 'var AUTOPLAY_MS=5500;'
                    . 'function wire(slider){'
                      . 'if(slider.dataset.rgSpotsInited==="1")return;slider.dataset.rgSpotsInited="1";'
                      . 'slider.classList.add("rg-spots-active");'
                      // Build the progress bar. Mounted as the next
                      // sibling AFTER the slider so it sits directly
                      // below the visible slide without affecting the
                      // horizontal scroll geometry.
                      . 'var progressWrap=document.createElement("div");progressWrap.className="rg-spots-progress";'
                      . 'var progressBar=document.createElement("div");progressBar.className="rg-spots-progress-bar";'
                      . 'progressWrap.appendChild(progressBar);'
                      . 'if(slider.parentNode){slider.parentNode.insertBefore(progressWrap,slider.nextSibling)}'
                      . 'function restartBar(){progressBar.style.animation="none";void progressBar.offsetWidth;progressBar.style.animation=""}'
                      . 'var paused=false,hovered=false,touching=false,visible=true;'
                      // Sync the bar play-state with any change to a
                      // pause flag. Wrap-and-call pattern: every place
                      // that mutates a flag below now calls syncPause().
                      . 'function syncPause(){progressBar.style.animationPlayState=(paused||hovered||touching||!visible||document.hidden)?"paused":"running"}'
                      . 'function slideWidth(){var c=slider.querySelector("article");if(!c)return 600;var gap=parseFloat(getComputedStyle(slider).gap||"16")||16;return c.offsetWidth+gap}'
                      . 'function updateEnd(){var atEnd=Math.ceil(slider.scrollLeft+slider.clientWidth)>=slider.scrollWidth-2;if(atEnd){slider.setAttribute("data-rg-end","1")}else{slider.removeAttribute("data-rg-end")}}'
                      // Advance the slider one card to the right. Loops
                      // back to slot 0 at end of track. NO pause-flag
                      // check here — this is only called from the bar
                      // animationend event, which only fires when the
                      // bar's animation has been running and reached
                      // its end. Pause state freezes the bar via
                      // animation-play-state, so animationend cannot
                      // fire during a pause.
                      . 'function advance(){'
                        . 'var w=slideWidth();var atEnd=slider.scrollLeft+slider.clientWidth>=slider.scrollWidth-4;'
                        . 'if(atEnd){slider.scrollTo({left:0,behavior:"smooth"})}else{slider.scrollBy({left:w,behavior:"smooth"})}'
                        . 'autoplayInProgress=true;'
                      . '}'
                      // The bar IS the timer. When its animation
                      // completes (animationend fires), advance the
                      // slide and reset the bar. This keeps the bar
                      // PERFECTLY in sync with the slide motion —
                      // the slide moves exactly when the bar reaches
                      // 100%, never before or after. No setInterval
                      // drift.
                      . 'var autoplayInProgress=false;'
                      . 'progressBar.addEventListener("animationend",function(){advance();restartBar()});'
                      . 'slider.addEventListener("mouseenter",function(){hovered=true;syncPause()});'
                      . 'slider.addEventListener("mouseleave",function(){hovered=false;syncPause()});'
                      . 'slider.addEventListener("touchstart",function(){touching=true;syncPause()},{passive:true});'
                      . 'slider.addEventListener("touchend",function(){setTimeout(function(){touching=false;syncPause()},1500)},{passive:true});'
                      . 'if("IntersectionObserver" in window){'
                        . 'var io=new IntersectionObserver(function(es){es.forEach(function(en){visible=en.isIntersecting;syncPause()})},{threshold:0.15});'
                        . 'io.observe(slider);'
                      . '}'
                      // Tab-hidden state changes flow through to the
                      // bar so it stops counting down on another tab.
                      . 'document.addEventListener("visibilitychange",syncPause);'
                      // mouse-drag scroll
                      . 'var dragStart=null,dragScroll=0,didDrag=false;'
                      . 'slider.addEventListener("mousedown",function(e){if(e.button!==0)return;dragStart=e.pageX;dragScroll=slider.scrollLeft;didDrag=false});'
                      . 'window.addEventListener("mousemove",function(e){if(dragStart===null)return;var dx=e.pageX-dragStart;if(Math.abs(dx)>4){if(!didDrag){slider.classList.add("is-dragging");didDrag=true}slider.scrollLeft=dragScroll-dx}});'
                      . 'window.addEventListener("mouseup",function(){if(dragStart!==null&&didDrag){slider.classList.remove("is-dragging")}dragStart=null});'
                      . 'slider.addEventListener("click",function(e){if(didDrag){e.preventDefault();e.stopPropagation();didDrag=false}},true);'
                      // Scroll listener: track end-of-track AND restart
                      // the bar on USER-initiated scroll-stops. We
                      // skip the restart when the scroll was kicked off
                      // by the autoplay advance() above (which already
                      // restarted the bar via animationend), tracked by
                      // the autoplayInProgress flag. 300ms debounce so
                      // the restart fires once after the smooth scroll
                      // settles.
                      . 'var scrollDebounce=null;'
                      . 'slider.addEventListener("scroll",function(){'
                        . 'updateEnd();'
                        . 'clearTimeout(scrollDebounce);'
                        . 'scrollDebounce=setTimeout(function(){'
                          . 'if(autoplayInProgress){autoplayInProgress=false;return}'
                          . 'restartBar();'
                        . '},300);'
                      . '},{passive:true});'
                      . 'updateEnd();syncPause();'
                    . '}'
                    . 'function init(){var ss=document.querySelectorAll("[data-rg-spots-slider]");for(var i=0;i<ss.length;i++)wire(ss[i])}'
                    . 'if(document.readyState==="loading"){document.addEventListener("DOMContentLoaded",init)}else{init()}'
                . '})();</script>';
        }

        return $out;
    }

    // ============================================================
    // Custom Resort Guru elements. Each one mirrors the markup a
    // food / keyword-page seeder ships today so admin-authored blocks
    // render identically to the seeded ones.
    // ============================================================

    /**
     * Splide hero carousel. Supports two visual styles:
     *   - card (default): the food-page rg-area-hero pattern with an
     *     eyebrow title row + figure/figcaption captions per slide.
     *   - fullbleed: the resort-page rg-hero-splide pattern with a
     *     dark gradient overlay + caption stacked at the bottom.
     * Splide JS/CSS is already loaded site-wide by public.blade.php.
     */
    private function heroSlider(array $p): string
    {
        $images = array_values(array_filter(
            $p['images'] ?? [],
            fn($i) => !empty($i['src'])
        ));
        if (!$images) return '';

        $style = ($p['style'] ?? 'card') === 'fullbleed' ? 'fullbleed' : 'card';
        return $style === 'fullbleed'
            ? $this->heroSliderFullbleed($p, $images)
            : $this->heroSliderCard($p, $images);
    }

    /**
     * Card-style hero (rg-area-hero). Used by the food-page seeder.
     * Eyebrow title + subtitle above the carousel, figcaption per slide
     * with optional credit link.
     */
    private function heroSliderCard(array $p, array $images): string
    {
        $eyebrowTitle = $this->e($p['eyebrow_title'] ?? '');
        $eyebrowSubtitle = $this->e($p['eyebrow_subtitle'] ?? '');
        $autoplay = !empty($p['autoplay']) ? 'true' : 'false';
        $interval = (int) ($p['interval'] ?? 6500);
        $sliderId = 'rg-area-hero-' . substr(md5(json_encode($images)), 0, 8);

        $eyebrowHtml = '';
        if ($eyebrowTitle !== '' || $eyebrowSubtitle !== '') {
            $eyebrowHtml = '<div class="flex items-baseline justify-between mb-3">';
            $eyebrowHtml .= $eyebrowTitle !== ''
                ? '<h2 class="text-xs uppercase tracking-[0.18em] font-bold text-brand-700 m-0">' . $eyebrowTitle . '</h2>'
                : '<span></span>';
            if ($eyebrowSubtitle !== '') {
                $eyebrowHtml .= '<span class="text-xs text-slate-500">' . $eyebrowSubtitle . '</span>';
            }
            $eyebrowHtml .= '</div>';
        }

        $slides = '';
        foreach ($images as $img) {
            $captionTitle = trim($img['caption_title'] ?? '');
            $caption = trim($img['caption'] ?? '');
            $creditUrl = trim($img['credit_url'] ?? '');

            $captionHtml = '';
            if ($captionTitle !== '' || $caption !== '') {
                $captionHtml = '<figcaption>';
                if ($captionTitle !== '') {
                    $captionHtml .= '<strong>' . $this->e($captionTitle) . '</strong>';
                }
                if ($caption !== '') {
                    if ($creditUrl !== '') {
                        $captionHtml .= '<small><a href="' . $this->e($creditUrl)
                            . '" rel="nofollow noopener" target="_blank" style="color:#fbbf24;text-decoration:underline">'
                            . $this->e($caption) . '</a></small>';
                    } else {
                        $captionHtml .= '<span>' . $this->e($caption) . '</span>';
                    }
                }
                $captionHtml .= '</figcaption>';
            }

            $slides .= '<li class="splide__slide"><figure class="rg-area-hero__slide">'
                . '<img src="' . $this->e($this->normalizeMediaUrl($img['src'])) . '" alt="' . $this->e($img['alt'] ?? '')
                . '"' . $this->titleAttr($img['title'] ?? '') . ' loading="lazy">' . $captionHtml . '</figure></li>';
        }

        return '<section class="rg-area-hero my-8 not-prose" aria-label="Photo gallery">'
            . $eyebrowHtml
            . '<div id="' . $sliderId . '" class="rg-area-hero__splide splide"'
            . ' data-splide-config="{&quot;type&quot;:&quot;loop&quot;,&quot;autoplay&quot;:' . $autoplay
            . ',&quot;interval&quot;:' . $interval . ',&quot;arrows&quot;:true,&quot;pagination&quot;:true}">'
            . '<div class="splide__track"><ul class="splide__list">' . $slides . '</ul></div>'
            . '</div>'
            . $this->splideAutoMount($sliderId)
            . '</section>';
    }

    /**
     * Fullbleed hero (rg-hero-splide). Used by the resort-page seeder.
     * Each slide is a darkened image with caption stack at the bottom.
     */
    private function heroSliderFullbleed(array $p, array $images): string
    {
        $autoplay = !empty($p['autoplay']) ? 'true' : 'false';
        $interval = (int) ($p['interval'] ?? 6500);
        $sliderId = 'rg-hero-' . substr(md5(json_encode($images)), 0, 8);

        $slides = '';
        foreach ($images as $img) {
            $captionTitle = $this->e($img['caption_title'] ?? '');
            $caption = $this->e($img['caption'] ?? '');
            $captionBlock = '';
            if ($captionTitle !== '' || $caption !== '') {
                $captionBlock = '<div class="absolute bottom-0 left-0 right-0 p-5 sm:p-8 text-white">'
                    . ($captionTitle !== '' ? '<div class="text-lg sm:text-2xl font-bold leading-tight mb-1">' . $captionTitle . '</div>' : '')
                    . ($caption !== '' ? '<div class="text-sm sm:text-base opacity-90">' . $caption . '</div>' : '')
                    . '</div>';
            }
            $slides .= '<li class="splide__slide">'
                . '<div class="relative w-full h-full bg-slate-900">'
                . '<img src="' . $this->e($this->normalizeMediaUrl($img['src'])) . '" alt="' . $this->e($img['alt'] ?? '')
                . '"' . $this->titleAttr($img['title'] ?? '') . ' class="absolute inset-0 w-full h-full object-cover" loading="lazy">'
                . '<div class="absolute inset-0 bg-gradient-to-t from-black/55 via-black/5 to-transparent"></div>'
                . $captionBlock
                . '</div></li>';
        }

        // Dot pagination removed — the arrows already give navigation
        // and the dots were rendering outside the rounded clip, looking
        // like the slider was getting cropped at the bottom.
        //
        // `cover: true` was removed because it caused inconsistent
        // sizing between slide 1 and subsequent slides. With cover,
        // Splide finds the first <img> in each slide, sets it as the
        // slide's background-image, and visually hides the <img>. But
        // the slide markup ALSO has the <img> absolute-positioned with
        // `inset-0 w-full h-full object-cover` — so two competing
        // sizing systems were applied. On slide 1 Splide's pre-init
        // measurements + my CSS aligned. On slide 2+, Splide's post-
        // init height recomputation kicked in but the per-slide
        // background images were sized off the BACKGROUND-COVER
        // algorithm (which is NOT pixel-equivalent to object-fit
        // cover at certain image aspects), leaving a clipped band at
        // the bottom of every slide except the first.
        //
        // Drop cover: true. My custom markup already covers via
        // object-fit:cover on the <img>. heightRatio:0.5 still drives
        // the slide height deterministically. Plus an explicit
        // aspect-ratio:2/1 fallback so each slide is the same height
        // even if Splide hasn't finished its initial measurement when
        // the user clicks ahead.
        $css = '<style>'
            . '.rg-hero-splide .splide__slide{aspect-ratio:2/1}'
            . '@media(max-width:640px){.rg-hero-splide .splide__slide{aspect-ratio:16/10}}'
            . '.rg-hero-splide .splide__list{align-items:stretch}'
            . '.rg-hero-splide .splide__slide > div{height:100%}'
            . '</style>';

        return '<section id="' . $sliderId . '" class="rg-hero-splide splide not-prose my-6 overflow-hidden rounded-xl" aria-label="Hero gallery"'
            . ' data-splide-config="{&quot;type&quot;:&quot;loop&quot;,&quot;autoplay&quot;:' . $autoplay
            . ',&quot;interval&quot;:' . $interval . ',&quot;arrows&quot;:true,&quot;pagination&quot;:false,&quot;heightRatio&quot;:0.5}">'
            . '<div class="splide__track"><ul class="splide__list">' . $slides . '</ul></div>'
            . $css
            . $this->splideAutoMount($sliderId)
            . '</section>';
    }

    /**
     * Strip any protocol+host that points at /storage so image URLs
     * resolve relative to the current host. Absolute URLs stamped at
     * seed time (e.g. http://resortguruph.test/storage/...) otherwise
     * 404 when the page is browsed from a different domain (Valet vs
     * php artisan serve on localhost, prod-staging differences, etc.).
     */
    private function normalizeMediaUrl(string $url): string
    {
        return preg_replace('~^https?://[^/]+(/storage/.*)$~i', '$1', $url) ?: $url;
    }

    /**
     * Auto-mount script shared by both hero styles. The Splide CDN script
     * is `defer`-loaded by layouts/public.blade.php, so this inline
     * script may execute BEFORE window.Splide is defined. We wait for
     * DOMContentLoaded (after which deferred scripts have executed) and
     * fall back to polling if Splide still isn't there for any reason.
     */
    private function splideAutoMount(string $sliderId): string
    {
        $id = json_encode($sliderId);
        return '<script>(function(){'
            . 'function mount(){'
              . 'var el=document.getElementById(' . $id . ');'
              . 'if(!el||el.dataset.splideMounted)return;'
              . 'if(!window.Splide){return setTimeout(mount,50);}'
              . 'el.dataset.splideMounted=1;'
              . 'try{new Splide(el,JSON.parse(el.dataset.splideConfig.replace(/&quot;/g,String.fromCharCode(34)))).mount();}catch(e){console.error("Splide mount failed",e);}'
            . '}'
            . 'if(document.readyState==="loading"){'
              . 'document.addEventListener("DOMContentLoaded",mount);'
            . '}else{mount();}'
            . '})();</script>';
    }

    /**
     * 4-card quick-facts strip. Each card has an icon, big headline, small
     * label, and a one-line detail. Matches the food-page strip exactly
     * (Per person / Easiest window / Avoid / Traffic).
     */
    private function quickFacts(array $p): string
    {
        $cards = $p['cards'] ?? [];
        if (!$cards) return '';
        $out = '';
        if (!empty($p['heading'])) {
            $out .= '<h2 class="text-2xl font-bold text-slate-900 mt-10 mb-4">' . $this->e($p['heading']) . '</h2>';
        }
        $count = count($cards);
        $cols = $count === 3 ? 'sm:grid-cols-3' : ($count >= 2 ? 'sm:grid-cols-2' : '');
        $out .= '<div class="not-prose my-8 grid grid-cols-1 ' . $cols . ' gap-3">';
        foreach ($cards as $card) {
            $c = $this->toneHex($card['color'] ?? 'blue');
            $out .= '<div class="rg-fact" style="--c:' . $c . '">'
                . '<span class="rg-fact__ico">' . $this->quickFactIconSvg($card['icon'] ?? 'info') . '</span>'
                . '<p class="rg-fact__label">' . $this->e($card['label'] ?? '') . '</p>'
                . '<p class="rg-fact__big">' . $this->e($card['big'] ?? '') . '</p>'
                . (!empty($card['detail']) ? '<p class="rg-fact__detail">' . $this->e($card['detail']) . '</p>' : '')
                . '</div>';
        }
        return $out . '</div>';
    }

    /** Accent hex for the palette names the builder offers. */
    private function toneHex(string $name): string
    {
        return [
            'blue' => '#13669c', 'emerald' => '#059669', 'rose' => '#e0462a', 'amber' => '#d97706',
            'violet' => '#7c3aed', 'slate' => '#334155',
        ][$name] ?? '#13669c';
    }

    /**
     * Icon set for the quick_facts strip. Adding a new icon: add an `if`
     * branch here and add the slug to the builder's icon select.
     */
    /** Public access to the quick-facts icon set (used by keyword-guide.blade.php). */
    public function factIcon(string $icon): string
    {
        return $this->quickFactIconSvg($icon);
    }

    private function quickFactIconSvg(string $icon): string
    {
        $base = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="w-7 h-7">';
        return $base . match ($icon) {
            'money'    => '<circle cx="12" cy="12" r="9"/><path d="M9 8.5h4.5a2.25 2.25 0 0 1 0 4.5H9m0-4.5v8m0-3.5h5"/>',
            'clock'    => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3.5 2"/>',
            'warning'  => '<path d="M12 9v4m0 3.5h.01M3.86 17.74 10.4 4.95a1.8 1.8 0 0 1 3.2 0l6.54 12.79c.66 1.3-.27 2.86-1.6 2.86H5.46c-1.33 0-2.26-1.56-1.6-2.86Z"/>',
            'traffic'  => '<rect x="9" y="3" width="6" height="18" rx="2"/><circle cx="12" cy="7.5" r="1.2"/><circle cx="12" cy="12" r="1.2"/><circle cx="12" cy="16.5" r="1.2"/>',
            'calendar' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 9h18M8 3v4M16 3v4"/>',
            'location' => '<circle cx="12" cy="10" r="3"/><path d="M12 2a8 8 0 0 1 8 8c0 5-8 12-8 12S4 15 4 10a8 8 0 0 1 8-8z"/>',
            'food'     => '<path d="M8 3v18M16 3v18M3 10h6M15 6h6M5 14h4M16 14h4"/>',
            'star'     => '<path d="M12 2l2.4 6.6L21 9.7l-5 4.6L17.4 21 12 17.6 6.6 21 8 14.3 3 9.7l6.6-1.1z"/>',
            default    => '<circle cx="12" cy="12" r="9"/><path d="M12 8v5m0 3h.01"/>',
        } . '</svg>';
    }

    /**
     * Resort Guru Editor Rating card. Big overall star score on the left,
     * per-criterion breakdown on the right, optional summary blurb below.
     */
    private function editorRating(array $p): string
    {
        if (!self::SHOW_EDITOR_SCORES) return '';
        $overall = max(0, min(5, (float) ($p['overall'] ?? 4.0)));
        $criteria = $p['criteria'] ?? [];
        $title = trim(str_replace(['Resort Guru ', 'Resort Guru'], '', (string) ($p['title'] ?? ''))) ?: 'Editor rating';
        $summary = trim((string) ($p['summary'] ?? ''));
        $verdict = $overall >= 4.6 ? 'Outstanding' : ($overall >= 4.2 ? 'Excellent' : ($overall >= 3.8 ? 'Very good' : ($overall >= 3.2 ? 'Good' : 'Fair')));

        $stars = '';
        for ($i = 1; $i <= 5; $i++) {
            $fill = max(0, min(1, $overall - ($i - 1))) * 100;
            $stars .= '<span class="rg-rating__star" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M12 2.8l2.8 5.9 6.4.8-4.7 4.4 1.2 6.4L12 17.2l-5.7 3.1 1.2-6.4L2.8 9.5l6.4-.8z"/></svg>'
                . '<span style="width:' . $fill . '%"><svg viewBox="0 0 24 24"><path d="M12 2.8l2.8 5.9 6.4.8-4.7 4.4 1.2 6.4L12 17.2l-5.7 3.1 1.2-6.4L2.8 9.5l6.4-.8z"/></svg></span></span>';
        }

        $rows = '';
        foreach ($criteria as $c) {
            $score = (float) ($c['score'] ?? 0);
            $pct = max(0, min(100, ($score / 5) * 100));
            $rows .= '<div class="rg-rating__row"><span class="rg-rating__name">' . $this->e($c['name'] ?? '') . '</span>'
                . '<span class="rg-rating__bar"><span style="width:' . $pct . '%"></span></span>'
                . '<span class="rg-rating__num">' . number_format($score, 1) . '</span></div>';
        }

        return '<section class="rg-rating not-prose my-8" data-toc="Our rating">'
            . '<div class="rg-rating__score">'
            . '<p class="rg-rating__label">' . $this->e($title) . '</p>'
            . '<p class="rg-rating__big">' . number_format($overall, 1) . '<span>/5</span></p>'
            . '<div class="rg-rating__stars" role="img" aria-label="' . number_format($overall, 1) . ' out of 5">' . $stars . '</div>'
            . '<p class="rg-rating__verdict">' . $verdict . '</p>'
            . '</div>'
            . '<div class="rg-rating__body">'
            . ($rows !== '' ? '<div class="rg-rating__rows">' . $rows . '</div>' : '')
            . ($summary !== '' ? '<p class="rg-rating__summary">' . $this->e($summary) . '</p>' : '')
            . '</div></section>';
    }

    /**
     * Full "Restaurants/Resorts We Recommend" listing band. Defers to the
     * existing partials.listings-rows so it stays in sync with the rest of
     * the site if that partial changes. Context must carry $keyword for
     * category-aware wording (food vs resort).
     */
    private function listingBlock(array $p, array $context): string
    {
        $keyword = $context['keyword'] ?? null;
        if (!$keyword) {
            return '<!-- listing_block: missing keyword in context -->';
        }

        $isFood = ($keyword->category ?? 'resort') === 'food';
        $listings = $isFood
            ? ($context['restaurantListings'] ?? collect())
            : ($context['listings'] ?? collect());

        $view = view('partials.listings-rows', [
            'listings' => $listings,
            'listingGalleries' => $context['listingGalleries'] ?? [],
            'keyword' => $keyword,
            'area' => $p['area'] ?? ($context['areaForCta'] ?? null),
        ]);

        // Sentinel-wrap so the public keyword-page view can strip this block
        // when the explicit listings band is already shown above the content
        // body. Without the wrapper the same listings render twice.
        return '<!--LISTING_BLOCK_START-->' . (string) $view->render() . '<!--LISTING_BLOCK_END-->';
    }

    /**
     * "What's in X (beyond the food)" attraction-card grid. Each item has
     * name, image, short tagline, longer blurb, and an outbound URL with
     * rel="nofollow noopener" per Resort Guru Rule 11.
     */
    /**
     * Festival highlights ("Highlights at Sinulog Festival"): a numbered list of the events.
     * An event with a checked photo (subject photo registry, name used on one festival only)
     * shows it as a thumbnail with its credit; the others read as plain rows, never as an
     * empty image box.
     */
    private function fiestaHighlights(array $p): string
    {
        $items = array_values(array_filter($p['items'] ?? [], fn ($i) => trim((string) ($i['name'] ?? '')) !== ''));
        if (!$items) return '';
        static $nameUse = null;
        if ($nameUse === null) {
            $nameUse = [];
            foreach (DB::table('rg_content_blocks')->where('owner_type', 'fiesta')->where('block_type', 'attractions')->get(['owner_id', 'payload_json']) as $b) {
                foreach ((array) (json_decode((string) $b->payload_json, true)['items'] ?? []) as $it) {
                    $k = \App\Support\GuideHtml::nameKey((string) ($it['name'] ?? ''));
                    if ($k !== '') $nameUse[$k][$b->owner_id] = true;
                }
            }
        }
        $out = '<section class="fx-hl not-prose" data-rg-attractions>';
        $out .= '<h2 class="fx-hl__title">' . $this->e($p['heading'] ?? 'Highlights') . '</h2>';
        if (trim((string) ($p['intro'] ?? '')) !== '') $out .= '<p class="fx-hl__intro">' . $this->e($p['intro']) . '</p>';
        $out .= '<ol class="fx-hl__list">';
        foreach ($items as $i => $it) {
            $name = (string) $it['name'];
            $img = trim((string) ($it['image'] ?? ''));
            if ($img === '' && !empty($it['images'][0])) $img = is_array($it['images'][0]) ? (string) ($it['images'][0]['src'] ?? '') : (string) $it['images'][0];
            if ($img === '') {
                $k = \App\Support\GuideHtml::nameKey($name);
                if (count($nameUse[$k] ?? []) === 1) $img = \App\Support\GuideHtml::subjectPhoto('place', $name, '');
            }
            if ($img !== '' && !\App\Support\GuideHtml::usable($img)) $img = '';
            $meta = $img !== '' ? \App\Support\GuideHtml::mediaMeta($img) : null;
            $out .= '<li class="fx-hl__item' . ($img !== '' ? ' fx-hl__item--photo' : '') . '">';
            $out .= '<span class="fx-hl__num">' . str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) . '</span>';
            $out .= '<div class="fx-hl__body"><h3 class="fx-hl__name">' . $this->e($name) . '</h3>';
            if (trim((string) ($it['short'] ?? '')) !== '') $out .= '<p class="fx-hl__when">' . $this->e($it['short']) . '</p>';
            if (trim((string) ($it['blurb'] ?? '')) !== '') $out .= '<p class="fx-hl__text">' . $this->e(ucfirst(trim((string) $it['blurb']))) . '</p>';
            $out .= '</div>';
            if ($img !== '') {
                $out .= '<figure class="fx-hl__fig"><img src="' . $this->e($this->normalizeMediaUrl($img)) . '" alt="' . $this->e($name) . '" loading="lazy">';
                if (!empty($meta['credit'])) {
                    $cap = $this->e((string) $meta['credit']);
                    $out .= '<figcaption>' . (!empty($meta['source_url']) ? '<a href="' . $this->e((string) $meta['source_url']) . '" target="_blank" rel="noopener nofollow">' . $cap . '</a>' : $cap) . '</figcaption>';
                }
                $out .= '</figure>';
            }
            $out .= '</li>';
        }
        return $out . '</ol></section>';
    }

    private function attractions(array $p): string
    {
        $items = $p['items'] ?? [];
        if (!$items) return '';
        $heading = $p['heading'] ?? "What's beyond the food";
        $intro = $p['intro'] ?? '';

        // Per-card hero is now a stack of fading images. Each item supports
        // either a single `image` string (legacy) or an `images[]` array.
        // When multiple images exist, the renderer emits a relative-
        // positioned <div> with absolutely-stacked <img>s that fade
        // through one another using CSS keyframes — animation-delay
        // staggers each layer by (cycleSeconds / count). Clicking any
        // image fires the rg-attr-lightbox handler emitted below.
        $perImageSeconds = 3.5;

        $out = '<section class="not-prose my-10" data-rg-attractions>';
        $out .= '<h2 class="text-2xl md:text-3xl font-bold text-slate-900 mb-2">' . $this->e($heading) . '</h2>';
        if ($intro !== '') {
            $out .= '<p class="text-slate-600 mb-6 leading-relaxed">' . $this->e($intro) . '</p>';
        }
        // Horizontal swipeable slider. All cards stay in the DOM so
        // Googlebot can crawl every spot — only their viewport
        // position changes. Native CSS scroll-snap handles touch
        // swipe + smooth scrolling; the JS at the bottom of this
        // method adds autoplay, mouse-drag, and pause-on-hover.
        $out .= '<div class="rg-attr-slider relative" data-rg-attr-slider>';
        $out .= '<div class="rg-attr-track flex gap-4 overflow-x-auto scroll-smooth snap-x snap-mandatory pb-3" data-rg-attr-track tabindex="0" aria-label="Tourist spots carousel" role="region">';

        $cycleStyles = []; // collected per-card CSS for the fade animation
        foreach ($items as $cardIndex => $item) {
            if (empty($item['name'])) continue;
            $name = $this->e($item['name']);

            // Resolve the image set: prefer the new images[] array, fall
            // back to the legacy single image. Strings are accepted but
            // arrays-of-strings are the canonical shape.
            $images = [];
            if (!empty($item['images']) && is_array($item['images'])) {
                foreach ($item['images'] as $im) {
                    if (is_string($im) && trim($im) !== '') $images[] = trim($im);
                    elseif (is_array($im) && !empty($im['src'])) $images[] = trim($im['src']);
                }
            }
            if (!$images && !empty($item['image'])) $images[] = (string) $item['image'];
            $images = array_values(array_unique($images));

            // Build the hero — empty container if no images, single still
            // if only one image, or the fading stack when 2+ images.
            if (!$images) {
                $hero = '';
            } else if (count($images) === 1) {
                $src = $this->e($this->normalizeMediaUrl($images[0]));
                $hero = '<button type="button" class="block w-full aspect-[16/10] overflow-hidden bg-slate-100 cursor-zoom-in"'
                    . ' data-rg-lightbox="' . $src . '" data-rg-lightbox-caption="' . $name . '" aria-label="Open ' . $name . ' image">'
                    . '<img src="' . $src . '" alt="' . $name . '" class="w-full h-full object-cover" loading="lazy">'
                    . '</button>';
            } else {
                $count = count($images);
                $cycle = number_format($perImageSeconds * $count, 2, '.', '');
                // Per-card phase offset (seconds) so the 6 cards on a
                // section don't all hit their crossfade at the same
                // moment. Without this, the whole section visibly blinks
                // every {$perImageSeconds} seconds. 1.3s gives a clean
                // spread across the cycle for up to ~8 cards before the
                // offset starts wrapping back near zero.
                $cardPhaseSec = 1.3;
                $phaseOffsetSec = $cardIndex * $cardPhaseSec;
                $layers = '';
                foreach ($images as $i => $src) {
                    $safeSrc = $this->e($this->normalizeMediaUrl($src));
                    // Negative animation-delay = animation appears to
                    // have been running for that many seconds already.
                    // animation-fill-mode: both (on the CSS rule below)
                    // makes positive-delay images render the 0% keyframe
                    // state (opacity 0) during the wait, so we no longer
                    // need the legacy opacity-{100,0} initial classes.
                    $delay = number_format($perImageSeconds * $i - $phaseOffsetSec, 2, '.', '');
                    $layers .= '<img src="' . $safeSrc . '" alt="' . $name . ($i === 0 ? '' : ' (' . ($i + 1) . ')') . '"'
                        . ' class="rg-attr-fade absolute inset-0 w-full h-full object-cover"'
                        . ' data-rg-fade-index="' . $i . '"'
                        . ' style="animation-delay:' . $delay . 's"'
                        . ' loading="lazy">';
                }
                $cardKey = $cardIndex;
                $cycleStyles[] = ".rg-attr-card-{$cardKey} .rg-attr-fade{animation:rgAttrFade {$cycle}s ease-in-out infinite;animation-fill-mode:both}";
                $imageJson = htmlspecialchars(json_encode(array_map(fn($s) => $this->normalizeMediaUrl($s), $images)), ENT_QUOTES, 'UTF-8');
                $hero = '<button type="button" class="block w-full aspect-[16/10] overflow-hidden bg-slate-100 cursor-zoom-in relative rg-attr-card-' . $cardKey . '"'
                    . ' data-rg-lightbox-group="' . $imageJson . '" data-rg-lightbox-caption="' . $name . '" aria-label="Open gallery for ' . $name . '">'
                    . $layers
                    // Tiny pip indicator showing how many images are in the stack.
                    . '<div class="absolute bottom-2 right-2 px-2 py-0.5 rounded-full bg-black/55 text-white text-[10px] font-semibold pointer-events-none">'
                    . '<span class="inline-flex items-center gap-1">'
                    . '<svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 14l6-6 7 7M14 11l3-3 4 4"/></svg>'
                    . $count . '</span></div>'
                    . '</button>';
            }

            $url = $item['url'] ?? '';
            $link = $url
                ? '<a href="' . $this->e($url) . '" rel="noopener nofollow" target="_blank" '
                    . 'class="text-sm font-semibold text-brand-600 hover:text-brand-700 mt-3 inline-flex items-center gap-1">'
                    . 'Learn more <span aria-hidden="true">→</span></a>'
                : '';
            $out .= '<article class="rg-attr-card snap-start shrink-0 w-[280px] sm:w-[300px] md:w-[320px] lg:w-[340px] rounded-xl border border-slate-200 bg-white overflow-hidden flex flex-col shadow-sm hover:shadow-md transition-shadow">'
                . $hero
                . '<div class="p-4 flex-1 flex flex-col">'
                . '<div class="text-[10px] uppercase tracking-wide font-bold text-emerald-700 mb-1">'
                . $this->e($item['short'] ?? '') . '</div>'
                . '<h3 class="font-bold text-slate-900 mb-1">' . $name . '</h3>'
                . '<p class="text-sm text-slate-600 leading-relaxed">' . $this->e($item['blurb'] ?? '') . '</p>'
                . $link
                . '</div></article>';
        }
        // Close the .rg-attr-track (cards row) and the .rg-attr-slider
        // wrapper. The wrapper holds position:relative so the optional
        // edge fade overlay below can absolutely-position over the
        // track's right edge as a visual "more →" affordance.
        $out .= '</div>'; // .rg-attr-track
        // Soft edge fade on the right hinting there's more to scroll —
        // pointer-events:none so it doesn't steal taps from the cards.
        $out .= '<div class="pointer-events-none absolute top-0 right-0 bottom-3 w-12 bg-gradient-to-l from-white to-transparent rg-attr-fade-edge"></div>';
        $out .= '</div>'; // .rg-attr-slider

        // CSS keyframes — single shared keyframe, per-card duration set
        // via class above. 12% / 28% pin opacity:1 (visible window),
        // 33% / 95% drop back to 0 (next layer takes over). With N=3
        // images at 3.5s each (10.5s cycle), each layer sits visible for
        // ~1.7s and fades for ~0.8s. Tweak $perImageSeconds to taste.
        $out .= '<style>'
            . '@keyframes rgAttrFade{0%{opacity:0}5%{opacity:1}30%{opacity:1}38%{opacity:0}100%{opacity:0}}'
            . '.rg-attr-fade{transition:opacity .4s ease-in-out}'
            . implode('', $cycleStyles)
            // Lightbox styles.
            . '.rg-attr-lightbox{position:fixed;inset:0;z-index:9999;background:rgba(15,23,42,.92);display:none;align-items:center;justify-content:center;padding:1.5rem}'
            . '.rg-attr-lightbox.is-open{display:flex}'
            . '.rg-attr-lightbox__inner{position:relative;max-width:96vw;max-height:90vh}'
            . '.rg-attr-lightbox__img{max-width:96vw;max-height:80vh;display:block;border-radius:8px;box-shadow:0 25px 50px rgba(0,0,0,.5)}'
            . '.rg-attr-lightbox__caption{margin-top:.75rem;color:#e2e8f0;font-size:14px;font-weight:600;text-align:center}'
            . '.rg-attr-lightbox__close{position:absolute;top:-2.4rem;right:0;background:transparent;color:white;border:0;font-size:28px;line-height:1;cursor:pointer;padding:.25rem .6rem}'
            . '.rg-attr-lightbox__nav{position:absolute;top:50%;transform:translateY(-50%);background:rgba(255,255,255,.1);color:white;border:0;width:44px;height:44px;border-radius:50%;font-size:22px;cursor:pointer;display:flex;align-items:center;justify-content:center}'
            . '.rg-attr-lightbox__nav:hover{background:rgba(255,255,255,.2)}'
            . '.rg-attr-lightbox__nav--prev{left:-3.5rem}'
            . '.rg-attr-lightbox__nav--next{right:-3.5rem}'
            . '@media (max-width:640px){.rg-attr-lightbox__nav--prev{left:.5rem}.rg-attr-lightbox__nav--next{right:.5rem}}'
            // Slider styles: hide native scrollbar (still scrollable),
            // grab-cursor while drag-scrolling, fade-edge hidden when
            // the track is scrolled all the way to the end, disable
            // hover scaling on cards while user is dragging.
            . '.rg-attr-track{scrollbar-width:none;-ms-overflow-style:none;cursor:grab}'
            . '.rg-attr-track::-webkit-scrollbar{display:none}'
            . '.rg-attr-track.is-dragging{cursor:grabbing;scroll-behavior:auto;user-select:none}'
            . '.rg-attr-track.is-dragging img{pointer-events:none}'
            . '.rg-attr-slider[data-rg-end] .rg-attr-fade-edge{opacity:0;transition:opacity .25s ease}'
            . '.rg-attr-fade-edge{transition:opacity .25s ease}'
            . '</style>';

        // Single global lightbox + JS. Idempotent — only the first
        // attractions block on the page injects the lightbox markup;
        // subsequent blocks just attach handlers to the shared overlay.
        $out .= '<div class="rg-attr-lightbox" data-rg-lightbox-overlay role="dialog" aria-modal="true" aria-label="Image gallery">'
            . '<div class="rg-attr-lightbox__inner">'
            . '<button type="button" class="rg-attr-lightbox__close" data-rg-lightbox-close aria-label="Close">&times;</button>'
            . '<button type="button" class="rg-attr-lightbox__nav rg-attr-lightbox__nav--prev" data-rg-lightbox-prev aria-label="Previous image">&larr;</button>'
            . '<button type="button" class="rg-attr-lightbox__nav rg-attr-lightbox__nav--next" data-rg-lightbox-next aria-label="Next image">&rarr;</button>'
            . '<img class="rg-attr-lightbox__img" data-rg-lightbox-img src="" alt="">'
            . '<div class="rg-attr-lightbox__caption" data-rg-lightbox-cap></div>'
            . '</div></div>';

        $out .= '<script>(function(){'
            . 'if(window.__rgAttrLightboxWired)return;window.__rgAttrLightboxWired=true;'
            . 'function init(){'
              . 'var overlay=document.querySelector("[data-rg-lightbox-overlay]");'
              . 'if(!overlay)return;'
              . 'var imgEl=overlay.querySelector("[data-rg-lightbox-img]");'
              . 'var capEl=overlay.querySelector("[data-rg-lightbox-cap]");'
              . 'var closeBtn=overlay.querySelector("[data-rg-lightbox-close]");'
              . 'var prevBtn=overlay.querySelector("[data-rg-lightbox-prev]");'
              . 'var nextBtn=overlay.querySelector("[data-rg-lightbox-next]");'
              . 'var state={list:[],i:0,caption:""};'
              . 'function render(){imgEl.src=state.list[state.i]||"";capEl.textContent=state.caption+(state.list.length>1?" ("+(state.i+1)+"/"+state.list.length+")":"");var multi=state.list.length>1;prevBtn.style.display=multi?"flex":"none";nextBtn.style.display=multi?"flex":"none"}'
              . 'function open(list,caption,i){state.list=list||[];state.caption=caption||"";state.i=Math.max(0,Math.min(i||0,state.list.length-1));render();overlay.classList.add("is-open");document.body.style.overflow="hidden"}'
              . 'function close(){overlay.classList.remove("is-open");document.body.style.overflow=""}'
              . 'function step(d){if(!state.list.length)return;state.i=(state.i+d+state.list.length)%state.list.length;render()}'
              . 'document.addEventListener("click",function(e){'
                . 'var single=e.target.closest("[data-rg-lightbox]");'
                . 'var group=e.target.closest("[data-rg-lightbox-group]");'
                . 'var t=single||group;'
                . 'if(!t)return;'
                . 'e.preventDefault();'
                . 'if(group){try{var imgs=JSON.parse(group.getAttribute("data-rg-lightbox-group"));open(imgs,group.getAttribute("data-rg-lightbox-caption")||"",0)}catch(err){}}'
                . 'else{open([single.getAttribute("data-rg-lightbox")],single.getAttribute("data-rg-lightbox-caption")||"",0)}'
              . '});'
              . 'closeBtn.addEventListener("click",close);'
              . 'prevBtn.addEventListener("click",function(){step(-1)});'
              . 'nextBtn.addEventListener("click",function(){step(1)});'
              . 'overlay.addEventListener("click",function(e){if(e.target===overlay)close()});'
              . 'document.addEventListener("keydown",function(e){if(!overlay.classList.contains("is-open"))return;if(e.key==="Escape")close();else if(e.key==="ArrowLeft")step(-1);else if(e.key==="ArrowRight")step(1)});'
            . '}'
            . 'if(document.readyState==="loading"){document.addEventListener("DOMContentLoaded",init)}else{init()}'
            . '})();</script>';

        // Slider behavior: autoplay every 4.5s, mouse-drag scroll on
        // desktop, pause-on-hover, pause-on-touch, IntersectionObserver
        // pause when the slider is off-screen, end-of-track edge fade
        // hidden via data attribute. All sliders on the page share one
        // IIFE that hands each one its own state object.
        $out .= '<script>(function(){'
            . 'if(window.__rgAttrSliderWired)return;window.__rgAttrSliderWired=true;'
            . 'var AUTOPLAY_MS=4500;'
            . 'function wire(slider){'
              . 'var track=slider.querySelector("[data-rg-attr-track]");'
              . 'if(!track||slider.dataset.rgAttrInit==="1")return;'
              . 'slider.dataset.rgAttrInit="1";'
              . 'var paused=false,hovered=false,touching=false,visible=true;'
              . 'function cardWidth(){'
                . 'var c=track.querySelector(".rg-attr-card");'
                . 'if(!c)return 320;'
                . 'var gap=parseFloat(getComputedStyle(track).gap||"16")||16;'
                . 'return c.offsetWidth+gap;'
              . '}'
              . 'function updateEnd(){'
                . 'var atEnd=Math.ceil(track.scrollLeft+track.clientWidth)>=track.scrollWidth-2;'
                . 'if(atEnd){slider.setAttribute("data-rg-end","1")}else{slider.removeAttribute("data-rg-end")}'
              . '}'
              . 'function tick(){'
                . 'if(paused||hovered||touching||!visible||document.hidden)return;'
                . 'var w=cardWidth();'
                . 'var atEnd=track.scrollLeft+track.clientWidth>=track.scrollWidth-4;'
                . 'if(atEnd){track.scrollTo({left:0,behavior:"smooth"})}'
                . 'else{track.scrollBy({left:w,behavior:"smooth"})}'
              . '}'
              . 'var timer=setInterval(tick,AUTOPLAY_MS);'
              // Pause on hover (desktop)
              . 'slider.addEventListener("mouseenter",function(){hovered=true});'
              . 'slider.addEventListener("mouseleave",function(){hovered=false});'
              // Pause on touch (mobile)
              . 'track.addEventListener("touchstart",function(){touching=true},{passive:true});'
              . 'track.addEventListener("touchend",function(){setTimeout(function(){touching=false},1500)},{passive:true});'
              // Pause when scrolled out of viewport
              . 'if("IntersectionObserver" in window){'
                . 'var io=new IntersectionObserver(function(es){es.forEach(function(en){visible=en.isIntersecting})},{threshold:0.15});'
                . 'io.observe(slider);'
              . '}'
              // Pause when tab is hidden — saves animation cycles
              . 'document.addEventListener("visibilitychange",function(){});'
              // Mouse-drag scroll (desktop swipe). Only kicks in on
              // primary button + after a small movement threshold so
              // single clicks on cards still propagate.
              . 'var dragStart=null,dragScrollLeft=0,didDrag=false;'
              . 'track.addEventListener("mousedown",function(e){'
                . 'if(e.button!==0)return;'
                . 'dragStart=e.pageX;dragScrollLeft=track.scrollLeft;didDrag=false;'
              . '});'
              . 'window.addEventListener("mousemove",function(e){'
                . 'if(dragStart===null)return;'
                . 'var dx=e.pageX-dragStart;'
                . 'if(Math.abs(dx)>4){'
                  . 'if(!didDrag){track.classList.add("is-dragging");didDrag=true}'
                  . 'track.scrollLeft=dragScrollLeft-dx;'
                . '}'
              . '});'
              . 'window.addEventListener("mouseup",function(){'
                . 'if(dragStart!==null&&didDrag){track.classList.remove("is-dragging");}'
                . 'dragStart=null;'
              . '});'
              // Suppress click bubbling immediately after a drag so the
              // lightbox does NOT open when the user just released a
              // drag gesture on top of an image.
              . 'track.addEventListener("click",function(e){if(didDrag){e.preventDefault();e.stopPropagation();didDrag=false}},true);'
              // Update edge-fade visibility as user scrolls
              . 'track.addEventListener("scroll",updateEnd,{passive:true});'
              . 'updateEnd();'
            . '}'
            . 'function init(){var sliders=document.querySelectorAll("[data-rg-attr-slider]");for(var i=0;i<sliders.length;i++)wire(sliders[i])}'
            . 'if(document.readyState==="loading"){document.addEventListener("DOMContentLoaded",init)}else{init()}'
            . '})();</script>';

        $out .= '</section>';
        return $out;
    }

    /**
     * "How to get to X" transport-method grid. Each card has a title,
     * detail, and one of a fixed set of icons (jeepney / bus / car etc.).
     */
    private function howToGetTo(array $p): string
    {
        $methods = $p['methods'] ?? [];
        if (!$methods) return '';
        $heading = $p['heading'] ?? 'How to get there';
        $intro = $p['intro'] ?? '';
        $footer = trim((string) ($p['footer'] ?? ''));

        // Per-method icon color palette. Matches the gradient swatch shown
        // on the destination "How to get to La Union" card so the food /
        // restaurant pages render with the same visual rhythm.
        $iconPalettes = [
            'amber'   => ['from' => '#fef3c7', 'to' => '#fffbeb'],
            'blue'    => ['from' => '#d4e6f1', 'to' => '#eaf2f8'],
            'emerald' => ['from' => '#d1fae5', 'to' => '#ecfdf5'],
            'rose'    => ['from' => '#f9ebea', 'to' => '#f9ebea'],
            'violet'  => ['from' => '#ede9fe', 'to' => '#f5f3ff'],
            'slate'   => ['from' => '#e2e8f0', 'to' => '#f8fafc'],
        ];
        // Default colour rotation when admin didn't pick one explicitly so
        // each row looks distinct without needing a palette decision.
        $cycle = ['amber', 'blue', 'emerald', 'rose', 'violet', 'slate'];

        $out = '<section class="not-prose mt-6 mb-8 rounded-xl border border-slate-200 bg-white overflow-hidden">';

        // Card header — H2 + intro paragraph, capped at max-w-3xl so the
        // copy reads like a magazine lede instead of stretching edge-to-edge.
        $out .= '<div class="p-5 sm:p-6 pb-3 border-b border-slate-100">';
        $out .= '<h2 class="text-xl font-bold text-slate-900 mb-3">' . $this->e($heading) . '</h2>';
        if ($intro !== '') {
            $out .= '<p class="text-sm text-slate-700 leading-relaxed max-w-3xl">' . $this->e($intro) . '</p>';
        }
        $out .= '</div>';

        // Method rows — collapsed by default using <details>. Click the
        // summary row to expand the operator list + detail paragraph. The
        // summary always shows: icon square + uppercase title + bold
        // subtitle + chevron. Body shows: operator list (when present) +
        // detail paragraph. Default-open the first method so the panel
        // reads "active" on first paint.
        $out .= '<div class="divide-y divide-slate-100">';
        $i = 0;
        foreach ($methods as $m) {
            if (empty($m['title'])) continue;
            $color = $m['color'] ?? $cycle[$i % count($cycle)];
            $pal = $iconPalettes[$color] ?? $iconPalettes['amber'];
            $icon = $m['icon'] ?? 'car';
            $emoji = $this->transportEmoji($icon);
            $title = $this->e($m['title']);
            $subtitle = $this->e(trim((string) ($m['subtitle'] ?? '')));
            $detail = trim((string) ($m['detail'] ?? ''));
            $operators = is_array($m['operators'] ?? null) ? array_values(array_filter(
                $m['operators'],
                fn($op) => !empty($op['name'])
            )) : [];

            // Subtitle defaults to operator count when not given. Falls
            // back to a plain "Recommended route" line if no operators
            // either — keeps the bolded second line from looking empty.
            if ($subtitle === '') {
                if ($operators) {
                    $count = count($operators);
                    $subtitle = $count === 1 ? '1 option worth booking' : ($count . ' options worth booking');
                } else {
                    $subtitle = 'Recommended route';
                }
            }

            $bodyHtml = '';
            if ($operators) {
                $bodyHtml .= '<ul class="divide-y divide-slate-100 border border-slate-200 rounded-lg overflow-hidden">';
                foreach ($operators as $op) {
                    $opName = $this->e($op['name']);
                    $opNote = $this->e($op['note'] ?? '');
                    $opUrl = trim((string) ($op['url'] ?? ''));
                    $imgPath = trim((string) ($op['image'] ?? ''));
                    $thumb = $imgPath !== ''
                        ? '<div class="w-16 h-16 rounded-lg overflow-hidden bg-slate-100 shrink-0">'
                            . '<img src="' . $this->e($this->normalizeMediaUrl($imgPath)) . '" alt="' . $opName . '" class="w-full h-full object-cover" loading="lazy">'
                            . '</div>'
                        : '<div class="w-16 h-16 rounded-lg flex items-center justify-center text-2xl shrink-0"'
                            . ' style="background:linear-gradient(135deg,' . $pal['from'] . ' 0%,' . $pal['to'] . ' 100%)">'
                            . $emoji . '</div>';
                    $arrow = '<svg class="inline-block w-3 h-3 opacity-50 ml-0.5 -mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5h5v5m0-5L10 14"/></svg>';

                    $inner = $thumb
                        . '<div class="flex-1 min-w-0">'
                        . '<div class="font-semibold text-slate-900' . ($opUrl !== '' ? ' hover:underline' : '') . '">'
                        . $opName . ($opUrl !== '' ? $arrow : '') . '</div>'
                        . ($opNote !== '' ? '<p class="text-sm text-slate-600 leading-snug mt-1 m-0">' . $opNote . '</p>' : '')
                        . '</div>';

                    if ($opUrl !== '') {
                        $bodyHtml .= '<li class="bg-white"><a href="' . $this->e($opUrl) . '" target="_blank" rel="noopener nofollow" class="flex items-start gap-4 p-4 hover:bg-slate-50 transition">' . $inner . '</a></li>';
                    } else {
                        $bodyHtml .= '<li class="bg-white"><div class="flex items-start gap-4 p-4">' . $inner . '</div></li>';
                    }
                }
                $bodyHtml .= '</ul>';
                if ($detail !== '') {
                    $bodyHtml .= '<p class="text-sm text-slate-600 leading-relaxed mt-3 m-0">' . $this->e($detail) . '</p>';
                }
            } else if ($detail !== '') {
                $bodyHtml = '<p class="text-sm text-slate-700 leading-relaxed m-0">' . $this->e($detail) . '</p>';
            }

            // <details> handles the expand/collapse natively with no JS
            // dependency. summary::-webkit-details-marker hidden in the
            // public layout. Chevron rotates via group-open: utility so it
            // gives a visual affordance for the expandable state. All
            // methods start collapsed so the section reads as a compact
            // menu on first paint.
            $out .= '<details class="group p-5 sm:p-6">';
            $out .= '<summary class="rg-htgt-summary cursor-pointer list-none flex items-center gap-3 select-none">'
                . '<div class="w-10 h-10 rounded-lg flex items-center justify-center text-xl shrink-0"'
                . ' style="background:linear-gradient(135deg,' . $pal['from'] . ' 0%,' . $pal['to'] . ' 100%)">'
                . $emoji . '</div>'
                . '<div class="flex-1 min-w-0">'
                . '<div class="text-[11px] uppercase tracking-wide text-slate-500 font-semibold">' . $title . '</div>'
                . '<div class="font-bold text-slate-900 truncate">' . $subtitle . '</div>'
                . '</div>'
                . '<svg class="w-5 h-5 text-slate-400 transition-transform group-open:rotate-180 shrink-0" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M6 9l6 6 6-6"/></svg>'
                . '</summary>';
            if ($bodyHtml !== '') {
                $out .= '<div class="mt-4">' . $bodyHtml . '</div>';
            }
            $out .= '</details>';
            $i++;
        }
        $out .= '</div>';

        // Inline stylesheet for the <details> summary — Tailwind doesn't
        // have a built-in for hiding the WebKit/Firefox default disclosure
        // triangle, so we knock it out here. Scoped via the wrapper class
        // so it doesn't leak into other <details> on the page.
        $out .= '<style>'
            . '.rg-htgt-summary::-webkit-details-marker{display:none}'
            . '.rg-htgt-summary::marker{display:none;content:""}'
            . '</style>';

        // Closing footer block — slate-tinted band with a closing prose
        // paragraph. Renders only when admin authored a footer.
        if ($footer !== '') {
            $out .= '<div class="px-5 sm:px-6 py-4 bg-slate-50 border-t border-slate-100">'
                . '<p class="text-sm text-slate-600 leading-relaxed m-0">' . $this->e($footer) . '</p>'
                . '</div>';
        }

        $out .= '</section>';
        return $out;
    }

    /**
     * Emoji glyph for the gradient icon square in howToGetTo. Mirrors
     * transportIconSvg's keys so admins can keep using the same `icon`
     * field while the renderer picks the right pictograph.
     */
    private function transportEmoji(string $icon): string
    {
        return match ($icon) {
            'bus'      => '🚌',
            'plane'    => '✈️',
            'car'      => '🚗',
            'jeepney'  => '🚐',
            'tricycle' => '🛺',
            'ferry'    => '⛴️',
            'train'    => '🚆',
            'walk'     => '🚶',
            'bike'     => '🚲',
            default    => '🧭',
        };
    }

    /**
     * Heading + ordered list of paragraphs. Authored via the structured
     * builder (heading text + add/remove paragraph cards), rendered as
     * <h2>/<h3> + chained <p> elements. Paragraph bodies are HTML so the
     * admin can wrap selections in <strong> / <em> / <a> if needed, but
     * the editor itself stays list-based (no Quill).
     */
    private function textSection(array $p): string
    {
        $heading = trim($p['heading'] ?? '');
        $rawLevel = $p['heading_level'] ?? 'h2';
        $level = in_array($rawLevel, ['h2', 'h3', 'h4'], true) ? $rawLevel : 'h2';
        $anchor = trim($p['anchor'] ?? '');

        // Body field (new canonical shape) takes precedence: a single
        // multi-line text field where blank lines separate paragraphs.
        // Legacy shape — paragraphs[] array — still resolves correctly so
        // pre-migration blocks keep rendering until the seeder catches up.
        $paragraphs = [];
        // some imported bodies carry the two characters "\n" instead of real line breaks
        $body = trim(str_replace(['\r\n', '\n'], "\n", (string) ($p['body'] ?? '')));
        if ($body !== '') {
            $chunks = preg_split('~\n\s*\n+~', $body) ?: [];
            foreach ($chunks as $chunk) {
                $chunk = trim($chunk);
                if ($chunk !== '') $paragraphs[] = $chunk;
            }
        } else {
            $paragraphs = array_values(array_filter(
                (array) ($p['paragraphs'] ?? []),
                fn ($x) => trim((string) $x) !== ''
            ));
        }

        if ($heading === '' && !$paragraphs) return '';

        $sizes = [
            'h2' => 'text-3xl md:text-4xl mt-8 mb-3',
            'h3' => 'text-2xl md:text-3xl mt-6 mb-2',
            'h4' => 'text-xl md:text-2xl mt-5 mb-2',
        ];
        $sizeClass = $sizes[$level] ?? $sizes['h2'];

        $headingHtml = '';
        if ($heading !== '') {
            $idAttr = $anchor !== ''
                ? ' id="' . $this->e(preg_replace('~[^a-z0-9-]+~i', '-', $anchor)) . '"'
                : '';
            $headingHtml = "<{$level}{$idAttr} class=\"{$sizeClass} font-bold text-slate-900\">"
                . $this->e($heading) . "</{$level}>";
        }

        $bodyHtml = '';
        foreach ($paragraphs as $para) {
            $inner = trim((string) $para);
            if ($inner === '') continue;
            // Items that are already block-level (figure/blockquote/list)
            // render raw. Plain text gets a fresh <p> wrapper. The outer <p>
            // is stripped if the admin pre-wrapped to avoid double-nest.
            if (preg_match('~^<(figure|blockquote|ul|ol|table|div)\b~i', $inner)) {
                $bodyHtml .= $inner;
            } else {
                if (preg_match('~^<p[^>]*>(.*?)</p>$~is', $inner, $m)) {
                    $inner = $m[1];
                }
                $bodyHtml .= '<p>' . $inner . '</p>';
            }
        }

        // Heading sits OUTSIDE the prose wrapper so its custom sizing
        // (text-3xl / text-2xl etc.) doesn't get overridden by Tailwind
        // Typography. The body sits INSIDE so paragraphs, lists, blockquotes,
        // and inline links inherit prose's auto-styling — same behaviour
        // the legacy rich_text block had.
        return '<section class="rg-text my-6">' . $headingHtml
            . '<div class="prose prose-slate max-w-none text-slate-700 leading-relaxed">' . $bodyHtml . '</div>'
            . '</section>';
    }

    private function transportIconSvg(string $icon): string
    {
        $base = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="w-5 h-5">';
        return $base . match ($icon) {
            'bus'      => '<rect x="4" y="4" width="16" height="13" rx="2"/><circle cx="8" cy="19" r="1.5"/><circle cx="16" cy="19" r="1.5"/><path d="M4 11h16M8 8h8"/>',
            'plane'    => '<path d="M21 12l-9 5-9-5 9-9z"/><path d="M12 7v10"/>',
            'car'      => '<path d="M3 17h2m14 0h2M5 17V9l1.5-3.5h11L19 9v8M5 17h14M7 13h2m6 0h2"/><circle cx="7.5" cy="17.5" r="1.5"/><circle cx="16.5" cy="17.5" r="1.5"/>',
            'jeepney'  => '<path d="M3 16h18M4 16V9l3-3h10l3 3v7"/><circle cx="7" cy="18" r="1.5"/><circle cx="17" cy="18" r="1.5"/><path d="M7 12h10"/>',
            'tricycle' => '<circle cx="6" cy="17" r="2"/><circle cx="17" cy="17" r="2"/><path d="M6 17l3-9h6l2 9M9 8l-1-3"/>',
            'train'    => '<rect x="5" y="3" width="14" height="14" rx="2"/><path d="M5 11h14M8 7h8"/><circle cx="9" cy="14" r="1"/><circle cx="15" cy="14" r="1"/><path d="M7 21l3-4M14 17l3 4"/>',
            'boat'     => '<path d="M3 14l9-9 9 9-3 6H6z"/><path d="M3 18c2 1 4 1 6 0s4-1 6 0 4 1 6 0"/>',
            default    => '<path d="M3 17h2m14 0h2M5 17V9l1.5-3.5h11L19 9v8"/>',
        } . '</svg>';
    }

    // ════════════════════════════════════════════════════════════════
    // Standardized section templates — each one renders a layout that
    // previously lived as raw custom_html on seeded pages. Now any
    // admin can author the same pattern through a structured editor.
    // ════════════════════════════════════════════════════════════════

    /**
     * "The short version" — dark gradient summary card with eyebrow
     * + one-line statement. Matches the food-page seeder's TLDR card.
     */
    private function shortVersion(array $p): string
    {
        $eyebrow = $this->e($p['eyebrow'] ?? 'The short version');
        $body = trim($p['body'] ?? '');
        if ($body === '') return '';
        $accent = $p['accent_color'] ?? 'amber';
        // Body colour is now pure white instead of slate-100 — earlier
        // contrast against the dark gradient was just under WCAG 4.5:1
        // and read as "washed-out" on smaller screens. Eyebrow keeps
        // its accent-coloured tint so the hierarchy still reads.
        $palettes = [
            'amber'  => ['bg' => 'linear-gradient(135deg,#0f172a 0%,#1e293b 100%)', 'fg' => '#ffffff', 'eyebrow' => '#fbbf24'],
            'emerald'=> ['bg' => 'linear-gradient(135deg,#064e3b 0%,#065f46 100%)', 'fg' => '#ffffff', 'eyebrow' => '#6ee7b7'],
            'rose'   => ['bg' => 'linear-gradient(135deg,#641e16 0%,#7b241c 100%)', 'fg' => '#ffffff', 'eyebrow' => '#e6b0aa'],
            'blue'   => ['bg' => 'linear-gradient(135deg,#1a5276 0%,#1f618b 100%)', 'fg' => '#ffffff', 'eyebrow' => '#7fb3d5'],
        ];
        $pal = $palettes[$accent] ?? $palettes['amber'];
        // Body text bumped from text-base (16px) to text-lg (18px) with
        // wider leading. m-0 keeps it flush against the eyebrow row.
        return '<div class="not-prose my-8 p-6 sm:p-7 rounded-2xl" style="background:' . $pal['bg'] . ';color:' . $pal['fg'] . '">'
            . '<div class="text-[11px] uppercase tracking-[0.2em] font-bold mb-3" style="color:' . $pal['eyebrow'] . '">' . $eyebrow . '</div>'
            . '<p class="text-lg sm:text-xl leading-relaxed font-medium m-0" style="color:' . $pal['fg'] . '">' . $this->e($body) . '</p>'
            . '</div>';
    }

    /**
     * "Best for / Skip if" two-column comparison list. Renders the
     * familiar emerald + rose chevron-bullet pattern from the seeders.
     */
    private function prosCons(array $p): string
    {
        $prosLabel = $this->e($p['pros_label'] ?? 'Best for');
        $consLabel = $this->e($p['cons_label'] ?? 'Skip if');
        $pros = array_values(array_filter((array) ($p['pros'] ?? []), fn ($x) => trim((string) $x) !== ''));
        $cons = array_values(array_filter((array) ($p['cons'] ?? []), fn ($x) => trim((string) $x) !== ''));
        if (!$pros && !$cons) return '';

        // SVG icons for the check / x marks. Inlined so the cards render
        // without any external asset dependency.
        $checkSvg = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" class="w-4 h-4 flex-none mt-0.5"><polyline points="20 6 9 17 4 12"/></svg>';
        $xSvg = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" class="w-4 h-4 flex-none mt-0.5"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>';

        $renderColumn = function (
            string $label,
            array $items,
            string $accent,
            string $accentDark,
            string $iconBg,
            string $headerIcon,
            string $rowIcon
        ): string {
            $lis = '';
            foreach ($items as $item) {
                $lis .= '<li class="flex items-start gap-3 text-sm text-slate-700 leading-snug">'
                    . '<span class="flex-none" style="color:' . $accent . '">' . $rowIcon . '</span>'
                    . '<span class="flex-1">' . $this->e($item) . '</span></li>';
            }
            return '<div class="relative rounded-2xl border border-slate-200 bg-white overflow-hidden"'
                . ' style="border-top:4px solid ' . $accent . '">'
                . '<div class="flex items-center gap-3 p-5 pb-3">'
                . '<div class="flex-none w-10 h-10 rounded-full flex items-center justify-center"'
                . ' style="background:' . $iconBg . ';color:' . $accentDark . '">' . $headerIcon . '</div>'
                . '<div class="text-base font-bold uppercase tracking-wide" style="color:' . $accentDark . '">'
                . $label . '</div></div>'
                . '<ul class="space-y-2.5 m-0 p-5 pt-2 list-none">' . $lis . '</ul></div>';
        };

        $headerCheck = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round" class="w-5 h-5"><polyline points="20 6 9 17 4 12"/></svg>';
        $headerX = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round" class="w-5 h-5"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>';

        $left = $renderColumn($prosLabel, $pros, '#10b981', '#047857', '#d1fae5', $headerCheck, $checkSvg);
        $right = $renderColumn($consLabel, $cons, '#e74c3c', '#c0392b', '#f9ebea', $headerX, $xSvg);

        return '<div class="not-prose my-10 grid grid-cols-1 md:grid-cols-2 gap-4">' . $left . $right . '</div>';
    }

    /**
     * Expandable summary accordion ("At a glance" + "The short version"
     * pattern from the resort pages). Native <details>/<summary> so it
     * works without JS.
     */
    private function summaryAccordion(array $p): string
    {
        $items = $p['items'] ?? [];
        if (!$items) return '';
        $out = '<div class="not-prose my-8 space-y-2">';
        foreach ($items as $i => $item) {
            if (empty($item['title']) && empty($item['body'])) continue;
            $eyebrow = $this->e($item['eyebrow'] ?? '');
            $title = $this->e($item['title'] ?? '');
            $body = $item['body'] ?? '';
            $open = !empty($item['open']) || $i === 0 ? ' open' : '';
            $out .= '<details' . $open . ' class="bg-white border border-slate-200 rounded-xl p-5 group">'
                . '<summary class="flex items-center justify-between cursor-pointer list-none">'
                . '<div>'
                . ($eyebrow !== '' ? '<div class="text-[10px] uppercase tracking-wide font-bold text-amber-700 mb-1">' . $eyebrow . '</div>' : '')
                . '<div class="text-lg md:text-xl font-bold text-slate-900">' . $title . '</div>'
                . '</div>'
                . '<span class="text-slate-400 group-open:rotate-180 transition text-xl" aria-hidden="true">▾</span>'
                . '</summary>'
                . '<div class="mt-4 text-slate-700 leading-relaxed">' . $body . '</div>'
                . '</details>';
        }
        $out .= '</div>';
        return $out;
    }

    /**
     * Left/right image + text pair (tourist spot rows). Toggleable image
     * position (left|right) so a series of these alternates cleanly.
     *
     * Redesign: editorial-card look replaces the bare 2-column grid.
     * - Outer card with white bg, soft shadow, rounded-2xl border,
     *   overflow-hidden so the image bleeds clean to the edge.
     * - Image takes a full column with a slight zoom on hover.
     * - Text column has a left-accent strip in emerald, a chip-style
     *   eyebrow with badge background (instead of tiny uppercase
     *   text), bigger serif title, and a real button CTA with arrow.
     * - Whole card lifts on hover.
     * - On mobile (<md): image stacks on top of text; card framing
     *   stays.
     */
    private function imageTextPair(array $p): string
    {
        if (empty($p['image']) && empty($p['title']) && empty($p['body'])) return '';
        $position = ($p['image_position'] ?? 'left') === 'right' ? 'right' : 'left';
        $eyebrow = $this->e($p['eyebrow'] ?? '');
        $title = $this->e($p['title'] ?? '');
        $body = $p['body'] ?? '';
        $url = $p['url'] ?? '';
        $urlLabel = $this->e($p['url_label'] ?? 'Learn more');

        $img = !empty($p['image'])
            ? '<div class="rg-itp-imgwrap relative bg-slate-100 overflow-hidden md:aspect-auto aspect-[16/10]">'
                . '<img src="' . $this->e($p['image']) . '" alt="' . $title . '"'
                . ' class="rg-itp-img absolute inset-0 w-full h-full object-cover transition-transform duration-700 ease-out"'
                . ' loading="lazy">'
                // subtle gradient overlay so any caption on top stays readable
                . '<div class="absolute inset-0 pointer-events-none bg-gradient-to-tr from-black/20 via-transparent to-transparent"></div>'
                . '</div>'
            : '<div class="bg-emerald-50/40 md:aspect-auto aspect-[16/10] flex items-center justify-center">'
                . '<svg class="w-12 h-12 text-emerald-200" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m2.25 15.75 5.159-5.159a2.25 2.25 0 0 1 3.182 0l5.159 5.159m-1.5-1.5 1.409-1.409a2.25 2.25 0 0 1 3.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 0 0 1.5-1.5V6a1.5 1.5 0 0 0-1.5-1.5H3.75A1.5 1.5 0 0 0 2.25 6v12a1.5 1.5 0 0 0 1.5 1.5Zm10.5-11.25h.008v.008h-.008V8.25Zm.375 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Z"/></svg>'
                . '</div>';

        $cta = $url !== ''
            ? '<a href="' . $this->e($url) . '" rel="noopener nofollow" target="_blank"'
                . ' class="rg-itp-cta inline-flex items-center gap-2 mt-5 px-4 py-2 rounded-full bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold transition-colors">'
                . $urlLabel
                . '<svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3"/></svg>'
                . '</a>'
            : '';

        // Text column: vertical accent strip on the left edge,
        // chip-style eyebrow badge, serif-ish bold title, body
        // copy in slate-700, real button CTA.
        $eyebrowChip = $eyebrow !== ''
            ? '<div class="inline-flex items-center gap-1.5 mb-3 px-3 py-1 rounded-full bg-emerald-50 text-emerald-700 text-[11px] font-bold uppercase tracking-[0.08em]">'
                . '<span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>' . $eyebrow . '</div>'
            : '';

        $textInner = $eyebrowChip
            . ($title !== '' ? '<h3 class="text-2xl md:text-3xl font-extrabold text-slate-900 leading-tight mb-3 tracking-tight">' . $title . '</h3>' : '')
            . ($body !== '' ? '<div class="text-slate-600 leading-relaxed text-[0.95rem] md:text-base">' . $body . '</div>' : '')
            . $cta;

        // The text column carries its own padding; on the image-side
        // of the accent strip we draw a thin emerald bar via
        // `border-l-4 border-emerald-500` which becomes the editorial
        // accent for the card.
        $textCol = '<div class="rg-itp-text relative p-7 md:p-9 flex flex-col justify-center'
            . ($position === 'left' ? ' md:border-l-4 border-emerald-500' : ' md:border-r-4 border-emerald-500')
            . '">'
            . $textInner
            . '</div>';

        // Image column wrapper makes sure the image fills its grid
        // cell on md+ where the card uses a 2-col equal-height grid.
        $imgCol = '<div class="rg-itp-imgcol relative overflow-hidden">' . $img . '</div>';

        $cols = $position === 'right' ? $textCol . $imgCol : $imgCol . $textCol;

        return '<article class="rg-itp not-prose my-10 grid md:grid-cols-2 rounded-2xl overflow-hidden bg-white border border-slate-200 shadow-sm hover:shadow-xl transition-shadow duration-300 hover:-translate-y-0.5 transform-gpu">'
            . $cols
            . '</article>'
            // Per-block hover effects (image zoom on card hover). Scoped
            // to .rg-itp so they don't bleed into other blocks.
            // Per-block styles + the slider mode CSS. The slider-mode
            // rules ONLY apply when the wrapping container .rg-itp-slider
            // exists — the JS at the bottom adds that wrapper at
            // runtime whenever it finds 2+ adjacent .rg-itp siblings.
            // Single-block pages stay in their normal editorial-card
            // layout, untouched.
            . '<style>'
                . '.rg-itp:hover .rg-itp-img{transform:scale(1.04)}'
                . '.rg-itp{transition:box-shadow .3s ease, transform .3s ease}'
                // ----- Slider mode -----
                . '.rg-itp-slider{position:relative}'
                . '.rg-itp-track{display:flex;gap:1rem;overflow-x:auto;scroll-behavior:smooth;scroll-snap-type:x mandatory;padding-bottom:.5rem;scrollbar-width:none;-ms-overflow-style:none;cursor:grab}'
                . '.rg-itp-track::-webkit-scrollbar{display:none}'
                . '.rg-itp-track.is-dragging{cursor:grabbing;scroll-behavior:auto;user-select:none}'
                . '.rg-itp-track.is-dragging img{pointer-events:none}'
                . '.rg-itp-track .rg-itp{flex:0 0 100%;width:100%;margin-top:0;margin-bottom:0;scroll-snap-align:start;scroll-snap-stop:always}'
                . '@media(min-width:768px){.rg-itp-track .rg-itp{flex:0 0 calc(100% - 2rem)}}'
                . '.rg-itp-fade-edge{position:absolute;top:0;right:0;bottom:.5rem;width:3rem;background:linear-gradient(to left,#fff,transparent);pointer-events:none;transition:opacity .25s ease}'
                . '.rg-itp-slider[data-rg-end] .rg-itp-fade-edge{opacity:0}'
            . '</style>'
            // ----- Slider auto-wiring JS (idempotent) -----
            // Runs once per page. Finds every .rg-itp element. Walks
            // groups of consecutive siblings (i.e. same parent, no
            // non-.rg-itp elements between them). For each group of 2
            // or more, wraps them in a slider container, then wires
            // autoplay (5s), mouse-drag scroll, touch pause, hover
            // pause, IntersectionObserver pause, and end-of-track
            // edge-fade toggle. The pattern matches the attractions
            // slider so they feel like the same control to the user.
            . '<script>(function(){'
                . 'if(window.__rgItpSliderWired)return;window.__rgItpSliderWired=true;'
                . 'var AUTOPLAY_MS=5000;'
                . 'function groupAdjacent(){'
                  . 'var nodes=document.querySelectorAll(".rg-itp");if(!nodes.length)return [];'
                  . 'var groups=[],current=null;'
                  . 'nodes.forEach(function(n){'
                    . 'if(current&&current[current.length-1].nextElementSibling===n){current.push(n)}'
                    . 'else{current=[n];groups.push(current)}'
                  . '});'
                  . 'return groups.filter(function(g){return g.length>=2})'
                . '}'
                . 'function wireOne(slider){'
                  . 'var track=slider.querySelector(".rg-itp-track");if(!track)return;'
                  . 'var paused=false,hovered=false,touching=false,visible=true,dragStart=null,dragScroll=0,didDrag=false;'
                  . 'function slideWidth(){var c=track.querySelector(".rg-itp");if(!c)return 600;var gap=parseFloat(getComputedStyle(track).gap||"16")||16;return c.offsetWidth+gap}'
                  . 'function updateEnd(){var atEnd=Math.ceil(track.scrollLeft+track.clientWidth)>=track.scrollWidth-2;if(atEnd){slider.setAttribute("data-rg-end","1")}else{slider.removeAttribute("data-rg-end")}}'
                  . 'function tick(){'
                    . 'if(paused||hovered||touching||!visible||document.hidden)return;'
                    . 'var w=slideWidth();var atEnd=track.scrollLeft+track.clientWidth>=track.scrollWidth-4;'
                    . 'if(atEnd){track.scrollTo({left:0,behavior:"smooth"})}else{track.scrollBy({left:w,behavior:"smooth"})}'
                  . '}'
                  . 'setInterval(tick,AUTOPLAY_MS);'
                  . 'slider.addEventListener("mouseenter",function(){hovered=true});'
                  . 'slider.addEventListener("mouseleave",function(){hovered=false});'
                  . 'track.addEventListener("touchstart",function(){touching=true},{passive:true});'
                  . 'track.addEventListener("touchend",function(){setTimeout(function(){touching=false},1500)},{passive:true});'
                  . 'if("IntersectionObserver" in window){'
                    . 'var io=new IntersectionObserver(function(es){es.forEach(function(en){visible=en.isIntersecting})},{threshold:0.15});'
                    . 'io.observe(slider);'
                  . '}'
                  . 'track.addEventListener("mousedown",function(e){if(e.button!==0)return;dragStart=e.pageX;dragScroll=track.scrollLeft;didDrag=false});'
                  . 'window.addEventListener("mousemove",function(e){if(dragStart===null)return;var dx=e.pageX-dragStart;if(Math.abs(dx)>4){if(!didDrag){track.classList.add("is-dragging");didDrag=true}track.scrollLeft=dragScroll-dx}});'
                  . 'window.addEventListener("mouseup",function(){if(dragStart!==null&&didDrag){track.classList.remove("is-dragging")}dragStart=null});'
                  . 'track.addEventListener("click",function(e){if(didDrag){e.preventDefault();e.stopPropagation();didDrag=false}},true);'
                  . 'track.addEventListener("scroll",updateEnd,{passive:true});'
                  . 'updateEnd();'
                . '}'
                . 'function init(){'
                  . 'var groups=groupAdjacent();'
                  . 'groups.forEach(function(g){'
                    . 'var parent=g[0].parentElement;'
                    . 'var slider=document.createElement("section");'
                    . 'slider.className="rg-itp-slider not-prose my-10";'
                    . 'slider.setAttribute("data-rg-itp-slider","");'
                    . 'slider.setAttribute("aria-label","Tourist spots carousel");'
                    . 'slider.setAttribute("role","region");'
                    . 'var track=document.createElement("div");'
                    . 'track.className="rg-itp-track";'
                    . 'track.tabIndex=0;'
                    . 'parent.insertBefore(slider,g[0]);'
                    . 'slider.appendChild(track);'
                    . 'g.forEach(function(n){track.appendChild(n)});'
                    . 'var edge=document.createElement("div");'
                    . 'edge.className="rg-itp-fade-edge";'
                    . 'slider.appendChild(edge);'
                    . 'wireOne(slider);'
                  . '});'
                . '}'
                . 'if(document.readyState==="loading"){document.addEventListener("DOMContentLoaded",init)}else{init()}'
            . '})();</script>';
    }

    /**
     * "What travelers are saying" — static testimonial grid. Each item:
     * name + avatar + rating + quote + optional date.
     */
    private function travelerReviews(array $p): string
    {
        $items = $p['items'] ?? [];
        if (!$items) return '';
        $heading = $this->e($p['heading'] ?? 'What travelers are saying');
        $intro = $this->e($p['intro'] ?? '');

        $out = '<section class="not-prose my-10">';
        $out .= '<h2 class="text-2xl md:text-3xl font-bold text-slate-900 mb-2">' . $heading . '</h2>';
        if ($intro !== '') $out .= '<p class="text-slate-600 mb-6">' . $intro . '</p>';
        $out .= '<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">';
        foreach ($items as $item) {
            if (empty($item['quote'])) continue;
            $name = $this->e($item['name'] ?? 'Anonymous traveler');
            $date = $this->e($item['date'] ?? '');
            $rating = max(0, min(5, (int) ($item['rating'] ?? 5)));
            $avatar = !empty($item['avatar'])
                ? '<img src="' . $this->e($item['avatar']) . '" alt="' . $name . '" class="w-10 h-10 rounded-full object-cover" loading="lazy">'
                : '<div class="w-10 h-10 rounded-full bg-emerald-100 text-emerald-700 flex items-center justify-center font-bold">' . $this->e(mb_substr($name, 0, 1)) . '</div>';
            $stars = str_repeat('★', $rating) . str_repeat('☆', 5 - $rating);
            $out .= '<div class="p-5 rounded-xl border border-slate-200 bg-white">'
                . '<div class="flex items-center gap-3 mb-3">' . $avatar
                . '<div><div class="font-bold text-slate-900 text-sm">' . $name . '</div>'
                . ($date !== '' ? '<div class="text-xs text-slate-500">' . $date . '</div>' : '')
                . '</div></div>'
                . '<div class="text-amber-500 mb-2 text-sm" aria-label="' . $rating . ' of 5 stars">' . $stars . '</div>'
                . '<p class="text-sm text-slate-700 leading-relaxed m-0">"' . $this->e($item['quote']) . '"</p>'
                . '</div>';
        }
        $out .= '</div></section>';
        return $out;
    }

    /**
     * Google Maps embed (or any iframe URL — the field accepts the raw
     * embed URL admins copy out of Google's Share -> Embed dialog).
     */
    private function mapEmbed(array $p): string
    {
        $url = trim($p['embed_url'] ?? '');
        if ($url === '') return '';
        $heading = $this->e($p['heading'] ?? '');
        $height = max(200, min(800, (int) ($p['height'] ?? 450)));

        // Defensive: only allow embed URLs from Google Maps + OpenStreetMap to
        // avoid arbitrary iframe injection from a paste. Google supports two
        // embed shapes — /maps/embed?... (iframe-only host) and the plain
        // /maps?q=...&output=embed query — both are valid for <iframe src>.
        if (!preg_match('~^https://(?:www\.)?(?:google\.[a-z.]+/maps|maps\.google\.[a-z.]+|www\.openstreetmap\.org)~i', $url)) {
            return '<div class="not-prose my-8 p-4 rounded-xl bg-amber-50 border border-amber-200 text-sm text-amber-900">'
                . 'Map embed URL must come from Google Maps or OpenStreetMap.</div>';
        }

        // "Open in Google Maps" for the plain ?q= embeds (the /maps/embed?pb= kind has no public twin)
        $open = '';
        if (preg_match('~google\.[a-z.]+/maps\?~i', $url) && preg_match('~[?&]q=([^&]+)~', $url, $qm)) {
            $open = 'https://www.google.com/maps/search/?api=1&query=' . $qm[1];
        }
        $out = '<section class="gh-map not-prose"><div class="gh-map__head"><div><p class="gh-eyebrow">On the map</p>';
        if ($heading !== '') $out .= '<h2 class="gh-map__title">' . $heading . '</h2>';
        $out .= '</div>';
        if ($open !== '') $out .= '<a class="rg-btn rg-btn--outline" href="' . $this->e($open) . '" target="_blank" rel="noopener">Open in Google Maps</a>';
        $out .= '</div><div class="gh-map__frame"><iframe src="' . $this->e($url) . '" title="' . ($heading !== '' ? $heading : 'Map') . '" style="height:' . min($height, 480) . 'px" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe></div></section>';
        return $out;
    }

    /**
     * Local-tip / pull-quote callout. Color picker chooses between two
     * visual styles:
     *   - dark: dark gradient with opening &ldquo; quote, italic body,
     *     amber footer eyebrow. Matches the seeded "Local tip from a
     *     Pasay regular" pull-quote pattern.
     *   - amber/emerald/blue/rose: light-bg aside with emoji icon,
     *     coloured eyebrow above plain body text.
     */
    private function localTip(array $p): string
    {
        $body = trim($p['body'] ?? '');
        if ($body === '') return '';
        $eyebrow = $this->e($p['eyebrow'] ?? 'Local tip');
        $color = $p['color'] ?? 'amber';

        if ($color === 'dark') {
            return '<aside class="rg-quote not-prose my-10">'
                . '<span class="rg-quote__mark" aria-hidden="true">&ldquo;</span>'
                . '<p class="rg-quote__text">' . $this->e($body) . '</p>'
                . '<p class="rg-quote__by">' . $eyebrow . '</p>'
                . '</aside>';
        }
        $c = ['amber' => '#d97706', 'emerald' => '#059669', 'blue' => '#13669c', 'rose' => '#e0462a'][$color] ?? '#d97706';
        return '<aside class="rg-tip not-prose my-8" style="--c:' . $c . '">'
            . '<span class="rg-tip__ico" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><path d="M9 18h6M10 22h4M12 2a7 7 0 0 0-4 12.7V17h8v-2.3A7 7 0 0 0 12 2z"/></svg></span>'
            . '<div class="min-w-0"><p class="rg-tip__eyebrow">' . $eyebrow . '</p>'
            . '<p class="rg-tip__text">' . $this->e($body) . '</p></div>'
            . '</aside>';
    }

    /**
     * Pill-row of cuisine / category tags. Each pill has its own
     * background + text color chosen from a small palette so the row
     * stays visually varied. Matches the seeded
     * "Japanese · ramen · sushi" rows.
     */
    private function tagPills(array $p): string
    {
        $items = $p['items'] ?? [];
        if (!$items) return '';
        $label = $p['label'] ?? '';
        // Each pill is now rendered as a hashtag chip — text gets PascalCased
        // (e.g. "Filipino chains" → "FilipinoChains"), prefixed with "#", and
        // wrapped in an outbound link to Facebook's hashtag search so visitors
        // can follow the trend on social. Twitter/X is offered as a secondary
        // mini link on hover for those who prefer that platform.

        $palettes = [
            'amber'   => ['bg' => '#fef3c7', 'fg' => '#78350f', 'hi' => '#b45309'],
            'rose'    => ['bg' => '#f9ebea', 'fg' => '#7b241c', 'hi' => '#c0392b'],
            'emerald' => ['bg' => '#dcfce7', 'fg' => '#14532d', 'hi' => '#047857'],
            'indigo'  => ['bg' => '#e0e7ff', 'fg' => '#3730a3', 'hi' => '#4338ca'],
            'pink'    => ['bg' => '#fce7f3', 'fg' => '#831843', 'hi' => '#be185d'],
            'cyan'    => ['bg' => '#cffafe', 'fg' => '#155e75', 'hi' => '#0e7490'],
            'violet'  => ['bg' => '#ede9fe', 'fg' => '#5b21b6', 'hi' => '#6d28d9'],
            'slate'   => ['bg' => '#e2e8f0', 'fg' => '#1e293b', 'hi' => '#475569'],
        ];
        $cycle = array_keys($palettes);

        $pillHtml = '';
        foreach ($items as $i => $item) {
            $text = trim(is_array($item) ? ($item['text'] ?? '') : (string) $item);
            if ($text === '') continue;
            $color = is_array($item) ? ($item['color'] ?? '') : '';
            $pal = $palettes[$color] ?? $palettes[$cycle[$i % count($cycle)]];

            $hashtag = $this->hashtagify($text);
            $facebookUrl = 'https://www.facebook.com/hashtag/' . rawurlencode($hashtag);
            $twitterUrl = 'https://twitter.com/search?q=%23' . rawurlencode($hashtag) . '&src=hashtag_click';

            $pillHtml .= '<span class="rg-tag" style="--tag:' . $pal['hi'] . '">'
                // Main chip: Facebook hashtag search; the small X link searches X.
                . '<a href="' . $this->e($facebookUrl) . '" rel="noopener nofollow" target="_blank" class="rg-tag__main" aria-label="Search Facebook for #' . $this->e($hashtag) . '">'
                . '<span class="rg-tag__hash">#</span>' . $this->e($hashtag) . '</a>'
                . '<a href="' . $this->e($twitterUrl) . '" rel="noopener nofollow" target="_blank" class="rg-tag__x" aria-label="Search X for #' . $this->e($hashtag) . '">'
                . '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M18.244 2H21.5l-7.5 8.57L23 22h-6.844l-5.36-7.01L4.7 22H1.44l8.04-9.19L1 2h7.014l4.847 6.41L18.244 2zm-1.198 18.273h1.83L7.045 3.61H5.082l11.964 16.663z"/></svg>'
                . '</a></span>';
        }
        $ariaLabel = $label !== '' ? ' aria-label="' . $this->e($label) . '"' : '';
        $headingHtml = $label !== ''
            ? '<p class="gh-eyebrow">' . $this->e($label) . '</p>'
            : '';
        return '<div class="rg-tags not-prose"' . $ariaLabel . '>'
            . $headingHtml
            . '<div class="rg-tags__row">' . $pillHtml . '</div>'
            . '</div>';
    }

    /**
     * Convert a free-text tag like "Filipino chains" or "fast-casual" into
     * a hashtag-safe PascalCased token: "FilipinoChains", "FastCasual".
     * Strips diacritics and punctuation; collapses runs of non-letters
     * into a single word boundary so the resulting tag is safe for
     * Facebook/Twitter hashtag URLs.
     */
    private function hashtagify(string $text): string
    {
        // Strip accents / fold to ASCII when possible.
        if (function_exists('transliterator_transliterate')) {
            $text = (string) transliterator_transliterate('Any-Latin; Latin-ASCII; [-翿] Remove', $text);
        }
        // Split on anything that's not a unicode letter or digit, drop empties.
        $parts = preg_split('~[^\p{L}\p{N}]+~u', $text) ?: [];
        $out = '';
        foreach ($parts as $part) {
            if ($part === '') continue;
            $out .= mb_strtoupper(mb_substr($part, 0, 1, 'UTF-8'), 'UTF-8')
                . mb_strtolower(mb_substr($part, 1, null, 'UTF-8'), 'UTF-8');
        }
        return $out !== '' ? $out : 'Tag';
    }

    /**
     * "Compare picks on third-party guides" card grid. Each card has
     * a platform name + accent + outbound URL + optional logo /
     * screenshot uploads. When no upload is provided, a styled gradient
     * placeholder with the platform name fills the preview slot so the
     * card never renders blank.
     */
    private function externalGuides(array $p): string
    {
        $items = $p['items'] ?? [];
        if (!$items) return '';
        $heading = $this->e($p['heading'] ?? 'Compare picks on third-party guides');
        $intro = trim((string) ($p['intro'] ?? ''));
        $footnote = $this->e($p['footnote'] ?? 'External links open in a new tab. We do not get paid for clicks.');

        // Sensible fallback intro so the section always reads as more
        // than just a label. Admin can override per page via the intro
        // field; the fallback is generic enough to fit any keyword page.
        if ($intro === '') {
            $intro = 'A quick scan of how this place is covered across the major travel sites. Each one has its own slant (reviews, maps, menus, deals), so the picks rarely overlap. Open one or two before you book to triangulate.';
        }

        // Clean text-only card layout. No brand-color tile or logo
        // square — just the platform name (in its brand colour) + the
        // host caption + a short blurb describing what the link gets you.
        // Reads like a curated bookmark list instead of a logo wall.
        $out = '<section class="xg not-prose"><header class="gh-head"><p class="gh-eyebrow">Cross-check</p>';
        $out .= '<h2 class="gh-title">' . $heading . '</h2>';
        $out .= '<p class="gh-intro">' . $this->e(str_replace(' — ', ', ', $intro)) . '</p></header>';
        $out .= '<div class="xg__grid">';

        foreach ($items as $item) {
            if (empty($item['name']) || empty($item['url'])) continue;
            $rawUrl = (string) $item['url'];
            $rawName = (string) $item['name'];
            $platform = $this->detectGuidePlatform($rawUrl, $rawName);

            $name = $this->e($rawName);
            $url = $this->e($rawUrl);
            $brandColor = $platform['brandColor'] ?? '#475569';
            $brandColorDark = $this->darkenHex($brandColor, 18);
            $host = $platform['host'] ?? (parse_url($rawUrl, PHP_URL_HOST) ?: '');
            $hostLabel = $this->e(preg_replace('~^www\.~i', '', strtolower($host)));

            // Per-item blurb — admin-provided if present, otherwise the
            // canned platform default so every card has descriptive text.
            $blurbRaw = trim((string) ($item['blurb'] ?? ''));
            if ($blurbRaw === '' && !empty($platform['defaultBlurb'])) {
                $blurbRaw = $platform['defaultBlurb'];
            }
            if ($blurbRaw === '') $blurbRaw = 'A second source worth a quick look before you go. Compare its details with what you read here.';
            $blurb = $this->e($blurbRaw);

            $initial = $this->e(mb_strtoupper(mb_substr(preg_replace('~^the\s+~i', '', $rawName) ?: $rawName, 0, 1, 'UTF-8'), 'UTF-8'));
            $out .= '<a href="' . $url . '" rel="noopener nofollow" target="_blank" class="xg__card" style="--brand:' . $brandColor . ';--brand-d:' . $brandColorDark . '">'
                . '<span class="xg__logo" aria-hidden="true">' . $initial . '</span>'
                . '<span class="xg__body"><span class="xg__name">' . $name . '</span>'
                . ($hostLabel !== '' ? '<span class="xg__host">' . $hostLabel . '</span>' : '')
                . ($blurb !== '' ? '<span class="xg__blurb">' . str_replace(' — ', ', ', $blurb) . '</span>' : '')
                . '</span>'
                . '<svg class="xg__go" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"><path d="M7 17L17 7M8 7h9v9"/></svg>'
                . '</a>';
        }
        $out .= '</div>';
        if ($footnote !== '') {
            $out .= '<p class="xg__foot">' . $footnote . '</p>';
        }
        $out .= '</section>';
        return $out;
    }

    /**
     * Author / byline card. Renders at the bottom of an SEO page so the
     * editorial voice is attributed without competing for attention with
     * the listing band at the top. Supports avatar, name, role, bio,
     * outbound social links, and an optional "More from this author"
     * footer link.
     */
    private function author(array $p): string
    {
        $name = trim($p['name'] ?? '');
        $bio = trim($p['bio'] ?? '');
        if ($name === '' && $bio === '') return '';

        $role = $this->e($p['role'] ?? '');
        $avatar = trim($p['avatar'] ?? '');
        $eyebrow = $this->e($p['eyebrow'] ?? 'Written by');
        $links = (array) ($p['links'] ?? []);
        $moreUrl = trim((string) ($p['more_url'] ?? ''));
        $moreLabel = trim((string) ($p['more_label'] ?? ''));

        // Avatar tile — uploaded image, or initials on a slate gradient.
        $avatarHtml = '';
        if ($avatar !== '') {
            $avatarHtml = '<img src="' . $this->e($this->normalizeMediaUrl($avatar)) . '" alt="' . $this->e($name) . '"'
                . ' class="w-20 h-20 sm:w-24 sm:h-24 rounded-full object-cover shadow-md ring-4 ring-white" loading="lazy">';
        } else {
            $initials = '';
            foreach (preg_split('~\s+~', $name, -1, PREG_SPLIT_NO_EMPTY) as $word) {
                $initials .= mb_strtoupper(mb_substr($word, 0, 1, 'UTF-8'), 'UTF-8');
                if (mb_strlen($initials) >= 2) break;
            }
            if ($initials === '') $initials = 'RG';
            $avatarHtml = '<div class="w-20 h-20 sm:w-24 sm:h-24 rounded-full flex items-center justify-center shadow-md ring-4 ring-white"'
                . ' style="background:linear-gradient(135deg,#0f172a 0%,#475569 100%)">'
                . '<span class="text-2xl font-extrabold text-white">' . $this->e($initials) . '</span>'
                . '</div>';
        }

        // Social link icons — each entry is { type, url } where type maps
        // to a recognised platform (facebook/instagram/twitter/x/tiktok/
        // youtube/linkedin/website/email). Unknown types fall back to a
        // generic globe icon so admin-added rows still render.
        $linksHtml = '';
        foreach ($links as $l) {
            if (empty($l['url'])) continue;
            $type = strtolower((string) ($l['type'] ?? 'website'));
            $svg = $this->authorSocialSvg($type);
            $label = ucfirst($type);
            $linksHtml .= '<a href="' . $this->e($l['url']) . '" rel="noopener nofollow" target="_blank"'
                . ' class="inline-flex items-center justify-center w-9 h-9 rounded-full bg-white border border-slate-200 text-slate-500 hover:text-slate-900 hover:border-slate-400 transition"'
                . ' aria-label="' . $this->e($label) . '">' . $svg . '</a>';
        }

        $out = '<section class="not-prose my-12">'
            . '<div class="rounded-2xl overflow-hidden border border-slate-200 bg-gradient-to-br from-slate-50 to-white">'

            // Header band — slate gradient strip with the eyebrow label.
            . '<div class="px-6 py-3 text-[10px] uppercase tracking-[0.15em] font-bold text-slate-100"'
            . ' style="background:linear-gradient(90deg,#0f172a 0%,#1e293b 100%)">'
            . $eyebrow
            . '</div>'

            // Body — avatar + name + role + bio + socials + more link.
            . '<div class="p-6 sm:p-8">'
            . '<div class="flex flex-col sm:flex-row sm:items-start gap-5">'
            . '<div class="flex-none">' . $avatarHtml . '</div>'
            . '<div class="flex-1 min-w-0">'
            . ($name !== '' ? '<h3 class="text-xl sm:text-2xl font-bold text-slate-900 m-0 leading-tight">' . $this->e($name) . '</h3>' : '')
            . ($role !== '' ? '<div class="text-sm text-slate-500 mt-1">' . $role . '</div>' : '')
            . ($bio !== '' ? '<p class="text-sm sm:text-base text-slate-700 leading-relaxed mt-3 m-0">' . $this->e($bio) . '</p>' : '')
            . ($linksHtml !== '' ? '<div class="flex flex-wrap items-center gap-2 mt-4">' . $linksHtml . '</div>' : '')
            . '</div></div>';

        if ($moreUrl !== '') {
            $label = $moreLabel !== '' ? $moreLabel : 'More from ' . ($name !== '' ? $name : 'this author');
            $external = !str_starts_with($moreUrl, '/');
            $rel = $external ? ' rel="noopener nofollow" target="_blank"' : '';
            $out .= '<div class="mt-5 pt-4 border-t border-slate-200">'
                . '<a href="' . $this->e($moreUrl) . '"' . $rel . ' class="inline-flex items-center gap-1.5 text-sm font-semibold text-slate-900 hover:text-emerald-700 transition">'
                . $this->e($label)
                . '<svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M5 12h14M13 5l7 7-7 7"/></svg>'
                . '</a></div>';
        }

        $out .= '</div></div></section>';
        return $out;
    }

    /**
     * Brand icon for the author block's social-link row. Returns a tight
     * inline SVG sized for the 36px round button. Unknown types fall back
     * to a globe so admin-added rows still render with a sensible glyph.
     */
    private function authorSocialSvg(string $type): string
    {
        $base = '<svg class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">';
        $stroke = '<svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">';
        return match ($type) {
            'facebook'  => $base . '<path d="M22 12a10 10 0 1 0-11.6 9.9V14.9H8v-2.9h2.4V9.8c0-2.4 1.4-3.7 3.6-3.7 1 0 2.1.2 2.1.2v2.3h-1.2c-1.2 0-1.5.7-1.5 1.5V12h2.6l-.4 2.9h-2.2v6.9A10 10 0 0 0 22 12z"/></svg>',
            'instagram' => $stroke . '<rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r="1" fill="currentColor"/></svg>',
            'twitter', 'x' => $base . '<path d="M18.244 2H21.5l-7.5 8.57L23 22h-6.844l-5.36-7.01L4.7 22H1.44l8.04-9.19L1 2h7.014l4.847 6.41L18.244 2zm-1.198 18.273h1.83L7.045 3.61H5.082l11.964 16.663z"/></svg>',
            'tiktok'    => $base . '<path d="M19.6 6.4a4.5 4.5 0 0 1-3-2.4 4.5 4.5 0 0 1-.8-2H12v13.2a2.6 2.6 0 1 1-2.6-2.6c.3 0 .6 0 .8.1V9.4a6 6 0 1 0 5.2 5.9V8.7a7.8 7.8 0 0 0 4.4 1.4V6.7c-.2 0-.6-.1-.2-.3z"/></svg>',
            'youtube'   => $base . '<path d="M23.5 6.5a3 3 0 0 0-2.1-2.1C19.5 4 12 4 12 4s-7.5 0-9.4.4A3 3 0 0 0 .5 6.5 31.4 31.4 0 0 0 0 12a31.4 31.4 0 0 0 .5 5.5 3 3 0 0 0 2.1 2.1C4.5 20 12 20 12 20s7.5 0 9.4-.4a3 3 0 0 0 2.1-2.1A31.4 31.4 0 0 0 24 12a31.4 31.4 0 0 0-.5-5.5zM9.6 15.6V8.4l6.4 3.6-6.4 3.6z"/></svg>',
            'linkedin'  => $base . '<path d="M20.4 3H3.6A.6.6 0 0 0 3 3.6v16.8c0 .3.3.6.6.6h16.8c.3 0 .6-.3.6-.6V3.6a.6.6 0 0 0-.6-.6zM8.3 18.3H5.5V9.4h2.8v8.9zM6.9 8.2A1.6 1.6 0 1 1 8.5 6.6a1.6 1.6 0 0 1-1.6 1.6zm11.4 10.1h-2.8v-4.3c0-1 0-2.4-1.5-2.4s-1.7 1.1-1.7 2.3v4.4H9.5V9.4h2.7v1.2h.1a3 3 0 0 1 2.7-1.5c2.9 0 3.4 1.9 3.4 4.4v4.8z"/></svg>',
            'email'     => $stroke . '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/></svg>',
            default     => $stroke . '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a13 13 0 0 1 0 18M12 3a13 13 0 0 0 0 18"/></svg>',
        };
    }

    /**
     * Resolve a known third-party guide platform from its outbound URL
     * (and falling back to the display name) so the card can render with
     * brand colours, a wordmark, and a Google-favicon sneak-peek without
     * the admin having to upload assets per platform.
     *
     * Returns an associative array with:
     *   - host:        canonical host string used in the card caption
     *   - brandColor:  hex accent used on the wordmark + preview gradient
     *   - color:       palette key (matches $palettes) for the card border
     *   - wordmark:    HTML wordmark element shown in the bottom-left
     *   - faviconUrl:  Google s2-favicon URL for the preview tile (64px)
     * Returns an empty array when no platform matched.
     */
    private function detectGuidePlatform(string $url, string $name): array
    {
        $host = '';
        $parsed = parse_url($url);
        if (!empty($parsed['host'])) {
            $host = preg_replace('~^www\.~i', '', strtolower($parsed['host']));
        }
        $needle = strtolower($host . ' ' . $name);

        // Each entry: keys are substrings searched against host+name; brand
        // colour matches the platform's recognised primary; favicon falls
        // back to Google's generic favicon service so unknown TLDs (e.g.
        // .com.ph) still resolve.
        $platforms = [
            'tripadvisor' => [
                'host' => 'tripadvisor.com',
                'brandColor' => '#00aa6c',
                'color' => 'emerald',
                'wordmark' => 'Tripadvisor',
                'defaultBlurb' => 'Traveler reviews sorted by rating, with user-shot photos of the dining rooms and rooms you are about to book. Useful for cross-checking the marketing photos against what guests actually saw.',
            ],
            'booking' => [
                'host' => 'booking.com',
                'brandColor' => '#003580',
                'color' => 'blue',
                'wordmark' => 'Booking.com',
                'defaultBlurb' => 'Live availability and rate calendars with the largest hotel inventory in the Philippines. Filter by guest score to weed out the listings that look better than they read.',
            ],
            'agoda' => [
                'host' => 'agoda.com',
                'brandColor' => '#d72f60',
                'color' => 'rose',
                'wordmark' => 'agoda',
                'defaultBlurb' => 'Asia-leaning OTA that often surfaces local promos Booking misses. Pay attention to the cancellation-policy filter before locking in non-refundable rates.',
            ],
            'klook' => [
                'host' => 'klook.com',
                'brandColor' => '#ff5722',
                'color' => 'rose',
                'wordmark' => 'Klook',
                'defaultBlurb' => 'Activity and day-pass marketplace. Strong for transfers, ferry tickets, and tour bundles around the area when you want one booking instead of three.',
            ],
            'airbnb' => [
                'host' => 'airbnb.com',
                'brandColor' => '#ff385c',
                'color' => 'rose',
                'wordmark' => 'airbnb',
                'defaultBlurb' => 'Short-term rentals from condo units to private homes. Useful when you want a kitchen, more space, or a long-stay discount instead of a hotel room.',
            ],
            'zomato' => [
                'host' => 'zomato.com',
                'brandColor' => '#e23744',
                'color' => 'rose',
                'wordmark' => 'zomato',
                'defaultBlurb' => 'Restaurant database with menus, photo galleries, and opening hours. The cuisine filter is what you want for narrowing down by ramen vs grill vs Filipino.',
            ],
            'foursquare' => [
                'host' => 'foursquare.com',
                'brandColor' => '#f94877',
                'color' => 'rose',
                'wordmark' => 'Foursquare',
                'defaultBlurb' => 'Crowd-sourced tips from locals and frequent visitors, often more specific than long-form reviews. Skim for the one-line "best seat in the house" notes.',
            ],
            'yelp' => [
                'host' => 'yelp.com',
                'brandColor' => '#d32323',
                'color' => 'rose',
                'wordmark' => 'yelp',
                'defaultBlurb' => 'Western-leaning review platform with thinner Philippines coverage, but the listings it does have tend to have detailed write-ups worth reading.',
            ],
            'google.com/maps' => [
                'host' => 'maps.google.com',
                'brandColor' => '#1a73e8',
                'color' => 'blue',
                'wordmark' => 'Google Maps',
                'defaultBlurb' => 'Crowd-sourced reviews plus live traffic and crowd-busy indicators. The Popular Times graph is the best signal for when the place is quiet enough to walk in.',
            ],
            'maps.google' => [
                'host' => 'maps.google.com',
                'brandColor' => '#1a73e8',
                'color' => 'blue',
                'wordmark' => 'Google Maps',
                'defaultBlurb' => 'Crowd-sourced reviews plus live traffic and crowd-busy indicators. The Popular Times graph is the best signal for when the place is quiet enough to walk in.',
            ],
            'google maps' => [
                'host' => 'maps.google.com',
                'brandColor' => '#1a73e8',
                'color' => 'blue',
                'wordmark' => 'Google Maps',
                'defaultBlurb' => 'Crowd-sourced reviews plus live traffic and crowd-busy indicators. The Popular Times graph is the best signal for when the place is quiet enough to walk in.',
            ],
            'google' => [
                'host' => 'google.com',
                'brandColor' => '#4285f4',
                'color' => 'blue',
                'wordmark' => 'Google',
                'defaultBlurb' => 'Web-wide search results pulling in mentions from food blogs, Reddit threads, and local forums. Good for the off-the-beaten-path takes the big OTA sites miss.',
            ],
            'expedia' => [
                'host' => 'expedia.com',
                'brandColor' => '#fdc72f',
                'color' => 'amber',
                'wordmark' => 'Expedia',
                'defaultBlurb' => 'Bundled flight + hotel deals plus the Vrbo inventory under the hood. Better as a comparison tab than a primary booking site for Philippines stays.',
            ],
            'hotels.com' => [
                'host' => 'hotels.com',
                'brandColor' => '#d32f2f',
                'color' => 'rose',
                'wordmark' => 'Hotels.com',
                'defaultBlurb' => 'Stay-and-earn rewards programme. Useful if you book hotels often enough to bank a free night, otherwise the rates are usually the same as Expedia.',
            ],
            'lonelyplanet' => [
                'host' => 'lonelyplanet.com',
                'brandColor' => '#0089cf',
                'color' => 'blue',
                'wordmark' => 'Lonely Planet',
                'defaultBlurb' => 'Editorially curated long-form guides. Lighter on bookable inventory, heavier on context and what to do once you are there.',
            ],
            'wikitravel' => [
                'host' => 'wikitravel.org',
                'brandColor' => '#0066ff',
                'color' => 'blue',
                'wordmark' => 'Wikitravel',
                'defaultBlurb' => 'Volunteer-edited destination guides with the basic logistics (transit options, neighbourhoods, scams to avoid), written by frequent travellers.',
            ],
            'wikipedia' => [
                'host' => 'wikipedia.org',
                'brandColor' => '#36c',
                'color' => 'slate',
                'wordmark' => 'Wikipedia',
                'defaultBlurb' => 'Historical and geographic context for the area. Worth a 60-second skim before you go so the cultural references and place names land properly.',
            ],
            'reddit' => [
                'host' => 'reddit.com',
                'brandColor' => '#ff4500',
                'color' => 'rose',
                'wordmark' => 'Reddit',
                'defaultBlurb' => 'r/Philippines and r/Manila threads from people who actually live there. Search by venue name for the unvarnished current take on what is and is not worth it.',
            ],
            'facebook' => [
                'host' => 'facebook.com',
                'brandColor' => '#1877f2',
                'color' => 'blue',
                'wordmark' => 'Facebook',
                'defaultBlurb' => 'Official page with the latest announcements, holiday hours, and event posters. Filipino businesses post here more reliably than they update their websites.',
            ],
            'instagram' => [
                'host' => 'instagram.com',
                'brandColor' => '#e1306c',
                'color' => 'rose',
                'wordmark' => 'Instagram',
                'defaultBlurb' => 'Recent guest photos and the daily-special story posts. Filter by the location tag to see what the food and rooms actually look like right now, not in the brochure.',
            ],
            'philippines.travel' => [
                'host' => 'philippines.travel',
                'brandColor' => '#1e293b',
                'color' => 'slate',
                'wordmark' => 'Department of Tourism',
                'defaultBlurb' => 'The official tourism site: event calendars, travel advisories, and the accredited list of hotels, tour operators, and guides for the area.',
            ],
            'tourism.gov.ph' => [
                'host' => 'tourism.gov.ph',
                'brandColor' => '#1e293b',
                'color' => 'slate',
                'wordmark' => 'Department of Tourism',
                'defaultBlurb' => 'The official tourism site: event calendars, travel advisories, and the accredited list of hotels, tour operators, and guides for the area.',
            ],
            'youtube' => [
                'host' => 'youtube.com',
                'brandColor' => '#ff0000',
                'color' => 'rose',
                'wordmark' => 'YouTube',
                'defaultBlurb' => 'Walk-through videos from Filipino vloggers. The 10-minute room tour or food haul format gives you a better feel for the space than any photo gallery.',
            ],
        ];

        foreach ($platforms as $key => $meta) {
            if (str_contains($needle, $key)) {
                $faviconHost = $meta['host'];
                $meta['faviconUrl'] = 'https://www.google.com/s2/favicons?domain=' . $faviconHost . '&sz=64';
                return $meta;
            }
        }

        // Unknown platform — still hand back a usable favicon URL so the
        // preview tile doesn't fall back to a plain wordmark block when
        // the host is anything resolvable.
        if ($host !== '') {
            return [
                'host' => $host,
                'brandColor' => '#475569',
                'color' => 'slate',
                'wordmark' => '',
                'faviconUrl' => 'https://www.google.com/s2/favicons?domain=' . $host . '&sz=64',
            ];
        }
        return [];
    }

    /**
     * Darken a hex colour by a percentage (0-100). Used to build the
     * 2-stop preview gradient in externalGuides cards so the brand-colour
     * tile gets a subtle depth instead of looking flat.
     */
    private function darkenHex(string $hex, int $percent): string
    {
        $hex = ltrim($hex, '#');
        if (strlen($hex) === 3) {
            $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
        }
        if (strlen($hex) !== 6) return '#' . $hex;
        $r = max(0, hexdec(substr($hex, 0, 2)) - (int) (255 * $percent / 100));
        $g = max(0, hexdec(substr($hex, 2, 2)) - (int) (255 * $percent / 100));
        $b = max(0, hexdec(substr($hex, 4, 2)) - (int) (255 * $percent / 100));
        return sprintf('#%02x%02x%02x', $r, $g, $b);
    }

    /**
     * Related-guides cross-link card grid. Each item links to another
     * keyword page or external guide.
     */
    private function relatedGuides(array $p): string
    {
        $items = $p['items'] ?? [];
        if (!$items) return '';
        $heading = $this->e($p['heading'] ?? 'Related guides');

        $out = '<section class="not-prose my-10">';
        $out .= '<h2 class="text-2xl md:text-3xl font-bold text-slate-900 mb-4">' . $heading . '</h2>';
        $out .= '<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">';
        foreach ($items as $item) {
            if (empty($item['title']) || empty($item['url'])) continue;
            $eyebrow = $this->e($item['eyebrow'] ?? '');
            $title = $this->e($item['title']);
            $blurb = $this->e($item['blurb'] ?? '');
            $external = !str_starts_with($item['url'], '/');
            $rel = $external ? ' rel="noopener nofollow" target="_blank"' : '';
            $out .= '<a href="' . $this->e($item['url']) . '"' . $rel . ' class="block rounded-xl border border-slate-200 bg-white p-5 hover:shadow-md hover:border-emerald-300 transition">'
                . ($eyebrow !== '' ? '<div class="text-[10px] uppercase tracking-wide font-bold text-emerald-700 mb-1">' . $eyebrow . '</div>' : '')
                . '<h3 class="font-bold text-slate-900 mb-1">' . $title . '</h3>'
                . ($blurb !== '' ? '<p class="text-sm text-slate-600 m-0">' . $blurb . '</p>' : '')
                . '</a>';
        }
        $out .= '</div></section>';
        return $out;
    }

    /**
     * Section header: H2 + small subtitle lede. Replaces the hardcoded
     * "What's in [Area]?" template block on keyword pages so the section
     * opener becomes editable in the builder like every other element.
     */
    private function sectionHeader(array $p): string
    {
        $heading = $this->e(trim($p['heading'] ?? ''));
        $subtitle = $this->e(trim($p['subtitle'] ?? ''));
        $anchor = trim($p['anchor'] ?? '');
        if ($heading === '' && $subtitle === '') return '';

        $idAttr = $anchor !== '' ? ' id="' . $this->e(preg_replace('~[^a-z0-9-]+~i', '-', $anchor)) . '"' : '';
        $out = '<section class="rg-sechead not-prose mt-14 mb-4"' . $idAttr . '>';
        if ($heading !== '') $out .= '<h2 class="text-3xl md:text-4xl font-extrabold text-slate-900 leading-tight">' . $heading . '</h2>';
        if ($subtitle !== '') $out .= '<p class="rg-sechead__sub">' . $subtitle . '</p>';
        return $out . '</section>';
    }

    /**
     * Subtitle / italic intro block — replaces the hardcoded
     * $page->subtitle <p> that used to render directly under the H1.
     * Single text field, italic styling, slate-600 color, mb-6
     * matching the legacy spacing so existing pages don't shift.
     */
    private function subtitleIntro(array $p): string
    {
        $text = trim((string) ($p['text'] ?? ''));
        if ($text === '') return '';
        return '<p class="italic text-base text-slate-600 mb-6 leading-relaxed" '
            . 'style="overflow: visible; white-space: normal; text-overflow: clip; max-width: 100%;">'
            . $this->e($text)
            . '</p>';
    }

    /**
     * TL;DR card — collapsible accordion that ports the first half of
     * the legacy partials/summary-blocks partial into a real block.
     * Accepts either a plain paragraph (string `body`) or bullet lines
     * (one per line, prefixed `-` or `*` or unicode `•`). Renders as a
     * native <details> so it works without Alpine/HTMX.
     */
    /** TL;DR + WWWW cards for blog posts (partials/summary-blocks). */
    public function summaryCards(?string $tldr, $wwww): string
    {
        if (is_string($wwww)) $wwww = json_decode($wwww, true);
        // older posts were saved with escaped quotes (White Beach\'s)
        $unescape = fn ($v) => is_string($v) ? str_replace(['\\\'', '\\"'], ["'", '"'], $v) : $v;
        $wwww = is_array($wwww) ? array_map($unescape, $wwww) : [];
        return $this->tldrCard(['body' => (string) $unescape((string) $tldr)]) . $this->wwwwCard($wwww);
    }

    private function tldrCard(array $p): string
    {
        $body = trim((string) ($p['body'] ?? ''));
        if ($body === '') return '';

        $eyebrow = $this->e(trim($p['eyebrow'] ?? 'The short version'));

        // Bullet lines ("- ", "* ", "• ") become a checklist, else one paragraph.
        $bullets = [];
        foreach (preg_split('/\r?\n/', $body) as $line) {
            if (preg_match('/^\s*[-*\x{2022}]\s+(.+)$/u', $line, $m)) {
                $bullets[] = trim($m[1]);
            }
        }

        $out = '<section class="rg-tldr not-prose my-6" data-toc="The short version">';
        $out .= '<p class="rg-tldr__eyebrow"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M13 2 4 14h7l-1 8 9-12h-7z"/></svg>' . $eyebrow . '</p>';
        if (count($bullets) >= 2) {
            $out .= '<ul class="rg-tldr__list">';
            foreach ($bullets as $b) {
                $out .= '<li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 5 5L20 7"/></svg><span>' . $this->e($b) . '</span></li>';
            }
            $out .= '</ul>';
        } else {
            $out .= '<p class="rg-tldr__text">' . $this->e($body) . '</p>';
        }
        return $out . '</section>';
    }

    /**
     * WWWW card — collapsible accordion with Why / When / Where / Whom
     * fields. Ports the second half of the legacy summary-blocks
     * partial. Each row gets a tinted icon and a label/body pair. Any
     * empty rows are skipped.
     */
    private function wwwwCard(array $p): string
    {
        $rows = [
            ['Why go', trim((string) ($p['why'] ?? '')), '#ef5b3a', '<path d="M12 2.8l2.8 5.9 6.4.8-4.7 4.4 1.2 6.4L12 17.2l-5.7 3.1 1.2-6.4L2.8 9.5l6.4-.8z"/>'],
            ['When to go', trim((string) ($p['when'] ?? '')), '#13669c', '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/>'],
            ['Where to go', trim((string) ($p['where'] ?? '')), '#059669', '<path d="M12 21s-7-7.5-7-13a7 7 0 0 1 14 0c0 5.5-7 13-7 13z"/><circle cx="12" cy="8" r="2.5"/>'],
            ['Who it suits', trim((string) ($p['whom'] ?? '')), '#7c3aed', '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0M16 4.5a3.5 3.5 0 0 1 0 7M21.5 20a6.5 6.5 0 0 0-4-6"/>'],
        ];
        $rows = array_values(array_filter($rows, fn ($r) => $r[1] !== ''));
        if (!$rows) return '';

        $eyebrow = $this->e(trim($p['eyebrow'] ?? 'At a glance'));
        $out = '<section class="rg-glance not-prose my-6" data-toc="At a glance">';
        $out .= '<p class="rg-glance__eyebrow">' . $eyebrow . '</p>';
        $out .= '<div class="rg-glance__grid' . (count($rows) === 1 ? ' rg-glance__grid--one' : '') . '">';
        foreach ($rows as [$label, $body, $color, $icon]) {
            $out .= '<div class="rg-glance__tile" style="--c:' . $color . '">'
                . '<span class="rg-glance__ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $icon . '</svg></span>'
                . '<div class="min-w-0"><p class="rg-glance__label">' . $this->e($label) . '</p>'
                . '<p class="rg-glance__text">' . $this->e($body) . '</p></div></div>';
        }
        return $out . '</div></section>';
    }

    /**
     * Social share row block — replaces the hardcoded
     * @include('partials.social-share', …) that used to sit just under
     * the H1. Reuses the partial for rendering so brand-color buttons
     * + copy-link behavior stay in one place. Reads the page URL +
     * title from $context['page'] (set by KeywordPageController).
     */
    private function socialShare(array $p, array $context): string
    {
        $page = $context['page'] ?? null;
        $url = $context['page_url'] ?? null;
        if (!$url && $page) $url = url($page->slug);
        if (!$url) $url = url()->current();
        $title = $page->title ?? ($context['page_title'] ?? '');
        $align = $p['align'] ?? 'between';
        try {
            return view('partials.social-share', [
                'url' => $url,
                'title' => $title,
                'align' => in_array($align, ['start', 'end', 'between'], true) ? $align : 'between',
            ])->render();
        } catch (\Throwable $e) {
            return '';
        }
    }

    /**
     * "We Recommend" listings band block — replaces the hardcoded
     * @if($keyword->category === 'food') ... @else ... @endif
     * @include('partials.listings-rows') that used to sit between the
     * social share and the TLDR/WWWW cards. Reuses the partial so the
     * card layout + empty-state "list your property" CTA + brand
     * colors stay in one place.
     *
     * The partial branches its own heading text on $keyword->category
     * (food → "Restaurants, Eateries & Food Destinations We Recommend",
     *  non-food → "We Recommend"), so the block doesn't have to
     * duplicate that logic — just pass the right `listings` collection
     * + the keyword + the area.
     *
     * Context required: keyword, listings, restaurantListings,
     * listingGalleries, areaForCta. KeywordPageController populates
     * all of these whenever a block of this type is in the page.
     */
    private function weRecommendBand(array $p, array $context): string
    {
        $keyword = $context['keyword'] ?? null;
        if (!$keyword) return '';

        $isFood = ($keyword->category ?? null) === 'food';
        $rows = $isFood
            ? ($context['restaurantListings'] ?? collect())
            : ($context['listings'] ?? collect());
        $galleries = $isFood ? [] : ($context['listingGalleries'] ?? []);
        $area = $context['areaForCta'] ?? null;

        try {
            return view('partials.listings-rows', [
                'listings' => $rows,
                'listingGalleries' => $galleries,
                'listingRatings' => $isFood ? [] : ($context['listingRatings'] ?? []),
                'listingReviews' => $isFood ? [] : ($context['listingReviews'] ?? []),
                'area' => $area,
                'keyword' => $keyword,
            ])->render();
        } catch (\Throwable $e) {
            return '';
        }
    }

    /**
     * Restaurant Recommendations band block — replaces the hardcoded
     * "@if($keyword->category !== 'food' && $restaurantListings->isNotEmpty())"
     * <section> block that used to sit below the main content stream.
     * Renders only on non-food keyword pages that have at least one
     * active restaurant listing — otherwise returns empty so the
     * section disappears.
     */
    private function restaurantRecsBand(array $p, array $context): string
    {
        $keyword = $context['keyword'] ?? null;
        $rows = $context['restaurantListings'] ?? collect();
        if (!$keyword || ($keyword->category ?? null) === 'food' || $rows->isEmpty()) return '';

        $eyebrow = $this->e(trim($p['eyebrow'] ?? 'Eat nearby'));
        $heading = $this->e(trim($p['heading'] ?? 'Restaurant Recommendations'));
        $caption = $this->e(trim($p['caption'] ?? 'Paid placements where your guests will likely want to eat.'));

        $out = '<section class="my-14 pt-10 border-t border-slate-200">';
        $out .= '<div class="flex items-end justify-between mb-6 flex-wrap gap-2"><div>';
        $out .= '<p class="text-xs uppercase tracking-[0.18em] text-brand-700 font-bold mb-1">' . $eyebrow . '</p>';
        $out .= '<h2 class="text-2xl font-bold text-slate-900">' . $heading . '</h2>';
        $out .= '<p class="text-sm text-slate-500 mt-1">' . $caption . '</p>';
        $out .= '</div></div>';
        try {
            $out .= view('partials.restaurant-listings', ['listings' => $rows])->render();
        } catch (\Throwable $e) {
            return '';
        }
        $out .= '</section>';
        return $out;
    }

    /**
     * Memorable Adventures & Activities band block — replaces the
     * hardcoded "@if($keyword->category !== 'food' && $adventureListings
     * ->isNotEmpty())" <section> block. Same conditional behavior:
     * only renders on non-food keyword pages with at least one active
     * adventure listing.
     */
    private function adventuresBand(array $p, array $context): string
    {
        $keyword = $context['keyword'] ?? null;
        $rows = $context['adventureListings'] ?? collect();
        if (!$keyword || ($keyword->category ?? null) === 'food' || $rows->isEmpty()) return '';

        $eyebrow = $this->e(trim($p['eyebrow'] ?? 'Things to do'));
        $heading = $this->e(trim($p['heading'] ?? 'Memorable Adventures & Activities'));
        $caption = $this->e(trim($p['caption'] ?? 'Surf schools, ATV trails, island hops, and paintball arenas open in the area.'));

        $out = '<section class="my-14 pt-10 border-t border-slate-200">';
        $out .= '<div class="flex items-end justify-between mb-6 flex-wrap gap-2"><div>';
        $out .= '<p class="text-xs uppercase tracking-[0.18em] text-amber-700 font-bold mb-1">' . $eyebrow . '</p>';
        $out .= '<h2 class="text-2xl font-bold text-slate-900">' . $heading . '</h2>';
        $out .= '<p class="text-sm text-slate-500 mt-1">' . $caption . '</p>';
        $out .= '</div></div>';
        try {
            $out .= view('partials.adventure-listings', ['listings' => $rows])->render();
        } catch (\Throwable $e) {
            return '';
        }
        $out .= '</section>';
        return $out;
    }

    /**
     * Reviews band block — "What travelers are saying" section.
     * Renders the destination-review grid + the aggregate rating
     * eyebrow. Only renders when at least one published review is
     * scoped to this keyword.
     */
    private function reviewsBand(array $p, array $context): string
    {
        $reviews = $context['reviews'] ?? collect();
        if ($reviews->isEmpty()) return '';

        $heading = $this->e(trim($p['heading'] ?? 'What travelers are saying'));
        $avg = round($reviews->avg('rating'), 2);
        $cnt = $reviews->count();
        $filled = (int) floor($avg);
        $reviewWord = $cnt === 1 ? 'review' : 'reviews';

        $out = '<section class="my-14">';
        $out .= '<div class="flex items-baseline justify-between flex-wrap gap-2 mb-5">';
        $out .= '<h2 class="text-2xl font-bold text-slate-900">' . $heading . '</h2>';
        $out .= '<div class="text-sm text-slate-600 flex items-center gap-2">';
        $out .= '<span class="inline-flex items-center gap-1">';
        for ($i = 0; $i < $filled; $i++) {
            $out .= '<svg class="w-4 h-4 text-amber-400" fill="currentColor" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.539 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>';
        }
        $out .= '</span>';
        $out .= '<strong>' . $this->e((string) $avg) . '</strong> out of 5 · based on ' . $cnt . ' ' . $reviewWord;
        $out .= '</div></div>';

        $out .= '<div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">';
        // whole rows of three cards (the score above still counts every review)
        if ($reviews->count() > 3) $reviews = $reviews->take($reviews->count() - $reviews->count() % 3);
        foreach ($reviews as $r) {
            $name = $this->e((string) ($r->reviewer_name ?? ''));
            $location = $this->e((string) ($r->reviewer_location ?? ''));
            $text = $this->e((string) ($r->review_text ?? ''));
            $rating = (int) ($r->rating ?? 0);
            $stars = str_repeat('★', $rating);
            $avatar = method_exists($r, 'avatarUrl') ? $r->avatarUrl() : ($r->avatar_url ?? '');
            $date = '';
            if (!empty($r->review_date)) {
                try { $date = \Carbon\Carbon::parse($r->review_date)->format('M j, Y'); } catch (\Throwable $e) {}
            }
            $out .= '<article class="p-5 rounded-xl border border-slate-200 bg-white flex flex-col gap-3 hover:shadow-sm transition">';
            $out .= '<div class="flex items-start gap-3">';
            if ($avatar) {
                $out .= '<img src="' . $this->e($avatar) . '" alt="' . $name . '" class="w-10 h-10 rounded-full bg-slate-100 ring-1 ring-slate-200" loading="lazy">';
            }
            $out .= '<div class="flex-1 min-w-0">';
            $out .= '<div class="font-semibold text-slate-900 truncate">' . $name . '</div>';
            if ($location !== '') $out .= '<div class="text-xs text-slate-500 truncate">' . $location . '</div>';
            $out .= '</div>';
            $out .= '<div class="text-amber-400 text-sm">' . $stars . '</div>';
            $out .= '</div>';
            $out .= '<p class="text-sm text-slate-700 leading-relaxed">' . $text . '</p>';
            if ($date !== '') $out .= '<div class="text-xs text-slate-400 mt-auto">' . $this->e($date) . '</div>';
            $out .= '</article>';
        }
        $out .= '</div></section>';
        return $out;
    }

    /**
     * Generic data table. Headers + rows. Caller manages column ordering.
     * Mobile: horizontal scroll. NO price columns — Rule 3 means peso
     * mentions get caught by the audit even here.
     */
    private function dataTable(array $p): string
    {
        $headers = (array) ($p['headers'] ?? []);
        $rows = (array) ($p['rows'] ?? []);
        if (!$headers || !$rows) return '';
        $caption = $this->e($p['caption'] ?? '');

        $out = '<div class="not-prose my-8">';
        if ($caption !== '') {
            $out .= '<div class="text-[10px] uppercase tracking-wide font-bold text-slate-500 mb-2">' . $caption . '</div>';
        }
        $out .= '<div class="overflow-x-auto rounded-xl border border-slate-200">'
            . '<table class="w-full border-collapse text-sm"><thead><tr style="background:#0f172a;color:#fff">';
        foreach ($headers as $h) {
            $out .= '<th class="px-4 py-3 text-left font-bold">' . $this->e($h) . '</th>';
        }
        $out .= '</tr></thead><tbody style="background:#fff">';
        $alt = false;
        foreach ($rows as $row) {
            $bg = $alt ? 'background:#f8fafc;' : '';
            $out .= '<tr style="border-top:1px solid #e2e8f0;' . $bg . '">';
            foreach ($headers as $i => $_) {
                $cell = $row[$i] ?? '';
                $weight = $i === 0 ? 'font-bold text-slate-800' : 'text-slate-700';
                $out .= '<td class="px-4 py-3 ' . $weight . '">' . $this->e((string) $cell) . '</td>';
            }
            $out .= '</tr>';
            $alt = !$alt;
        }
        $out .= '</tbody></table></div></div>';
        return $out;
    }

    /**
     * Nearby destinations card grid. Each card links to a destination
     * keyword page (vertical=resort) the visitor might want to explore
     * after their meal. Items can be authored explicitly, or — when the
     * payload's `items` array is empty — auto-resolved at render time
     * from the page's own cluster_tag via [[fetchNearbyDestinations]].
     */
    private function nearbyDestinations(array $p): string
    {
        $heading = $p['heading'] ?? 'Stay nearby after the meal';
        $intro = trim((string) ($p['intro'] ?? ''));
        $items = $p['items'] ?? [];

        // Auto-resolve mode: admin left items blank, so we pull a list of
        // sibling destination keyword pages from the same cluster.
        if (!$items && !empty($p['auto_from_cluster'])) {
            $items = $this->fetchNearbyDestinations(
                (string) $p['auto_from_cluster'],
                (int) ($p['max'] ?? 6),
                (string) ($p['exclude_slug'] ?? '')
            );
        }
        if (!$items) return '';

        $clusterLabels = [
            'metro-manila' => 'Metro Manila',
            'cavite' => 'Cavite',
            'batangas' => 'Batangas',
            'laguna' => 'Laguna',
            'rizal' => 'Rizal',
            'bulacan' => 'Bulacan',
            'pampanga' => 'Pampanga',
            'north-luzon' => 'North Luzon',
            'bicol' => 'Bicol',
            'quezon' => 'Quezon Province',
            'visayas' => 'Visayas',
            'palawan' => 'Palawan',
            'mindanao' => 'Mindanao',
            'other' => 'Philippines',
        ];

        $out = '<section class="not-prose my-12">';
        $out .= '<h2 class="text-2xl md:text-3xl font-bold text-slate-900 mb-2">' . $this->e($heading) . '</h2>';
        if ($intro === '') {
            $intro = 'More resorts, hotels, and weekend escapes within a comfortable drive of the area.';
        }
        $out .= '<p class="text-slate-600 mb-6 leading-relaxed max-w-3xl">' . $this->e($intro) . '</p>';

        $out .= '<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">';
        foreach (array_values($items) as $ni => $item) {
            $title = trim((string) ($item['title'] ?? ''));
            $url = trim((string) ($item['url'] ?? ''));
            if ($title === '' || $url === '') continue;
            $img = trim((string) ($item['image'] ?? ''));
            // several guides share one town photo: show it once per page; a card left without a photo is not shown
            if ($img !== '' && \App\Support\GuideHtml::tracking() && !\App\Support\GuideHtml::claim($this->normalizeMediaUrl($img))) $img = '';
            if ($img === '' && \App\Support\GuideHtml::tracking()) continue;
            $shownCards = ($shownCards ?? 0) + 1;
            $blurb = trim((string) ($item['blurb'] ?? ''));
            $clusterKey = (string) ($item['cluster'] ?? '');
            $eyebrow = $item['eyebrow'] ?? ($clusterLabels[$clusterKey] ?? '');
            $distance = trim((string) ($item['distance_label'] ?? ''));

            $hero = $img !== ''
                ? '<div class="relative aspect-[16/10] overflow-hidden bg-slate-100">'
                    . '<img src="' . $this->e($this->normalizeMediaUrl($img)) . '" alt="' . $this->e($title)
                    . '" class="absolute inset-0 w-full h-full object-cover group-hover:scale-105 transition duration-500" loading="lazy">'
                    . '<div class="absolute inset-x-0 bottom-0 h-20 bg-gradient-to-t from-slate-900/70 to-transparent pointer-events-none"></div>'
                    . ($distance !== ''
                        ? '<div class="absolute top-3 left-3 px-2 py-1 rounded-full bg-white/95 text-[10px] uppercase tracking-wider font-bold text-slate-700 shadow-sm">'
                            . $this->e($distance) . '</div>'
                        : '')
                    . '</div>'
                : '<div class="relative aspect-[16/10] gh-ph gh-ph--' . ($ni % 4) . '"><span class="gh-ph__icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 21s-7-5.6-7-11.5A7 7 0 0 1 19 9.5C19 15.4 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.6"/></svg></span></div>';

            $external = !str_starts_with($url, '/');
            $rel = $external ? ' rel="noopener nofollow" target="_blank"' : '';
            $cards[] = '<a href="' . $this->e($url) . '"' . $rel
                . ' class="group block rounded-xl border border-slate-200 bg-white overflow-hidden transition hover:shadow-lg hover:-translate-y-px">'
                . $hero
                . '<div class="p-4">'
                . ($eyebrow ? '<div class="text-[10px] uppercase tracking-wider font-bold text-emerald-700 mb-1">' . $this->e($eyebrow) . '</div>' : '')
                . '<h3 class="font-bold text-slate-900 text-base mb-1 leading-tight group-hover:text-emerald-700 transition">' . $this->e($title)
                . ' <span class="inline-block transition group-hover:translate-x-0.5">&rarr;</span>'
                . '</h3>'
                . ($blurb !== '' ? '<p class="text-sm text-slate-600 leading-snug m-0">' . $this->e($blurb) . '</p>' : '')
                . '</div></a>';
        }
        if (\App\Support\GuideHtml::tracking() && empty($shownCards)) return '';
        $cards = $cards ?? [];
        // whole rows of three: a fourth or fifth card would sit alone on the last row
        if (count($cards) > 3) $cards = array_slice($cards, 0, count($cards) - count($cards) % 3);
        if (count($cards) < 3) $out = str_replace('sm:grid-cols-2 lg:grid-cols-3 gap-4', count($cards) === 2 ? 'sm:grid-cols-2 gap-4' : 'max-w-md gap-4', $out);
        $out .= implode('', $cards) . '</div></section>';
        return $out;
    }

    /**
     * Look up to N resort-category keyword pages in the same cluster,
     * pulling cover image + h1 + cluster label so the block renders rich
     * without per-page authoring. Excludes the current page's own slug
     * to avoid self-recommendation. Caller may broaden the candidate
     * pool by passing additional cluster keys in the future; for now
     * we stick to exact-cluster matches and rank by search volume DESC
     * so the most-trafficked nearby destinations float to the top.
     */
    private function fetchNearbyDestinations(string $cluster, int $max, string $excludeSlug): array
    {
        if ($cluster === '') return [];
        $rows = DB::table('rg_keywords as k')
            ->leftJoin('rg_seo_pages as p', 'p.keyword_id', '=', 'k.id')
            ->where('k.category', 'resort')
            ->where('k.cluster_tag', $cluster)
            ->when($excludeSlug !== '', fn ($q) => $q->where('k.slug', '!=', $excludeSlug))
            ->orderByDesc('k.search_volume_monthly')
            ->orderBy('k.id')
            ->limit($max)
            ->get([
                'k.slug as slug',
                'k.phrase as phrase',
                'k.cluster_tag as cluster_tag',
                'p.og_image_path as og_image_path',
                'p.h1 as h1',
                'p.meta_description as meta_description',
            ]);

        $items = [];
        foreach ($rows as $r) {
            $items[] = [
                'title' => $r->h1 ?: ucwords(str_replace('-', ' ', (string) $r->phrase)),
                'url' => '/' . $r->slug,
                'image' => $r->og_image_path ? '/storage/' . ltrim($r->og_image_path, '/') : '',
                'blurb' => $r->meta_description ?: '',
                'cluster' => $r->cluster_tag,
            ];
        }
        return $items;
    }

    /**
     * Related blog posts strip. Three-col card grid with cover image +
     * tag eyebrow + title + excerpt + a thin meta row underneath. As
     * with [[nearbyDestinations]], items can be authored explicitly or
     * left empty to trigger auto-resolution by area keywords.
     */
    private function relatedBlogs(array $p): string
    {
        $heading = $p['heading'] ?? 'More reads on the area';
        $intro = trim((string) ($p['intro'] ?? ''));
        $items = $p['items'] ?? [];

        $max = (int) ($p['max'] ?? 3);
        if (!$items && !empty($p['auto_from_keywords'])) {
            // overscan: stories already on the page (or with a cover the page already shows) make way for the next ones
            $items = $this->fetchRelatedBlogs((array) $p['auto_from_keywords'], $max * 4);
        }
        if (\App\Support\GuideHtml::tracking()) {
            $keep = [];
            foreach ($items as $item) {
                $url = trim((string) ($item['url'] ?? ''));
                $cover = trim((string) ($item['cover'] ?? ''));
                if ($url === '' || \App\Support\GuideHtml::linkShown($url)) continue;
                if ($cover !== '' && !\App\Support\GuideHtml::claim($this->normalizeMediaUrl($cover))) continue;
                \App\Support\GuideHtml::markLink($url);
                $keep[] = $item;
                if (count($keep) >= max(1, $max)) break;
            }
            $items = $keep;
        }
        if (!$items) return '';
        if (!array_filter($items, fn ($i) => empty($i['fallback']))) {
            $heading = 'More travel reads';
            $intro = 'Trip plans and guides from other parts of the Philippines.';
        }

        $out = '<section class="not-prose my-12">';
        $out .= '<h2 class="text-2xl md:text-3xl font-bold text-slate-900 mb-2">' . $this->e($heading) . '</h2>';
        if ($intro === '') {
            $intro = 'Long-form takes and trip plans from our editorial team on the same part of the country.';
        }
        $out .= '<p class="text-slate-600 mb-6 leading-relaxed max-w-3xl">' . $this->e($intro) . '</p>';

        $n = count(array_filter($items, fn ($i) => trim((string) ($i['title'] ?? '')) !== '' && trim((string) ($i['url'] ?? '')) !== ''));
        $cols = $n >= 3 ? 'md:grid-cols-2 lg:grid-cols-3' : ($n === 2 ? 'md:grid-cols-2' : 'max-w-xl');
        $out .= '<div class="grid grid-cols-1 ' . $cols . ' gap-5">';
        foreach ($items as $item) {
            $title = trim((string) ($item['title'] ?? ''));
            $url = trim((string) ($item['url'] ?? ''));
            if ($title === '' || $url === '') continue;
            $cover = trim((string) ($item['cover'] ?? ''));
            $excerpt = trim((string) ($item['excerpt'] ?? ''));
            $eyebrow = trim((string) ($item['eyebrow'] ?? ''));
            $meta = trim((string) ($item['meta'] ?? ''));

            $hero = $cover !== ''
                ? '<div class="relative aspect-[16/9] overflow-hidden bg-slate-100">'
                    . '<img src="' . $this->e($this->normalizeMediaUrl($cover)) . '" alt="' . $this->e($title)
                    . '" class="absolute inset-0 w-full h-full object-cover group-hover:scale-105 transition duration-500" loading="lazy">'
                    . '</div>'
                : '<div class="aspect-[16/9] bg-gradient-to-br from-amber-50 to-slate-100"></div>';

            $external = !str_starts_with($url, '/');
            $rel = $external ? ' rel="noopener nofollow" target="_blank"' : '';
            $out .= '<a href="' . $this->e($url) . '"' . $rel
                . ' class="rg-rel-card group rounded-xl border border-slate-200 bg-white overflow-hidden transition hover:shadow-lg hover:-translate-y-px flex flex-col">'
                . $hero
                . '<div class="p-5 flex-1 flex flex-col">'
                . ($eyebrow ? '<div class="text-[10px] uppercase tracking-wider font-bold text-amber-700 mb-2">' . $this->e($eyebrow) . '</div>' : '')
                . '<h3 class="font-bold text-slate-900 text-base leading-snug mb-2 group-hover:text-emerald-700 transition">' . $this->e($title) . '</h3>'
                . ($excerpt !== '' ? '<p class="text-sm text-slate-600 leading-relaxed m-0 flex-1">' . $this->e($excerpt) . '</p>' : '')
                . ($meta !== '' ? '<div class="text-[11px] text-slate-400 mt-3 pt-3 border-t border-slate-100">' . $this->e($meta) . '</div>' : '')
                . '</div></a>';
        }
        $out .= '</div></section>';
        return $out;
    }

    /**
     * Search blog posts whose `tags` column (comma-separated string)
     * matches any of the provided area keywords. Scoring is a sum of
     * keyword hits per post, ties broken by published_at DESC so fresh
     * content surfaces. Falls back to recent posts overall when no
     * matches exist so the section never renders empty.
     */
    private function fetchRelatedBlogs(array $keywords, int $max): array
    {
        $keywords = array_values(array_filter(array_map('trim', $keywords), fn ($k) => $k !== ''));
        if (!$keywords) return [];

        $query = DB::table('rg_blog_posts')->where('status', 'published');
        $query->where(function ($q) use ($keywords) {
            foreach ($keywords as $k) {
                $q->orWhere('tags', 'like', '%' . $k . '%');
            }
        });
        $posts = $query
            ->orderByDesc('published_at')
            ->limit($max * 3)  // overscan then rerank by hit-count
            ->get(['title', 'slug', 'excerpt', 'cover_path', 'tags', 'published_at']);

        // Rerank by match count.
        $scored = [];
        foreach ($posts as $post) {
            $hay = strtolower((string) $post->tags);
            $score = 0;
            $matchedTag = '';
            foreach ($keywords as $k) {
                if (str_contains($hay, strtolower($k))) {
                    $score++;
                    if ($matchedTag === '') $matchedTag = $k;
                }
            }
            if ($score > 0) {
                $scored[] = ['score' => $score, 'post' => $post, 'tag' => $matchedTag];
            }
        }
        usort($scored, function ($a, $b) {
            if ($a['score'] !== $b['score']) return $b['score'] <=> $a['score'];
            return strcmp((string) $b['post']->published_at, (string) $a['post']->published_at);
        });
        $scored = array_slice($scored, 0, $max);

        // Fallback: nothing matched — pull recent published posts so the
        // section still renders something useful.
        if (!$scored) {
            // the header's "Trending now" cards are on every page: skip posts that use one of their photos as cover
            $headerPhotos = [];
            try {
                foreach (array_slice(app(\App\Services\HomeShowcase::class)->data()['trending'] ?? [], 0, 4) as $t) {
                    if (!empty($t['image'])) $headerPhotos[\App\Support\GuideHtml::photoId((string) $t['image'])] = true;
                }
            } catch (\Throwable $e) {
                $headerPhotos = [];
            }
            $recent = DB::table('rg_blog_posts')
                ->where('status', 'published')
                ->orderByDesc('published_at')
                ->limit($max + 4)
                ->get(['title', 'slug', 'excerpt', 'cover_path', 'tags', 'published_at']);
            foreach ($recent as $r) {
                if (count($scored) >= $max) break;
                if ($r->cover_path && isset($headerPhotos[\App\Support\GuideHtml::photoId('/storage/' . ltrim($r->cover_path, '/'))])) continue;
                $tag = explode(',', (string) $r->tags)[0] ?? '';
                $scored[] = ['post' => $r, 'tag' => trim($tag), 'fallback' => true];
            }
        }

        $items = [];
        foreach ($scored as $row) {
            $post = $row['post'];
            $items[] = [
                'title' => $post->title,
                'url' => '/blog/' . $post->slug,
                'cover' => $post->cover_path ? '/storage/' . ltrim($post->cover_path, '/') : '',
                'excerpt' => $post->excerpt ? mb_strimwidth($post->excerpt, 0, 160, '…', 'UTF-8') : '',
                'eyebrow' => $row['tag'] ?? '',
                // Published date hidden per editorial direction so
                // evergreen pieces don't look stale. Leaving the field
                // wired into the payload as an empty string keeps the
                // shape stable for admins who might re-enable it.
                'meta' => '',
                // no tag matched: recent posts from anywhere, so the band must not call them reads on this area
                'fallback' => !empty($row['fallback']),
            ];
        }
        return $items;
    }

    /**
     * Vertical list variant of quick_facts. Designed for destination
     * pages where the facts (travel time, best season, local rules) are
     * each a full sentence — reads better as a scannable list with the
     * icon + eyebrow on one column and the prose on the other, than as
     * a 4-up grid where the prose gets truncated.
     *
     * Payload shape mirrors quick_facts: `cards[]` of
     * { icon, color, label, big, detail } — so existing quick_facts
     * payloads migrate to facts_list by changing block_type only.
     */
    private function factsList(array $p): string
    {
        $cards = $p['cards'] ?? [];
        if (!$cards) return '';
        $out = '';
        if (!empty($p['heading'])) {
            $out .= '<h2 class="text-2xl font-bold text-slate-900 mt-10 mb-4">' . $this->e($p['heading']) . '</h2>';
        }
        // data-rg-masonry: a short fact card does not stretch to its taller neighbour
        $out .= '<div class="not-prose my-8 grid grid-cols-1 sm:grid-cols-2 gap-3" data-rg-masonry>';
        foreach ($cards as $card) {
            $c = $this->toneHex($card['color'] ?? 'blue');
            $label = $this->e($card['label'] ?? '');
            $big = $this->e($card['big'] ?? '');
            $detail = $this->e($card['detail'] ?? '');
            $out .= '<div class="rg-fact rg-fact--row" style="--c:' . $c . '">'
                . '<span class="rg-fact__ico">' . $this->quickFactIconSvg($card['icon'] ?? 'info') . '</span>'
                . '<div class="min-w-0">'
                . ($label !== '' ? '<p class="rg-fact__label">' . $label . '</p>' : '')
                . ($big !== '' ? '<p class="rg-fact__big">' . $big . '</p>' : '')
                . ($detail !== '' ? '<p class="rg-fact__detail">' . $detail . '</p>' : '')
                . '</div></div>';
        }
        return $out . '</div>';
    }

    /**
     * Researched origin / history of a venue or district. Renders as a
     * parchment-toned framed section with a small "Local history"
     * eyebrow, an H2 headline, and multi-paragraph body. Authored from
     * web-sourced facts (NOT invented prose) — gives the page real
     * E-E-A-T context and helps the search engines distinguish this
     * page from the templated competition.
     *
     * Payload shape: { eyebrow, heading, body, founded, citation_label,
     * citation_url }. Body is blank-line separated paragraphs, same
     * convention as text_section. founded is an optional single-word
     * year shown as a small chip next to the heading.
     */
    private function placeHistory(array $p): string
    {
        $heading = trim((string) ($p['heading'] ?? ''));
        $body = trim((string) ($p['body'] ?? ''));
        if ($heading === '' && $body === '') return '';

        $eyebrow = $this->e($p['eyebrow'] ?? 'Local history');
        $founded = trim((string) ($p['founded'] ?? ''));
        $citationLabel = trim((string) ($p['citation_label'] ?? ''));
        $citationUrl = trim((string) ($p['citation_url'] ?? ''));

        $out = '<section class="gh-history not-prose"><div class="gh-history__rail" aria-hidden="true"></div><div class="gh-history__body">';
        $out .= '<p class="gh-eyebrow">' . $eyebrow . ($founded !== '' ? '<span class="gh-history__since">Since ' . $this->e($founded) . '</span>' : '') . '</p>';
        if ($heading !== '') $out .= '<h2 class="gh-history__title">' . $this->e($heading) . '</h2>';
        $i = 0;
        foreach (preg_split('~\n\s*\n+~', $body) ?: [] as $chunk) {
            $chunk = trim($chunk);
            if ($chunk === '') continue;
            $out .= '<p class="gh-p' . ($i++ === 0 ? ' gh-p--lead' : '') . '">' . $this->e($chunk) . '</p>';
        }
        if ($citationLabel !== '') {
            $out .= '<p class="gh-history__source">Source: ' . ($citationUrl !== ''
                ? '<a href="' . $this->e($citationUrl) . '" rel="noopener nofollow" target="_blank">' . $this->e($citationLabel) . '</a>'
                : $this->e($citationLabel)) . '</p>';
        }
        return $out . '</div></section>';
    }

    /**
     * "Foods to try in <Place>" card grid. Each item lists an actual
     * dish — not a restaurant — so the per-destination food culture
     * surfaces as a researched gallery instead of being buried inside
     * prose blocks. Items: { name, where, blurb, image }.
     */
    private function foodsToTry(array $p): string
    {
        $items = array_values(array_filter($p['items'] ?? [], fn ($i) => trim((string) ($i['name'] ?? '')) !== ''));
        if (!$items) return '';
        $heading = $this->e($p['heading'] ?? 'Foods to try');
        $intro = $this->e($p['intro'] ?? '');

        $out = '<section class="rg-foods not-prose my-12">';
        $out .= '<p class="pk-eyebrow">Eat like a local</p>';
        $out .= '<h2 class="text-2xl md:text-3xl font-bold text-slate-900 mb-2">' . $heading . '</h2>';
        if ($intro !== '') $out .= '<p class="rg-foods__intro">' . $intro . '</p>';
        $out .= '<div class="rg-foods__grid grid grid-cols-1 sm:grid-cols-2 gap-4 mt-6">';
        // every dish card has a photo: the item's own, the checked photo, or the same dish's
        // photo on the food hub (once per page); a dish with no photo at all is left out
        foreach ($items as $k => $item) {
            $img = trim((string) ($item['image'] ?? ''));
            if ($img === '' || !\App\Support\GuideHtml::usable($img)) $img = \App\Support\GuideHtml::dishPhoto((string) $item['name']);
            if ($img !== '' && !\App\Support\GuideHtml::claim($img)) $img = '';
            $items[$k]['_img'] = $img;
        }
        $items = array_values(array_filter($items, fn ($i) => $i['_img'] !== ''));
        if (!$items) return '';
        $textNo = 0;
        foreach ($items as $n => $item) {
            $name = $this->e(trim((string) $item['name']));
            $where = $this->e($item['where'] ?? '');
            $blurb = $this->e($item['blurb'] ?? '');
            $img = $item['_img'];
            if ($img === '') $textNo++;
            $out .= '<article class="rg-food' . ($img === '' ? ' rg-food--text' : '') . '">';
            if ($img !== '') {
                $out .= '<span class="rg-food__img"><img src="' . $this->e($this->normalizeMediaUrl($img)) . '" alt="' . $name . '" loading="lazy"></span>';
            }
            $out .= '<div class="rg-food__body">'
                . ($img === '' ? '<span class="rg-food__num">' . str_pad((string) $textNo, 2, '0', STR_PAD_LEFT) . '</span>' : '')
                . '<h3 class="rg-food__name">' . $name . '</h3>'
                . ($where !== '' ? '<p class="rg-food__where"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 21s-7-7.5-7-13a7 7 0 0 1 14 0c0 5.5-7 13-7 13z"/><circle cx="12" cy="8" r="2.5"/></svg>' . $where . '</p>' : '')
                . ($blurb !== '' ? '<p class="rg-food__blurb">' . $blurb . '</p>' : '')
                . '</div></article>';
        }
        return $out . '</div></section>';
    }

    /* ============================================================
     * /destinations page custom block types
     * ============================================================
     * The three blocks below reproduce the /destinations page's
     * three distinct sections and make each one a builder element:
     *
     *   1. dest_hero_search    — top hero with breadcrumb, title,
     *                            stats pills, and powerful typeahead
     *                            search (filter tabs + popular chips
     *                            + grouped result panel + fuzzy
     *                            match + mark highlighting + keyboard
     *                            nav).
     *   2. dest_featured_slider — "Tourist spots worth the trip"
     *                            Splide carousel of featured items.
     *   3. dest_region_clusters — "Jump to region" sticky pill nav
     *                            + cluster grid of keyword cards by
     *                            region.
     *
     * Each block reads its live data from $context, which
     * DestinationsController passes via the static-page block
     * renderer.
     * ============================================================ */

    /**
     * dest_hero_search — top hero with breadcrumb, title, stats
     * pills, and TripAdvisor-style typeahead search. Self-contained
     * (full CSS + JS inline).
     *
     * Payload:
     *   eyebrow              → small uppercase chip above title
     *   title                → H1 with {{accent}}…{{/accent}} markers
     *                          around the colored portion
     *   accent               → slate|amber|brand|emerald|rose|violet|teal
     *   paragraphs           → array of intro paragraphs (or string
     *                          with blank-line separators)
     *   bg_gradient          → none|amber-rose|brand-emerald|
     *                          rose-amber|violet-teal|teal-emerald
     *   breadcrumbs          → [{label, url}] (last item unlinked)
     *   stats_pills          → [{label, value, value_source}]
     *                          value_source: literal | stats.{key} |
     *                                        context.{key}.count
     *   search_placeholder
     *   search_tabs          → [{value, label}]
     *   search_chips         → string[]
     *   search_labels_json   → JSON string: {type:groupLabel}
     *   search_empty_hint
     *
     * Context (set by DestinationsController):
     *   stats              → ['total_destinations','total_regions','top_volume']
     *   searchIndex        → flat JSON for the typeahead
     */
    private function destHeroSearch(array $p, array $context): string
    {
        // Normalize JSON-textarea fields. The mother builder stores
        // breadcrumbs / stats_pills / search_tabs / search_chips as
        // raw JSON strings (textarea values) — coerce back to arrays
        // here so render code doesn't have to branch on type.
        foreach (['breadcrumbs', 'stats_pills', 'search_tabs', 'search_chips', 'paragraphs'] as $jsonField) {
            if (isset($p[$jsonField]) && is_string($p[$jsonField])) {
                $trimmed = trim($p[$jsonField]);
                if ($trimmed !== '' && ($trimmed[0] === '[' || $trimmed[0] === '{')) {
                    $decoded = json_decode($trimmed, true);
                    if (is_array($decoded)) $p[$jsonField] = $decoded;
                }
            }
        }

        $eyebrow = $this->e(trim($p['eyebrow'] ?? ''));
        $title = trim($p['title'] ?? '');
        $accent = in_array($p['accent'] ?? 'brand', ['slate', 'amber', 'brand', 'emerald', 'rose', 'violet', 'teal'], true)
            ? $p['accent'] : 'brand';
        $accentTextMap = [
            'slate' => 'text-slate-700',
            'amber' => 'text-amber-700',
            'brand' => 'text-blue-700',
            'emerald' => 'text-emerald-700',
            'rose' => 'text-rose-700',
            'violet' => 'text-violet-700',
            'teal' => 'text-teal-700',
        ];
        $accentText = $accentTextMap[$accent];

        $paragraphs = $p['paragraphs'] ?? [];
        if (is_string($paragraphs)) $paragraphs = array_filter(preg_split('/\n\n+/', $paragraphs));

        $bgGradient = $p['bg_gradient'] ?? 'brand-emerald';
        $bgClass = [
            'none' => '',
            'amber-rose' => 'bg-gradient-to-br from-amber-50 via-white to-rose-50',
            'brand-emerald' => 'bg-gradient-to-br from-blue-50 via-white to-emerald-50',
            'rose-amber' => 'bg-gradient-to-br from-rose-50 via-white to-amber-50',
            'violet-teal' => 'bg-gradient-to-br from-violet-50 via-white to-teal-50',
            'teal-emerald' => 'bg-gradient-to-br from-teal-50 via-white to-emerald-50',
        ][$bgGradient] ?? '';

        // Title rendering with {{accent}}…{{/accent}} support. The accent
        // portion renders in the Tahu brush script (brand red) to match the
        // region cluster pages, instead of a flat coloured word.
        $tahu = '<span class="font-brand" style="color:#c0392b;font-weight:400;font-size:1.6em;line-height:1.05;display:inline-block;vertical-align:baseline;margin-top:.1em">';
        $titleHtml = '';
        if (preg_match('/(.*?)\{\{accent\}\}(.+?)\{\{\/accent\}\}(.*)/s', $title, $m)) {
            // The accent (Tahu) phrase drops onto its own line beneath the
            // sans lead-in.
            $titleHtml = $this->e(trim($m[1]))
                . ($m[1] !== '' ? '<br>' : '')
                . $tahu . $this->e(trim($m[2])) . '</span>'
                . ($m[3] !== '' ? ' ' : '')
                . $this->e(trim($m[3]));
        } else {
            $titleHtml = $this->e($title);
        }

        // Breadcrumb
        $breadcrumbHtml = '';
        $breadcrumbs = $p['breadcrumbs'] ?? [];
        if (is_array($breadcrumbs) && !empty($breadcrumbs)) {
            $crumbs = [];
            $n = count($breadcrumbs);
            foreach ($breadcrumbs as $i => $b) {
                $label = $this->e((string) ($b['label'] ?? ''));
                $url = trim((string) ($b['url'] ?? ''));
                if ($label === '') continue;
                if ($i < $n - 1 && $url !== '') {
                    $crumbs[] = '<a href="' . $this->e($url) . '" class="hover:text-slate-700">' . $label . '</a>';
                } else {
                    $crumbs[] = '<span class="text-slate-700">' . $label . '</span>';
                }
            }
            $breadcrumbHtml = '<nav class="text-sm text-slate-500 mb-4">' . implode('<span class="mx-2">/</span>', $crumbs) . '</nav>';
        }

        // Stats pills
        $statsHtml = '';
        $pills = $p['stats_pills'] ?? [];
        if (is_array($pills) && !empty($pills)) {
            $statsHtml = '<div class="flex flex-wrap gap-3 mt-6 justify-center">';
            foreach ($pills as $pill) {
                $label = $this->e((string) ($pill['label'] ?? ''));
                $valueSource = (string) ($pill['value_source'] ?? 'literal');
                $value = $this->resolveStatValueSimple($pill, $valueSource, $context);
                // a counted stat of zero ("0 featured restaurants") says nothing: leave the pill out
                if ($value === null || ($valueSource !== 'literal' && preg_replace('~[^0-9]~', '', (string) $value) !== '' && (int) preg_replace('~[^0-9]~', '', (string) $value) === 0)) continue;
                $statsHtml .= '<div class="px-4 py-2 rounded-full bg-white border border-slate-200 text-sm">'
                    . '<span class="font-bold ' . $accentText . '">' . $this->e($value) . '</span> '
                    . '<span class="text-slate-600">' . $label . '</span></div>';
            }
            $statsHtml .= '</div>';
        }

        // Typeahead search
        $searchHtml = $this->renderTypeaheadInline($p, $context, $accent);

        // Full-bleed hero: matches the original destinations layout
        // where the gradient section spans the full viewport width
        // and the content inside is constrained to max-w-7xl. The
        // .rg-dest-hero--bleed class uses vw-based negative margins
        // to break out of any parent container (the blocks view
        // wraps blocks in max-w-7xl mx-auto, so this breaks out).
        // Optional faded background photo. A strong white scrim keeps the
        // dark hero text + search box readable; the gradient class is
        // dropped when an image is set (image + scrim become the backdrop).
        $bgImage = trim((string) ($p['background_image'] ?? ''));
        $bgImageUrl = $bgImage !== '' ? ((str_starts_with($bgImage, 'http') || str_starts_with($bgImage, '/')) ? $bgImage : '/storage/' . ltrim($bgImage, '/')) : '';
        $secBg = '';
        // Dark immersive photo treatment (site-wide hero style); payload
        // hero_style = "light" keeps the old white-washed photo.
        $darkHero = $bgImageUrl !== '' && ($p['hero_style'] ?? 'immersive') !== 'light';
        if ($bgImageUrl !== '') {
            $scrim = $darkHero ? self::HERO_SCRIM : 'linear-gradient(rgba(255,255,255,.84),rgba(255,255,255,.92))';
            $secBg = ' style="background-image:' . $scrim . ',url(\'' . $this->e($bgImageUrl) . '\');background-size:cover;background-position:center"';
        }
        $out = '<section class="rg-dest-hero rg-dest-hero--bleed ' . ($bgImageUrl !== '' ? '' : $bgClass) . ($darkHero ? ' rg-hero-dark' : '') . ' -mt-8"' . $secBg . '>';
        $out .= '<style>.rg-dest-hero--bleed{margin-left:calc(50% - 50vw);margin-right:calc(50% - 50vw);width:100vw;max-width:100vw}</style>';
        $out .= '<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 md:py-16 text-center">';
        $out .= $breadcrumbHtml;
        if ($eyebrow !== '') {
            $out .= '<div class="rg-hero-lede text-[11px] uppercase tracking-[0.2em] font-bold ' . $accentText . ' mb-3">' . $eyebrow . '</div>';
        }
        if ($titleHtml !== '') {
            $out .= '<h1 class="text-4xl md:text-5xl font-extrabold text-slate-900 leading-[1.1] mb-4 max-w-4xl mx-auto capitalize">' . $titleHtml . '</h1>';
        }
        if (!empty($paragraphs)) {
            $out .= '<div class="rg-hero-lede text-lg text-slate-600 max-w-3xl mx-auto space-y-3 [&_p]:m-0">';
            foreach ($paragraphs as $para) {
                $para = trim((string) $para);
                if ($para === '') continue;
                $out .= '<p>' . $this->e($para) . '</p>';
            }
            $out .= '</div>';
        }
        $out .= $statsHtml;
        $out .= $searchHtml;
        $out .= '</div></section>';
        return $out;
    }

    /**
     * Internal helper: render the typeahead search shell + CSS + JS
     * for use inside dest_hero_search. Inlined here instead of a
     * separate block so the search sits visually inside the hero
     * (the user spec'd them as one block).
     */
    private function renderTypeaheadInline(array $p, array $context, string $accent): string
    {
        $searchIndex = $context['searchIndex'] ?? [];
        if (is_object($searchIndex) && method_exists($searchIndex, 'toArray')) {
            $searchIndex = $searchIndex->toArray();
        }

        $placeholder = $this->e($p['search_placeholder'] ?? 'Where to? Try Cebu, Palawan, or Mayon');
        $boxId = 'rg-dest-ts-' . substr(md5(json_encode([$placeholder])), 0, 6);
        $dataId = $boxId . '-data';
        $panelId = $boxId . '-panel';

        $tabs = $p['search_tabs'] ?? [
            ['value' => 'all', 'label' => 'All'],
            ['value' => 'region', 'label' => 'Regions'],
            ['value' => 'destination', 'label' => 'Destinations'],
            ['value' => 'spot', 'label' => 'Tourist spots'],
        ];
        if (!is_array($tabs)) $tabs = [];

        $chips = $p['search_chips'] ?? ['Cebu', 'Palawan', 'Tagaytay', 'La Union', 'Boracay', 'Bicol'];
        if (!is_array($chips)) $chips = [];

        $labelsJson = $p['search_labels_json'] ?? '{"region":"Regions","destination":"Destinations","spot":"Tourist spots"}';
        if (is_array($labelsJson)) $labelsJson = json_encode($labelsJson);

        $emptyHint = $this->e($p['search_empty_hint'] ?? 'Try a region, a destination, or a spot name.');

        // Accent color drives focus + submit + chip hover
        $accentHex = [
            'brand' => '#2980b9', 'amber' => '#d97706', 'emerald' => '#059669',
            'rose' => '#c0392b', 'violet' => '#7c3aed', 'teal' => '#0d9488',
            'slate' => '#475569',
        ][$accent] ?? '#2980b9';

        // margin: 2.5rem auto 0 → centers the search bar within the
        // hero (matches the original /destinations layout). Without
        // auto margins the bar sits left-aligned under the H1.
        //
        // z-index sits at 10 (below the sticky site header which is
        // z-50). The result panel below uses z-20 — still above page
        // content but below the nav so the brand + utility links
        // never get covered when the typeahead is open.
        $out = '<div class="rg-dest-ts ' . $accent . '" data-rg-search style="margin:2.5rem auto 0;max-width:920px;width:100%;position:relative;z-index:10;text-align:left;">';

        // Filter tabs
        $out .= '<div class="rg-dest-ts__tabs" role="tablist">';
        foreach ($tabs as $i => $tab) {
            $val = $this->e((string) ($tab['value'] ?? 'all'));
            $lab = $this->e((string) ($tab['label'] ?? ''));
            $active = $i === 0 ? ' is-active' : '';
            $sel = $i === 0 ? 'true' : 'false';
            $out .= '<button type="button" class="rg-dest-ts__tab' . $active . '" role="tab" aria-selected="' . $sel . '" data-rg-filter="' . $val . '">' . $lab . '</button>';
        }
        $out .= '</div>';

        // Core input + panel
        $out .= '<div class="rg-dest-ts__core">';
        $out .= '<div class="rg-dest-ts__shell">';
        $out .= '<input id="' . $boxId . '" type="search" class="rg-dest-ts__input" placeholder="' . $placeholder . '" autocomplete="off" spellcheck="false" role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="' . $panelId . '">';
        $out .= '<button type="button" class="rg-dest-ts__clear" aria-label="Clear" hidden>'
            . '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round"><path d="M6 6l12 12M18 6 6 18"/></svg>'
            . '</button>';
        $out .= '<button type="button" class="rg-dest-ts__submit" aria-label="Search">'
            . '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>'
            . '</button>';
        $out .= '</div>';
        $out .= '<div class="rg-dest-ts__panel" id="' . $panelId . '" role="listbox" hidden></div>';
        $out .= '</div>';

        // Popular chips
        if (!empty($chips)) {
            $out .= '<div class="rg-dest-ts__chips" aria-hidden="true"><span>Popular:</span>';
            foreach ($chips as $chip) {
                $cval = $this->e((string) $chip);
                $out .= '<button type="button" class="rg-dest-ts__chip" data-rg-quick="' . $cval . '">' . $cval . '</button>';
            }
            $out .= '</div>';
        }
        $out .= '</div>';

        // CSS — accent-color-aware via CSS custom property
        $out .= '<style>'
            . '.rg-dest-ts{--rg-acc:' . $accentHex . '}'
            . '.rg-dest-ts__tabs{display:flex;flex-wrap:wrap;justify-content:center;gap:.5rem;margin-bottom:1.25rem}'
            . '.rg-dest-ts__tab{display:inline-flex;align-items:center;gap:.5rem;padding:.6rem 1.1rem;background:#fff;border:1.5px solid #e2e8f0;border-radius:999px;font-size:.875rem;font-weight:600;color:#475569;cursor:pointer;transition:all .15s ease}'
            . '.rg-dest-ts__tab:hover{border-color:#94a3b8;color:#0f172a;transform:translateY(-1px)}'
            . '.rg-dest-ts__tab.is-active{background:#0f172a;border-color:#0f172a;color:#fff;box-shadow:0 6px 14px -4px rgba(15,23,42,.35)}'
            . '@media(min-width:768px){.rg-dest-ts__tab{padding:.7rem 1.35rem;font-size:.95rem}}'
            . '.rg-dest-ts__core{position:relative}'
            . '.rg-dest-ts__shell{position:relative;display:flex;align-items:center;background:#fff;border:2px solid #0f172a;border-radius:999px;padding:.45rem .45rem .45rem 1.6rem;transition:border-color .18s ease}'
            . '@media(min-width:768px){.rg-dest-ts__shell{padding:.55rem .55rem .55rem 2.25rem}}'
            . '.rg-dest-ts__shell:focus-within{border-color:var(--rg-acc)}'
            . '.rg-dest-ts__input{flex:1 1 auto;min-width:0;background:transparent!important;border:0!important;outline:0!important;box-shadow:none!important;font-size:1.05rem;line-height:1.25;color:#0f172a;padding:.95rem .5rem .95rem 0;font-weight:500}'
            . '@media(min-width:768px){.rg-dest-ts__input{font-size:1.4rem;padding:1.15rem .5rem 1.15rem 0}}'
            . '.rg-dest-ts__input::placeholder{color:#94a3b8;font-weight:400}'
            . '.rg-dest-ts__input::-webkit-search-cancel-button{display:none!important;-webkit-appearance:none!important}'
            . '.rg-dest-ts__clear{flex:0 0 auto;width:2.4rem;height:2.4rem;border-radius:999px;background:#f1f5f9;color:#475569;border:0;cursor:pointer;display:flex;align-items:center;justify-content:center;margin-right:.55rem;transition:all .15s ease}'
            // hidden attribute must beat the display:flex above —
            // otherwise the X shows on load before any input.
            . '.rg-dest-ts__clear[hidden]{display:none!important}'
            . '.rg-dest-ts__clear svg{width:.95rem;height:.95rem}'
            . '.rg-dest-ts__clear:hover{background:#e2e8f0;color:#0f172a}'
            . '.rg-dest-ts__submit{flex:0 0 auto;width:3.4rem;height:3.4rem;border-radius:999px;background:#0f172a;color:#fff;border:0;cursor:pointer;display:flex;align-items:center;justify-content:center;transition:all .18s ease}'
            . '@media(min-width:768px){.rg-dest-ts__submit{width:4rem;height:4rem}}'
            . '.rg-dest-ts__submit svg{width:1.45rem;height:1.45rem}'
            . '@media(min-width:768px){.rg-dest-ts__submit svg{width:1.6rem;height:1.6rem}}'
            . '.rg-dest-ts__submit:hover{background:var(--rg-acc);transform:scale(1.06)}'
            . '.rg-dest-ts__chips{display:flex;flex-wrap:wrap;align-items:center;justify-content:center;gap:.45rem;margin-top:1.1rem;font-size:.8rem;color:#64748b}'
            . '.rg-dest-ts__chips>span{font-weight:700;letter-spacing:.02em;margin-right:.25rem}'
            . '.rg-dest-ts__chip{background:rgba(255,255,255,.85);border:1.5px solid #e2e8f0;color:#334155;padding:.4rem .9rem;border-radius:999px;font-size:.8rem;font-weight:600;cursor:pointer;transition:all .15s ease}'
            . '.rg-dest-ts__chip:hover{background:var(--rg-acc);border-color:var(--rg-acc);color:#fff;transform:translateY(-1px)}'
            . '.rg-dest-ts__panel{position:absolute;top:calc(100% + .75rem);left:0;right:0;max-height:32rem;overflow-y:auto;background:#fff;border:1px solid #e2e8f0;border-radius:1.25rem;box-shadow:0 30px 70px -20px rgba(15,23,42,.3),0 10px 24px -8px rgba(15,23,42,.15);padding:.6rem;z-index:20;animation:rgDestTsFade .18s ease-out}'
            . '@keyframes rgDestTsFade{from{opacity:0;transform:translateY(-6px)}to{opacity:1;transform:translateY(0)}}'
            . '.rg-dest-ts__group-label{font-size:.7rem;font-weight:800;letter-spacing:.16em;text-transform:uppercase;color:#94a3b8;padding:.75rem 1rem .4rem}'
            . '.rg-dest-ts__opt{display:flex;align-items:center;gap:1rem;padding:.8rem 1rem;border-radius:.85rem;cursor:pointer;text-decoration:none;color:inherit;transition:background .12s ease}'
            . '.rg-dest-ts__opt:hover,.rg-dest-ts__opt.is-active{background:color-mix(in srgb,var(--rg-acc) 8%,transparent)}'
            . '.rg-dest-ts__opt-thumb{flex:0 0 auto;width:3rem;height:3rem;border-radius:.7rem;background:color-mix(in srgb,var(--rg-acc) 10%,transparent);color:var(--rg-acc);display:flex;align-items:center;justify-content:center;overflow:hidden}'
            . '.rg-dest-ts__opt-thumb svg{width:1.35rem;height:1.35rem}'
            . '.rg-dest-ts__opt-body{flex:1 1 auto;min-width:0;display:flex;flex-direction:column;gap:.2rem}'
            . '.rg-dest-ts__opt-label{display:block;font-size:1rem;font-weight:700;color:#0f172a;text-transform:capitalize;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}'
            . '.rg-dest-ts__opt-label mark{background:rgba(252,211,77,.55);color:inherit;padding:0 .12em;border-radius:.25em}'
            . '.rg-dest-ts__opt-sub{display:block;font-size:.78rem;color:#64748b}'
            . '.rg-dest-ts__opt-chip{flex:0 0 auto;font-size:.7rem;text-transform:uppercase;letter-spacing:.06em;font-weight:700;color:#64748b;background:#f1f5f9;padding:.2rem .55rem;border-radius:999px}'
            . '.rg-dest-ts__opt-arrow{flex:0 0 auto;color:#cbd5e1;width:1rem;height:1rem}'
            . '.rg-dest-ts__empty{padding:2rem 1.5rem;text-align:center;color:#64748b;font-size:.95rem;line-height:1.45}'
            . '</style>';

        // JSON data + JS
        $out .= '<script id="' . $dataId . '" type="application/json">' . json_encode($searchIndex, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . '</script>';

        $emptyHintJs = json_encode($emptyHint);
        $labelsJsonJs = $labelsJson;
        $boxIdJs = json_encode($boxId);
        $dataIdJs = json_encode($dataId);

        $out .= '<script>(function(){'
            . 'var input=document.getElementById(' . $boxIdJs . ');'
            . 'if(!input)return;'
            . 'var root=input.closest("[data-rg-search]");'
            . 'var panel=root.querySelector(".rg-dest-ts__panel");'
            . 'var clearBtn=root.querySelector(".rg-dest-ts__clear");'
            . 'var chips=root.querySelectorAll(".rg-dest-ts__chip");'
            . 'var tabs=root.querySelectorAll(".rg-dest-ts__tab");'
            . 'var submitBtn=root.querySelector(".rg-dest-ts__submit");'
            . 'var dataEl=document.getElementById(' . $dataIdJs . ');'
            . 'var index=[];try{index=JSON.parse(dataEl.textContent)}catch(e){index=[]}'
            . 'var LABELS=' . $labelsJsonJs . ';'
            . 'var EMPTY=' . $emptyHintJs . ';'
            . 'var results=[],activeIdx=-1,debounceId=0,currentFilter="all";'
            . 'function esc(s){return String(s).replace(/[&<>"\']/g,function(c){return{"&":"&amp;","<":"&lt;",">":"&gt;","\"":"&quot;","\'":"&#39;"}[c]})}'
            . 'function escRe(s){return s.replace(/[.*+?^${}()|[\\]\\\\]/g,"\\\\$&")}'
            . 'function hl(t,toks){var o=esc(t);for(var i=0;i<toks.length;i++){if(!toks[i])continue;var r=new RegExp("("+escRe(toks[i])+")","gi");o=o.replace(r,"<mark>$1</mark>")}return o}'
            . 'function scoreItem(it,q,toks){var h=(it.haystack||it.label||"").toLowerCase();if(h.indexOf(q)===0)return 1000;if(new RegExp("\\\\b"+escRe(q)).test(h))return 800;if(toks.every(function(t){return h.indexOf(t)!==-1}))return 500;if(h.indexOf(q)!==-1)return 300;return 0}'
            . 'function doSearch(q){var ql=q.toLowerCase().trim();if(!ql)return[];var toks=ql.split(/\\s+/).filter(Boolean);var scored=[];for(var i=0;i<index.length;i++){var it=index[i];if(currentFilter!=="all"&&it.type!==currentFilter)continue;var s=scoreItem(it,ql,toks);if(s>0)scored.push({it:it,s:s})}scored.sort(function(a,b){return(b.s-a.s)||((b.it.volume||0)-(a.it.volume||0))});return scored.slice(0,12).map(function(r){return r.it})}'
            . 'function iconFor(type,hasImage){if(hasImage)return"";if(type==="region")return\'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 7l6-3 6 3 6-3v13l-6 3-6-3-6 3z"/><path d="M9 4v13M15 7v13"/></svg>\';if(type==="restaurant")return\'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M8 3v8m0 0v10M5 3v6a3 3 0 0 0 3 3"/><path d="M16 3v18M19 3v6a3 3 0 0 1-3 3"/></svg>\';if(type==="spot")return\'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="10" r="3"/><path d="M12 2a8 8 0 0 0-8 8c0 5.5 8 12 8 12s8-6.5 8-12a8 8 0 0 0-8-8z"/></svg>\';return\'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><circle cx="12" cy="12" r="8"/></svg>\'}'
            . 'function thumbStyleFor(item){if(!item.image)return"";var u=String(item.image).replace(/\'/g,"%27").replace(/"/g,"%22");return\' style="background-image:url(\\\'\'+u+\'\\\');background-size:cover;background-position:center;background-repeat:no-repeat"\'}'
            . 'function render(q){if(!results.length){panel.innerHTML=\'<div class="rg-dest-ts__empty">No matches for <strong>"\'+esc(q)+\'"</strong>.<br>\'+esc(EMPTY)+\'</div>\';panel.hidden=false;input.setAttribute("aria-expanded","true");return}var toks=q.toLowerCase().trim().split(/\\s+/).filter(Boolean);var parts=[],lastType=null,optIdx=0;for(var i=0;i<results.length;i++){var it=results[i];if(it.type!==lastType){parts.push(\'<div class="rg-dest-ts__group-label">\'+esc(LABELS[it.type]||it.type)+\'</div>\');lastType=it.type}parts.push(\'<a class="rg-dest-ts__opt" role="option" data-type="\'+esc(it.type)+\'" data-idx="\'+optIdx+\'" href="\'+esc(it.url)+\'"><span class="rg-dest-ts__opt-thumb"\'+thumbStyleFor(it)+\'>\'+iconFor(it.type,!!it.image)+\'</span><span class="rg-dest-ts__opt-body"><span class="rg-dest-ts__opt-label">\'+hl(it.label||"",toks)+\'</span>\'+(it.sub?\'<span class="rg-dest-ts__opt-sub">\'+esc(it.sub)+\'</span>\':"")+\'</span><span class="rg-dest-ts__opt-chip">\'+esc(LABELS[it.type]||it.type)+\'</span><svg class="rg-dest-ts__opt-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M9 6l6 6-6 6"/></svg></a>\');optIdx++}panel.innerHTML=parts.join("");panel.hidden=false;input.setAttribute("aria-expanded","true");setActive(-1)}'
            . 'function close(){panel.hidden=true;input.setAttribute("aria-expanded","false");activeIdx=-1}'
            . 'function setActive(i){var opts=panel.querySelectorAll(".rg-dest-ts__opt");if(!opts.length)return;opts.forEach(function(o){o.classList.remove("is-active")});if(i<0||i>=opts.length){activeIdx=-1;return}activeIdx=i;opts[i].classList.add("is-active");opts[i].scrollIntoView({block:"nearest"})}'
            . 'function runSearch(q){results=doSearch(q);render(q)}'
            . 'input.addEventListener("input",function(e){var q=e.target.value;clearBtn.hidden=!q;clearTimeout(debounceId);if(!q.trim()){close();return}debounceId=setTimeout(function(){runSearch(q)},60)});'
            . 'input.addEventListener("focus",function(){if(input.value.trim())runSearch(input.value)});'
            . 'input.addEventListener("keydown",function(e){if(e.key==="ArrowDown"){if(panel.hidden&&input.value.trim())runSearch(input.value);e.preventDefault();var opts=panel.querySelectorAll(".rg-dest-ts__opt");setActive(Math.min(activeIdx+1,opts.length-1))}else if(e.key==="ArrowUp"){e.preventDefault();var opts=panel.querySelectorAll(".rg-dest-ts__opt");setActive(activeIdx<=0?opts.length-1:activeIdx-1)}else if(e.key==="Enter"){var opts=panel.querySelectorAll(".rg-dest-ts__opt");if(!opts.length)return;e.preventDefault();var target=activeIdx>=0?opts[activeIdx]:opts[0];if(target)window.location.href=target.getAttribute("href")}else if(e.key==="Escape"){if(input.value){input.value="";clearBtn.hidden=true}close()}});'
            . 'panel.addEventListener("mousedown",function(e){var opt=e.target.closest(".rg-dest-ts__opt");if(!opt)return;e.preventDefault();window.location.href=opt.getAttribute("href")});'
            . 'panel.addEventListener("mouseover",function(e){var opt=e.target.closest(".rg-dest-ts__opt");if(!opt)return;setActive(parseInt(opt.dataset.idx,10))});'
            . 'clearBtn.addEventListener("click",function(){input.value="";clearBtn.hidden=true;close();input.focus()});'
            . 'chips.forEach(function(c){c.addEventListener("click",function(){var q=c.dataset.rgQuick;input.value=q;clearBtn.hidden=false;input.focus();runSearch(q)})});'
            . 'tabs.forEach(function(t){t.addEventListener("click",function(){tabs.forEach(function(x){x.classList.remove("is-active");x.setAttribute("aria-selected","false")});t.classList.add("is-active");t.setAttribute("aria-selected","true");currentFilter=t.dataset.rgFilter||"all";if(input.value.trim())runSearch(input.value);input.focus()})});'
            . 'submitBtn.addEventListener("click",function(){var opts=panel.querySelectorAll(".rg-dest-ts__opt");if(opts.length){var target=activeIdx>=0?opts[activeIdx]:opts[0];window.location.href=target.getAttribute("href");return}if(input.value.trim())runSearch(input.value);input.focus()});'
            . 'document.addEventListener("click",function(e){if(!root.contains(e.target))close()});'
        . '})();</script>';

        return $out;
    }

    /**
     * Stats-value resolver shared by dest_hero_search. Reads from
     * either literal payload value or $context['stats'][key] or
     * a dotted context.{key}.count path.
     */
    private function resolveStatValueSimple(array $pill, string $source, array $context): ?string
    {
        if ($source === 'literal') {
            return isset($pill['value']) && $pill['value'] !== '' ? (string) $pill['value'] : null;
        }
        if (preg_match('/^stats\.(\w+)$/', $source, $m)) {
            $stats = $context['stats'] ?? [];
            if (!is_array($stats) || !isset($stats[$m[1]])) return null;
            $v = $stats[$m[1]];
            return is_numeric($v) ? number_format((float) $v) : (string) $v;
        }
        if (preg_match('/^context\.(\w+)\.count$/', $source, $m)) {
            $col = $context[$m[1]] ?? null;
            if ($col === null) return null;
            if (is_array($col)) return number_format(count($col));
            if (is_object($col) && method_exists($col, 'count')) return number_format($col->count());
            return null;
        }
        return null;
    }

    /**
     * dest_featured_slider — Splide carousel of featured items.
     * Reads $context[source]. Each card has gradient backdrop + image
     * + name + cuisine/category + city + link.
     *
     * Payload:
     *   eyebrow, heading, subhead
     *   source           → context key (default "featuredSpots")
     *   slides_per_view  → 1|2|3|4 (default 3 on lg, 2 on md, 1 on sm)
     *   autoplay         → bool (default true)
     *   interval         → ms (default 5000)
     *   bg               → light|none
     *   accent           → amber|brand|slate|rose|emerald
     */
    private function destFeaturedSlider(array $p, array $context): string
    {
        $source = (string) ($p['source'] ?? 'featuredSpots');
        $items = $context[$source] ?? null;
        $itemArr = is_array($items) ? $items : (is_object($items) && method_exists($items, 'all') ? $items->all() : []);
        if (empty($itemArr)) return '';

        $eyebrow = $this->e(trim($p['eyebrow'] ?? ''));
        // Heading supports {{accent}}…{{/accent}} → Tahu brush (brand red).
        $headingRaw = trim((string) ($p['heading'] ?? ''));
        $headingHtml = '';
        if ($headingRaw !== '') {
            $tahuFs = '<span class="font-brand" style="color:#c0392b;font-weight:400;font-size:1.2em;line-height:1;display:inline-block;vertical-align:baseline">';
            if (preg_match('/(.*?)\{\{accent\}\}(.+?)\{\{\/accent\}\}(.*)/s', $headingRaw, $mh)) {
                $headingHtml = $this->e(trim($mh[1])) . ($mh[1] !== '' ? ' ' : '')
                    . $tahuFs . $this->e(trim($mh[2])) . '</span>'
                    . ($mh[3] !== '' ? ' ' : '') . $this->e(trim($mh[3]));
            } else {
                $headingHtml = $this->e($headingRaw);
            }
        }
        $subhead = $this->e(trim($p['subhead'] ?? ''));
        $accent = in_array($p['accent'] ?? 'brand', ['amber', 'brand', 'slate', 'rose', 'emerald'], true)
            ? $p['accent'] : 'brand';
        $bg = ($p['bg'] ?? 'light') === 'light' ? 'bg-slate-50' : '';
        $ctaLabel = $this->e(trim((string) ($p['cta_label'] ?? 'Explore stays')));
        if ($ctaLabel === '') $ctaLabel = 'Explore';
        $autoplay = !empty($p['autoplay']) || !isset($p['autoplay']) ? 'true' : 'false';
        $interval = (int) ($p['interval'] ?? 5500);
        $perView = (int) ($p['slides_per_view'] ?? 3);
        $perView = max(1, min(4, $perView));
        $eyebrowClass = [
            'amber' => 'text-amber-700',
            'brand' => 'text-blue-700',
            'slate' => 'text-slate-600',
            'rose' => 'text-rose-700',
            'emerald' => 'text-emerald-700',
        ][$accent];

        $sliderId = 'rg-dfs-' . substr(md5(json_encode([$source, count($itemArr)])), 0, 6);

        // Full-bleed band that breaks out of the article wrapper so
        // the slate background extends across the viewport. The
        // heading stays centered inside a max-w-7xl column, but
        // the carousel itself extends to the section's full width
        // (only side padding clamps the cards from the edge) so the
        // slider feels as expansive as the band beneath it.
        $out = '<section class="rg-dest-fslider ' . $bg . ' mb-10 py-12 md:py-16" style="margin-left:calc(50% - 50vw);margin-right:calc(50% - 50vw);width:100vw;max-width:100vw">';
        $out .= '<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mb-8 text-center">';
        if ($eyebrow !== '') $out .= '<p class="text-xs sm:text-sm uppercase tracking-[0.18em] ' . $eyebrowClass . ' font-bold mb-2">' . $eyebrow . '</p>';
        if ($headingHtml !== '') $out .= '<h2 class="text-3xl md:text-4xl font-extrabold text-slate-900 mb-3">' . $headingHtml . '</h2>';
        if ($subhead !== '') $out .= '<p class="text-base md:text-lg text-slate-600 max-w-3xl mx-auto">' . $subhead . '</p>';
        $out .= '</div>';
        $out .= '<div class="px-4 sm:px-8 lg:px-12 xl:px-16">';

        // fixedWidth (instead of perPage) keeps each card at a stable
        // size; the carousel just shows more cards as the viewport
        // widens. perView still drives the desktop card width — at
        // perView=3 cards come out ~400px (matches the prior 3-up
        // look on a 1280px container), at perView=4 they shrink to
        // ~300px so 4 fit, etc. Clamped 280-700 so admin can't
        // accidentally pick a value that breaks on common viewports.
        $fixedWidthPx = max(280, min(700, (int) round(1200 / $perView)));
        $config = [
            'type' => 'loop',
            'autoplay' => $autoplay === 'true',
            'interval' => $interval,
            'arrows' => true,
            'pagination' => true,
            'gap' => '1rem',
            'fixedWidth' => $fixedWidthPx . 'px',
            'perMove' => 1,
            'breakpoints' => [
                // Phones: card peeks past the edge so the user knows
                // there's more to swipe.
                640 => ['fixedWidth' => '85vw', 'gap' => '0.75rem'],
            ],
        ];
        $configJson = htmlspecialchars(json_encode($config), ENT_QUOTES, 'UTF-8');

        $out .= '<section id="' . $sliderId . '" class="rg-dfs-splide splide" aria-label="Featured tourist spots" data-splide-config="' . $configJson . '">';
        $out .= '<div class="splide__track"><ul class="splide__list">';
        foreach ($itemArr as $r) {
            $rArr = $this->toArrayShapeSimple($r);

            // featuredSpots data shape: name / location / region /
            // image (relative storage path) / slug (keyword slug).
            // Also tolerate restaurant-style shape: name / cuisine /
            // city / hero_path / url.
            $name = $this->e((string) ($rArr['name'] ?? ''));
            $location = $this->e((string) ($rArr['location'] ?? $rArr['city'] ?? ''));
            $region = $this->e((string) ($rArr['region'] ?? $rArr['cuisine'] ?? $rArr['category'] ?? ''));
            $rawImage = (string) ($rArr['image'] ?? $rArr['hero_path'] ?? $rArr['image_path'] ?? '');
            $slug = (string) ($rArr['slug'] ?? '');
            $url = (string) ($rArr['url'] ?? ($slug !== '' ? url('/' . $slug) : '#'));
            // Rating + review count: optional. When present, render a
            // glass-style badge on the photo top-right + a review-count
            // suffix in the location row. Spots with no reviews omit
            // both — the card gracefully degrades.
            $rating = isset($rArr['rating']) && is_numeric($rArr['rating']) ? (float) $rArr['rating'] : null;
            $reviewCount = isset($rArr['review_count']) && is_numeric($rArr['review_count']) ? (int) $rArr['review_count'] : 0;
            if ($name === '') continue;

            $imgUrl = '';
            if ($rawImage !== '') {
                $imgUrl = str_starts_with($rawImage, 'http') || str_starts_with($rawImage, '/')
                    ? $rawImage : '/storage/' . ltrim($rawImage, '/');
                // a photo already on the page (hero, another card) is not repeated
                $pid = \App\Support\GuideHtml::photoId(preg_replace('~^https?://[^/]+(?=/storage/)~i', '', $imgUrl));
                if (isset($this->hubShown[$pid])) $imgUrl = ''; else $this->hubShown[$pid] = true;
            }

            $out .= '<li class="splide__slide">';
            $out .= '<a href="' . $this->e($url) . '" class="rg-dfs-card">';

            // Photo block — landscape 4:3, no text overlay so the
            // image gets to breathe. Optional rating badge floats on
            // the top-right corner with backdrop-blur for legibility
            // on any photo.
            $out .= '<div class="rg-dfs-img-wrap">';
            if ($imgUrl !== '') {
                $alt = $name . ($location !== '' ? ' in ' . $location : '');
                $out .= '<img src="' . $this->e($imgUrl) . '" alt="' . $alt . '" loading="lazy" class="rg-dfs-img">'; // $name/$location are already escaped
            } else {
                $out .= '<div class="rg-dfs-img rg-dfs-img--fallback">';
                $out .= '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="10" r="3"/><path d="M12 2a8 8 0 0 0-8 8c0 5.5 8 12 8 12s8-6.5 8-12a8 8 0 0 0-8-8z"/></svg>';
                $out .= '</div>';
            }
            $out .= '<div class="rg-dfs-img-inner-grad"></div>';
            $out .= '</div>';

            // Caption strip — white card body. Region eyebrow + name
            // + location row + rating row + Explore link.
            $out .= '<div class="rg-dfs-body">';
            if ($region !== '') $out .= '<span class="rg-dfs-region">' . $region . '</span>';
            $out .= '<h3 class="rg-dfs-name">' . $name . '</h3>';
            if ($location !== '') {
                $out .= '<div class="rg-dfs-location">'
                    . '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="10" r="3"/><path d="M12 2a8 8 0 0 0-8 8c0 5.5 8 12 8 12s8-6.5 8-12a8 8 0 0 0-8-8z"/></svg>'
                    . '<span>' . $location . '</span></div>';
            }
            // Rating row — sits directly under the location line.
            // Star icon + bold rating number + middot + review count.
            // Hidden gracefully when no review data exists.
            if ($rating !== null && $rating > 0) {
                $out .= '<div class="rg-dfs-rating" aria-label="Rated ' . number_format($rating, 1) . ' out of 5">'
                    . '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg>'
                    . '<strong>' . number_format($rating, 1) . '</strong>';
                if ($reviewCount > 0) {
                    $out .= '<span class="rg-dfs-rating-count">&middot; ' . number_format($reviewCount) . ' review' . ($reviewCount === 1 ? '' : 's') . '</span>';
                }
                $out .= '</div>';
            }
            $out .= '<div class="rg-dfs-explore">'
                . '<span>' . $ctaLabel . '</span>'
                . '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M13 5l7 7-7 7"/></svg>'
                . '</div>';
            $out .= '</div></a></li>';
        }
        $out .= '</ul></div></section>';

        // Editorial split card: 4:3 landscape photo on top, clean
        // white caption strip below. Photo can breathe (no dark
        // scrim), text is unambiguously readable, hover feels
        // considered (card lift + image zoom + Explore arrow nudge).
        $out .= '<style>'
            . '.rg-dfs-splide{overflow:visible}'
            . '.rg-dfs-splide .splide__list{align-items:stretch}'
            . '.rg-dfs-splide .splide__slide{padding:.25rem 0;display:flex}'
            . '.rg-dfs-splide .splide__arrow{background:rgba(15,23,42,.85);width:2.75rem;height:2.75rem;opacity:.95;box-shadow:0 8px 18px -6px rgba(15,23,42,.4)}'
            . '.rg-dfs-splide .splide__arrow:hover{background:#2980b9}'
            . '.rg-dfs-splide .splide__arrow svg{fill:#fff;width:1rem;height:1rem}'
            . '.rg-dfs-splide .splide__arrow--prev{left:-.5rem}'
            . '.rg-dfs-splide .splide__arrow--next{right:-.5rem}'
            . '@media(min-width:768px){.rg-dfs-splide .splide__arrow--prev{left:-1.25rem}.rg-dfs-splide .splide__arrow--next{right:-1.25rem}}'
            . '.rg-dfs-splide .splide__pagination{bottom:-2rem}'
            . '.rg-dfs-splide .splide__pagination__page{background:#cbd5e1;opacity:1;width:.6rem;height:.6rem;margin:0 .25rem}'
            . '.rg-dfs-splide .splide__pagination__page.is-active{background:#2980b9;transform:scale(1.25);width:1.5rem;border-radius:.6rem}'
            // Card: flex column so caption fills remaining height
            // when slides line up at uniform height.
            . '.rg-dfs-card{display:flex;flex-direction:column;width:100%;background:#fff;border:1px solid #e2e8f0;border-radius:1.1rem;overflow:hidden;box-shadow:0 1px 3px rgba(15,23,42,.05),0 1px 2px rgba(15,23,42,.04);transition:transform .4s cubic-bezier(.22,1,.36,1),box-shadow .4s ease,border-color .35s ease;text-decoration:none;color:inherit}'
            . '.rg-dfs-card:hover{transform:translateY(-6px);box-shadow:0 24px 48px -16px rgba(15,23,42,.22),0 8px 16px -8px rgba(15,23,42,.12);border-color:#cbd5e1}'
            // Photo block
            . '.rg-dfs-img-wrap{position:relative;aspect-ratio:4/3;background:#f1f5f9;overflow:hidden}'
            . '.rg-dfs-img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;transition:transform .85s cubic-bezier(.22,1,.36,1)}'
            . '.rg-dfs-card:hover .rg-dfs-img{transform:scale(1.06)}'
            // Faint bottom-edge gradient on the photo (8% opacity max)
            // for subtle depth at the photo/caption boundary. Sits
            // above the image but below any future overlay slot.
            . '.rg-dfs-img-inner-grad{position:absolute;inset:auto 0 0 0;height:35%;background:linear-gradient(180deg,transparent 0%,rgba(15,23,42,.08) 100%);pointer-events:none}'
            . '.rg-dfs-img--fallback{display:flex;align-items:center;justify-content:center;background:linear-gradient(135deg,#475569 0%,#334155 60%,#1e293b 100%);color:rgba(255,255,255,.4)}'
            . '.rg-dfs-img--fallback svg{width:3.5rem;height:3.5rem}'
            // Rating row — sits in the white card body directly
            // under the location line. Amber star + slate-900 bold
            // numeric + slate-500 review count. No backdrop blur
            // needed (it's on white), so the typography reads
            // straight as part of the editorial caption.
            . '.rg-dfs-rating{display:flex;align-items:center;gap:.35rem;font-size:.85rem;color:#0f172a;margin-bottom:.95rem;line-height:1.2}'
            . '.rg-dfs-rating svg{width:.95rem;height:.95rem;color:#f59e0b;flex:0 0 auto}'
            . '.rg-dfs-rating strong{font-weight:800;color:#0f172a;letter-spacing:.01em}'
            . '.rg-dfs-rating-count{color:#64748b;font-weight:500;margin-left:.1rem}'
            // Caption strip — clean editorial type. Padding ramps up
            // a touch on tablet+ so the body breathes.
            . '.rg-dfs-body{display:flex;flex-direction:column;flex:1;padding:1.1rem 1.25rem 1.15rem;gap:0}'
            . '@media(min-width:768px){.rg-dfs-body{padding:1.25rem 1.4rem 1.35rem}}'
            . '.rg-dfs-region{font-size:.68rem;letter-spacing:.18em;text-transform:uppercase;font-weight:800;color:#2980b9;margin-bottom:.5rem;display:block}'
            . '.rg-dfs-name{font-size:1.25rem;font-weight:800;line-height:1.2;color:#0f172a;margin:0 0 .55rem;letter-spacing:-.01em}'
            . '@media(min-width:768px){.rg-dfs-name{font-size:1.4rem}}'
            . '.rg-dfs-location{display:flex;align-items:center;gap:.4rem;font-size:.85rem;color:#64748b;margin-bottom:.95rem}'
            . '.rg-dfs-location svg{width:.95rem;height:.95rem;flex:0 0 auto;color:#2980b9}'
            // Explore link — a subtle CTA divided by a hairline rule.
            // The arrow nudges on hover (gap grows) for a small
            // "go deeper" affordance.
            . '.rg-dfs-explore{display:flex;align-items:center;justify-content:space-between;font-size:.82rem;font-weight:700;color:#2980b9;border-top:1px solid #e2e8f0;padding-top:.75rem;margin-top:auto;letter-spacing:.01em}'
            . '.rg-dfs-explore svg{width:1rem;height:1rem;transition:transform .25s cubic-bezier(.22,1,.36,1);flex:0 0 auto}'
            . '.rg-dfs-card:hover .rg-dfs-explore svg{transform:translateX(.35rem)}'
            . '</style>';

        $out .= $this->splideAutoMount($sliderId);
        $out .= '</div></section>';
        return $out;
    }

    /**
     * dest_region_clusters — Jump-to-region sticky pill nav + cluster
     * grid of keyword cards. Reads $context[source] (default
     * "orderedClusters" — Eloquent collection of arrays with name,
     * cluster_tag, count, keywords).
     *
     * Payload:
     *   heading        → H2 above the cluster sections
     *   jump_label     → label for the jump-nav (default "Jump to")
     *   source         → orderedClusters | groups
     *   accent         → brand|amber|slate|teal|rose|violet
     *   show_volume    → bool
     *   sticky_nav     → bool (default true)
     */
    /**
     * Pick a destination-type icon for a keyword card from its phrase.
     * Sunglasses for tourist spots, a beach umbrella for beaches/resorts,
     * a bed for hotels, a house for Airbnb, and so on. Falls back to a map
     * pin. Returns a stroke SVG (24x24, h-5 w-5) using currentColor so it
     * inherits the accent chip colour. Icons are from the Lucide/Tabler
     * open icon sets (same visual family as the rest of the site).
     */
    private function destSpotIcon(string $phrase): string
    {
        $t = ' ' . mb_strtolower($phrase) . ' ';
        $paths = [
            // binoculars — tourist spots / sightseeing
            'spot' => '<path d="M10 10h4"/><path d="M19 7V4a1 1 0 0 0-1-1h-2a1 1 0 0 0-1 1v3"/><path d="M20 21a2 2 0 0 0 2-2v-3.851c0-1.39-2-2.962-2-4.829V8a1 1 0 0 0-1-1h-4a1 1 0 0 0-1 1v11a2 2 0 0 0 2 2z"/><path d="M22 16H2"/><path d="M4 21a2 2 0 0 1-2-2v-3.851c0-1.39 2-2.962 2-4.829V8a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v11a2 2 0 0 1-2 2z"/><path d="M9 7V4a1 1 0 0 1 1-1h2a1 1 0 0 1 1 1v3"/>',
            // house — airbnb / staycation
            'house' => '<path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><path d="M9 22V12h6v10"/>',
            // bed — hotel
            'hotel' => '<path d="M2 4v16"/><path d="M2 8h18a2 2 0 0 1 2 2v10"/><path d="M2 17h20"/><path d="M6 8v9"/>',
            // droplet — hot springs, pools, waterfalls
            'water' => '<path d="M12 22a7 7 0 0 0 7-7c0-2-1-3.9-3-5.5s-3.5-4-4-6.5c-.5 2.5-2 4.9-4 6.5S5 13 5 15a7 7 0 0 0 7 7z"/>',
            // palm tree — islands
            'palm' => '<path d="M13 8c0-2.76-2.46-5-5.5-5S2 5.24 2 8h2l1-1 1 1h4"/><path d="M13 7.14A5.82 5.82 0 0 1 16.5 6c3.04 0 5.5 2.24 5.5 5h-3l-1-1-1 1h-3"/><path d="M5.89 9.71c-2.15 2.15-2.3 5.47-.35 7.43l4.24-4.25.7-.7.71-.71 2.12-2.12c-1.95-1.96-5.27-1.8-7.42.35z"/><path d="M11 15.5c.5 2.5-.17 4.5-1 6.5h4c2-5.5-.5-12-1-14"/>',
            // mountain — highlands, hiking, camping
            'mountain' => '<path d="m8 3 4 8 5-5 5 15H2L8 3z"/>',
            // beach umbrella — beaches and resorts
            'beach' => '<path d="M12 2v3"/><path d="M4 13a8 8 0 0 1 16 0Z"/><path d="M12 13v8"/><path d="M9 21h6"/>',
            // map pin — default
            'pin' => '<path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/>',
        ];
        if (preg_match('/tourist spot|\bspots?\b|attraction|landmark|scenic|sightsee|view ?deck|viewpoint/', $t)) $key = 'spot';
        elseif (preg_match('/airbnb|staycation|\bbnb\b|transient/', $t)) $key = 'house';
        elseif (preg_match('/\bhotels?\b|\binn\b|\blodge\b|\bmotel\b/', $t)) $key = 'hotel';
        elseif (preg_match('/hot ?spring|\bspring\b|thermal|pansol|onsen|falls|waterfall|cascade/', $t)) $key = 'water';
        elseif (preg_match('/\bisland\b|\bislet\b|hopping/', $t)) $key = 'palm';
        elseif (preg_match('/mountain|highland|\bpeak\b|\bhills?\b|hiking|\bhike\b|summit|camp|glamping|\btent\b/', $t)) $key = 'mountain';
        elseif (preg_match('/beach|resort/', $t)) $key = 'beach';
        else $key = 'pin';
        return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5">' . $paths[$key] . '</svg>';
    }

    /**
     * Food-vertical counterpart of destSpotIcon(): pick a food-type icon
     * from a keyword phrase. Coffee cup for cafes, a fish for seafood, a
     * flame for grills/lechon, an ice-cream for desserts/bakeries, a soup
     * bowl for buffets/noodle houses, and fork-and-knife for everything
     * else. Same stroke SVG family (currentColor, h-5 w-5).
     */
    private function foodSpotIcon(string $phrase): string
    {
        $t = ' ' . mb_strtolower($phrase) . ' ';
        $paths = [
            // coffee cup
            'coffee' => '<path d="M17 8h1a4 4 0 1 1 0 8h-1"/><path d="M3 8h14v9a4 4 0 0 1-4 4H7a4 4 0 0 1-4-4Z"/><path d="M6 2v2"/><path d="M10 2v2"/><path d="M14 2v2"/>',
            // flame — grills / bbq / lechon
            'flame' => '<path d="M8.5 14.5A2.5 2.5 0 0 0 11 12c0-1.38-.5-2-1-3-1.072-2.143-.224-4.054 2-6 .5 2.5 2 4.9 4 6.5 2 1.6 3 3.5 3 5.5a7 7 0 1 1-14 0c0-1.153.433-2.294 1-3a2.5 2.5 0 0 0 2.5 2.5z"/>',
            // fish — seafood
            'fish' => '<path d="M6.5 12c.94-3.46 4.94-6 8.5-6 3.56 0 6.06 2.54 7 6-.94 3.47-3.44 6-7 6s-7.56-2.53-8.5-6Z"/><path d="M18 12v.5"/><path d="M16 17.93a9.77 9.77 0 0 1 0-11.86"/><path d="M7 10.67C7 8 5.58 5.97 2.73 5.5c-1 1.5-1 5 .23 6.5-1.24 1.5-1.24 5-.23 6.5C5.58 18.03 7 16 7 13.33"/><path d="M10.46 7.26C10.2 5.88 9.17 4.24 8 3h5.8a2 2 0 0 1 1.98 1.67l.23 1.4"/><path d="M16.01 17.93l.23 1.4A2 2 0 0 1 14.26 21H8.46c1.17-1.24 2.2-2.88 2.46-4.26"/>',
            // ice-cream cone — desserts / bakeries
            'dessert' => '<path d="m7 11 4.08 10.35a1 1 0 0 0 1.84 0L17 11"/><path d="M17 7A5 5 0 0 0 7 7"/><path d="M17 7a2 2 0 0 1 0 4H7a2 2 0 0 1 0-4"/>',
            // soup bowl — buffets / noodle houses / lutong bahay
            'bowl' => '<path d="M12 21a9 9 0 0 0 9-9H3a9 9 0 0 0 9 9Z"/><path d="M7 21h10"/><path d="M19.5 12 22 6"/><path d="M16.2 3c.3.1.8.5.8 1.4 0 .8-.9 1.2-1 2 0 .8.4 1.2.8 1.6"/><path d="M11.2 3c.3.1.8.5.8 1.4 0 .8-.9 1.2-1 2 0 .8.3 1.2.7 1.6"/>',
            // fork + knife — default
            'utensils' => '<path d="M3 2v7c0 1.1.9 2 2 2h4a2 2 0 0 0 2-2V2"/><path d="M7 2v20"/><path d="M21 15V2a5 5 0 0 0-5 5v6c0 1.1.9 2 2 2h3Zm0 0v7"/>',
        ];
        if (preg_match('/\bcafe\b|coffee|espresso|kapehan|milk ?tea|bubble ?tea|kape/', $t)) $key = 'coffee';
        elseif (preg_match('/grill|bbq|barbecue|ihaw|inihaw|inasal|liempo|lechon|samgyup|kbbq|korean bbq/', $t)) $key = 'flame';
        elseif (preg_match('/seafood|sea food|dampa|\bfish\b|oyster|crab|prawn|shrimp|sushi|sashimi/', $t)) $key = 'fish';
        elseif (preg_match('/dessert|sweet|ice ?cream|gelato|\bcake\b|pastr|bakery|bake ?shop|bread|donut|doughnut|halo|churro|dessert/', $t)) $key = 'dessert';
        elseif (preg_match('/buffet|eat all|\bunli\b|ramen|noodle|mami|batchoy|\bsoup\b|lugaw|congee|silog|lutong|carinderia|turo|kamayan/', $t)) $key = 'bowl';
        else $key = 'utensils';
        return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5">' . $paths[$key] . '</svg>';
    }

    private function destRegionClusters(array $p, array $context): string
    {
        $source = (string) ($p['source'] ?? 'orderedClusters');
        $clusters = $context[$source] ?? null;
        if (!$clusters) return '';
        $clusterArr = is_array($clusters) ? $clusters : (is_object($clusters) && method_exists($clusters, 'all') ? $clusters->all() : []);
        if (empty($clusterArr)) return '';

        $heading = $this->e(trim($p['heading'] ?? 'Browse by region'));
        $jumpLabel = $this->e(trim($p['jump_label'] ?? 'Jump to'));
        $accent = in_array($p['accent'] ?? 'brand', ['brand', 'amber', 'slate', 'teal', 'rose', 'violet'], true)
            ? $p['accent'] : 'brand';
        $showVolume = !isset($p['show_volume']) || (bool) $p['show_volume'];
        $stickyNav = !isset($p['sticky_nav']) || (bool) $p['sticky_nav'];
        // icon_set picks the card icon vocabulary: destination (beach/hotel/…)
        // or food (utensils/coffee/…). Wave + boat colour follow the accent.
        $iconSet = ($p['icon_set'] ?? 'destination') === 'food' ? 'food' : 'destination';
        $waveColor = [
            'brand' => 'rgb(41,128,185)', 'amber' => 'rgb(217,119,6)', 'slate' => 'rgb(100,116,139)',
            'teal' => 'rgb(13,148,136)', 'rose' => 'rgb(225,29,72)', 'violet' => 'rgb(124,58,237)',
        ][$accent] ?? 'rgb(41,128,185)';

        $cardHoverMap = [
            'amber' => 'hover:border-amber-300 hover:shadow-md hover:bg-amber-50/30',
            'brand' => 'hover:border-blue-300 hover:shadow-md hover:bg-blue-50/30',
            'slate' => 'hover:border-slate-400 hover:shadow-md hover:bg-slate-50',
            'teal' => 'hover:border-teal-300 hover:shadow-md hover:bg-teal-50/30',
            'rose' => 'hover:border-rose-300 hover:shadow-md hover:bg-rose-50/30',
            'violet' => 'hover:border-violet-300 hover:shadow-md hover:bg-violet-50/30',
        ][$accent];
        $titleHoverMap = [
            'amber' => 'group-hover:text-amber-700',
            'brand' => 'group-hover:text-blue-700',
            'slate' => 'group-hover:text-slate-700',
            'teal' => 'group-hover:text-teal-700',
            'rose' => 'group-hover:text-rose-700',
            'violet' => 'group-hover:text-violet-700',
        ][$accent];
        $pillHoverMap = [
            'amber' => 'hover:border-amber-300 hover:bg-amber-50 hover:text-amber-700',
            'brand' => 'hover:border-blue-300 hover:bg-blue-50 hover:text-blue-700',
            'slate' => 'hover:border-slate-300 hover:bg-slate-50 hover:text-slate-700',
            'teal' => 'hover:border-teal-300 hover:bg-teal-50 hover:text-teal-700',
            'rose' => 'hover:border-rose-300 hover:bg-rose-50 hover:text-rose-700',
            'violet' => 'hover:border-violet-300 hover:bg-violet-50 hover:text-violet-700',
        ][$accent];
        // Leading icon chip colour + trailing-arrow hover colour for the
        // redesigned keyword cards.
        $iconWrapMap = [
            'amber' => 'bg-amber-50 text-amber-600',
            'brand' => 'bg-blue-50 text-blue-600',
            'slate' => 'bg-slate-100 text-slate-600',
            'teal' => 'bg-teal-50 text-teal-600',
            'rose' => 'bg-rose-50 text-rose-600',
            'violet' => 'bg-violet-50 text-violet-600',
        ][$accent];
        $arrowHoverMap = [
            'amber' => 'group-hover:text-amber-600',
            'brand' => 'group-hover:text-blue-600',
            'slate' => 'group-hover:text-slate-600',
            'teal' => 'group-hover:text-teal-600',
            'rose' => 'group-hover:text-rose-600',
            'violet' => 'group-hover:text-violet-600',
        ][$accent];

        $out = '<section class="rg-dest-clusters my-12">';

        // Sticky "jump to" row (same look as the page-kit jump bar).
        if ($stickyNav) {
            $out .= '<nav class="rg-dest-clusters__nav pk-jump -mx-4 sm:-mx-6 lg:-mx-8 mb-10" aria-label="' . $jumpLabel . '"><div class="pk-jump__row">';
            foreach ($clusterArr as $g) {
                $arr = $this->toArrayShapeSimple($g);
                $name = $this->e((string) ($arr['name'] ?? ''));
                $tag = (string) ($arr['cluster_tag'] ?? $arr['slug'] ?? $name);
                if ($name === '') continue;
                $out .= '<a href="#cluster-' . $this->e(\Illuminate\Support\Str::slug($tag)) . '">' . $name . '</a>';
            }
            $out .= '</div></nav>';
        }

        if ($heading !== '') {
            $out .= '<p class="pk-eyebrow">' . ($iconSet === 'food' ? 'Food guides by area' : 'Every corner covered') . '</p>';
            $out .= '<h2 class="pk-h2 mb-10">' . $heading . '</h2>';
        }

        $isRegions = $source !== 'groups';
        $chev = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" class="h-4 w-4 flex-none text-slate-300 transition group-hover:text-coral-500 group-hover:translate-x-0.5" aria-hidden="true"><path d="M5 12h14M13 5l7 7-7 7"/></svg>';
        foreach ($clusterArr as $g) {
            $arr = $this->toArrayShapeSimple($g);
            $name = $this->e((string) ($arr['name'] ?? ''));
            $tag = (string) ($arr['cluster_tag'] ?? $arr['slug'] ?? $name);
            $clusterSlug = \Illuminate\Support\Str::slug($tag);
            $count = (int) ($arr['count'] ?? 0);
            $kwList = $arr['keywords'] ?? [];
            if (is_object($kwList) && method_exists($kwList, 'all')) $kwList = $kwList->all();
            $keywords = array_values(array_filter(array_map(fn ($k) => $this->toArrayShapeSimple($k), (array) $kwList), fn ($k) => !empty($k['phrase']) && !empty($k['slug'])));
            if (!$keywords) continue;

            // top three by search volume get a "Popular" tag
            $vols = array_map(fn ($k) => (int) ($k['search_volume_monthly'] ?? 0), $keywords);
            arsort($vols);
            $popular = array_slice(array_keys(array_filter($vols)), 0, 3);

            $thumb = $isRegions && is_file(storage_path('app/public/rg-media/landmarks/' . $clusterSlug . '.jpg')) ? '/storage/rg-media/landmarks/' . $clusterSlug . '.jpg' : null;
            $regionUrl = null;
            if ($isRegions) {
                try { $regionUrl = route('destinations.cluster', $tag); } catch (\Throwable $e) { $regionUrl = null; }
            }

            $out .= '<section id="cluster-' . $this->e($clusterSlug) . '" class="rg-region mb-14 last:mb-0" style="scroll-margin-top:calc(var(--rg-header-h,76px) + 4.5rem)">';
            $out .= '<div class="flex items-center gap-4 mb-5">';
            if ($thumb) $out .= '<img src="' . $this->e($thumb) . '" alt="' . $name . '" loading="lazy" class="w-14 h-14 rounded-2xl object-cover shrink-0">';
            $out .= '<div class="min-w-0 flex-1">';
            $out .= '<h3 class="font-display text-xl md:text-2xl font-extrabold text-ink-900 leading-tight">' . $name . '</h3>';
            if ($count > 0) {
                $countLabel = $source === 'groups' ? 'food guide' : 'travel guide';
                $out .= '<p class="text-sm text-slate-500 mt-0.5">' . number_format($count) . ' ' . $countLabel . ($count === 1 ? '' : 's') . '</p>';
            }
            $out .= '</div>';
            if ($regionUrl) $out .= '<a href="' . $this->e($regionUrl) . '" class="rg-btn rg-btn--outline hidden sm:inline-flex shrink-0">Explore ' . $name . '</a>';
            $out .= '</div>';

            $out .= '<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">';
            foreach (array_slice($keywords, 0, 9, true) as $i => $k) {
                $rawPhrase = (string) $k['phrase'];
                $out .= '<a href="' . $this->e(url($k['slug'])) . '" class="group flex min-w-0 items-center gap-3 p-3 rounded-2xl border border-slate-200 bg-white transition hover:-translate-y-0.5 hover:border-slate-300 hover:shadow-lg">'
                    . '<span class="flex h-11 w-11 flex-none items-center justify-center rounded-xl ' . $iconWrapMap . '">' . ($iconSet === 'food' ? $this->foodSpotIcon($rawPhrase) : $this->destSpotIcon($rawPhrase)) . '</span>'
                    . '<span class="min-w-0 flex-1">'
                    . '<span class="block font-semibold text-ink-900 capitalize truncate group-hover:text-brand-700">' . $this->e($rawPhrase) . '</span>'
                    . '<span class="flex items-center gap-1.5 text-xs text-slate-500 mt-0.5">' . ($iconSet === 'food' ? 'Food guide' : 'Travel guide')
                    . (in_array($i, $popular, true) ? '<span class="inline-flex items-center rounded-full bg-coral-50 text-coral-600 font-bold px-1.5 py-px text-[10px] uppercase tracking-wide">Popular</span>' : '')
                    . '</span></span>' . $chev . '</a>';
            }
            $out .= '</div>';

            $rest = array_slice($keywords, 9);
            if ($rest) {
                $out .= '<details class="rg-region__more mt-4"><summary class="inline-flex items-center gap-2 cursor-pointer rounded-full border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:border-ink-900">'
                    . 'Show all ' . number_format(count($keywords)) . ' guides <svg class="w-4 h-4 transition" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg></summary>'
                    . '<div class="mt-4 flex flex-wrap gap-2">';
                foreach ($rest as $k) {
                    $out .= '<a href="' . $this->e(url($k['slug'])) . '" class="rounded-full border border-slate-200 bg-white px-3 py-1.5 text-sm text-slate-700 capitalize hover:border-brand-300 hover:text-brand-700">' . $this->e((string) $k['phrase']) . '</a>';
                }
                $out .= '</div></details>';
            }
            $out .= '</section>';
        }

        $out .= '</section>';
        return $out;
    }

    /**
     * Shape-normalize: array | Model | object → array. Used by the
     * /destinations blocks above so they can read fields uniformly
     * regardless of whether the controller passes Eloquent models,
     * Collections, or plain arrays.
     */
    private function toArrayShapeSimple($item): array
    {
        if (is_array($item)) return $item;
        if (is_object($item) && method_exists($item, 'toArray')) return $item->toArray();
        return (array) $item;
    }

    /* ============================================================
     * Homepage custom block types
     * ============================================================
     * 6 blocks that reproduce the home/ page sections as builder
     * elements so /resort-guru-static can edit the homepage row.
     * Each reads its live data (featuredKeywords / regions /
     * featuredResorts / latestPosts / stats) from $context.
     * ============================================================ */

    /**
     * home_hero_centered — full-bleed gradient hero with centered
     * title + tagline + dual CTA buttons + 3-stat row. Matches the
     * original home page hero.
     *
     * Payload:
     *   title, tagline, bg_gradient (none|brand-emerald|amber-rose|...),
     *   primary_cta { label, url }, secondary_cta { label, url },
     *   stats [{ label, value, value_source }],
     *   accent (brand|amber|emerald|rose|violet|teal)
     */
    private function homeHeroCentered(array $p, array $context): string
    {
        foreach (['stats'] as $j) {
            if (isset($p[$j]) && is_string($p[$j])) {
                $t = trim($p[$j]);
                if ($t !== '' && ($t[0] === '[' || $t[0] === '{')) {
                    $d = json_decode($t, true);
                    if (is_array($d)) $p[$j] = $d;
                }
            }
        }
        $title = trim((string) ($p['title'] ?? ''));
        $tagline = $this->e((string) ($p['tagline'] ?? ''));
        $accent = in_array($p['accent'] ?? 'brand', ['brand', 'amber', 'emerald', 'rose', 'violet', 'teal'], true) ? $p['accent'] : 'brand';
        $bgGradient = in_array($p['bg_gradient'] ?? 'brand-emerald', ['none', 'brand-emerald', 'amber-rose', 'rose-amber', 'violet-teal', 'teal-emerald'], true) ? $p['bg_gradient'] : 'brand-emerald';

        $bgClass = [
            'none' => '',
            'brand-emerald' => 'bg-gradient-to-br from-blue-50 via-white to-emerald-50',
            'amber-rose' => 'bg-gradient-to-br from-amber-50 via-white to-rose-50',
            'rose-amber' => 'bg-gradient-to-br from-rose-50 via-white to-amber-50',
            'violet-teal' => 'bg-gradient-to-br from-violet-50 via-white to-teal-50',
            'teal-emerald' => 'bg-gradient-to-br from-teal-50 via-white to-emerald-50',
        ][$bgGradient];
        $accentBg = ['brand' => 'bg-blue-600 hover:bg-blue-700', 'amber' => 'bg-amber-600 hover:bg-amber-700', 'emerald' => 'bg-emerald-600 hover:bg-emerald-700', 'rose' => 'bg-rose-600 hover:bg-rose-700', 'violet' => 'bg-violet-600 hover:bg-violet-700', 'teal' => 'bg-teal-600 hover:bg-teal-700'][$accent];

        // *word* -> Tahu brush accent (brand red), sized a little larger than
        // the sans title so the script flourish reads clearly. | -> line break.
        $titleHtml = '';
        if ($title !== '') {
            $titleHtml = preg_replace('/\*([^*]+)\*/', '<span class="font-brand" style="color:#c0392b;font-weight:400;font-size:1.3em;line-height:0.9;display:inline-block;vertical-align:baseline">$1</span>', $this->e($title));
            $titleHtml = str_replace('|', '<br class="hidden md:block">', $titleHtml);
        }
        $pCta = $p['primary_cta'] ?? [];
        if (is_string($pCta)) $pCta = json_decode($pCta, true) ?: [];
        $sCta = $p['secondary_cta'] ?? [];
        if (is_string($sCta)) $sCta = json_decode($sCta, true) ?: [];

        // Optional faded background photo. A strong white scrim is layered
        // over it so the dark hero text stays readable; the gradient class
        // is dropped since the image + scrim become the background.
        $bgImage = trim((string) ($p['background_image'] ?? ''));
        $bgImageUrl = $bgImage !== '' ? ((str_starts_with($bgImage, 'http') || str_starts_with($bgImage, '/')) ? $bgImage : '/storage/' . ltrim($bgImage, '/')) : '';
        $secStyle = 'margin-left:calc(50% - 50vw);margin-right:calc(50% - 50vw);width:100vw;max-width:100vw';
        // Photo heroes are immersive (dark scrim, white type) like the rest of
        // the site; payload hero_style = "light" keeps the old faded look.
        $dark = $bgImageUrl !== '' && ($p['hero_style'] ?? 'immersive') !== 'light';
        if ($bgImageUrl !== '') {
            $scrim = $dark ? self::HERO_SCRIM : 'linear-gradient(rgba(255,255,255,.82),rgba(255,255,255,.9))';
            $secStyle .= ';background-image:' . $scrim . ',url(\'' . $this->e($bgImageUrl) . '\');background-size:cover;background-position:center';
        }
        $out = '<section class="rg-home-hero ' . ($bgImageUrl !== '' ? '' : $bgClass) . ($dark ? ' rg-hero-dark' : '') . '" style="' . $secStyle . '">';
        $out .= '<div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-16 md:py-24 text-center">';
        if ($titleHtml !== '') $out .= '<h1 class="text-4xl md:text-6xl font-extrabold tracking-tight text-slate-900 mb-5 leading-[1.08]">' . $titleHtml . '</h1>';
        if ($tagline !== '') $out .= '<p class="rg-hero-lede text-lg md:text-xl ' . ($dark ? 'text-white/85' : 'text-slate-600') . ' max-w-2xl mx-auto mb-8">' . $tagline . '</p>';
        if (!empty($pCta['label']) || !empty($sCta['label'])) {
            $out .= '<div class="flex flex-wrap items-center justify-center gap-3">';
            if (!empty($pCta['label'])) {
                $out .= '<a href="' . $this->e($pCta['url'] ?? '#') . '" class="' . ($dark ? 'rg-btn rg-btn--coral rg-btn--lg' : 'px-6 py-3 rounded-md ' . $accentBg . ' text-white font-semibold transition') . '">' . $this->e($pCta['label']) . '</a>';
            }
            if (!empty($sCta['label'])) {
                $out .= '<a href="' . $this->e($sCta['url'] ?? '#') . '" class="' . ($dark ? 'rg-btn rg-btn--glass rg-btn--lg' : 'px-6 py-3 rounded-md bg-white border border-slate-300 font-semibold hover:bg-slate-50 transition') . '">' . $this->e($sCta['label']) . '</a>';
            }
            $out .= '</div>';
        }

        $stats = $p['stats'] ?? [];
        if (is_array($stats) && !empty($stats)) {
            $out .= '<div class="rg-hero-lede mt-10 flex flex-wrap justify-center gap-8 text-sm ' . ($dark ? 'text-white/75' : 'text-slate-600') . '">';
            foreach ($stats as $s) {
                $label = $this->e((string) ($s['label'] ?? ''));
                $value = $this->resolveStatValueSimple($s, (string) ($s['value_source'] ?? 'literal'), $context);
                if ($value === null && !empty($s['value'])) $value = (string) $s['value'];
                if ($value === null) continue;
                $out .= '<div><strong class="text-2xl ' . ($dark ? 'text-white' : 'text-slate-900') . ' block">' . $this->e($value) . '</strong> ' . $label . '</div>';
            }
            $out .= '</div>';
        }
        $out .= '</div></section>';
        return $out;
    }

    /**
     * home_keyword_grid — "Popular destinations" 3-up grid of keyword
     * cards. Reads $context[source] (default featuredKeywords).
     *
     * Payload: heading, subhead, view_all { label, url },
     *          source, columns (2|3|4), accent
     */
    /**
     * Builds one circular thumbnail whose stacked <img>s are crossfaded at
     * random by rgCircleAssets(). Falls back to the first letter of $name.
     */
    private function rgCircleHtml($images, string $name): string
    {
        if (is_string($images)) $images = json_decode($images, true) ?: [];
        $html = '<span class="rg-rgcircle" aria-hidden="true">';
        $has = false;
        if (is_array($images)) {
            foreach ($images as $iu) {
                $iu = (string) $iu;
                if ($iu === '') continue;
                $html .= '<img src="' . $this->e($iu) . '" alt="" loading="lazy"' . ($has ? '' : ' class="is-on"') . '>';
                $has = true;
            }
        }
        if (!$has) {
            $init = mb_strtoupper(mb_substr($name, 0, 1));
            $html .= '<span class="rg-rgcircle-fallback">' . $this->e($init !== '' ? $init : '?') . '</span>';
        }

        return $html . '</span>';
    }

    /**
     * Shared CSS + JS for the crossfading circle thumbnails. Each circle runs
     * on its OWN random timeline (random start image, random fade duration,
     * random staggered first fade + intervals) so no two are ever in sync. The
     * per-circle mount guard keeps it safe to emit from more than one block.
     */
    private function rgCircleAssets(): string
    {
        return '<style>.rg-rgcircle{position:relative;display:block;width:4.5rem;height:4.5rem;border-radius:9999px;overflow:hidden;flex:0 0 auto;background:linear-gradient(135deg,#e2e8f0,#cbd5e1);box-shadow:0 0 0 1px rgba(15,23,42,.06)}.rg-rgcircle img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;opacity:0}.rg-rgcircle img.is-on{opacity:1}.rg-rgcircle-fallback{position:absolute;inset:0;display:flex;align-items:center;justify-content:center;color:#64748b;font-weight:800;font-size:1.5rem}@media(prefers-reduced-motion:reduce){.rg-rgcircle img{transition:none!important}}</style>'
            . '<script>(function(){if(window.__rgcBooted)return;window.__rgcBooted=1;var reduce=window.matchMedia&&matchMedia("(prefers-reduced-motion: reduce)").matches;function rf(a,b){return a+Math.random()*(b-a);}function ri(a,b){return Math.floor(rf(a,b+1));}function start(c){if(c.dataset.rgcStarted)return;c.dataset.rgcStarted=1;var imgs=c.querySelectorAll("img");if(!imgs.length)return;var cur=ri(0,imgs.length-1);for(var i=0;i<imgs.length;i++){var im=imgs[i];im.removeAttribute("loading");im.classList.remove("is-on");var sc=im.getAttribute("src");if(sc){var pre=new Image();pre.src=sc;}im.style.opacity=(i===cur)?"1":"0";}if(imgs.length<2||reduce)return;var dur=rf(1.2,2.4).toFixed(2);void c.offsetWidth;for(var j=0;j<imgs.length;j++)imgs[j].style.transition="opacity "+dur+"s ease-in-out";function tick(){var n=cur;while(n===cur)n=ri(0,imgs.length-1);imgs[cur].style.opacity="0";imgs[n].style.opacity="1";cur=n;setTimeout(tick,rf(6000,13000));}setTimeout(tick,rf(2500,7000));}function boot(){var els=document.querySelectorAll(".rg-rgcircle");if("IntersectionObserver" in window){var io=new IntersectionObserver(function(ents){for(var k=0;k<ents.length;k++){if(ents[k].isIntersecting){start(ents[k].target);io.unobserve(ents[k].target);}}},{rootMargin:"300px 0px"});for(var i=0;i<els.length;i++)io.observe(els[i]);}else{for(var m=0;m<els.length;m++)start(els[m]);}}if(document.readyState==="loading"){document.addEventListener("DOMContentLoaded",boot);}else{boot();}})();</script>';
    }

    private function homeKeywordGrid(array $p, array $context): string
    {
        $source = (string) ($p['source'] ?? 'featuredKeywords');
        $items = $context[$source] ?? null;
        $itemArr = is_array($items) ? $items : (is_object($items) && method_exists($items, 'all') ? $items->all() : []);
        if (empty($itemArr)) return '';

        $heading = $this->e(trim($p['heading'] ?? ''));
        $subhead = $this->e(trim($p['subhead'] ?? ''));
        $columns = max(2, min(4, (int) ($p['columns'] ?? 3)));
        $gridClass = [2 => 'sm:grid-cols-2', 3 => 'sm:grid-cols-2 lg:grid-cols-3', 4 => 'sm:grid-cols-2 lg:grid-cols-4'][$columns];
        $accent = in_array($p['accent'] ?? 'brand', ['brand', 'amber', 'emerald', 'rose', 'violet', 'teal'], true) ? $p['accent'] : 'brand';
        $accentText = ['brand' => 'text-blue-600 group-hover:text-blue-700', 'amber' => 'text-amber-600 group-hover:text-amber-700', 'emerald' => 'text-emerald-600', 'rose' => 'text-rose-600', 'violet' => 'text-violet-600', 'teal' => 'text-teal-600'][$accent];
        $borderHover = ['brand' => 'hover:border-blue-300', 'amber' => 'hover:border-amber-300', 'emerald' => 'hover:border-emerald-300', 'rose' => 'hover:border-rose-300', 'violet' => 'hover:border-violet-300', 'teal' => 'hover:border-teal-300'][$accent];
        $viewAll = $p['view_all'] ?? [];
        if (is_string($viewAll)) $viewAll = json_decode($viewAll, true) ?: [];

        $sectionId = 'rg-hkg-' . substr(md5(json_encode([$heading, $source])), 0, 6);
        // Inner max-w-6xl matches the other home_* blocks; without
        // it the grid spans the page-home wrapper's full width.
        $out = '<section id="' . $sectionId . '" class="py-16">';
        $out .= '<div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">';
        $out .= '<div class="flex items-end justify-between mb-8 flex-wrap gap-3"><div>';
        if ($heading !== '') $out .= '<h2 class="text-3xl font-bold text-slate-900">' . $heading . '</h2>';
        if ($subhead !== '') $out .= '<p class="text-slate-600 mt-1">' . $subhead . '</p>';
        $out .= '</div>';
        if (!empty($viewAll['label']) && !empty($viewAll['url'])) {
            $out .= '<a href="' . $this->e($viewAll['url']) . '" class="font-semibold hover:underline whitespace-nowrap ' . $accentText . '">' . $this->e($viewAll['label']) . ' &rarr;</a>';
        }
        $out .= '</div>';
        $out .= '<div class="grid ' . $gridClass . ' gap-5">';
        foreach ($itemArr as $k) {
            $kArr = $this->toArrayShapeSimple($k);
            $phrase = $this->e((string) ($kArr['phrase'] ?? ''));
            $slug = (string) ($kArr['slug'] ?? '');
            if ($phrase === '' || $slug === '') continue;
            $circle = $this->rgCircleHtml($kArr['images'] ?? [], (string) ($kArr['phrase'] ?? ''));
            $out .= '<a href="' . $this->e(url($slug)) . '" class="group flex items-start gap-4 rounded-xl border border-slate-200 ' . $borderHover . ' hover:shadow-md p-5 transition">'
                . $circle
                . '<span class="min-w-0 flex-1 block">'
                . '<span class="block font-semibold text-slate-900 mb-2 capitalize ' . $accentText . '">' . $phrase . '</span>'
                . '<span class="block text-sm text-slate-500">Browse top picks &rarr;</span>'
                . '</span>'
                . '</a>';
        }
        $out .= '</div>';
        $out .= $this->rgCircleAssets();
        // Closes: max-w-6xl wrapper </div>, </section>.
        $out .= '</div></section>';
        return $out;
    }

    /**
     * home_keyword_hashtags — a hashtag cloud built live from the
     * published keyword pages. Each phrase becomes a CamelCase hashtag
     * that links to its page, with rotating accent colours.
     *
     * Payload: eyebrow, heading, subhead, limit (default 40)
     */
    private function homeKeywordHashtags(array $p, array $context): string
    {
        $eyebrow = $this->e(trim((string) ($p['eyebrow'] ?? '')));
        $heading = $this->headingFx((string) ($p['heading'] ?? ''));
        $subhead = $this->e(trim((string) ($p['subhead'] ?? '')));
        $limit = (int) ($p['limit'] ?? 40);
        if ($limit < 1) $limit = 40;
        if ($limit > 200) $limit = 200;
        // Optional category filter (e.g. 'resort' or 'food') so a page's tag
        // cloud can be scoped to its own vertical. Empty = all categories.
        $category = trim((string) ($p['category'] ?? ''));

        // Optional caller-supplied tags via a context key (e.g. hub item
        // names). Shape: [{tag, url}]. Lets pages without keyword pages (the
        // activities/buys/cultures hubs) still show a #Tags cloud.
        $source = trim((string) ($p['source'] ?? ''));
        $tags = [];
        if ($source !== '' && !empty($context[$source]) && is_array($context[$source])) {
            foreach ($context[$source] as $t) {
                $tg = (string) ($t['tag'] ?? '');
                $u = (string) ($t['url'] ?? (isset($t['slug']) ? url('/' . ltrim((string) $t['slug'], '/')) : ''));
                if ($tg === '' || $u === '') continue;
                $tags[] = ['tag' => $tg, 'url' => $u];
            }
        } else {
            if (!\Illuminate\Support\Facades\Schema::hasTable('rg_keywords')) return '';
            try {
                $keywords = \App\Models\RgKeyword::query()
                    ->whereHas('seoPages', fn($q) => $q->where('is_published', true))
                    ->when($category !== '', fn($q) => $q->where('category', $category))
                    ->inRandomOrder()
                    ->limit($limit)
                    ->get(['phrase', 'slug', 'search_volume_monthly']);
            } catch (\Throwable $e) {
                return '';
            }
            if ($keywords->isEmpty()) return '';

            // Build a CamelCase hashtag from each phrase, dropping filler
            // words, capping length, and de-duplicating collisions.
            $stop = ['in', 'on', 'at', 'of', 'the', 'a', 'an', 'to', 'for', 'and', 'or', 'near', 'with', 'your', 'best', 'top'];
            $seen = [];
            foreach ($keywords as $kw) {
                $slug = (string) $kw->slug;
                if ($slug === '') continue;
                $words = preg_split('/[^a-z0-9]+/i', mb_strtolower((string) $kw->phrase), -1, PREG_SPLIT_NO_EMPTY) ?: [];
                $sig = array_values(array_filter($words, fn($w) => !in_array($w, $stop, true)));
                if (empty($sig)) $sig = $words;
                $sig = array_slice($sig, 0, 4);
                $tag = '';
                foreach ($sig as $w) $tag .= ucfirst($w);
                if ($tag === '') continue;
                $key = mb_strtolower($tag);
                if (isset($seen[$key])) continue;
                $seen[$key] = true;
                $tags[] = ['tag' => $tag, 'url' => url('/' . ltrim($slug, '/'))];
            }
        }
        if (empty($tags)) return '';

        // Flush variant (used on /destinations): a light top-rule acts as
        // the divider and there is no inner max-width/padding so the block
        // spans the page container edge to edge. A leading "#" in the
        // heading is coloured brand blue (e.g. "#Tags"); the tag links
        // below stay plain grey.
        $flush = !empty($p['flush']);
        // Colour a leading "#" in the heading brand blue (e.g. "#Tags") on
        // any page, flush or not.
        if ($heading !== '') {
            $heading = preg_replace('/^#/', '<span class="text-blue-600">#</span>', $heading, 1);
        }

        $out = $flush
            ? '<section class="mt-10 mb-8">'
            : '<section class="py-14 md:py-16"><div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">';
        if ($eyebrow !== '' || $heading !== '' || $subhead !== '') {
            $out .= '<div class="mb-6 md:mb-8">';
            if ($eyebrow !== '') $out .= '<p class="text-[11px] font-bold uppercase tracking-[0.22em] text-slate-500 mb-3">' . $eyebrow . '</p>';
            if ($heading !== '') $out .= '<h2 class="text-3xl font-bold text-slate-900 mb-2">' . $heading . '</h2>';
            if ($subhead !== '') $out .= '<p class="text-slate-600">' . $subhead . '</p>';
            $out .= '</div>';
        }
        // Plain text links (no pills), spanning the full content width and
        // left-aligned with tight spacing so they read as a compact tag cloud.
        $out .= '<div class="flex flex-wrap gap-x-4 gap-y-1.5 text-sm">';
        foreach ($tags as $t) {
            $out .= '<a href="' . $this->e($t['url']) . '" class="text-slate-500 hover:text-slate-900 no-underline transition-colors">#' . $this->e($t['tag']) . '</a>';
        }
        $out .= '</div>';
        $out .= $flush ? '</section>' : '</div></section>';
        return $out;
    }

    /**
     * home_region_grid — region-cluster summary cards. Reads
     * $context[source] (default regions). Each item shape:
     * { slug, name, tagline, count }
     */
    private function homeRegionGrid(array $p, array $context): string
    {
        $source = (string) ($p['source'] ?? 'regions');
        $items = $context[$source] ?? null;
        $itemArr = is_array($items) ? $items : (is_object($items) && method_exists($items, 'all') ? $items->all() : []);
        if (empty($itemArr)) return '';

        $heading = $this->e(trim($p['heading'] ?? ''));
        $subhead = $this->e(trim($p['subhead'] ?? ''));
        $bg = ($p['bg'] ?? 'soft') === 'soft' ? 'bg-gradient-to-b from-white to-slate-50' : '';
        $accent = in_array($p['accent'] ?? 'brand', ['brand', 'amber', 'emerald', 'rose', 'violet', 'teal'], true) ? $p['accent'] : 'brand';
        $accentText = ['brand' => 'group-hover:text-blue-600', 'amber' => 'group-hover:text-amber-600', 'emerald' => 'group-hover:text-emerald-600', 'rose' => 'group-hover:text-rose-600', 'violet' => 'group-hover:text-violet-600', 'teal' => 'group-hover:text-teal-600'][$accent];
        $accentPill = ['brand' => 'bg-blue-100 text-blue-700', 'amber' => 'bg-amber-100 text-amber-700', 'emerald' => 'bg-emerald-100 text-emerald-700', 'rose' => 'bg-rose-100 text-rose-700', 'violet' => 'bg-violet-100 text-violet-700', 'teal' => 'bg-teal-100 text-teal-700'][$accent];
        $borderHover = ['brand' => 'hover:border-blue-300', 'amber' => 'hover:border-amber-300', 'emerald' => 'hover:border-emerald-300', 'rose' => 'hover:border-rose-300', 'violet' => 'hover:border-violet-300', 'teal' => 'hover:border-teal-300'][$accent];
        $viewAll = $p['view_all'] ?? [];
        if (is_string($viewAll)) $viewAll = json_decode($viewAll, true) ?: [];

        $out = '<section class="py-16 ' . $bg . '" style="margin-left:calc(50% - 50vw);margin-right:calc(50% - 50vw);width:100vw;max-width:100vw">';
        $out .= '<div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">';
        $out .= '<div class="flex items-end justify-between mb-8 flex-wrap gap-3"><div>';
        if ($heading !== '') $out .= '<h2 class="text-3xl font-bold text-slate-900">' . $heading . '</h2>';
        if ($subhead !== '') $out .= '<p class="text-slate-600 mt-1">' . $subhead . '</p>';
        $out .= '</div>';
        if (!empty($viewAll['label']) && !empty($viewAll['url'])) {
            $out .= '<a href="' . $this->e($viewAll['url']) . '" class="font-semibold hover:underline whitespace-nowrap text-blue-600">' . $this->e($viewAll['label']) . ' &rarr;</a>';
        }
        $out .= '</div>';
        $out .= '<div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">';
        foreach ($itemArr as $r) {
            $rArr = $this->toArrayShapeSimple($r);
            $name = $this->e((string) ($rArr['name'] ?? ''));
            $tagline = $this->e((string) ($rArr['tagline'] ?? ''));
            $count = (int) ($rArr['count'] ?? 0);
            $slug = (string) ($rArr['slug'] ?? '');
            if ($name === '' || $slug === '') continue;
            $url = route('destinations.cluster', $slug);

            // Circle thumbnail: the region's own photos, crossfaded at random
            // (each card runs on its own independent, staggered timer via JS).
            $images = $rArr['images'] ?? [];
            if (is_string($images)) $images = json_decode($images, true) ?: [];
            $circle = '<span class="rg-rgcircle" aria-hidden="true">';
            $hasImg = false;
            if (is_array($images)) {
                foreach ($images as $iu) {
                    $iu = (string) $iu;
                    if ($iu === '') continue;
                    $circle .= '<img src="' . $this->e($iu) . '" alt="" loading="lazy"' . ($hasImg ? '' : ' class="is-on"') . '>';
                    $hasImg = true;
                }
            }
            if (!$hasImg) {
                $init = mb_strtoupper(mb_substr((string) ($rArr['name'] ?? '?'), 0, 1));
                $circle .= '<span class="rg-rgcircle-fallback">' . $this->e($init) . '</span>';
            }
            $circle .= '</span>';

            $out .= '<a href="' . $this->e($url) . '" class="group flex items-start gap-4 rounded-xl bg-white border border-slate-200 ' . $borderHover . ' hover:shadow-md p-5 transition">'
                . $circle
                . '<div class="min-w-0 flex-1">'
                . '<div class="flex items-start justify-between mb-2 gap-2">'
                . '<h3 class="font-bold text-lg text-slate-900 ' . $accentText . '">' . $name . '</h3>';
            if ($count > 0) $out .= '<span class="text-xs px-2 py-1 rounded-full ' . $accentPill . ' font-semibold whitespace-nowrap">' . $count . '</span>';
            $out .= '</div>';
            if ($tagline !== '') $out .= '<p class="text-sm text-slate-500 line-clamp-2">' . $tagline . '</p>';
            $out .= '</div>';
            $out .= '</a>';
        }
        $out .= '</div>';
        $out .= $this->rgCircleAssets();
        $out .= '</div></section>';
        return $out;
    }

    /**
     * home_resort_grid — Featured properties grid with hero images.
     * Reads $context[source] (default featuredResorts).
     */
    private function homeResortGrid(array $p, array $context): string
    {
        $source = (string) ($p['source'] ?? 'featuredResorts');
        $items = $context[$source] ?? null;
        $itemArr = is_array($items) ? $items : (is_object($items) && method_exists($items, 'all') ? $items->all() : []);
        if (empty($itemArr)) return '';

        $heading = $this->e(trim($p['heading'] ?? ''));
        $subhead = $this->e(trim($p['subhead'] ?? ''));
        $bg = ($p['bg'] ?? 'slate') === 'slate' ? 'bg-slate-50' : '';

        $out = '<section class="py-16 ' . $bg . '" style="margin-left:calc(50% - 50vw);margin-right:calc(50% - 50vw);width:100vw;max-width:100vw">';
        $out .= '<div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">';
        if ($heading !== '') $out .= '<h2 class="text-3xl font-bold text-slate-900 mb-2">' . $heading . '</h2>';
        if ($subhead !== '') $out .= '<p class="text-slate-600 mb-8">' . $subhead . '</p>';
        $out .= '<div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-6">';
        foreach ($itemArr as $r) {
            $rArr = $this->toArrayShapeSimple($r);
            $name = $this->e((string) ($rArr['name'] ?? ''));
            $slug = (string) ($rArr['slug'] ?? '');
            $city = $this->e((string) ($rArr['city'] ?? ''));
            $province = $this->e((string) ($rArr['province'] ?? ''));
            $heroPath = (string) ($rArr['hero_path'] ?? '');
            if ($name === '' || $slug === '') continue;
            $resortUrl = url('/listing/' . $slug);
            $out .= '<a href="' . $this->e($resortUrl) . '" class="block group rounded-xl overflow-hidden bg-white border border-slate-200 hover:shadow-lg transition">';
            $out .= '<div class="aspect-[4/3] bg-slate-200 overflow-hidden">';
            if ($heroPath !== '') {
                $img = str_starts_with($heroPath, '/') || str_starts_with($heroPath, 'http') ? $heroPath : '/storage/' . ltrim($heroPath, '/');
                $out .= '<img src="' . $this->e($img) . '" alt="' . $name . '" loading="lazy" class="w-full h-full object-cover group-hover:scale-105 transition duration-500">';
            } else {
                $out .= '<div class="w-full h-full flex items-center justify-center text-5xl">🏖️</div>';
            }
            $out .= '</div><div class="p-4">';
            $out .= '<h3 class="font-semibold text-slate-900 mb-1">' . $name . '</h3>';
            $loc = trim($city . ($city !== '' && $province !== '' ? ', ' : '') . $province);
            if ($loc !== '') $out .= '<p class="text-sm text-slate-500">' . $loc . '</p>';
            $out .= '</div></a>';
        }
        $out .= '</div></div></section>';
        return $out;
    }

    /**
     * home_blog_strip — "From the blog" 3-up post cards. Reads
     * $context[source] (default latestPosts).
     */
    private function homeBlogStrip(array $p, array $context): string
    {
        $source = (string) ($p['source'] ?? 'latestPosts');
        $items = $context[$source] ?? null;
        $itemArr = is_array($items) ? $items : (is_object($items) && method_exists($items, 'all') ? $items->all() : []);
        if (empty($itemArr)) return '';

        $heading = $this->e(trim($p['heading'] ?? ''));
        $subhead = $this->e(trim($p['subhead'] ?? ''));
        $accent = in_array($p['accent'] ?? 'brand', ['brand', 'amber', 'emerald', 'rose', 'violet', 'teal'], true) ? $p['accent'] : 'brand';
        $accentText = ['brand' => 'group-hover:text-blue-600', 'amber' => 'group-hover:text-amber-600', 'emerald' => 'group-hover:text-emerald-600', 'rose' => 'group-hover:text-rose-600', 'violet' => 'group-hover:text-violet-600', 'teal' => 'group-hover:text-teal-600'][$accent];

        $out = '<section class="py-16">';
        $out .= '<div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">';
        if ($heading !== '') $out .= '<h2 class="text-3xl font-bold text-slate-900 mb-2">' . $heading . '</h2>';
        if ($subhead !== '') $out .= '<p class="text-slate-600 mb-8">' . $subhead . '</p>';
        // Framed article cards, matching the /blog index card treatment
        // (border + shadow, hover lift, cover with fallback, "Read article").
        $out .= '<div class="rg-swipe grid gap-6 sm:grid-cols-2 lg:grid-cols-3">';
        foreach ($itemArr as $post) {
            $pArr = $this->toArrayShapeSimple($post);
            $title = $this->e((string) ($pArr['title'] ?? ''));
            $slug = (string) ($pArr['slug'] ?? '');
            $excerpt = $this->e((string) ($pArr['excerpt'] ?? ''));
            $coverPath = (string) ($pArr['cover_path'] ?? '');
            if ($title === '' || $slug === '') continue;
            $postUrl = url('/blog/' . $slug);
            $img = $coverPath !== ''
                ? (str_starts_with($coverPath, '/') || str_starts_with($coverPath, 'http') ? $coverPath : '/storage/' . ltrim($coverPath, '/'))
                : '';
            $out .= '<article class="group flex flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm transition-all duration-300 hover:-translate-y-1 hover:border-slate-300 hover:shadow-xl">';
            $out .= '<a href="' . $this->e($postUrl) . '" class="flex h-full flex-col no-underline">';
            $out .= '<div class="aspect-[16/10] overflow-hidden bg-gradient-to-br from-slate-100 to-slate-200">';
            if ($img !== '') {
                $out .= '<img src="' . $this->e($img) . '" alt="' . $title . '" loading="lazy" class="h-full w-full object-cover transition duration-500 group-hover:scale-105">';
            } else {
                $out .= '<div class="flex h-full w-full items-center justify-center text-slate-300"><svg class="h-12 w-12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="18" height="18" x="3" y="3" rx="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-3.1-3.1a2 2 0 0 0-2.8 0L6 21"/></svg></div>';
            }
            $out .= '</div>';
            $out .= '<div class="flex flex-1 flex-col p-5">';
            $out .= '<h3 class="mb-2 line-clamp-2 text-lg font-bold leading-snug text-slate-900 transition-colors group-hover:text-brand-600">' . $title . '</h3>';
            if ($excerpt !== '') $out .= '<p class="line-clamp-3 flex-1 text-sm leading-relaxed text-slate-600">' . $excerpt . '</p>';
            $out .= '<span class="mt-4 inline-flex items-center gap-1.5 text-sm font-semibold text-brand-600">Read article <svg class="h-4 w-4 transition-transform group-hover:translate-x-1" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 5l7 7-7 7"/></svg></span>';
            $out .= '</div>';
            $out .= '</a>';
            $out .= '</article>';
        }
        $out .= '</div></div></section>';
        return $out;
    }

    /**
     * home_cta_band — full-bleed brand-colored band with H2 +
     * paragraph + single CTA button.
     */
    private function homeCtaBand(array $p, array $context): string
    {
        $heading = $this->e(trim($p['heading'] ?? ''));
        $body = $this->e(trim($p['body'] ?? ''));
        $cta = $p['cta'] ?? [];
        if (is_string($cta)) $cta = json_decode($cta, true) ?: [];
        $accent = in_array($p['accent'] ?? 'brand', ['brand', 'amber', 'emerald', 'rose', 'violet', 'teal', 'slate'], true) ? $p['accent'] : 'brand';

        $bandMap = ['brand' => ['bg' => 'bg-blue-600', 'sub' => 'text-blue-100', 'btn' => 'text-blue-700 hover:bg-blue-50'], 'amber' => ['bg' => 'bg-amber-600', 'sub' => 'text-amber-100', 'btn' => 'text-amber-700 hover:bg-amber-50'], 'emerald' => ['bg' => 'bg-emerald-600', 'sub' => 'text-emerald-100', 'btn' => 'text-emerald-700 hover:bg-emerald-50'], 'rose' => ['bg' => 'bg-rose-600', 'sub' => 'text-rose-100', 'btn' => 'text-rose-700 hover:bg-rose-50'], 'violet' => ['bg' => 'bg-violet-600', 'sub' => 'text-violet-100', 'btn' => 'text-violet-700 hover:bg-violet-50'], 'teal' => ['bg' => 'bg-teal-600', 'sub' => 'text-teal-100', 'btn' => 'text-teal-700 hover:bg-teal-50'], 'slate' => ['bg' => 'bg-slate-800', 'sub' => 'text-slate-300', 'btn' => 'text-slate-800 hover:bg-slate-100']][$accent];

        $out = '<section class="' . $bandMap['bg'] . ' py-16" style="margin-left:calc(50% - 50vw);margin-right:calc(50% - 50vw);width:100vw;max-width:100vw">';
        $out .= '<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 text-center text-white">';
        if ($heading !== '') $out .= '<h2 class="text-3xl md:text-4xl font-bold mb-4">' . $heading . '</h2>';
        if ($body !== '') $out .= '<p class="' . $bandMap['sub'] . ' mb-6 text-lg">' . $body . '</p>';
        if (!empty($cta['label'])) {
            $out .= '<a href="' . $this->e($cta['url'] ?? '#') . '" class="inline-block px-7 py-3 rounded-md bg-white font-bold transition ' . $bandMap['btn'] . '">' . $this->e($cta['label']) . '</a>';
        }
        $out .= '</div></section>';
        return $out;
    }

    /* ============================================================
     * Phase-2 homepage block types
     * ============================================================
     * Editorial intro, experience grid, hub-link cards, season
     * guide, testimonials, FAQ. Content seeded from Fable 5
     * (homepage-content-gen workflow).
     * ============================================================ */

    /**
     * home_unified_search — search-first hero block. Big title +
     * tagline + filter tabs + powerful typeahead pill + popular
     * chips + stats row. Reads the cross-site search index from
     * $context['unifiedSearchIndex'] (App\Services\UnifiedSearchIndex).
     *
     * Indexes: regions, destination pages, resorts, restaurants,
     * tourist spots, blog posts — ~1,100+ items total. Result panel
     * groups them and renders photos when available.
     *
     * Payload:
     *   eyebrow, title (with {{accent}} markers),
     *   tagline (string),
     *   accent (brand|amber|emerald|rose|violet|teal),
     *   bg_gradient (brand-emerald|amber-rose|...|none),
     *   placeholder,
     *   tabs [{ value, label }],
     *   chips [string],
     *   labels_json (type → group-header label map JSON string),
     *   empty_hint,
     *   stats [{ label, value, value_source }]
     */
    private function homeUnifiedSearch(array $p, array $context): string
    {
        foreach (['tabs', 'chips', 'stats'] as $j) {
            if (isset($p[$j]) && is_string($p[$j])) {
                $t = trim($p[$j]);
                if ($t !== '' && ($t[0] === '[' || $t[0] === '{')) {
                    $d = json_decode($t, true);
                    if (is_array($d)) $p[$j] = $d;
                }
            }
        }
        $searchIndex = $context['unifiedSearchIndex'] ?? [];
        if (is_object($searchIndex) && method_exists($searchIndex, 'toArray')) {
            $searchIndex = $searchIndex->toArray();
        }

        $eyebrow = $this->e(trim((string) ($p['eyebrow'] ?? '')));
        $title = trim((string) ($p['title'] ?? ''));
        $tagline = $this->e(trim((string) ($p['tagline'] ?? '')));
        $accent = in_array($p['accent'] ?? 'brand', ['brand', 'amber', 'emerald', 'rose', 'violet', 'teal'], true) ? $p['accent'] : 'brand';
        $bgGradient = $p['bg_gradient'] ?? 'brand-emerald';
        $bgClass = [
            'none' => '',
            'brand-emerald' => 'bg-gradient-to-br from-blue-50 via-white to-emerald-50',
            'amber-rose' => 'bg-gradient-to-br from-amber-50 via-white to-rose-50',
            'rose-amber' => 'bg-gradient-to-br from-rose-50 via-white to-amber-50',
            'violet-teal' => 'bg-gradient-to-br from-violet-50 via-white to-teal-50',
            'teal-emerald' => 'bg-gradient-to-br from-teal-50 via-white to-emerald-50',
        ][$bgGradient] ?? '';
        $accentText = ['brand' => 'text-blue-700', 'amber' => 'text-amber-700', 'emerald' => 'text-emerald-700', 'rose' => 'text-rose-700', 'violet' => 'text-violet-700', 'teal' => 'text-teal-700'][$accent];
        $accentHex = ['brand' => '#2980b9', 'amber' => '#d97706', 'emerald' => '#059669', 'rose' => '#c0392b', 'violet' => '#7c3aed', 'teal' => '#0d9488'][$accent];
        // The brush underline color is independent of the accent
        // (which still drives the Search button bg, hover state,
        // etc). Defaults to accent hex but can be overridden via
        // the curve_color payload field for a totally different
        // brush tint.
        $curveColor = trim((string) ($p['curve_color'] ?? ''));
        if ($curveColor === '' || !preg_match('/^#[0-9a-fA-F]{3,8}$/', $curveColor)) {
            $curveColor = $accentHex;
        }
        // On the immersive (dark) hero the accent phrase needs a light
        // color; decided here because the title markup is built next.
        $hasHeroMedia = trim((string) ($p['background_image'] ?? '')) !== '' || trim((string) ($p['background_video'] ?? '')) !== '';
        if ($hasHeroMedia && ($p['hero_style'] ?? 'immersive') !== 'light') {
            $accentText = 'text-[#ffd166]';
        }

        // Title with {{accent}}...{{/accent}} support, optional
        // line-break before the accent span, and optional curved
        // SVG underline on a chosen word in the pre-accent text.
        $breakBefore = (bool) ($p['title_break_before_accent'] ?? false);
        $curveWord = trim((string) ($p['title_curve_word'] ?? ''));
        $titleHtml = '';
        $slotScript = '';
        if ($title !== '') {
            if (preg_match('/(.*?)\{\{accent\}\}(.+?)\{\{\/accent\}\}(.*)/s', $title, $m)) {
                $preText = $this->e(trim($m[1]));
                if ($curveWord !== '' && $preText !== '') {
                    $escCurve = preg_quote($curveWord, '/');
                    // Filled brush silhouette (not stroked) — true
                    // brush taper: thin at BOTH tips, thick in the
                    // middle. Shape is a closed path: top edge cubic
                    // from (8,7) → (225,8), vertical right tip (225,8)
                    // → (225,10), bottom edge cubic back to (8,9),
                    // implicit close to (8,7).
                    // Widths along the brush:
                    //   left tip  (x=8):    9-7 = 2 units (thin)
                    //   apex      (x~104):  bottom y(.5) - top y(.5)
                    //                       = 27.5 - 21.75 = 5.75
                    //                       units (thick middle)
                    //   right tip (x=225):  10-8 = 2 units (thin)
                    // Controls pushed deeper (y=25/28 top, y=32/35
                    // bottom) for a more visible arc — brush apex
                    // now sits near the bottom of viewBox 28.
                    $curveSpan = '<span class="rg-uss-curve">' . $this->e($curveWord)
                        . '<svg class="rg-uss-curve-svg" viewBox="0 0 240 28" aria-hidden="true">'
                        . '<path d="M 8 7 C 60 25 140 28 225 8 L 225 10 C 140 35 60 32 8 9 Z" fill="currentColor"/>'
                        . '</svg>'
                        . '</span>';
                    $preText = preg_replace('/\b' . $escCurve . '\b/u', $curveSpan, $preText, 1);
                }
                $separator = $breakBefore ? '<span class="rg-uss-title-break" aria-hidden="true"></span>' : ($m[1] !== '' ? ' ' : '');

                // Accent phrase. When it reads "Word by Word" (e.g.
                // "Island by Island") and the slot effect isn't disabled
                // via payload, render it as a casino slot-machine: the
                // word spins fast through a travel-themed list then snaps
                // to a stop, on repeat. The plain phrase stays in the
                // markup (sr-only) for crawlers, screen readers, no-JS.
                $accentInner = trim($m[2]);
                $accentSpan = '<span class="' . $accentText . '">' . $this->e($accentInner) . '</span>';
                $slotEnabled = !isset($p['title_slot']) || (bool) $p['title_slot'];
                if ($slotEnabled && preg_match('/^([\p{L}]+)\s+by\s+\1$/u', $accentInner, $sm)) {
                    $canonical = $sm[1];
                    $rawWords = $p['title_slot_words'] ?? ['Island', 'Beach', 'Sunset', 'Taste', 'Trail', 'Feast', 'Lagoon', 'Story', 'Harbor'];
                    if (is_string($rawWords)) $rawWords = preg_split('/\s*,\s*/', trim($rawWords));
                    $words = [];
                    foreach (array_merge([$canonical], (array) $rawWords) as $w) {
                        $w = trim((string) $w);
                        if ($w !== '' && preg_match('/^[\p{L}]+$/u', $w) && !in_array($w, $words, true)) $words[] = $w;
                    }
                    if (count($words) >= 2) {
                        $slotId = 'rg-uss-slot-' . substr(md5($title), 0, 6);
                        // Vertical reel: the whole "Word by Word" line (incl.
                        // "by") scrolls up like a physical slot machine and
                        // decelerates onto a stop. The viewport is one line
                        // tall with overflow hidden; the reel is a column of
                        // stacked lines that translateY through them.
                        $reelLine = $this->e($canonical) . ' by ' . $this->e($canonical);
                        $accentSpan = '<span class="' . $accentText . ' rg-uss-slot">'
                            . '<span class="sr-only">' . $this->e($accentInner) . '</span>'
                            . '<span class="rg-uss-reel-vp" aria-hidden="true">'
                            . '<span class="rg-uss-reel" id="' . $slotId . '" data-slot-words="' . $this->e(implode(',', $words)) . '">'
                            . '<span class="rg-uss-reel-item">' . $reelLine . '</span>'
                            . '</span></span></span>';
                        $slotScript = '<style>'
                            . '.rg-uss-slot{display:inline-block}'
                            . '.rg-uss-reel-vp{display:inline-block;overflow:hidden;vertical-align:top;max-width:100%}'
                            . '.rg-uss-reel{display:block;will-change:transform}'
                            . '.rg-uss-reel-item{display:block;text-align:center;white-space:nowrap}'
                            . '@keyframes rg-uss-reel-blur{0%{filter:blur(0)}10%{filter:blur(1px)}45%{filter:blur(.3px)}70%{filter:blur(0)}100%{filter:blur(0)}}'
                            . '.rg-uss-reel.spinning{animation:rg-uss-reel-blur 4.9s linear}'
                            . '@media(prefers-reduced-motion:reduce){.rg-uss-reel{transform:none!important;animation:none!important}}'
                            . '</style>'
                            . '<script>(function(){'
                            . 'var reel=document.getElementById(' . json_encode($slotId) . ');if(!reel)return;'
                            . 'var vp=reel.parentNode;'
                            . 'if(window.matchMedia&&window.matchMedia("(prefers-reduced-motion: reduce)").matches)return;'
                            . 'var words=(reel.getAttribute("data-slot-words")||"").split(",").filter(Boolean);if(words.length<2)return;'
                            . 'var BY=" by ";'
                            . 'function item(w){return "<span class=\'rg-uss-reel-item\'>"+w+BY+w+"</span>";}'
                            . 'var H=0,busy=false,current=words[0],idx=0,rt;'
                            . 'function measure(){reel.style.transition="none";reel.style.lineHeight="";vp.style.width="auto";vp.style.height="auto";reel.style.transform="translateY(0)";reel.innerHTML=words.map(item).join("");var nat=reel.children[0].getBoundingClientRect().height;H=Math.ceil(nat)+8;vp.style.width=(Math.ceil(vp.offsetWidth)+6)+"px";reel.style.lineHeight=H+"px";vp.style.height=H+"px";reel.innerHTML=item(current);reel.style.transform="translateY(0)";void reel.offsetHeight;}'
                            . 'measure();'
                            . 'if(document.fonts&&document.fonts.ready){document.fonts.ready.then(function(){if(!busy)measure();});}'
                            . 'window.addEventListener("load",function(){if(!busy)measure();});'
                            . 'window.addEventListener("resize",function(){clearTimeout(rt);rt=setTimeout(function(){if(!busy)measure();},180);});'
                            . 'function rnd(){return words[Math.floor(Math.random()*words.length)];}'
                            . 'function spin(){busy=true;idx=(idx+1)%words.length;var target=words[idx];var seq=[current];var n=38+Math.floor(Math.random()*10);for(var i=0;i<n;i++){seq.push(rnd());}seq.push(target);seq.push(target);reel.style.transition="none";reel.innerHTML=seq.map(item).join("");reel.style.transform="translateY(0)";void reel.offsetHeight;reel.classList.add("spinning");var dist=reel.lastElementChild.getBoundingClientRect().top-reel.firstElementChild.getBoundingClientRect().top;reel.style.transition="transform 4.9s cubic-bezier(.16,1,.3,1)";reel.style.transform="translateY(-"+dist+"px)";var landed=false;var done=function(e){if(e&&e.propertyName&&e.propertyName!=="transform")return;if(landed)return;landed=true;reel.removeEventListener("transitionend",done);reel.classList.remove("spinning");current=target;reel.style.transition="none";reel.innerHTML=item(current);reel.style.transform="translateY(0)";void reel.offsetHeight;busy=false;setTimeout(spin,2400);};reel.addEventListener("transitionend",done);setTimeout(done,5200);}'
                            . 'setTimeout(spin,2000);'
                            . '})();</script>';
                    }
                }

                $titleHtml = $preText
                    . $separator
                    . $accentSpan
                    . ($m[3] !== '' ? ' ' : '')
                    . $this->e(trim($m[3]));
            } else {
                $titleHtml = $this->e($title);
            }
        }

        $placeholder = $this->e((string) ($p['placeholder'] ?? 'Try Coron, lechon, Sinulog, El Nido…'));
        $tabs = $p['tabs'] ?? [
            ['value' => 'all', 'label' => 'All'],
            ['value' => 'destination', 'label' => 'Destinations'],
            ['value' => 'resort', 'label' => 'Stays'],
            ['value' => 'restaurant', 'label' => 'Food'],
            ['value' => 'spot', 'label' => 'Spots'],
            ['value' => 'region', 'label' => 'Regions'],
            ['value' => 'blog', 'label' => 'Blog'],
        ];
        if (!is_array($tabs)) $tabs = [];
        $chips = $p['chips'] ?? ['Cebu', 'Palawan', 'Tagaytay', 'Boracay', 'Siargao', 'Vigan', 'Mt. Pulag'];
        if (!is_array($chips)) $chips = [];
        $labelsJson = $p['labels_json'] ?? '{"destination":"Destinations","resort":"Stays","restaurant":"Food finds","spot":"Tourist spots","region":"Regions","blog":"Blog"}';
        if (is_array($labelsJson)) $labelsJson = json_encode($labelsJson);
        $emptyHint = $this->e((string) ($p['empty_hint'] ?? 'Try a region, a city name, a dish, or a spot like Mt. Pulag.'));

        $boxId = 'rg-uss-' . substr(md5(json_encode([$title])), 0, 6);
        $dataId = $boxId . '-data';
        $panelId = $boxId . '-panel';

        // Optional background image. When set, a darker gradient
        // overlay covers the image and the eyebrow/title/tagline
        // switch from slate-900 to white for legibility.
        $bgImage = trim((string) ($p['background_image'] ?? ''));
        $bgImageUrl = '';
        if ($bgImage !== '') {
            $bgImageUrl = str_starts_with($bgImage, 'http') || str_starts_with($bgImage, '/')
                ? $bgImage : '/storage/' . ltrim($bgImage, '/');
        }
        $hasBgImage = $bgImageUrl !== '';

        // Optional background video. Accepts a YouTube URL (watch,
        // share, youtu.be, or /embed/ form). When set, a muted+looped
        // iframe sits behind the content with a heavy white scrim so
        // the text stays slate-900 (the video reads as a faded back-
        // ground watermark, not a hero photo).
        $bgVideo = trim((string) ($p['background_video'] ?? ''));
        $bgVideoId = '';
        if ($bgVideo !== '') {
            if (preg_match('#(?:youtube\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/)|youtu\.be/)([A-Za-z0-9_-]{11})#', $bgVideo, $vm)) {
                $bgVideoId = $vm[1];
            } elseif (preg_match('/^[A-Za-z0-9_-]{11}$/', $bgVideo)) {
                $bgVideoId = $bgVideo;
            }
        }
        $hasBgVideo = $bgVideoId !== '';
        // Self-hosted clip (e.g. /videos/hero-philippines.mp4): no YouTube
        // player, branding, cookies or 1 MB of player JS.
        $bgVideoFile = '';
        if (!$hasBgVideo && $bgVideo !== '' && preg_match('~\.(mp4|webm|m4v)(\?.*)?$~i', $bgVideo)) {
            $bgVideoFile = (str_starts_with($bgVideo, 'http') || str_starts_with($bgVideo, '/')) ? $bgVideo : '/storage/' . ltrim($bgVideo, '/');
        }

        // Immersive mode (default whenever there's a photo or video): the
        // media shows through a dark ocean scrim and the copy turns white.
        // hero_style = "light" restores the old faded-watermark look.
        $immersive = ($hasBgImage || $hasBgVideo || $bgVideoFile !== '') && ($p['hero_style'] ?? 'immersive') !== 'light';
        // Poster shown under the video while YouTube loads, and instead of
        // the video on phones (no autoplay iframe = far less data + no
        // YouTube chrome flashing up on mobile Safari).
        $poster = trim((string) ($p['background_poster'] ?? ''));
        if ($poster !== '' && !str_starts_with($poster, 'http') && !str_starts_with($poster, '/')) {
            $poster = '/storage/' . ltrim($poster, '/');
        }
        $posterDesktop = $poster !== '' ? $poster : '/images/hero-palawan-1600.webp';
        $posterMobile = $poster !== '' ? $poster : '/images/hero-palawan-960.webp';
        if ($immersive) {
            $accentText = 'text-[#ffd166]';
        }

        // No overflow:hidden on the section itself — .rg-uss-video
        // already clips the oversized iframe internally, and
        // overflow:hidden here would also clip the typeahead panel
        // that drops down below the search shell.
        $sectionStyle = 'margin-left:calc(50% - 50vw);margin-right:calc(50% - 50vw);width:100vw;max-width:100vw;position:relative';
        if ($hasBgImage) {
            $sectionStyle .= ';background-image:url(\'' . $this->e($bgImageUrl) . '\');background-size:cover;background-position:center';
        }
        // Text color flips to white only for photo backgrounds. The
        // video uses a light white scrim that fades the footage but
        // keeps slate-900 text readable through it.
        $onDark = $hasBgImage || $immersive;
        $titleColor = $onDark ? 'text-white' : 'text-slate-900';
        $taglineColor = $onDark ? 'text-white/90' : 'text-slate-600';
        $eyebrowColor = $onDark ? 'text-white/85' : $accentText;
        $statsValueColor = $onDark ? 'text-white' : 'text-slate-900';
        $statsLabelColor = $onDark ? 'text-white/80' : 'text-slate-600';

        // Surface the editor's background alt/title as SEO/a11y hints on
        // the hero (it's a CSS background, so there's no native <img> alt).
        $bgA11y = '';
        if ($hasBgImage) {
            $bgAlt = trim((string) ($p['background_alt'] ?? ''));
            if ($bgAlt !== '') $bgA11y .= ' role="img" aria-label="' . $this->e($bgAlt) . '"';
            $bgA11y .= $this->titleAttr($p['background_title'] ?? '');
        }
        $out = '<section class="rg-uss ' . ($immersive ? 'rg-uss--immersive' : $bgClass) . '" style="' . $sectionStyle . '"' . $bgA11y . '>';
        // Photo-mode dark overlay — enough to keep large titles readable
        // on any photo without muddying the image too much. Title block
        // gets a slight extra text-shadow for crispness.
        if ($hasBgImage) {
            $out .= '<div class="absolute inset-0 pointer-events-none" style="background:linear-gradient(180deg,rgba(15,23,42,0.55) 0%,rgba(15,23,42,0.35) 30%,rgba(15,23,42,0.55) 100%)"></div>';
        }
        if ($bgVideoFile !== '' && $immersive) {
            $heroId = 'rg-uss-hero-' . substr(md5($bgVideoFile . $title), 0, 6);
            $out .= '<div class="rg-uss-video" id="' . $heroId . '" aria-hidden="true">'
                . '<video muted loop playsinline preload="none" disablepictureinpicture tabindex="-1" data-src="' . $this->e($bgVideoFile) . '"></video>'
                . '<div class="rg-uss-poster" style="--poster-d:url(\'' . $this->e($posterDesktop) . '\');--poster-m:url(\'' . $this->e($posterMobile) . '\')"></div>'
                . '</div>';
            $out .= '<div class="rg-uss-scrim" aria-hidden="true"></div>';
            // Phones, reduced motion and data saver keep the still poster.
            $out .= '<script>(function(){var w=document.getElementById(' . json_encode($heroId) . ');if(!w)return;'
                . 'var v=w.querySelector("video"),p=w.querySelector(".rg-uss-poster");'
                . 'var mm=window.matchMedia||function(){return{matches:false}};'
                . 'if(!mm("(min-width: 768px)").matches||mm("(prefers-reduced-motion: reduce)").matches||(navigator.connection&&navigator.connection.saveData))return;'
                . 'v.addEventListener("playing",function(){p.classList.add("is-hidden")},{once:true});'
                . 'v.src=v.getAttribute("data-src");var pr=v.play();if(pr&&pr.catch)pr.catch(function(){});'
                . '})();</script>';
        }
        if ($hasBgVideo && $immersive) {
            $ytStart = max(0, (int) ($p['video_start_seconds'] ?? 10));
            $ytSrc = 'https://www.youtube.com/embed/' . $bgVideoId
                . '?autoplay=1&mute=1&loop=1&playlist=' . $bgVideoId
                . '&controls=0&showinfo=0&modestbranding=1&rel=0'
                . '&playsinline=1&iv_load_policy=3&disablekb=1&fs=0&enablejsapi=1'
                . '&start=' . $ytStart;
            $heroId = 'rg-uss-hero-' . substr(md5($bgVideoId . $title), 0, 6);
            $out .= '<div class="rg-uss-video" id="' . $heroId . '" aria-hidden="true">'
                . '<iframe data-src="' . $this->e($ytSrc) . '" frameborder="0" allow="autoplay; encrypted-media; picture-in-picture"'
                . ' referrerpolicy="strict-origin-when-cross-origin" title="" tabindex="-1"></iframe>'
                . '<div class="rg-uss-poster" style="--poster-d:url(\'' . $this->e($posterDesktop) . '\');--poster-m:url(\'' . $this->e($posterMobile) . '\')"></div>'
                . '</div>';
            $out .= '<div class="rg-uss-scrim" aria-hidden="true"></div>';
            // Load the video only on wider screens with motion allowed and
            // no data saver; reveal it once YouTube reports "playing" so
            // its loading spinner / play button never shows.
            $out .= '<script>(function(){var w=document.getElementById(' . json_encode($heroId) . ');if(!w)return;'
                . 'var f=w.querySelector("iframe"),p=w.querySelector(".rg-uss-poster");'
                . 'var mm=window.matchMedia||function(){return{matches:false}};'
                . 'if(!mm("(min-width: 768px)").matches||mm("(prefers-reduced-motion: reduce)").matches||(navigator.connection&&navigator.connection.saveData))return;'
                . 'f.src=f.getAttribute("data-src")+"&origin="+encodeURIComponent(location.origin);'
                . 'f.addEventListener("load",function(){try{f.contentWindow.postMessage(JSON.stringify({event:"listening",id:1,channel:"widget"}),"*")}catch(e){}});'
                . 'window.addEventListener("message",function(e){if(!/(^|\.)youtube(-nocookie)?\.com$/.test((e.origin||"").replace(/^https?:\/\//,"")))return;var d;try{d=typeof e.data==="string"?JSON.parse(e.data):e.data}catch(x){return}if(!d)return;'
                . 'var st=d.event==="onStateChange"?d.info:(d.info&&d.info.playerState);if(st===1){p.classList.add("is-hidden")}});'
                . '})();</script>';
        }
        // Video-mode background — muted, looped, no controls,
        // pointer-events disabled. The iframe is over-sized so that
        // its 16:9 aspect covers any section aspect ratio. A heavy
        // white scrim above it fades the video so the slate-900 text
        // remains crisp and the page still reads as a clean hero.
        if ($hasBgVideo && !$immersive) {
            $ytStart = max(0, (int) ($p['video_start_seconds'] ?? 10));
            $ytSrc = 'https://www.youtube.com/embed/' . $bgVideoId
                . '?autoplay=1&mute=1&loop=1&playlist=' . $bgVideoId
                . '&controls=0&showinfo=0&modestbranding=1&rel=0'
                . '&playsinline=1&iv_load_policy=3&disablekb=1&fs=0'
                . '&start=' . $ytStart;
            $out .= '<div class="rg-uss-video" aria-hidden="true">';
            $out .= '<iframe src="' . $this->e($ytSrc) . '" frameborder="0"'
                . ' allow="autoplay; encrypted-media; picture-in-picture"'
                . ' loading="eager" referrerpolicy="strict-origin-when-cross-origin"'
                . ' title=""></iframe>';
            $out .= '</div>';
            $out .= '<div class="rg-uss-video-scrim" aria-hidden="true"></div>';
            // Init overlay — solid white for ~600ms then fades over
            // ~900ms. Masks the YouTube loading state (big center
            // play button and any control flicker) until the muted
            // autoplay has actually started.
            $out .= '<div class="rg-uss-video-init" aria-hidden="true"></div>';
        }
        $out .= '<div class="relative z-10 max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 ' . ($immersive ? 'pt-16 pb-14 sm:pt-20 sm:pb-16 md:pt-28 md:pb-24 lg:pt-32 lg:pb-28' : 'py-16 md:py-24') . ' text-center">';
        if ($eyebrow !== '') $out .= '<div class="' . ($immersive ? 'inline-flex items-center gap-2 rounded-full bg-white/10 ring-1 ring-white/25 backdrop-blur px-3.5 py-1.5 text-[11px] sm:text-xs ' : 'text-[13px] ') . 'uppercase tracking-[0.22em] font-bold ' . $eyebrowColor . ' mb-5">' . $eyebrow . '</div>';
        if ($titleHtml !== '') $out .= '<h1 class="text-[2.35rem] sm:text-5xl md:text-6xl font-extrabold tracking-tight ' . $titleColor . ' mb-5 leading-[1.5] md:leading-[1.4]"' . ($onDark ? ' style="text-shadow:0 2px 24px rgba(7,18,29,0.45)"' : '') . '>' . $titleHtml . '</h1>';
        if ($slotScript !== '') $out .= $slotScript;
        if ($tagline !== '') $out .= '<p class="text-base sm:text-lg md:text-xl leading-relaxed ' . $taglineColor . ' max-w-2xl mx-auto mb-8 md:mb-10"' . ($onDark ? ' style="text-shadow:0 1px 12px rgba(7,18,29,0.5)"' : '') . '>' . $tagline . '</p>';

        // Search shell
        $out .= '<div class="rg-uss-search" data-rg-search>';
        $out .= '<div class="rg-uss__tabs" role="tablist">';
        foreach ($tabs as $i => $tab) {
            $val = $this->e((string) ($tab['value'] ?? 'all'));
            $lab = $this->e((string) ($tab['label'] ?? ''));
            $active = $i === 0 ? ' is-active' : '';
            $sel = $i === 0 ? 'true' : 'false';
            $out .= '<button type="button" class="rg-uss__tab' . $active . '" role="tab" aria-selected="' . $sel . '" data-rg-filter="' . $val . '">' . $lab . '</button>';
        }
        $out .= '</div>';
        $out .= '<div class="rg-uss__core">';
        $out .= '<div class="rg-uss__shell">';
        $out .= '<svg class="rg-uss__pin" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>';
        $out .= '<input id="' . $boxId . '" type="search" class="rg-uss__input" placeholder="' . $placeholder . '" autocomplete="off" spellcheck="false" role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="' . $panelId . '">';
        $out .= '<button type="button" class="rg-uss__clear" aria-label="Clear" hidden><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round"><path d="M6 6l12 12M18 6 6 18"/></svg></button>';
        $out .= '<button type="button" class="rg-uss__submit" aria-label="Search"><svg class="rg-uss__submit-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg><span>Search</span></button>';
        // Alt CTA inside the shell, after Search. "or" sits as
        // plain text between Search and the red pill so the pill
        // reads as a clean "Create Your Adventure" CTA on its own.
        // Right-pointing arrow inside the pill nudges right
        // periodically. Click focuses the search input. On small
        // screens the "or" text + button label both hide; only
        // the animated arrow shows (aria-label preserves context).
        $out .= '<span class="rg-uss__alt-or" aria-hidden="true">or</span>';
        $out .= '<button type="button" class="rg-uss__alt" aria-label="Create Your Adventure" onclick="document.getElementById(\'' . $boxId . '\').focus()">';
        $out .= '<span class="rg-uss__alt-text">Create Your Adventure</span>';
        $out .= '<svg class="rg-uss__alt-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M12 5l7 7-7 7"/></svg>';
        $out .= '</button>';
        $out .= '</div>';
        $out .= '<div class="rg-uss__panel" id="' . $panelId . '" role="listbox" hidden></div>';
        $out .= '</div>';
        if (!empty($chips)) {
            $out .= '<div class="rg-uss__chips" aria-hidden="true"><span>Popular:</span>';
            foreach ($chips as $chip) {
                $cval = $this->e((string) $chip);
                $out .= '<button type="button" class="rg-uss__chip" data-rg-quick="' . $cval . '">' . $cval . '</button>';
            }
            $out .= '</div>';
        }
        $out .= '</div>';

        // Stats row
        $stats = $p['stats'] ?? [];
        if (is_array($stats) && !empty($stats)) {
            $out .= '<div class="mt-10 flex flex-wrap justify-center gap-8 text-sm ' . $statsLabelColor . '">';
            foreach ($stats as $s) {
                $label = $this->e((string) ($s['label'] ?? ''));
                $value = $this->resolveStatValueSimple($s, (string) ($s['value_source'] ?? 'literal'), $context);
                if ($value === null && !empty($s['value'])) $value = (string) $s['value'];
                if ($value === null) continue;
                $out .= '<div><strong class="text-2xl ' . $statsValueColor . ' block">' . $this->e($value) . '</strong> ' . $label . '</div>';
            }
            $out .= '</div>';
        }
        $out .= '</div>';

        // CSS — search styling that matches modern travel sites
        $out .= '<style>'
            . '.rg-uss-search{max-width:1000px;width:100%;margin:0 auto;position:relative;z-index:10;--rg-acc:' . $accentHex . '}'
            . '.rg-uss__tabs{display:flex;flex-wrap:wrap;justify-content:center;gap:.4rem;margin-bottom:1.1rem}'
            . '.rg-uss__tab{display:inline-flex;align-items:center;padding:.55rem 1.05rem;background:rgba(255,255,255,.85);border:1.5px solid #e2e8f0;border-radius:999px;font-size:.85rem;font-weight:600;color:#475569;cursor:pointer;transition:all .15s ease;backdrop-filter:blur(6px);-webkit-backdrop-filter:blur(6px)}'
            . '.rg-uss__tab:hover{border-color:#94a3b8;color:#0f172a;transform:translateY(-1px)}'
            . '.rg-uss__tab.is-active{background:#0f172a;border-color:#0f172a;color:#fff;box-shadow:0 6px 14px -4px rgba(15,23,42,.35)}'
            . '@media(min-width:768px){.rg-uss__tab{padding:.65rem 1.25rem;font-size:.92rem}}'
            . '.rg-uss__core{position:relative}'
            . '.rg-uss__shell{position:relative;display:flex;align-items:center;background:#fff;border:2px solid #0f172a;border-radius:999px;padding:.45rem;transition:border-color .18s ease;box-shadow:0 12px 24px -12px rgba(15,23,42,.18)}'
            . '@media(min-width:768px){.rg-uss__shell{padding:.55rem}}'
            . '.rg-uss__shell:focus-within{border-color:var(--rg-acc)}'
            . '.rg-uss__pin{flex:0 0 auto;width:1.3rem;height:1.3rem;color:#475569;margin-left:1rem;margin-right:.5rem}'
            . '@media(min-width:768px){.rg-uss__pin{width:1.5rem;height:1.5rem;margin-left:1.4rem;margin-right:.7rem}}'
            . '.rg-uss__input{flex:1 1 auto;min-width:0;background:transparent!important;border:0!important;outline:0!important;box-shadow:none!important;font-size:1rem;line-height:1.2;color:#0f172a;padding:.85rem .3rem;font-weight:500}'
            . '.rg-uss__input::placeholder{color:#94a3b8;font-weight:400}'
            . '.rg-uss__input::-webkit-search-cancel-button{display:none!important;-webkit-appearance:none!important}'
            . '@media(min-width:768px){.rg-uss__input{font-size:1.2rem;padding:1rem .4rem}}'
            . '.rg-uss__clear{flex:0 0 auto;width:2.2rem;height:2.2rem;border-radius:999px;background:#f1f5f9;color:#475569;border:0;cursor:pointer;display:flex;align-items:center;justify-content:center;margin-right:.5rem;transition:all .15s ease}'
            . '.rg-uss__clear[hidden]{display:none!important}'
            . '.rg-uss__clear svg{width:.85rem;height:.85rem}'
            . '.rg-uss__clear:hover{background:#e2e8f0;color:#0f172a}'
            . '.rg-uss__submit{flex:0 0 auto;display:inline-flex;align-items:center;gap:.45rem;background:var(--rg-acc);color:#fff;border:0;border-radius:999px;padding:.85rem 1.4rem;font-weight:700;font-size:.95rem;cursor:pointer;transition:all .18s ease;letter-spacing:.01em}'
            . '.rg-uss__submit-ico{width:1.05em;height:1.05em;flex:0 0 auto}'
            . '@media(min-width:768px){.rg-uss__submit{padding:1rem 1.8rem;font-size:1rem}}'
            . '.rg-uss__submit:hover{transform:translateY(-1px) scale(1.02);box-shadow:0 12px 24px -8px rgba(0,0,0,.25)}'
            . '.rg-uss__alt-or{flex:0 0 auto;margin:0 .4rem;font-size:.95rem;font-weight:600;color:#475569;white-space:nowrap}'
            . '@media(min-width:768px){.rg-uss__alt-or{font-size:1rem;margin:0 .6rem}}'
            . '@media(max-width:639px){.rg-uss__alt-or{display:none}}'
            . '.rg-uss__alt{flex:0 0 auto;display:inline-flex;align-items:center;gap:.5rem;padding:.85rem 1.4rem;font-size:.95rem;font-weight:700;color:#fff;background:#ef4444;border:0;cursor:pointer;border-radius:999px;transition:all .18s ease;white-space:nowrap;letter-spacing:.01em}'
            . '@media(min-width:768px){.rg-uss__alt{padding:1rem 1.6rem;font-size:1rem}}'
            . '.rg-uss__alt:hover{transform:translateY(-1px) scale(1.02);background:#dc2626}'
            . '.rg-uss__alt-arrow{width:1.15rem;height:1.15rem;flex-shrink:0;animation:rgUssArrowNudge 1.6s ease-in-out infinite}'
            . '@keyframes rgUssArrowNudge{0%,100%{transform:translateX(0)}50%{transform:translateX(5px)}}'
            . '@media(max-width:639px){.rg-uss__alt-text{display:none}.rg-uss__alt{padding:.85rem .85rem;margin-left:.15rem}}'
            . '@media(prefers-reduced-motion:reduce){.rg-uss__alt-arrow{animation:none}}'
            . '.rg-uss__chips{display:flex;flex-wrap:wrap;align-items:center;justify-content:center;gap:.45rem;margin-top:1.1rem;font-size:.82rem;color:#64748b}'
            . '.rg-uss__chips>span{font-weight:700;letter-spacing:.02em;margin-right:.25rem}'
            . '.rg-uss__chip{background:rgba(255,255,255,.85);border:1.5px solid #e2e8f0;color:#334155;padding:.4rem .85rem;border-radius:999px;font-size:.8rem;font-weight:600;cursor:pointer;transition:all .15s ease;backdrop-filter:blur(6px);-webkit-backdrop-filter:blur(6px)}'
            . '.rg-uss__chip:hover{background:var(--rg-acc);border-color:var(--rg-acc);color:#fff;transform:translateY(-1px)}'
            . '.rg-uss__panel{position:absolute;top:calc(100% + .85rem);left:0;right:0;max-height:30rem;overflow-y:auto;background:#fff;border:1px solid #e2e8f0;border-radius:1.25rem;box-shadow:0 30px 70px -20px rgba(15,23,42,.35),0 10px 24px -8px rgba(15,23,42,.15);padding:.6rem;z-index:100;animation:rgUssFade .18s ease-out;text-align:left}'
            . '@keyframes rgUssFade{from{opacity:0;transform:translateY(-6px)}to{opacity:1;transform:translateY(0)}}'
            . '.rg-uss__group-label{font-size:.68rem;font-weight:800;letter-spacing:.16em;text-transform:uppercase;color:#94a3b8;padding:.75rem 1rem .35rem}'
            . '.rg-uss__opt{display:flex;align-items:center;gap:.95rem;padding:.7rem 1rem;border-radius:.85rem;cursor:pointer;text-decoration:none;color:inherit;transition:background .12s ease}'
            . '.rg-uss__opt:hover,.rg-uss__opt.is-active{background:color-mix(in srgb,var(--rg-acc) 8%,transparent)}'
            . '.rg-uss__opt-thumb{flex:0 0 auto;width:2.6rem;height:2.6rem;border-radius:.65rem;background:color-mix(in srgb,var(--rg-acc) 10%,transparent);color:var(--rg-acc);display:flex;align-items:center;justify-content:center;overflow:hidden}'
            . '.rg-uss__opt-thumb svg{width:1.2rem;height:1.2rem}'
            . '.rg-uss__opt-body{flex:1 1 auto;min-width:0;display:flex;flex-direction:column;gap:.1rem}'
            . '.rg-uss__opt-label{display:block;font-size:.95rem;font-weight:700;color:#0f172a;text-transform:capitalize;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}'
            . '.rg-uss__opt-label mark{background:rgba(252,211,77,.55);color:inherit;padding:0 .12em;border-radius:.25em}'
            . '.rg-uss__opt-sub{display:block;font-size:.75rem;color:#64748b;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}'
            . '.rg-uss__opt-chip{flex:0 0 auto;font-size:.65rem;text-transform:uppercase;letter-spacing:.06em;font-weight:700;color:#64748b;background:#f1f5f9;padding:.2rem .5rem;border-radius:999px}'
            . '.rg-uss__opt-arrow{flex:0 0 auto;color:#cbd5e1;width:.95rem;height:.95rem}'
            . '.rg-uss__empty{padding:1.6rem 1.5rem;text-align:center;color:#64748b;font-size:.9rem;line-height:1.45}'
            . '.rg-uss-curve{position:relative;display:inline-block;color:inherit}'
            . '.rg-uss-curve-svg{position:absolute;left:-5px;width:100%;height:auto;bottom:calc(-.7rem - 10px);color:' . $curveColor . ';pointer-events:none;overflow:visible;filter:drop-shadow(0 1px 2px rgba(0,0,0,.18))}'
            . '@media(min-width:768px){.rg-uss-curve-svg{bottom:calc(-1rem - 10px)}}'
            . '.rg-uss-title-break{display:block;height:30px}'
            . '.rg-uss-video{position:absolute;inset:0;overflow:hidden;pointer-events:none;z-index:0}'
            . '.rg-uss-video iframe{position:absolute;top:50%;left:50%;width:177.78vh;height:100%;min-width:100%;min-height:56.25vw;transform:translate(-50%,-50%);border:0;pointer-events:none}'
            . '@media(min-aspect-ratio:16/9){.rg-uss-video iframe{width:100%;height:56.25vw;min-height:100%}}'
            . '.rg-uss-video-scrim{position:absolute;inset:0;background:linear-gradient(180deg,rgba(255,255,255,.82) 0%,rgba(255,255,255,.80) 50%,rgba(255,255,255,.88) 100%);pointer-events:none;z-index:1}'
            . '.rg-uss-video-init{position:absolute;inset:0;background:#ffffff;pointer-events:none;z-index:2;animation:rg-uss-video-init-out 1.5s ease-out forwards}'
            . '@keyframes rg-uss-video-init-out{0%,40%{opacity:1}100%{opacity:0}}'
            . '@media(prefers-reduced-motion:reduce){.rg-uss-video-init{animation-duration:.3s}}'
            // ---- Immersive variant ----
            . '.rg-uss--immersive{background:#0c2438;isolation:isolate}'
            . '.rg-uss-poster{position:absolute;inset:0;background-image:var(--poster-m);background-size:cover;background-position:center 60%;transition:opacity 1.2s ease;z-index:1}'
            . '@media(min-width:768px){.rg-uss-poster{background-image:var(--poster-d)}}'
            . '.rg-uss-poster.is-hidden{opacity:0}'
            . '.rg-uss--immersive .rg-uss-video iframe{opacity:1}'
            . '.rg-uss-video video{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;pointer-events:none}'
            . '.rg-uss-scrim{position:absolute;inset:0;pointer-events:none;z-index:1;background:radial-gradient(120% 80% at 50% 45%,rgba(7,18,29,.25) 0%,rgba(7,18,29,.55) 100%),linear-gradient(180deg,rgba(7,18,29,.55) 0%,rgba(12,36,56,.25) 35%,rgba(12,36,56,.35) 65%,rgba(7,18,29,.75) 100%)}'
            . '.rg-uss--immersive .rg-uss-search{--rg-acc:#ef5b3a}'
            . '.rg-uss--immersive .rg-uss__tabs{flex-wrap:nowrap;overflow-x:auto;justify-content:flex-start;scrollbar-width:none;margin-left:-1rem;margin-right:-1rem;padding:0 1rem .15rem}'
            . '.rg-uss--immersive .rg-uss__tabs::-webkit-scrollbar{display:none}'
            . '@media(min-width:768px){.rg-uss--immersive .rg-uss__tabs{flex-wrap:wrap;justify-content:center;overflow:visible;margin:0 0 1.1rem;padding:0}}'
            . '.rg-uss--immersive .rg-uss__tab{flex-shrink:0;background:rgba(255,255,255,.12);border-color:rgba(255,255,255,.28);color:#fff}'
            . '.rg-uss--immersive .rg-uss__tab:hover{border-color:rgba(255,255,255,.6);color:#fff;background:rgba(255,255,255,.2)}'
            . '.rg-uss--immersive .rg-uss__tab.is-active{background:#fff;border-color:#fff;color:#0b1b2b;box-shadow:0 8px 20px -8px rgba(0,0,0,.45)}'
            . '.rg-uss--immersive .rg-uss__shell{border:0;box-shadow:0 24px 60px -18px rgba(0,0,0,.55),0 0 0 6px rgba(255,255,255,.12)}'
            . '.rg-uss--immersive .rg-uss__shell:focus-within{box-shadow:0 24px 60px -18px rgba(0,0,0,.55),0 0 0 6px rgba(255,209,102,.45)}'
            . '.rg-uss--immersive .rg-uss__submit{background:#13669c}'
            . '.rg-uss--immersive .rg-uss__submit:hover{background:#11527f}'
            . '.rg-uss--immersive .rg-uss__alt{background:#ef5b3a}'
            . '.rg-uss--immersive .rg-uss__alt:hover{background:#d9432a}'
            . '@media(max-width:639px){.rg-uss--immersive .rg-uss__alt{display:none}.rg-uss--immersive .rg-uss__submit span{display:none}.rg-uss--immersive .rg-uss__submit{padding:.85rem}}'
            . '.rg-uss--immersive .rg-uss__chips{color:rgba(255,255,255,.75);flex-wrap:nowrap;overflow-x:auto;justify-content:flex-start;scrollbar-width:none;margin-left:-1rem;margin-right:-1rem;padding:0 1rem}'
            . '.rg-uss--immersive .rg-uss__chips::-webkit-scrollbar{display:none}'
            . '@media(min-width:768px){.rg-uss--immersive .rg-uss__chips{flex-wrap:wrap;justify-content:center;overflow:visible;margin:1.1rem 0 0;padding:0}}'
            . '.rg-uss--immersive .rg-uss__chips>span{flex-shrink:0}'
            . '.rg-uss--immersive .rg-uss__chip{flex-shrink:0;background:rgba(255,255,255,.1);border-color:rgba(255,255,255,.25);color:#fff}'
            . '.rg-uss--immersive .rg-uss__chip:hover{background:#fff;border-color:#fff;color:#0b1b2b}'
            . '</style>';

        // JSON index + JS
        $out .= '<script id="' . $dataId . '" type="application/json">' . json_encode($searchIndex, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . '</script>';

        $emptyHintJs = json_encode($emptyHint);
        $labelsJsonJs = $labelsJson;
        $boxIdJs = json_encode($boxId);
        $dataIdJs = json_encode($dataId);

        $out .= '<script>(function(){'
            . 'var input=document.getElementById(' . $boxIdJs . ');if(!input)return;'
            . 'var root=input.closest("[data-rg-search]");'
            . 'var panel=root.querySelector(".rg-uss__panel");'
            . 'var clearBtn=root.querySelector(".rg-uss__clear");'
            . 'var chips=root.querySelectorAll(".rg-uss__chip");'
            . 'var tabs=root.querySelectorAll(".rg-uss__tab");'
            . 'var submitBtn=root.querySelector(".rg-uss__submit");'
            . 'var dataEl=document.getElementById(' . $dataIdJs . ');'
            . 'var index=[];try{index=JSON.parse(dataEl.textContent)}catch(e){index=[]}'
            . 'var LABELS=' . $labelsJsonJs . ';'
            . 'var EMPTY=' . $emptyHintJs . ';'
            . 'var TYPE_ORDER={region:0,destination:1,resort:2,restaurant:3,spot:4,blog:5};'
            . 'var MAX_PER_GROUP={region:3,destination:5,resort:4,restaurant:4,spot:4,blog:3};'
            . 'var results=[],activeIdx=-1,debounceId=0,currentFilter="all";'
            . 'function esc(s){return String(s).replace(/[&<>"\']/g,function(c){return{"&":"&amp;","<":"&lt;",">":"&gt;","\"":"&quot;","\'":"&#39;"}[c]})}'
            . 'function escRe(s){return s.replace(/[.*+?^${}()|[\\]\\\\]/g,"\\\\$&")}'
            . 'function hl(t,toks){var o=esc(t);for(var i=0;i<toks.length;i++){if(!toks[i])continue;var r=new RegExp("("+escRe(toks[i])+")","gi");o=o.replace(r,"<mark>$1</mark>")}return o}'
            . 'function score(it,q,toks){var h=(it.haystack||it.label||"").toLowerCase();if(h.indexOf(q)===0)return 1000;if(new RegExp("\\\\b"+escRe(q)).test(h))return 800;if(toks.every(function(t){return h.indexOf(t)!==-1})){var b=toks.some(function(t){return new RegExp("\\\\b"+escRe(t)).test(h)})?50:0;return 500+b}if(h.indexOf(q)!==-1)return 300;return 0}'
            . 'function search(q){var ql=q.toLowerCase().trim();if(!ql)return[];var toks=ql.split(/\\s+/).filter(Boolean);var scored=[];for(var i=0;i<index.length;i++){var it=index[i];if(currentFilter!=="all"&&it.type!==currentFilter)continue;var s=score(it,ql,toks);if(s>0)scored.push({it:it,s:s})}scored.sort(function(a,b){return(b.s-a.s)||((b.it.volume||0)-(a.it.volume||0))});if(currentFilter!=="all")return scored.slice(0,15).map(function(r){return r.it});var caps=Object.assign({},MAX_PER_GROUP);var picked=[];for(var j=0;j<scored.length;j++){var t=scored[j].it.type;if(caps[t]>0){caps[t]--;picked.push(scored[j].it)}if(picked.length>=15)break}picked.sort(function(a,b){return((TYPE_ORDER[a.type]||0)-(TYPE_ORDER[b.type]||0))||((b.volume||0)-(a.volume||0))});return picked}'
            . 'function iconFor(t){if(t==="region")return\'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 7l6-3 6 3 6-3v13l-6 3-6-3-6 3z"/><path d="M9 4v13M15 7v13"/></svg>\';if(t==="resort"||t==="restaurant")return\'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 21h18M5 21V7l8-4 8 4v14M9 9v.01M9 12v.01M9 15v.01M9 18v.01M15 9v.01M15 12v.01M15 15v.01M15 18v.01"/></svg>\';if(t==="spot")return\'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="10" r="3"/><path d="M12 2a8 8 0 0 0-8 8c0 5.5 8 12 8 12s8-6.5 8-12a8 8 0 0 0-8-8z"/></svg>\';if(t==="blog")return\'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2z"/><path d="M7 8h10M7 12h10M7 16h6"/></svg>\';return\'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>\'}'
            . 'function thumbStyle(it){if(!it.image)return"";var u=String(it.image).replace(/\'/g,"%27").replace(/"/g,"%22");return\' style="background-image:url(\\\'\'+u+\'\\\');background-size:cover;background-position:center;background-repeat:no-repeat"\'}'
            . 'function render(q){if(!results.length){panel.innerHTML=\'<div class="rg-uss__empty">No matches for <strong>"\'+esc(q)+\'"</strong>.<br>\'+esc(EMPTY)+\'</div>\';panel.hidden=false;input.setAttribute("aria-expanded","true");return}var toks=q.toLowerCase().trim().split(/\\s+/).filter(Boolean);var parts=[],lastType=null,optIdx=0;for(var i=0;i<results.length;i++){var it=results[i];if(it.type!==lastType){parts.push(\'<div class="rg-uss__group-label">\'+esc(LABELS[it.type]||it.type)+\'</div>\');lastType=it.type}var icon=it.image?"":iconFor(it.type);parts.push(\'<a class="rg-uss__opt" role="option" data-idx="\'+optIdx+\'" href="\'+esc(it.url)+\'"><span class="rg-uss__opt-thumb"\'+thumbStyle(it)+\'>\'+icon+\'</span><span class="rg-uss__opt-body"><span class="rg-uss__opt-label">\'+hl(it.label||"",toks)+\'</span>\'+(it.sub?\'<span class="rg-uss__opt-sub">\'+esc(it.sub)+\'</span>\':"")+\'</span><span class="rg-uss__opt-chip">\'+esc(LABELS[it.type]||it.type)+\'</span><svg class="rg-uss__opt-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M9 6l6 6-6 6"/></svg></a>\');optIdx++}panel.innerHTML=parts.join("");panel.hidden=false;input.setAttribute("aria-expanded","true");setActive(-1)}'
            . 'function close(){panel.hidden=true;input.setAttribute("aria-expanded","false");activeIdx=-1}'
            . 'function setActive(i){var opts=panel.querySelectorAll(".rg-uss__opt");if(!opts.length)return;opts.forEach(function(o){o.classList.remove("is-active")});if(i<0||i>=opts.length){activeIdx=-1;return}activeIdx=i;opts[i].classList.add("is-active");opts[i].scrollIntoView({block:"nearest"})}'
            . 'function runSearch(q){results=search(q);render(q)}'
            . 'input.addEventListener("input",function(e){var q=e.target.value;clearBtn.hidden=!q;clearTimeout(debounceId);if(!q.trim()){close();return}debounceId=setTimeout(function(){runSearch(q)},80)});'
            . 'input.addEventListener("focus",function(){if(input.value.trim())runSearch(input.value)});'
            . 'input.addEventListener("keydown",function(e){if(e.key==="ArrowDown"){if(panel.hidden&&input.value.trim())runSearch(input.value);e.preventDefault();var opts=panel.querySelectorAll(".rg-uss__opt");setActive(Math.min(activeIdx+1,opts.length-1))}else if(e.key==="ArrowUp"){e.preventDefault();var opts=panel.querySelectorAll(".rg-uss__opt");setActive(activeIdx<=0?opts.length-1:activeIdx-1)}else if(e.key==="Enter"){var opts=panel.querySelectorAll(".rg-uss__opt");if(!opts.length)return;e.preventDefault();var target=activeIdx>=0?opts[activeIdx]:opts[0];if(target)window.location.href=target.getAttribute("href")}else if(e.key==="Escape"){if(input.value){input.value="";clearBtn.hidden=true}close()}});'
            . 'panel.addEventListener("mousedown",function(e){var opt=e.target.closest(".rg-uss__opt");if(!opt)return;e.preventDefault();window.location.href=opt.getAttribute("href")});'
            . 'panel.addEventListener("mouseover",function(e){var opt=e.target.closest(".rg-uss__opt");if(!opt)return;setActive(parseInt(opt.dataset.idx,10))});'
            . 'clearBtn.addEventListener("click",function(){input.value="";clearBtn.hidden=true;close();input.focus()});'
            . 'chips.forEach(function(c){c.addEventListener("click",function(){var q=c.dataset.rgQuick;input.value=q;clearBtn.hidden=false;input.focus();runSearch(q)})});'
            . 'tabs.forEach(function(t){t.addEventListener("click",function(){tabs.forEach(function(x){x.classList.remove("is-active");x.setAttribute("aria-selected","false")});t.classList.add("is-active");t.setAttribute("aria-selected","true");currentFilter=t.dataset.rgFilter||"all";if(input.value.trim())runSearch(input.value);input.focus()})});'
            . 'submitBtn.addEventListener("click",function(){var opts=panel.querySelectorAll(".rg-uss__opt");if(opts.length){var target=activeIdx>=0?opts[activeIdx]:opts[0];window.location.href=target.getAttribute("href");return}if(input.value.trim())runSearch(input.value);input.focus()});'
            . 'document.addEventListener("click",function(e){if(!root.contains(e.target))close()});'
        . '})();</script>';

        $out .= '</section>';
        return $out;
    }

    /**
     * home_editorial_intro — editorial 2-col: H2 + paragraphs on
     * one side, featured photo + caption on the other. Sets the
     * site's voice right under the hero.
     *
     * Payload: heading, paragraphs[], image_src, image_alt,
     *          image_caption, image_position (left|right|none), accent
     */
    private function homeEditorialIntro(array $p, array $context): string
    {
        if (isset($p['paragraphs']) && is_string($p['paragraphs'])) {
            $t = trim($p['paragraphs']);
            if ($t !== '' && ($t[0] === '[' || $t[0] === '{')) {
                $d = json_decode($t, true);
                if (is_array($d)) $p['paragraphs'] = $d;
            } else {
                $p['paragraphs'] = array_values(array_filter(preg_split('/\n\n+/', $t)));
            }
        }
        $heading = $this->headingFx((string) ($p['heading'] ?? ''));
        $eyebrow = $this->e(trim((string) ($p['eyebrow'] ?? 'Editorial')));
        $ctaLabel = $this->e(trim((string) ($p['cta_label'] ?? '')));
        $ctaUrl = trim((string) ($p['cta_url'] ?? ''));
        $paragraphs = $p['paragraphs'] ?? [];
        if (!is_array($paragraphs)) $paragraphs = [];
        $imgSrc = trim((string) ($p['image_src'] ?? ''));
        $imgAlt = $this->e((string) ($p['image_alt'] ?? ''));
        $imgTitle = (string) ($p['image_title'] ?? '');
        $imgCaption = $this->e((string) ($p['image_caption'] ?? ''));
        $imgPosition = in_array($p['image_position'] ?? 'right', ['left', 'right', 'none'], true) ? $p['image_position'] : 'right';
        $accent = in_array($p['accent'] ?? 'brand', ['brand', 'amber', 'emerald', 'rose', 'violet', 'teal'], true) ? $p['accent'] : 'brand';
        $accentBar = ['brand' => 'bg-blue-600', 'amber' => 'bg-amber-600', 'emerald' => 'bg-emerald-600', 'rose' => 'bg-rose-600', 'violet' => 'bg-violet-600', 'teal' => 'bg-teal-600'][$accent];

        $imgUrl = '';
        if ($imgSrc !== '') {
            $imgUrl = str_starts_with($imgSrc, 'http') || str_starts_with($imgSrc, '/') ? $imgSrc : '/storage/' . ltrim($imgSrc, '/');
        }

        $prose = '<div class="space-y-5 text-base sm:text-lg leading-relaxed text-slate-700 [&_p]:m-0 text-center">';
        foreach ($paragraphs as $para) {
            $para = trim((string) $para);
            if ($para === '') continue;
            $prose .= '<p>' . $this->e($para) . '</p>';
        }
        if ($ctaLabel !== '') {
            $href = $ctaUrl !== '' ? $ctaUrl : '#';
            $prose .= '<div class="pt-2 md:pt-4"><a href="' . $this->e($href) . '" class="rg-btn rg-btn--coral rg-btn--lg no-underline">'
                . $ctaLabel
                . '<svg class="rg-cta-arrow" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 5l7 7-7 7"/></svg></a></div>';
        }
        $prose .= '</div>';

        // Image strip: prefer images[] (multi-column), else single image_src.
        $images = $p['images'] ?? [];
        if (is_string($images)) {
            $it = trim($images);
            $images = ($it !== '' && $it[0] === '[') ? (json_decode($it, true) ?: []) : array_filter(array_map('trim', preg_split('/\r?\n|,/', $it)));
        }
        if (!is_array($images)) $images = [];
        $imgItems = [];
        foreach ($images as $im) {
            if (is_array($im)) { $s = (string) ($im['src'] ?? ''); $a = (string) ($im['alt'] ?? ''); $tt = (string) ($im['title'] ?? ''); } else { $s = (string) $im; $a = ''; $tt = ''; }
            if ($s === '') continue;
            $s = (str_starts_with($s, 'http') || str_starts_with($s, '/')) ? $s : '/storage/' . ltrim($s, '/');
            $imgItems[] = ['src' => $s, 'alt' => $a !== '' ? $a : $imgAlt, 'title' => $tt !== '' ? $tt : $imgTitle];
        }
        if (empty($imgItems) && $imgUrl !== '') $imgItems[] = ['src' => $imgUrl, 'alt' => $imgAlt, 'title' => $imgTitle];

        $imagesHtml = '';
        if (count($imgItems) >= 3) {
            // Static three-column staggered layout (the middle sits lower),
            // but each slot gently crossfades between the images at random
            // intervals. No sliding / carousel motion, just random fade.
            $n = count($imgItems);
            $cid = 'rg-tpf-' . substr(md5(json_encode($imgItems)), 0, 8);
            $slots = '';
            for ($s = 0; $s < 3; $s++) {
                $offset = $s === 1 ? ' md:mt-[100px]' : '';
                $layers = '';
                foreach ($imgItems as $i => $im) {
                    $on = $i === $s ? ' is-on' : '';
                    $layers .= '<img src="' . $this->e($im['src']) . '" alt="' . $this->e($im['alt']) . '"' . $this->titleAttr($im['title'] ?? '') . ' loading="lazy" class="rg-tpf-img' . $on . '">';
                }
                $slots .= '<div class="rg-tpf-slot relative aspect-[3/4] rounded-2xl shadow-md overflow-hidden' . $offset . '" data-rg-tpf-slot>' . $layers . '</div>';
            }
            $imagesHtml = '<div id="' . $cid . '" class="grid grid-cols-3 gap-4 md:gap-6 mt-12 items-start" data-rg-tpf data-count="' . $n . '">' . $slots . '</div>';
            $imagesHtml .= '<style>.rg-tpf-img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;opacity:0;transition:opacity 1.1s ease}.rg-tpf-img.is-on{opacity:1}</style>';
            $imagesHtml .= '<script>(function(){if(window.__rgTpfInit)return;window.__rgTpfInit=1;if(window.matchMedia&&window.matchMedia("(prefers-reduced-motion: reduce)").matches)return;document.querySelectorAll("[data-rg-tpf]").forEach(function(c){var slots=[].slice.call(c.querySelectorAll("[data-rg-tpf-slot]"));var n=parseInt(c.getAttribute("data-count")||"0",10);if(!slots.length||n<2)return;var shown=slots.map(function(slot){var imgs=slot.querySelectorAll(".rg-tpf-img");for(var k=0;k<imgs.length;k++){if(imgs[k].classList.contains("is-on"))return k;}return 0;});function setSlot(si,idx){var imgs=slots[si].querySelectorAll(".rg-tpf-img");for(var k=0;k<imgs.length;k++){imgs[k].classList.toggle("is-on",k===idx);}shown[si]=idx;}function tick(){var s=Math.floor(Math.random()*slots.length);var others={};for(var j=0;j<slots.length;j++){if(j!==s)others[shown[j]]=1;}var cands=[];for(var im=0;im<n;im++){if(im!==shown[s]&&!others[im])cands.push(im);}if(cands.length){setSlot(s,cands[Math.floor(Math.random()*cands.length)]);}else{var t=s;if(slots.length>1){while(t===s)t=Math.floor(Math.random()*slots.length);}var a=shown[s],b=shown[t];setSlot(s,b);setSlot(t,a);}setTimeout(tick,1600+Math.random()*2400);}setTimeout(tick,800+Math.random()*1800);});})();</script>';
        } elseif (!empty($imgItems)) {
            $cols = max(1, min(count($imgItems), 3));
            $mid = $cols >= 3 ? intdiv(count($imgItems), 2) : -1;
            $imagesHtml = '<div class="grid grid-cols-' . $cols . ' gap-4 md:gap-6 mt-12 items-start">';
            foreach ($imgItems as $idx => $im) {
                $offset = ($idx === $mid) ? ' md:mt-[100px]' : '';
                $imagesHtml .= '<img src="' . $this->e($im['src']) . '" alt="' . $this->e($im['alt']) . '"' . $this->titleAttr($im['title'] ?? '') . ' loading="lazy" class="w-full aspect-[3/4] object-cover rounded-2xl shadow-md' . $offset . '">';
            }
            $imagesHtml .= '</div>';
        }

        // Bottom padding is overridable per block (default keeps py-16/20)
        // so an instance can sit tighter against the section below it.
        $padBottom = (string) ($p['pad_bottom'] ?? 'pb-16 md:pb-20');
        // Optional faded background photo (white scrim layered over it so the
        // text stays readable), matching the centered-hero treatment.
        $bgImage = trim((string) ($p['background_image'] ?? ''));
        $bgImageUrl = $bgImage !== '' ? ((str_starts_with($bgImage, 'http') || str_starts_with($bgImage, '/')) ? $bgImage : '/storage/' . ltrim($bgImage, '/')) : '';
        $secStyle = $bgImageUrl !== '' ? ' style="background-image:linear-gradient(rgba(255,255,255,.82),rgba(255,255,255,.9)),url(\'' . $this->e($bgImageUrl) . '\');background-size:cover;background-position:center"' : '';
        $out = '<section class="pt-16 md:pt-20 ' . $padBottom . '"' . $secStyle . '>';
        $out .= '<div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">';
        $out .= '<div class="text-center max-w-3xl mx-auto mb-10">';
        $out .= '<span class="block text-xs uppercase tracking-[0.2em] font-bold text-slate-500 mb-3">' . $eyebrow . '</span>';
        if ($heading !== '') $out .= '<h2 class="text-3xl md:text-4xl font-extrabold text-slate-900 leading-tight">' . $heading . '</h2>';
        $out .= '</div>';
        $out .= $prose;
        $out .= $imagesHtml;
        $out .= '</div></section>';
        return $out;
    }

    /**
     * home_experience_grid — 6 large image tiles, each linking to
     * a discovery hub. Photos with gradient overlay + name + tagline.
     *
     * Payload: heading, subhead, columns (2|3),
     *          categories[] of { name, tagline, url, image_src, image_alt }
     */
    private function homeExperienceGrid(array $p, array $context): string
    {
        if (isset($p['categories']) && is_string($p['categories'])) {
            $t = trim($p['categories']);
            if ($t !== '' && ($t[0] === '[' || $t[0] === '{')) {
                $d = json_decode($t, true);
                if (is_array($d)) $p['categories'] = $d;
            }
        }
        $heading = $this->e(trim((string) ($p['heading'] ?? '')));
        $subhead = $this->e(trim((string) ($p['subhead'] ?? '')));
        $categories = $p['categories'] ?? [];
        if (!is_array($categories) || empty($categories)) return '';
        $columns = max(2, min(3, (int) ($p['columns'] ?? 3)));
        $gridClass = [2 => 'sm:grid-cols-2', 3 => 'sm:grid-cols-2 lg:grid-cols-3'][$columns];

        $out = '<section class="py-16 md:py-20 bg-slate-50" style="margin-left:calc(50% - 50vw);margin-right:calc(50% - 50vw);width:100vw;max-width:100vw">';
        $out .= '<div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">';
        $out .= '<div class="mb-8 text-center max-w-3xl mx-auto">';
        if ($heading !== '') $out .= '<h2 class="text-3xl md:text-4xl font-extrabold text-slate-900 mb-3">' . $heading . '</h2>';
        if ($subhead !== '') $out .= '<p class="text-base md:text-lg text-slate-600">' . $subhead . '</p>';
        $out .= '</div>';
        $out .= '<div class="grid ' . $gridClass . ' gap-4 md:gap-5">';
        foreach ($categories as $cat) {
            $cArr = $this->toArrayShapeSimple($cat);
            $name = $this->e((string) ($cArr['name'] ?? ''));
            $tagline = $this->e((string) ($cArr['tagline'] ?? ''));
            $url = $this->e((string) ($cArr['url'] ?? '#'));
            $imgSrc = (string) ($cArr['image_src'] ?? '');
            $imgAlt = $this->e((string) ($cArr['image_alt'] ?? $name));
            if ($name === '') continue;
            $imgUrl = '';
            if ($imgSrc !== '') {
                $imgUrl = str_starts_with($imgSrc, 'http') || str_starts_with($imgSrc, '/') ? $imgSrc : '/storage/' . ltrim($imgSrc, '/');
            }
            $out .= '<a href="' . $url . '" class="rg-exp-card group">';
            if ($imgUrl !== '') {
                $out .= '<img src="' . $this->e($imgUrl) . '" alt="' . $imgAlt . '" loading="lazy" class="rg-exp-img">';
            } else {
                $out .= '<div class="rg-exp-img" style="background:linear-gradient(135deg,#475569 0%,#334155 60%,#1e293b 100%)"></div>';
            }
            $out .= '<div class="rg-exp-overlay"></div>';
            $out .= '<div class="rg-exp-body">';
            $out .= '<h3 class="rg-exp-name">' . $name . '</h3>';
            if ($tagline !== '') $out .= '<p class="rg-exp-tag">' . $tagline . '</p>';
            $out .= '<span class="rg-exp-cue">Explore '
                . '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><path d="M5 12h14M13 5l7 7-7 7"/></svg>'
                . '</span>';
            $out .= '</div></a>';
        }
        $out .= '</div></div>';
        $out .= '<style>'
            . '.rg-exp-card{position:relative;display:block;height:340px;border-radius:1.1rem;overflow:hidden;background:#e2e8f0;box-shadow:0 4px 12px -4px rgba(15,23,42,.18);transition:transform .4s cubic-bezier(.22,1,.36,1),box-shadow .4s ease;text-decoration:none;color:inherit}'
            . '@media(min-width:768px){.rg-exp-card{height:380px}}'
            . '.rg-exp-card:hover{transform:translateY(-6px);box-shadow:0 24px 48px -16px rgba(15,23,42,.3)}'
            . '.rg-exp-img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;transition:transform .9s cubic-bezier(.22,1,.36,1)}'
            . '.rg-exp-card:hover .rg-exp-img{transform:scale(1.05)}'
            . '.rg-exp-overlay{position:absolute;inset:0;background:linear-gradient(180deg,rgba(15,23,42,.05) 0%,rgba(15,23,42,.35) 45%,rgba(15,23,42,.85) 100%);pointer-events:none}'
            . '.rg-exp-body{position:absolute;left:0;right:0;bottom:0;padding:1.5rem 1.6rem;color:#fff}'
            . '.rg-exp-name{font-size:1.6rem;font-weight:800;line-height:1.15;text-shadow:0 2px 12px rgba(0,0,0,.4);margin:0 0 .35rem;letter-spacing:-.01em}'
            . '@media(min-width:768px){.rg-exp-name{font-size:1.85rem}}'
            . '.rg-exp-tag{font-size:.95rem;color:rgba(255,255,255,.92);margin:0 0 .85rem;line-height:1.4;max-width:30ch}'
            . '.rg-exp-cue{display:inline-flex;align-items:center;gap:.4rem;font-size:.85rem;font-weight:700;color:#fef3c7;letter-spacing:.04em;text-transform:uppercase;transition:gap .25s ease}'
            . '.rg-exp-card:hover .rg-exp-cue{gap:.7rem}'
            . '.rg-exp-cue svg{width:.95rem;height:.95rem;transition:transform .25s ease}'
            . '.rg-exp-card:hover .rg-exp-cue svg{transform:translateX(.2rem)}'
            . '</style>';
        $out .= '</section>';
        return $out;
    }

    /**
     * home_hub_links — 4 hub-page link cards (Eat / Do / Buy / Meet).
     * Compact card row with icon + label + tagline + arrow.
     *
     * Payload: heading, subhead, hubs[] of { label, url, icon, tagline }
     */
    private function homeHubLinks(array $p, array $context): string
    {
        if (isset($p['hubs']) && is_string($p['hubs'])) {
            $t = trim($p['hubs']);
            if ($t !== '' && ($t[0] === '[' || $t[0] === '{')) {
                $d = json_decode($t, true);
                if (is_array($d)) $p['hubs'] = $d;
            }
        }
        $heading = $this->e(trim((string) ($p['heading'] ?? '')));
        $subhead = $this->e(trim((string) ($p['subhead'] ?? '')));
        $hubs = $p['hubs'] ?? [];
        if (!is_array($hubs) || empty($hubs)) return '';

        $accentMap = [
            'rose' => ['bg' => 'bg-rose-50', 'text' => 'text-rose-700', 'border' => 'hover:border-rose-300'],
            'emerald' => ['bg' => 'bg-emerald-50', 'text' => 'text-emerald-700', 'border' => 'hover:border-emerald-300'],
            'violet' => ['bg' => 'bg-violet-50', 'text' => 'text-violet-700', 'border' => 'hover:border-violet-300'],
            'teal' => ['bg' => 'bg-teal-50', 'text' => 'text-teal-700', 'border' => 'hover:border-teal-300'],
            'amber' => ['bg' => 'bg-amber-50', 'text' => 'text-amber-700', 'border' => 'hover:border-amber-300'],
            'brand' => ['bg' => 'bg-blue-50', 'text' => 'text-blue-700', 'border' => 'hover:border-blue-300'],
        ];

        $out = '<section class="py-16 md:py-20">';
        $out .= '<div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">';
        $out .= '<div class="mb-8 max-w-3xl">';
        if ($heading !== '') $out .= '<h2 class="text-3xl md:text-4xl font-extrabold text-slate-900 mb-3">' . $heading . '</h2>';
        if ($subhead !== '') $out .= '<p class="text-base md:text-lg text-slate-600">' . $subhead . '</p>';
        $out .= '</div>';
        $out .= '<div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4">';
        foreach ($hubs as $h) {
            $hArr = $this->toArrayShapeSimple($h);
            $label = $this->e((string) ($hArr['label'] ?? ''));
            $url = $this->e((string) ($hArr['url'] ?? '#'));
            $icon = (string) ($hArr['icon'] ?? '🌟');
            $tagline = $this->e((string) ($hArr['tagline'] ?? ''));
            $accent = $hArr['accent'] ?? 'brand';
            if (!isset($accentMap[$accent])) $accent = 'brand';
            $am = $accentMap[$accent];
            if ($label === '') continue;
            $out .= '<a href="' . $url . '" class="group block rounded-2xl border border-slate-200 ' . $am['border'] . ' bg-white hover:shadow-lg p-5 transition-all">';
            $out .= '<div class="w-12 h-12 rounded-xl ' . $am['bg'] . ' ' . $am['text'] . ' flex items-center justify-center text-2xl mb-4">' . $icon . '</div>';
            $out .= '<h3 class="text-lg font-bold text-slate-900 mb-2 group-hover:' . $am['text'] . ' transition-colors">' . $label . '</h3>';
            if ($tagline !== '') $out .= '<p class="text-sm text-slate-600 leading-relaxed mb-4">' . $tagline . '</p>';
            $out .= '<span class="text-xs font-bold ' . $am['text'] . ' inline-flex items-center gap-1.5 uppercase tracking-wider">Open <svg class="w-3 h-3 group-hover:translate-x-1 transition-transform" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M5 12h14M13 5l7 7-7 7"/></svg></span>';
            $out .= '</a>';
        }
        $out .= '</div></div></section>';
        return $out;
    }

    /**
     * home_press_logos — a quiet "As Seen On" press strip. Each logo
     * renders as a grayscale image when an image path is given, or a
     * serif text wordmark otherwise.
     *
     * Payload: eyebrow, logos[] of { name, image, url }
     */
    private function homePressLogos(array $p, array $context): string
    {
        if (isset($p['logos']) && is_string($p['logos'])) {
            $t = trim($p['logos']);
            if ($t !== '' && ($t[0] === '[' || $t[0] === '{')) {
                $d = json_decode($t, true);
                if (is_array($d)) $p['logos'] = $d;
            }
        }
        $eyebrow = $this->e(trim((string) ($p['eyebrow'] ?? 'As Seen On')));
        $logos = $p['logos'] ?? [];
        if (!is_array($logos) || empty($logos)) return '';

        $out = '<section class="rg-press py-10 md:py-12 bg-white border-y border-slate-100">';
        $out .= '<div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 text-center">';
        if ($eyebrow !== '') $out .= '<p class="rg-press__eyebrow">' . $eyebrow . '</p>';
        $out .= '<div class="rg-press__row">';
        foreach ($logos as $logo) {
            $lArr = $this->toArrayShapeSimple($logo);
            $name = $this->e((string) ($lArr['name'] ?? ''));
            $image = (string) ($lArr['image'] ?? '');
            $url = trim((string) ($lArr['url'] ?? ''));
            // Alt prefers an explicit image_alt, else the brand name.
            $logoAlt = trim((string) ($lArr['image_alt'] ?? '')) !== '' ? $this->e((string) $lArr['image_alt']) : $name;
            if ($name === '' && $image === '') continue;
            // logo.clearbit.com was shut down, so those URLs only ever 404.
            // Render the wordmark instead of a broken-image icon.
            if ($image !== '' && $name !== '' && str_contains($image, 'logo.clearbit.com')) {
                $image = '';
            }
            if ($image !== '') {
                $src = (str_starts_with($image, 'http') || str_starts_with($image, '/')) ? $image : '/storage/' . ltrim($image, '/');
                $inner = '<img src="' . $this->e($src) . '" alt="' . $logoAlt . '"' . $this->titleAttr($lArr['image_title'] ?? '') . ' class="rg-press__img" loading="lazy"'
                    . ($name !== '' ? ' onerror="this.hidden=true;this.nextElementSibling.hidden=false"' : '') . '>'
                    . ($name !== '' ? '<span class="rg-press__name" hidden>' . $name . '</span>' : '');
            } else {
                $inner = '<span class="rg-press__name">' . $name . '</span>';
            }
            if ($url !== '') {
                $out .= '<a class="rg-press__item" href="' . $this->e($url) . '" target="_blank" rel="nofollow noopener">' . $inner . '</a>';
            } else {
                $out .= '<span class="rg-press__item">' . $inner . '</span>';
            }
        }
        $out .= '</div></div>';

        $out .= '<style>'
            . '.rg-press__eyebrow{font-size:.7rem;font-weight:800;letter-spacing:.2em;text-transform:uppercase;color:#94a3b8;margin:0 0 1.4rem}'
            . '.rg-press__row{display:flex;flex-wrap:wrap;align-items:center;justify-content:center;gap:1.25rem 2.5rem}'
            . '@media(min-width:768px){.rg-press__row{gap:1.5rem 3.25rem}}'
            . '.rg-press__item{display:inline-flex;align-items:center;text-decoration:none}'
            . '.rg-press__name{font-family:Georgia,"Times New Roman",serif;font-weight:700;font-size:1.2rem;letter-spacing:.005em;color:#94a3b8;opacity:.8;transition:color .2s ease,opacity .2s ease}'
            . '@media(min-width:768px){.rg-press__name{font-size:1.4rem}}'
            . '.rg-press__item:hover .rg-press__name{color:#334155;opacity:1}'
            . '.rg-press__img{height:1.55rem;width:auto;filter:grayscale(1);opacity:.7;transition:opacity .2s ease,filter .2s ease}'
            . '@media(min-width:768px){.rg-press__img{height:1.85rem}}'
            . '.rg-press__item:hover .rg-press__img{opacity:1;filter:grayscale(0)}'
            . '</style>';
        $out .= '</section>';
        return $out;
    }

    /**
     * Heading effects applied after escaping (so the payload stays
     * plain text and output is XSS-safe):
     *   *word*      -> a Tahu brand-red highlight span
     *   {{a|b|c}}   -> a rotating word (first shown; cycled by JS)
     */
    private function headingFx(string $raw): string
    {
        $h = $this->e(trim($raw));
        $h = preg_replace('/\*([^*]+)\*/', '<span class="font-brand" style="color:#c0392b;font-weight:300;font-size:1.3em">$1</span>', $h);
        $h = preg_replace('/~([^~]+)~/', '<span class="font-brand" style="display:inline-block;vertical-align:middle;color:#c0392b;font-weight:300;font-size:50px;line-height:1;margin:20px 0">$1</span>', $h);
        $h = preg_replace_callback('/\{\{([^}]+)\}\}/', function ($m) {
            $words = array_values(array_filter(array_map('trim', explode('|', $m[1]))));
            if (empty($words)) return '';
            return '<span class="rg-word-rotate font-brand" style="color:#c0392b;font-weight:300;font-size:1.3em" data-words="' . $m[1] . '">' . $words[0] . '</span>';
        }, $h);
        return $h;
    }

    /**
     * Shared "showcase" surface used by the partner-perks and badge
     * blocks: a soft aurora-gradient card with blurred brand-colour glows,
     * a faded dot-grid texture, a hairline top sheen, and a floating
     * verification pill. Emitted once per block (identical duplicates are
     * harmless). Decorative layers sit at z-0; wrap content in z-[1].
     */
    private function showcaseStyle(): string
    {
        return '<style>'
            . '.rg-showcase{position:relative;background:#f1f5f9;border:1px solid rgba(15,23,42,.08)}'
            . '.rg-vbadge{position:absolute;top:1rem;right:1rem;z-index:2;display:inline-flex;align-items:center;gap:.45rem;padding:.4rem .8rem .4rem .45rem;border-radius:9999px;background:#ffffff;border:1px solid rgba(15,23,42,.1);font-size:.72rem;font-weight:700;color:#0f172a;letter-spacing:.01em;white-space:nowrap}'
            . '.rg-vbadge .rg-vchk{display:inline-flex;align-items:center;justify-content:center;width:1.4rem;height:1.4rem;border-radius:9999px;background:#059669;color:#fff}'
            . '@media(min-width:768px){.rg-vbadge{top:1.25rem;right:1.25rem;font-size:.78rem}}'
            . '</style>';
    }

    private function showcaseBadge(string $label): string
    {
        return '<span class="rg-vbadge"><span class="rg-vchk" aria-hidden="true"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg></span>' . $this->e($label) . '</span>';
    }

    /**
     * home_partner_perks — "become a partner" benefits section: a
     * centered header, a grid of perk cards (icon + title + body),
     * and a CTA.
     *
     * Payload: eyebrow, heading, subhead, cta_label, cta_url,
     *          perks[] of { icon, title, body }
     */
    private function homePartnerPerks(array $p, array $context): string
    {
        if (isset($p['perks']) && is_string($p['perks'])) {
            $t = trim($p['perks']);
            if ($t !== '' && ($t[0] === '[' || $t[0] === '{')) {
                $d = json_decode($t, true);
                if (is_array($d)) $p['perks'] = $d;
            }
        }
        $eyebrow = $this->e(trim((string) ($p['eyebrow'] ?? '')));
        $heading = $this->headingFx((string) ($p['heading'] ?? ''));
        $subhead = $this->e(trim((string) ($p['subhead'] ?? '')));
        $ctaLabel = $this->e(trim((string) ($p['cta_label'] ?? '')));
        $ctaUrl = trim((string) ($p['cta_url'] ?? ''));
        $ctaDesc = $this->e(trim((string) ($p['cta_desc'] ?? '')));
        $ctaNote = $this->e(trim((string) ($p['cta_note'] ?? '')));
        $perks = $p['perks'] ?? [];
        if (!is_array($perks)) $perks = [];
        if (isset($p['reviews']) && is_string($p['reviews'])) {
            $tr = trim($p['reviews']);
            if ($tr !== '' && ($tr[0] === '[' || $tr[0] === '{')) {
                $dr = json_decode($tr, true);
                if (is_array($dr)) $p['reviews'] = $dr;
            }
        }
        $reviews = is_array($p['reviews'] ?? null) ? $p['reviews'] : [];
        if ($heading === '' && empty($perks)) return '';

        // Wide icon set — keys + inner paths kept 1:1 with PERK_ICONS in
        // builder.blade.php so the editor preview matches this output. A
        // perk's `icon` may instead be an image URL (handled per-perk below).
        $icons = [
            'star' => '<path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01z"/>',
            'check' => '<path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><path d="M22 4 12 14.01l-3-3"/>',
            'badgecheck' => '<path d="M3.85 8.62a4 4 0 0 1 4.78-4.77 4 4 0 0 1 6.74 0 4 4 0 0 1 4.78 4.78 4 4 0 0 1 0 6.74 4 4 0 0 1-4.77 4.78 4 4 0 0 1-6.75 0 4 4 0 0 1-4.78-4.77 4 4 0 0 1 0-6.76Z"/><path d="m9 12 2 2 4-4"/>',
            'trophy' => '<path d="M6 9H4.5a2.5 2.5 0 0 1 0-5H6"/><path d="M18 9h1.5a2.5 2.5 0 0 0 0-5H18"/><path d="M4 22h16"/><path d="M10 14.66V17c0 .55-.47.98-.97 1.21C7.85 18.75 7 20.24 7 22"/><path d="M14 14.66V17c0 .55.47.98.97 1.21C16.15 18.75 17 20.24 17 22"/><path d="M18 2H6v7a6 6 0 0 0 12 0V2Z"/>',
            'award' => '<circle cx="12" cy="8" r="6"/><path d="M15.477 12.89 17 22l-5-3-5 3 1.523-9.11"/>',
            'shield' => '<path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/>',
            'trend' => '<path d="M3 17l6-6 4 4 8-8"/><path d="M21 7v6h-6"/>',
            'target' => '<circle cx="12" cy="12" r="10"/><circle cx="12" cy="12" r="6"/><circle cx="12" cy="12" r="2"/>',
            'rocket' => '<path d="M4.5 16.5c-1.5 1.26-2 5-2 5s3.74-.5 5-2c.71-.84.7-2.13-.09-2.91a2.18 2.18 0 0 0-2.91-.09z"/><path d="m12 15-3-3a22 22 0 0 1 2-3.95A12.88 12.88 0 0 1 22 2c0 2.72-.78 7.5-6 11a22.35 22.35 0 0 1-4 2z"/><path d="M9 12H4s.55-3.03 2-4c1.62-1.08 5 0 5 0"/><path d="M12 15v5s3.03-.55 4-2c1.08-1.62 0-5 0-5"/>',
            'zap' => '<path d="M4 14a1 1 0 0 1-.78-1.63l9.9-10.2a.5.5 0 0 1 .86.46l-1.92 6.02A1 1 0 0 0 13 10h7a1 1 0 0 1 .78 1.63l-9.9 10.2a.5.5 0 0 1-.86-.46l1.92-6.02A1 1 0 0 0 11 14z"/>',
            'heart' => '<path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/>',
            'thumbsup' => '<path d="M7 10v12"/><path d="M15 5.88 14 10h5.83a2 2 0 0 1 1.92 2.56l-2.33 8A2 2 0 0 1 17.5 22H4a2 2 0 0 1-2-2v-8a2 2 0 0 1 2-2h2.76a2 2 0 0 0 1.79-1.11L12 2a3.13 3.13 0 0 1 3 3.88Z"/>',
            'gift' => '<rect x="3" y="8" width="18" height="4" rx="1"/><path d="M12 8v13"/><path d="M19 12v7a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2v-7"/><path d="M7.5 8a2.5 2.5 0 0 1 0-5A4.8 8 0 0 1 12 8a4.8 8 0 0 1 4.5-5 2.5 2.5 0 0 1 0 5"/>',
            'tag' => '<path d="M12.586 2.586A2 2 0 0 0 11.172 2H4a2 2 0 0 0-2 2v7.172a2 2 0 0 0 .586 1.414l8.704 8.704a2.426 2.426 0 0 0 3.42 0l6.58-6.58a2.426 2.426 0 0 0 0-3.42z"/><circle cx="7.5" cy="7.5" r="1.4"/>',
            'percent' => '<line x1="19" x2="5" y1="5" y2="19"/><circle cx="6.5" cy="6.5" r="2.5"/><circle cx="17.5" cy="17.5" r="2.5"/>',
            'money' => '<line x1="12" x2="12" y1="2" y2="22"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/>',
            'globe' => '<circle cx="12" cy="12" r="10"/><path d="M12 2a14.5 14.5 0 0 0 0 20 14.5 14.5 0 0 0 0-20"/><path d="M2 12h20"/>',
            'pin' => '<path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/>',
            'users' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
            'briefcase' => '<path d="M16 20V4a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/><rect width="20" height="14" x="2" y="6" rx="2"/>',
            'search' => '<circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>',
            'sparkles' => '<path d="M9.937 15.5A2 2 0 0 0 8.5 14.063l-6.135-1.582a.5.5 0 0 1 0-.962L8.5 9.936A2 2 0 0 0 9.937 8.5l1.582-6.135a.5.5 0 0 1 .963 0L14.063 8.5A2 2 0 0 0 15.5 9.937l6.135 1.581a.5.5 0 0 1 0 .964L15.5 14.063a2 2 0 0 0-1.437 1.437l-1.582 6.135a.5.5 0 0 1-.963 0z"/>',
            'key' => '<path d="m15.5 7.5 2.3 2.3a1 1 0 0 0 1.4 0l2.1-2.1a1 1 0 0 0 0-1.4L19 4"/><path d="m21 2-9.6 9.6"/><circle cx="7.5" cy="15.5" r="5.5"/>',
            'eye' => '<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z"/><circle cx="12" cy="12" r="3"/>',
        ];

        $out = '<section class="pt-8 pb-16 md:pt-10 md:pb-20">';
        $out .= '<div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">';
        $out .= $this->showcaseStyle();
        $out .= '<div class="rg-showcase relative overflow-hidden rounded-3xl p-8 md:p-14">';
        $out .= '<span class="rg-dots" aria-hidden="true"></span><span class="rg-sheen" aria-hidden="true"></span>';
        $out .= $this->showcaseBadge('Free to list');
        $out .= '<div class="relative z-[1]">';
        $out .= '<div class="text-center max-w-2xl mx-auto mb-12">';
        if ($eyebrow !== '') $out .= '<p class="mb-4"><span class="inline-flex items-center rounded-full bg-blue-50 text-blue-700 ring-1 ring-blue-100 px-3.5 py-1 text-[11px] font-bold uppercase tracking-[0.18em]">' . $eyebrow . '</span></p>';
        if ($heading !== '') $out .= '<h2 class="text-3xl md:text-4xl font-extrabold text-slate-900 mb-3">' . $heading . '</h2>';
        if ($subhead !== '') $out .= '<p class="text-base md:text-lg text-slate-600">' . $subhead . '</p>';
        $out .= '</div>';

        if (!empty($perks)) {
            $out .= '<div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-6 md:gap-8">';
            foreach ($perks as $pk) {
                $pa = $this->toArrayShapeSimple($pk);
                $title = $this->e((string) ($pa['title'] ?? ''));
                if ($title === '') continue;
                $body = $this->e((string) ($pa['body'] ?? ''));
                $iconVal = trim((string) ($pa['icon'] ?? 'star'));
                $iconIsImage = $iconVal !== '' && (str_starts_with($iconVal, 'http') || str_starts_with($iconVal, '/') || str_contains($iconVal, '/storage/') || preg_match('/\.(jpe?g|png|webp|gif|avif|svg)(\?|#|$)/i', $iconVal));
                $out .= '<div class="group/perk relative rounded-2xl border border-slate-200 bg-white p-6 text-center transition-colors duration-200 hover:border-slate-300 hover:bg-slate-50">';
                if ($iconIsImage) {
                    $iconSrc = (str_starts_with($iconVal, 'http') || str_starts_with($iconVal, '/')) ? $iconVal : '/storage/' . ltrim($iconVal, '/');
                    $out .= '<div class="w-14 h-14 mx-auto mb-4 rounded-2xl overflow-hidden ring-1 ring-slate-200 bg-white flex items-center justify-center shadow-sm">';
                    $out .= '<img src="' . $this->e($iconSrc) . '" alt="' . $title . '" class="w-full h-full object-cover" loading="lazy">';
                    $out .= '</div>';
                } else {
                    $svg = $icons[$iconVal] ?? $icons['star'];
                    $out .= '<div class="w-14 h-14 mx-auto mb-4 rounded-2xl bg-blue-600 text-white flex items-center justify-center">';
                    $out .= '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $svg . '</svg>';
                    $out .= '</div>';
                }
                $out .= '<h3 class="text-lg font-bold text-slate-900 mb-2">' . $title . '</h3>';
                if ($body !== '') $out .= '<p class="text-sm text-slate-600 leading-relaxed">' . $body . '</p>';
                $plink = trim((string) ($pa['url'] ?? ''));
                if ($plink === '') $plink = $ctaUrl !== '' ? $ctaUrl : '#';
                $out .= '<a href="' . $this->e($plink) . '" class="inline-flex items-center gap-1 mt-3 text-sm font-semibold text-brand-600 hover:text-brand-700 no-underline">Learn more<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg></a>';
                $out .= '</div>';
            }
            $out .= '</div>';
        }

        if ($ctaLabel !== '') {
            $href = $ctaUrl !== '' ? $ctaUrl : '#';
            $out .= '<div class="text-center mt-12 md:mt-14">';
            if ($ctaDesc !== '') $out .= '<p class="text-base md:text-lg text-slate-700 font-medium max-w-xl mx-auto mb-5">' . $ctaDesc . '</p>';
            $out .= '<a href="' . $this->e($href) . '" class="inline-flex items-center gap-2 px-7 py-3 rounded-lg bg-rose-600 text-white font-semibold hover:bg-rose-700 transition-colors no-underline">'
                . $ctaLabel
                . '<svg class="rg-cta-arrow" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 5l7 7-7 7"/></svg></a>';
            if ($ctaNote !== '') $out .= '<p class="text-sm font-semibold text-slate-500 mt-3">' . $ctaNote . '</p>';
            $out .= '</div>';
        }

        if (!empty($reviews)) {
            $out .= '<div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-5 mt-12 md:mt-14 text-left">';
            foreach ($reviews as $rv) {
                $rva = $this->toArrayShapeSimple($rv);
                $text = $this->e((string) ($rva['text'] ?? ''));
                if ($text === '') continue;
                $author = $this->e((string) ($rva['author'] ?? ''));
                $role = $this->e((string) ($rva['role'] ?? ''));
                $avatar = trim((string) ($rva['avatar'] ?? ''));
                $avatarTitle = (string) ($rva['avatar_title'] ?? '');
                $initial = ($rva['author'] ?? '') !== '' ? mb_strtoupper(mb_substr(strip_tags((string) $rva['author']), 0, 1)) : '?';
                $out .= '<figure class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm flex flex-col">';
                $out .= '<div class="flex gap-1 mb-3">';
                for ($si = 0; $si < 5; $si++) {
                    $out .= '<svg class="w-4 h-4" viewBox="0 0 24 24" fill="#f59e0b"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg>';
                }
                $out .= '</div>';
                $out .= '<blockquote class="text-sm text-slate-700 leading-relaxed m-0 flex-1">' . $text . '</blockquote>';
                $out .= '<figcaption class="mt-5 flex items-center gap-3">';
                if ($avatar !== '') {
                    $asrc = (str_starts_with($avatar, 'http') || str_starts_with($avatar, '/')) ? $avatar : '/storage/' . ltrim($avatar, '/');
                    $out .= '<img src="' . $this->e($asrc) . '" alt="' . $author . '"' . $this->titleAttr($avatarTitle) . ' loading="lazy" class="w-10 h-10 rounded-full object-cover bg-slate-100 flex-shrink-0">';
                } else {
                    $out .= '<div class="w-10 h-10 rounded-full bg-brand-600 text-white flex items-center justify-center font-bold text-sm flex-shrink-0">' . $this->e($initial) . '</div>';
                }
                $out .= '<div>';
                if ($author !== '') $out .= '<div class="text-sm font-bold text-slate-900">' . $author . '</div>';
                if ($role !== '') $out .= '<div class="text-xs text-slate-500">' . $role . '</div>';
                $out .= '</div></figcaption></figure>';
            }
            $out .= '</div>';
        }

        $out .= '</div></div>';
        $out .= '</div></section>';
        return $out;
    }

    /**
     * home_badge_explainer — a light grey box inviting owners to get
     * the "We Highly Recommend" badge, with a CTA, plus owner reviews
     * on the effect of the badge below it.
     *
     * Payload: eyebrow, heading, body, badge_image, badge_alt,
     *          cta_label, cta_url, reviews[] of { text, author, role }
     */
    private function homeBadgeExplainer(array $p, array $context): string
    {
        if (isset($p['reviews']) && is_string($p['reviews'])) {
            $t = trim($p['reviews']);
            if ($t !== '' && ($t[0] === '[' || $t[0] === '{')) {
                $d = json_decode($t, true);
                if (is_array($d)) $p['reviews'] = $d;
            }
        }
        $eyebrow = $this->e(trim((string) ($p['eyebrow'] ?? '')));
        $heading = $this->headingFx((string) ($p['heading'] ?? ''));
        $body = $this->e(trim((string) ($p['body'] ?? '')));
        $ctaLabel = $this->e(trim((string) ($p['cta_label'] ?? '')));
        $ctaUrl = trim((string) ($p['cta_url'] ?? ''));
        $ctaDesc = $this->e(trim((string) ($p['cta_desc'] ?? '')));
        $ctaNote = $this->e(trim((string) ($p['cta_note'] ?? '')));
        $reviews = $p['reviews'] ?? [];
        if (!is_array($reviews)) $reviews = [];
        if ($heading === '' && $body === '' && empty($reviews)) return '';
        $img = trim((string) ($p['badge_image'] ?? ''));
        $alt = $this->e((string) ($p['badge_alt'] ?? $heading));
        $src = $img !== '' ? ((str_starts_with($img, 'http') || str_starts_with($img, '/')) ? $img : '/storage/' . ltrim($img, '/')) : '';

        // Slider images: prefer badge_images[] (each {src, alt} or a bare
        // path), else fall back to the single badge_image. Each slide
        // carries a 5-star ripple badge pinned to its lower-right corner.
        $rawImgs = $p['badge_images'] ?? null;
        if (is_string($rawImgs)) {
            $ri = trim($rawImgs);
            $rawImgs = ($ri !== '' && $ri[0] === '[') ? (json_decode($ri, true) ?: []) : array_filter(array_map('trim', preg_split('/\r?\n|,/', $ri)));
        }
        $slideImgs = [];
        if (is_array($rawImgs)) {
            foreach ($rawImgs as $im) {
                if (is_array($im)) { $s = (string) ($im['src'] ?? ''); $a = (string) ($im['alt'] ?? ''); $tt = (string) ($im['title'] ?? ''); }
                else { $s = (string) $im; $a = ''; $tt = ''; }
                if ($s === '') continue;
                $s = (str_starts_with($s, 'http') || str_starts_with($s, '/')) ? $s : '/storage/' . ltrim($s, '/');
                $slideImgs[] = ['src' => $s, 'alt' => $a, 'title' => $tt];
            }
        }
        if (empty($slideImgs) && $src !== '') $slideImgs[] = ['src' => $src, 'alt' => (string) ($p['badge_alt'] ?? ''), 'title' => (string) ($p['badge_title'] ?? '')];

        // Star overlay removed by request — slides show the photo only.
        $starsHtml = '';

        $badgeStyle = '<style>'
            . '.rg-badge-slide{position:relative;overflow:hidden;border-radius:.85rem}'
            . '.rg-badge-slider{border-radius:.85rem}'
            . '.rg-badge-slider .rg-badge-slide{aspect-ratio:16/9}'
            . '.rg-badge-slider .rg-badge-slide img{width:100%;height:100%;object-fit:cover;display:block}'
            . '.rg-badge-slider .splide__arrow{background:rgba(15,23,42,.65)}'
            . '.rg-badge-slider .splide__arrow svg{fill:#fff}'
            . '</style>';

        $out = '<section class="pt-6 pb-6 md:pt-8 md:pb-8">';
        $out .= '<div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">';
        $out .= $this->showcaseStyle();
        $out .= '<div class="rg-showcase relative overflow-hidden rounded-3xl p-8 md:p-14">';
        $out .= '<span class="rg-dots" aria-hidden="true"></span><span class="rg-sheen" aria-hidden="true"></span>';
        $out .= $this->showcaseBadge('Highly recommended');
        $out .= '<div class="relative z-[1] text-center">';
        if ($eyebrow !== '') $out .= '<p class="mb-3"><span class="inline-flex items-center rounded-full bg-blue-50 text-blue-700 ring-1 ring-blue-100 px-3.5 py-1 text-[11px] font-bold uppercase tracking-[0.18em]">' . $eyebrow . '</span></p>';
        if ($heading !== '') $out .= '<h2 class="text-2xl md:text-3xl font-extrabold text-slate-900 mb-6">' . $heading . '</h2>';
        if (!empty($slideImgs)) {
            $out .= $badgeStyle;
            if (count($slideImgs) > 1) {
                $sliderId = 'rg-badge-' . substr(md5(json_encode($slideImgs)), 0, 8);
                $cfg = '{&quot;type&quot;:&quot;fade&quot;,&quot;rewind&quot;:true,&quot;autoplay&quot;:true,&quot;interval&quot;:4000,&quot;speed&quot;:900,&quot;arrows&quot;:false,&quot;pagination&quot;:false,&quot;pauseOnHover&quot;:true}';
                $out .= '<div id="' . $sliderId . '" class="rg-badge-slider splide w-full max-w-4xl mx-auto mb-8 rounded-xl overflow-hidden ring-1 ring-slate-900/10" aria-label="Recommended businesses" data-splide-config="' . $cfg . '">';
                $out .= '<div class="splide__track"><ul class="splide__list">';
                foreach ($slideImgs as $im) {
                    $out .= '<li class="splide__slide"><div class="rg-badge-slide">'
                        . '<img src="' . $this->e($im['src']) . '" alt="' . $this->e($im['alt']) . '"' . $this->titleAttr($im['title'] ?? '') . ' loading="lazy">'
                        . $starsHtml . '</div></li>';
                }
                $out .= '</ul></div></div>' . $this->splideAutoMount($sliderId);
            } else {
                $im = $slideImgs[0];
                $out .= '<div class="rg-badge-slide w-full max-w-4xl mx-auto mb-8 ring-1 ring-slate-900/10">'
                    . '<img src="' . $this->e($im['src']) . '" alt="' . $this->e($im['alt']) . '"' . $this->titleAttr($im['title'] ?? '') . ' loading="lazy" class="w-full h-auto">'
                    . $starsHtml . '</div>';
            }
        }
        if ($body !== '') $out .= '<p class="text-base md:text-lg leading-relaxed text-slate-600 max-w-4xl mx-auto mb-6">' . $body . '</p>';
        if ($ctaLabel !== '') {
            $href = $ctaUrl !== '' ? $ctaUrl : '#';
            if ($ctaDesc !== '') $out .= '<p class="text-base md:text-lg text-slate-700 font-medium max-w-2xl mx-auto mb-5">' . $ctaDesc . '</p>';
            $out .= '<a href="' . $this->e($href) . '" class="rg-btn rg-btn--coral rg-btn--lg no-underline">'
                . $ctaLabel
                . '<svg class="rg-cta-arrow" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 5l7 7-7 7"/></svg></a>';
            if ($ctaNote !== '') $out .= '<p class="text-sm font-semibold text-slate-500 mt-3">' . $ctaNote . '</p>';
        }

        if (!empty($reviews)) {
            $out .= '<div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-5 mt-10 md:mt-12 text-left">';
            foreach ($reviews as $r) {
                $ra = $this->toArrayShapeSimple($r);
                $text = $this->e((string) ($ra['text'] ?? ''));
                if ($text === '') continue;
                $author = $this->e((string) ($ra['author'] ?? ''));
                $role = $this->e((string) ($ra['role'] ?? ''));
                $avatar = trim((string) ($ra['avatar'] ?? ''));
                $avatarTitle = (string) ($ra['avatar_title'] ?? '');
                $initial = ($ra['author'] ?? '') !== '' ? mb_strtoupper(mb_substr(strip_tags((string) $ra['author']), 0, 1)) : '?';
                $out .= '<figure class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm flex flex-col">';
                $out .= '<div class="flex gap-1 mb-3">';
                for ($i = 0; $i < 5; $i++) {
                    $out .= '<svg class="w-4 h-4" viewBox="0 0 24 24" fill="#f59e0b"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg>';
                }
                $out .= '</div>';
                $out .= '<blockquote class="text-sm text-slate-700 leading-relaxed m-0 flex-1">' . $text . '</blockquote>';
                $out .= '<figcaption class="mt-5 flex items-center gap-3">';
                if ($avatar !== '') {
                    $asrc = (str_starts_with($avatar, 'http') || str_starts_with($avatar, '/')) ? $avatar : '/storage/' . ltrim($avatar, '/');
                    $out .= '<img src="' . $this->e($asrc) . '" alt="' . $author . '"' . $this->titleAttr($avatarTitle) . ' loading="lazy" class="w-10 h-10 rounded-full object-cover bg-slate-100 flex-shrink-0">';
                } else {
                    $out .= '<div class="w-10 h-10 rounded-full bg-brand-600 text-white flex items-center justify-center font-bold text-sm flex-shrink-0">' . $this->e($initial) . '</div>';
                }
                $out .= '<div>';
                if ($author !== '') $out .= '<div class="text-sm font-bold text-slate-900">' . $author . '</div>';
                if ($role !== '') $out .= '<div class="text-xs text-slate-500">' . $role . '</div>';
                $out .= '</div></figcaption></figure>';
            }
            $out .= '</div>';
        }
        $out .= '</div></div>';

        $out .= '</div></section>';
        return $out;
    }

    /**
     * home_alt_features — alternating left/right feature rows. Each row
     * pairs an image with an eyebrow + heading + short body, flipping
     * the image side on every other row.
     *
     * Payload: eyebrow, heading, subhead, features[] of
     *          { eyebrow, heading, body, image, image_alt, accent }
     */
    /**
     * home_trust_strip: a floating stats card that overlaps the bottom of
     * the hero. Counts are live (cached 10 min). Payload: items[] of
     * {value, label, icon} to override; empty uses the defaults below.
     */
    private function homeTrustStrip(array $p, array $context): string
    {
        $stats = \Illuminate\Support\Facades\Cache::remember('home_trust_stats_v2', 600, function () {
            $count = function (string $t, ?callable $w = null): int {
                if (!\Illuminate\Support\Facades\Schema::hasTable($t)) return 0;
                $q = \Illuminate\Support\Facades\DB::table($t);
                if ($w) $w($q);
                return (int) $q->count();
            };
            return [
                'guides' => $count('rg_seo_pages', fn ($q) => $q->where('is_published', 1)),
                // published reviews only: the generated ones are drafts, never counted
                'reviews' => $count('rg_destination_reviews', fn ($q) => $q->where('status', 'published')),
                'spots' => $count('rg_tourist_spots'),
                'fiestas' => $count('rg_fiestas', fn ($q) => $q->where('is_published', 1)),
            ];
        });
        $fmt = fn ($n) => $n >= 1000 ? number_format(floor($n / 100) * 100) . '+' : number_format($n);
        $icons = [
            'map' => '<path d="M9 18l-6 3V6l6-3 6 3 6-3v15l-6 3-6-3z"/><path d="M9 3v15M15 6v15"/>',
            'star' => '<path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01z"/>',
            'pin' => '<path d="M12 21s-7-7.5-7-13a7 7 0 0 1 14 0c0 5.5-7 13-7 13z"/><circle cx="12" cy="8" r="2.5"/>',
            'gift' => '<path d="M20 12v9H4v-9M2 7h20v5H2zM12 22V7M12 7H7.5a2.5 2.5 0 0 1 0-5C11 2 12 7 12 7zM12 7h4.5a2.5 2.5 0 0 0 0-5C13 2 12 7 12 7z"/>',
        ];
        $items = is_array($p['items'] ?? null) && $p['items'] ? $p['items'] : [
            ['value' => $fmt($stats['guides']), 'label' => 'destination and food guides', 'icon' => 'map'],
            $stats['reviews'] > 0
                ? ['value' => $fmt($stats['reviews']), 'label' => 'traveler reviews', 'icon' => 'star']
                : ['value' => $fmt($stats['fiestas'] ?? 0), 'label' => 'fiestas and festivals', 'icon' => 'star'],
            ['value' => $fmt($stats['spots']), 'label' => 'tourist spots mapped', 'icon' => 'pin'],
            ['value' => 'Free', 'label' => 'to plan, no sign-up needed', 'icon' => 'gift'],
        ];
        $out = '<section class="rg-trust relative z-20 -mt-10 md:-mt-14 mb-2"><div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">'
            . '<div class="rg-trust__card grid grid-cols-2 md:grid-cols-4">';
        foreach ($items as $it) {
            $it = $this->toArrayShapeSimple($it);
            $ico = $icons[$it['icon'] ?? 'map'] ?? $icons['map'];
            $out .= '<div class="rg-trust__item"><span class="rg-trust__ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $ico . '</svg></span>'
                . '<span><strong class="rg-trust__val">' . $this->e((string) ($it['value'] ?? '')) . '</strong><span class="rg-trust__lbl">' . $this->e((string) ($it['label'] ?? '')) . '</span></span></div>';
        }
        $out .= '</div></div><style>'
            . '.rg-trust__card{background:#fff;border-radius:1.25rem;box-shadow:0 24px 50px -24px rgba(11,27,43,.35),0 0 0 1px rgba(15,23,42,.05);padding:.4rem}'
            . '.rg-trust__item{display:flex;align-items:center;gap:.8rem;padding:1rem 1.1rem}'
            . '@media(min-width:768px){.rg-trust__item+.rg-trust__item{border-left:1px solid #eef2f6}}'
            . '@media(max-width:767px){.rg-trust__item:nth-child(n+3){border-top:1px solid #eef2f6}.rg-trust__item:nth-child(even){border-left:1px solid #eef2f6}}'
            . '.rg-trust__ico{flex-shrink:0;display:inline-flex;align-items:center;justify-content:center;width:2.6rem;height:2.6rem;border-radius:.85rem;background:#eef6fb;color:#13669c}'
            . '.rg-trust__item:nth-child(2) .rg-trust__ico{background:#fff9eb;color:#c26a06}.rg-trust__item:nth-child(3) .rg-trust__ico{background:#e7f6ef;color:#047857}.rg-trust__item:nth-child(4) .rg-trust__ico{background:#fff3ef;color:#d9432a}'
            . '.rg-trust__ico svg{width:1.25rem;height:1.25rem}'
            . '.rg-trust__val{display:block;font-family:"Plus Jakarta Sans",Inter,sans-serif;font-weight:800;font-size:1.35rem;line-height:1.1;color:#0b1b2b;letter-spacing:-.02em}'
            . '.rg-trust__lbl{display:block;font-size:.8rem;color:#64748b;line-height:1.3;margin-top:.15rem}'
            . '@media(max-width:400px){.rg-trust__item{padding:.85rem .7rem;gap:.55rem}.rg-trust__val{font-size:1.15rem}.rg-trust__ico{width:2.2rem;height:2.2rem}}'
            . '</style></section>';
        return $out;
    }

    /**
     * home_top_destinations: big photo cards for the headline regions,
     * linking to each destination cluster page with a live guide count.
     * Payload: eyebrow, heading (supports *accent*), subhead, cta_label,
     * items[] of {cluster, name?, tagline?, image?}.
     */
    private function homeTopDestinations(array $p, array $context): string
    {
        $meta = \App\Http\Controllers\DestinationsController::clusterMetadata();
        $counts = \Illuminate\Support\Facades\Cache::remember('home_top_dest_counts_v1', 600, function () {
            return \App\Models\RgKeyword::whereHas('seoPage', fn ($q) => $q->where('is_published', true))->get(['cluster_tag', 'phrase'])
                ->groupBy(fn ($k) => \App\Support\RegionResolver::resolve($k->cluster_tag, $k->phrase))->map->count()->all();
        });
        $items = is_array($p['items'] ?? null) && $p['items'] ? $p['items'] : [
            ['cluster' => 'palawan', 'tagline' => 'Limestone lagoons, island hopping and some of the clearest water in the country.'],
            ['cluster' => 'visayas'], ['cluster' => 'north-luzon'], ['cluster' => 'bicol'],
            ['cluster' => 'batangas'], ['cluster' => 'mindanao'], ['cluster' => 'rizal'], ['cluster' => 'metro-manila'],
        ];
        $eyebrow = $this->e(trim((string) ($p['eyebrow'] ?? 'Where to go')));
        $heading = $this->headingFx((string) ($p['heading'] ?? 'Start With a *Region*'));
        $subhead = $this->e(trim((string) ($p['subhead'] ?? 'Pick the part of the Philippines that fits your trip, then open local guides, tourist spots and places to stay.')));
        $ctaLabel = $this->e((string) ($p['cta_label'] ?? 'See all destinations'));
        $arrow = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 5l7 7-7 7"/></svg>';

        $out = '<section class="rg-topd py-16 md:py-24"><div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">'
            . '<div class="flex flex-col md:flex-row md:items-end md:justify-between gap-4 mb-8 md:mb-10"><div class="max-w-2xl">'
            . ($eyebrow !== '' ? '<p class="text-[11px] font-bold uppercase tracking-[0.22em] text-brand-600 mb-2">' . $eyebrow . '</p>' : '')
            . '<h2 class="text-3xl md:text-[2.6rem] font-extrabold text-slate-900 leading-tight">' . $heading . '</h2>'
            . ($subhead !== '' ? '<p class="mt-3 text-base md:text-lg text-slate-600">' . $subhead . '</p>' : '')
            . '</div><a href="' . $this->e(route('destinations.index')) . '" class="rg-btn rg-btn--outline shrink-0 self-start md:self-auto">' . $ctaLabel . $arrow . '</a></div>'
            . '<div class="rg-topd__grid">';
        foreach (array_values($items) as $i => $it) {
            $it = $this->toArrayShapeSimple($it);
            $slug = (string) ($it['cluster'] ?? '');
            if ($slug === '' || !isset($meta[$slug])) continue;
            $name = $this->e((string) ($it['name'] ?? $meta[$slug]['name']));
            $tag = $this->e((string) ($it['tagline'] ?? ($meta[$slug]['tagline'] ?? '')));
            $img = (string) ($it['image'] ?? '');
            $img = $img !== '' ? ((str_starts_with($img, 'http') || str_starts_with($img, '/')) ? $img : '/storage/' . ltrim($img, '/')) : '/storage/rg-media/landmarks/' . $slug . '.jpg';
            $n = (int) ($counts[$slug] ?? 0);
            $out .= '<a href="' . $this->e(route('destinations.cluster', $slug)) . '" class="rg-topd__card' . ($i === 0 ? ' rg-topd__card--lg' : '') . '">'
                . '<img src="' . $this->e($img) . '" alt="' . $name . ', Philippines" loading="lazy">'
                . '<span class="rg-topd__shade"></span><span class="rg-topd__body">'
                . ($n > 0 ? '<span class="rg-topd__pill">' . number_format($n) . ' guide' . ($n === 1 ? '' : 's') . '</span>' : '')
                . '<span class="rg-topd__name">' . $name . '</span>'
                . ($tag !== '' ? '<span class="rg-topd__tag">' . $tag . '</span>' : '')
                . '<span class="rg-topd__go">Explore ' . $arrow . '</span>'
                . '</span></a>';
        }
        $out .= '</div></div><style>'
            . '.rg-topd__grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:.85rem}'
            . '@media(min-width:768px){.rg-topd__grid{grid-template-columns:repeat(4,minmax(0,1fr));grid-auto-rows:15rem;gap:1rem}.rg-topd__card--lg{grid-column:span 2;grid-row:span 2}}'
            . '.rg-topd__card{position:relative;display:block;overflow:hidden;border-radius:1.25rem;aspect-ratio:3/4;background:#0c2438;isolation:isolate}'
            . '@media(min-width:768px){.rg-topd__card{aspect-ratio:auto}}'
            . '@media(max-width:767px){.rg-topd__card--lg{grid-column:span 2;aspect-ratio:16/11}}'
            . '.rg-topd__card img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;transition:transform .8s cubic-bezier(.22,1,.36,1)}'
            . '.rg-topd__card:hover img{transform:scale(1.06)}'
            . '.rg-topd__shade{position:absolute;inset:0;background:linear-gradient(180deg,rgba(7,18,29,0) 35%,rgba(7,18,29,.82) 100%)}'
            . '.rg-topd__body{position:absolute;left:0;right:0;bottom:0;padding:1rem 1.05rem 1.1rem;color:#fff;display:flex;flex-direction:column;align-items:flex-start;gap:.3rem}'
            . '@media(min-width:768px){.rg-topd__body{padding:1.25rem 1.35rem 1.4rem}}'
            . '.rg-topd__pill{font-size:.68rem;font-weight:700;letter-spacing:.04em;background:rgba(255,255,255,.18);border:1px solid rgba(255,255,255,.35);-webkit-backdrop-filter:blur(6px);backdrop-filter:blur(6px);padding:.18rem .55rem;border-radius:999px}'
            . '.rg-topd__name{font-family:"Plus Jakarta Sans",Inter,sans-serif;font-weight:800;font-size:1.15rem;line-height:1.15;letter-spacing:-.015em;text-shadow:0 2px 12px rgba(0,0,0,.35)}'
            . '.rg-topd__card--lg .rg-topd__name{font-size:1.6rem}@media(min-width:768px){.rg-topd__card--lg .rg-topd__name{font-size:2.1rem}}'
            . '.rg-topd__tag{display:none;font-size:.88rem;line-height:1.45;color:rgba(255,255,255,.88);max-width:34rem}'
            . '.rg-topd__card--lg .rg-topd__tag{display:block}@media(min-width:1024px){.rg-topd__card:not(.rg-topd__card--lg) .rg-topd__tag{display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;font-size:.8rem}}'
            . '.rg-topd__go{display:inline-flex;align-items:center;gap:.35rem;font-size:.8rem;font-weight:700;color:#ffd166;margin-top:.15rem}'
            . '.rg-topd__go svg{width:.95rem;height:.95rem;transition:transform .2s ease}.rg-topd__card:hover .rg-topd__go svg{transform:translateX(3px)}'
            . '</style></section>';
        return $out;
    }

    private function homeAltFeatures(array $p, array $context): string
    {
        if (isset($p['features']) && is_string($p['features'])) {
            $t = trim($p['features']);
            if ($t !== '' && ($t[0] === '[' || $t[0] === '{')) {
                $d = json_decode($t, true);
                if (is_array($d)) $p['features'] = $d;
            }
        }
        $eyebrow = $this->e(trim((string) ($p['eyebrow'] ?? '')));
        $heading = $this->headingFx((string) ($p['heading'] ?? ''));
        $subhead = $this->e(trim((string) ($p['subhead'] ?? '')));
        $features = $p['features'] ?? [];
        if (!is_array($features) || empty($features)) return '';
        $accentRgb = [
            'brand' => '41,128,185', 'blue' => '41,128,185', 'emerald' => '5,150,105',
            'rose' => '192,57,43', 'amber' => '217,119,6', 'violet' => '124,58,237',
            'teal' => '13,148,136', 'sky' => '14,165,233',
        ];
        $cycle = ['blue', 'rose', 'emerald', 'amber', 'violet', 'teal'];

        $out = '<section class="rg-feat-sec py-16 md:py-24">';
        $out .= '<div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">';
        if ($eyebrow !== '' || $heading !== '' || $subhead !== '') {
            $out .= '<div class="mb-12 md:mb-16 text-center max-w-3xl mx-auto">';
            if ($eyebrow !== '') $out .= '<p class="text-[11px] font-bold uppercase tracking-[0.22em] text-slate-500 mb-3">' . $eyebrow . '</p>';
            if ($heading !== '') $out .= '<h2 class="text-3xl md:text-4xl font-extrabold text-slate-900 mb-3">' . $heading . '</h2>';
            if ($subhead !== '') $out .= '<p class="text-base md:text-lg text-slate-600">' . $subhead . '</p>';
            $out .= '</div>';
        }
        $featGrid = ($p['layout'] ?? '') === 'grid';
        $out .= '<div class="rg-feat' . ($featGrid ? ' rg-feat--grid' : '') . '">';
        $sliderMounts = '';
        foreach ($features as $idx => $f) {
            $fa = $this->toArrayShapeSimple($f);
            $hd = $this->e((string) ($fa['heading'] ?? ''));
            if ($hd === '') continue;
            $eb = $this->e((string) ($fa['eyebrow'] ?? ''));
            $bd = $this->e((string) ($fa['body'] ?? ''));
            $img = (string) ($fa['image'] ?? '');
            $alt = $this->e((string) ($fa['image_alt'] ?? ($fa['heading'] ?? '')));
            $acc = (string) ($fa['accent'] ?? $cycle[$idx % count($cycle)]);
            $rgb = $accentRgb[$acc] ?? $accentRgb['blue'];
            $src = '';
            if ($img !== '') $src = (str_starts_with($img, 'http') || str_starts_with($img, '/')) ? $img : '/storage/' . ltrim($img, '/');

            // Collect this row's images: prefer images[] (each {src,alt}
            // or a bare path), else the single image. 2+ images render as
            // a drag-to-advance crossfade (no arrows, no pagination).
            $rowImgsRaw = $fa['images'] ?? null;
            if (is_string($rowImgsRaw)) {
                $rir = trim($rowImgsRaw);
                $rowImgsRaw = ($rir !== '' && $rir[0] === '[') ? (json_decode($rir, true) ?: []) : array_filter(array_map('trim', preg_split('/\r?\n|,/', $rir)));
            }
            $faTitle = (string) ($fa['image_title'] ?? '');
            $slides = [];
            if (is_array($rowImgsRaw)) {
                foreach ($rowImgsRaw as $im) {
                    if (is_array($im)) { $is = (string) ($im['src'] ?? ''); $ia = (string) ($im['alt'] ?? ''); $it = (string) ($im['title'] ?? ''); }
                    else { $is = (string) $im; $ia = ''; $it = ''; }
                    if ($is === '') continue;
                    $is = (str_starts_with($is, 'http') || str_starts_with($is, '/')) ? $is : '/storage/' . ltrim($is, '/');
                    $slides[] = ['src' => $is, 'alt' => $ia !== '' ? $ia : (string) ($fa['image_alt'] ?? ($fa['heading'] ?? '')), 'title' => $it !== '' ? $it : $faTitle];
                }
            }
            if (empty($slides) && $src !== '') $slides[] = ['src' => $src, 'alt' => (string) ($fa['image_alt'] ?? ($fa['heading'] ?? '')), 'title' => $faTitle];

            $out .= '<div class="rg-feat__row">';
            $out .= '<div class="rg-feat__media">';
            if (count($slides) > 1) {
                $sid = 'rg-feat-sl-' . $idx . '-' . substr(md5(json_encode($slides)), 0, 6);
                $interval = 3200 + ($idx % 5) * 350;
                $cfg = '{&quot;type&quot;:&quot;fade&quot;,&quot;rewind&quot;:true,&quot;autoplay&quot;:true,&quot;interval&quot;:' . $interval . ',&quot;speed&quot;:900,&quot;arrows&quot;:false,&quot;pagination&quot;:false,&quot;drag&quot;:false,&quot;pauseOnHover&quot;:false}';
                $out .= '<div id="' . $sid . '" class="rg-feat__slider splide" data-splide-config="' . $cfg . '">';
                $out .= '<div class="splide__track"><ul class="splide__list">';
                foreach ($slides as $sl) {
                    $out .= '<li class="splide__slide"><img src="' . $this->e($sl['src']) . '" alt="' . $this->e($sl['alt']) . '"' . $this->titleAttr($sl['title'] ?? '') . ' loading="lazy"></li>';
                }
                $out .= '</ul></div></div>';
                $sliderMounts .= $this->featFadeMount($sid);
            } elseif (!empty($slides)) {
                $out .= '<img src="' . $this->e($slides[0]['src']) . '" alt="' . $this->e($slides[0]['alt']) . '"' . $this->titleAttr($slides[0]['title'] ?? '') . ' loading="lazy">';
            }
            $out .= '</div>';
            $out .= '<div class="rg-feat__content">';
            if ($eb !== '') $out .= '<p class="rg-feat__eyebrow" style="color:rgb(' . $rgb . ')">' . $eb . '</p>';
            $out .= '<h3 class="rg-feat__title">' . $hd . '</h3>';
            if ($bd !== '') $out .= '<p class="rg-feat__body">' . $bd . '</p>';
            $out .= '</div>';
            $out .= '</div>';
        }
        $out .= '</div></div>';

        $out .= '<style>'
            . '.rg-feat{display:flex;flex-direction:column;gap:2.5rem}'
            . '@media(min-width:768px){.rg-feat{gap:4rem}}'
            . '.rg-feat__row{display:grid;grid-template-columns:1fr;gap:1.25rem;align-items:center}'
            . '@media(min-width:768px){.rg-feat__row{grid-template-columns:1fr 1fr;gap:3.5rem}.rg-feat__row:nth-child(even) .rg-feat__media{order:2}.rg-feat__row:nth-child(even) .rg-feat__content{text-align:right}}'
            . '.rg-feat__media{aspect-ratio:4/3;border-radius:1.1rem;overflow:hidden;background:#e2e8f0;box-shadow:0 18px 40px -20px rgba(15,23,42,.45);-webkit-user-select:none;user-select:none}'
            . '.rg-feat__media img{width:100%;height:100%;object-fit:cover;display:block;transition:transform .5s ease;-webkit-user-drag:none;user-select:none;-webkit-tap-highlight-color:transparent}'
            . '.rg-feat__slider,.rg-feat__slider .splide__track,.rg-feat__slider .splide__list,.rg-feat__slider .splide__slide{height:100%}'
            . '.rg-feat__slider{cursor:grab}.rg-feat__slider:active{cursor:grabbing}'
            . '.rg-feat__row:hover .rg-feat__media img{transform:scale(1.04)}'
            . '.rg-feat__eyebrow{font-size:.75rem;font-weight:800;letter-spacing:.14em;text-transform:uppercase;margin:0 0 .6rem}'
            . '.rg-feat__title{font-size:1.6rem;line-height:1.2;font-weight:800;color:#0f172a;letter-spacing:-.015em;margin:0 0 .8rem}'
            . '@media(min-width:768px){.rg-feat__title{font-size:2rem}}'
            . '.rg-feat__body{font-size:1rem;line-height:1.7;color:#475569;margin:0}'
            . '@media(prefers-reduced-motion:reduce){.rg-feat__media img{transition:none}}'
            // grid layout: compact cards (3 cols desktop, swipe carousel on phones)
            . '.rg-feat--grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:1.25rem}'
            . '@media(min-width:1024px){.rg-feat--grid{grid-template-columns:repeat(3,minmax(0,1fr));gap:1.5rem}}'
            . '.rg-feat--grid .rg-feat__row{display:flex;flex-direction:column;gap:0;align-items:stretch;background:#fff;border:1px solid #e2e8f0;border-radius:1.25rem;overflow:hidden;box-shadow:0 1px 2px rgba(11,27,43,.05);transition:transform .25s ease,box-shadow .25s ease}'
            . '.rg-feat--grid .rg-feat__row:hover{transform:translateY(-4px);box-shadow:0 18px 36px -18px rgba(11,27,43,.35)}'
            . '.rg-feat--grid .rg-feat__row .rg-feat__media{order:0!important;aspect-ratio:16/10;border-radius:0;box-shadow:none}'
            . '.rg-feat--grid .rg-feat__row .rg-feat__content{padding:1.15rem 1.3rem 1.4rem;text-align:left!important}'
            . '.rg-feat--grid .rg-feat__title{font-size:1.15rem;margin-bottom:.45rem}'
            . '.rg-feat--grid .rg-feat__body{font-size:.93rem;line-height:1.6}'
            . '@media(max-width:639px){.rg-feat--grid{display:flex;flex-direction:row;overflow-x:auto;scroll-snap-type:x mandatory;gap:.85rem;margin:0 -1rem;padding:0 1rem 1rem;scrollbar-width:none}.rg-feat--grid::-webkit-scrollbar{display:none}.rg-feat--grid .rg-feat__row{flex:0 0 84%;scroll-snap-align:start}}'
            . '</style>';
        $out .= $sliderMounts;
        $out .= '</section>';
        return $out;
    }

    /**
     * Mounts a crossfade (type:fade) Splide slider for a feature row and
     * wires manual pointer-swipe to advance, since Splide's own drag is
     * unavailable with the fade type. No arrows, no pagination.
     */
    private function featFadeMount(string $id): string
    {
        $j = json_encode($id);
        return '<script>(function(){'
            . 'function init(){'
              . 'var el=document.getElementById(' . $j . ');'
              . 'if(!el||el.dataset.splideMounted)return;'
              . 'if(!window.Splide){return setTimeout(init,50);}'
              . 'el.dataset.splideMounted=1;'
              . 'var inst;try{inst=new Splide(el,JSON.parse(el.dataset.splideConfig.replace(/&quot;/g,String.fromCharCode(34)))).mount();}catch(e){console.error("Splide mount failed",e);return;}'
              . 'var sx=0,sy=0,drag=false;'
              . 'el.addEventListener("pointerdown",function(e){sx=e.clientX;sy=e.clientY;drag=true;});'
              . 'el.addEventListener("pointerup",function(e){if(!drag)return;drag=false;var dx=e.clientX-sx,dy=e.clientY-sy;if(Math.abs(dx)>40&&Math.abs(dx)>Math.abs(dy)){inst.go(dx<0?">":"<");}});'
              . 'el.addEventListener("pointercancel",function(){drag=false;});'
              . 'el.addEventListener("dragstart",function(e){e.preventDefault();});'
            . '}'
            . 'if(document.readyState==="loading"){document.addEventListener("DOMContentLoaded",init);}else{init();}'
        . '})();</script>';
    }

    /**
     * Builds a one-sentence detail for a mosaic image from its path:
     * humanizes the filename and pairs it with a category phrase.
     */
    private function mosaicCaption(string $url): string
    {
        $path = parse_url($url, PHP_URL_PATH) ?: $url;
        $parts = array_values(array_filter(explode('/', $path)));
        $file = pathinfo((string) end($parts), PATHINFO_FILENAME);
        $cat = $parts[count($parts) - 2] ?? '';
        $slug = preg_replace('/[-_]?\d+$/', '', $file);
        $name = ucwords(trim(str_replace(['-', '_'], ' ', (string) $slug)));
        if ($name === '') $name = 'This';
        $tpl = [
            'destinations'   => '%s is one of the most-loved places to visit in the Philippines.',
            'spots'          => '%s is a scenic spot worth adding to your itinerary.',
            'landmarks'      => '%s is a landmark worth seeing up close.',
            'adventures'     => '%s is a Philippine adventure made for the outdoors.',
            'activities'     => '%s is a fun way to spend a day out here.',
            'restaurants'    => '%s is a local favorite worth a table.',
            'food-locations' => '%s is a tasty stop for hungry travelers.',
            'foods'          => '%s is a Filipino dish worth trying at least once.',
            'buys'           => '%s makes a great pasalubong to bring home.',
            'cultures'       => '%s reflects the rich culture you can meet here.',
            'fiestas'        => '%s is one of the colorful fiestas to experience.',
        ];
        return sprintf($tpl[$cat] ?? '%s is worth discovering in the Philippines.', $name);
    }

    /**
     * home_season_guide — a single slider that shifts through the
     * Philippine seasons. Each slide pairs a crossfading image set
     * with a season name + headline + a row of activity chips. A
     * shared CTA below the slider links to the full activities hub.
     *
     * Payload: eyebrow, heading, subhead, cta_label, cta_url,
     *          seasons[] of { label, icon, accent, headline,
     *          activities[], images[] }
     */
    private function homeSeasonGuide(array $p, array $context): string
    {
        if (isset($p['seasons']) && is_string($p['seasons'])) {
            $t = trim($p['seasons']);
            if ($t !== '' && ($t[0] === '[' || $t[0] === '{')) {
                $d = json_decode($t, true);
                if (is_array($d)) $p['seasons'] = $d;
            }
        }
        $eyebrow = $this->e(trim((string) ($p['eyebrow'] ?? '')));
        $heading = $this->headingFx((string) ($p['heading'] ?? ''));
        $subhead = $this->e(trim((string) ($p['subhead'] ?? '')));
        $ctaLabel = $this->e(trim((string) ($p['cta_label'] ?? '')));
        $ctaUrl = trim((string) ($p['cta_url'] ?? ''));
        $seasons = $p['seasons'] ?? [];
        if (!is_array($seasons) || empty($seasons)) return '';
        $accentRgb = [
            'amber' => '217,119,6', 'blue' => '41,128,185', 'emerald' => '5,150,105',
            'rose' => '192,57,43', 'violet' => '124,58,237', 'sky' => '14,165,233', 'teal' => '13,148,136',
        ];
        $cycle = ['amber', 'blue', 'emerald', 'rose'];
        $iconSvgs = [
            'sun' => '<circle cx="12" cy="12" r="4.2"/><path d="M12 2.5v2.2M12 19.3v2.2M4.6 4.6l1.6 1.6M17.8 17.8l1.6 1.6M2.5 12h2.2M19.3 12h2.2M4.6 19.4l1.6-1.6M17.8 6.2l1.6-1.6"/>',
            'rain' => '<path d="M7 15a4 4 0 0 1-.6-7.95 5 5 0 0 1 9.7-.05A3.5 3.5 0 0 1 16 15z"/><path d="M8.5 18l-.7 1.8M12 18l-.7 1.8M15.5 18l-.7 1.8"/>',
            'wind' => '<path d="M3 8h11a2.5 2.5 0 1 0-2.5-2.6"/><path d="M3 12h15a2.5 2.5 0 1 1-2.5 2.6"/><path d="M3 16h9a2.5 2.5 0 1 1-2.5 2.6"/>',
            'party' => '<path d="M12 3l1.6 4.4L18 9l-4.4 1.6L12 15l-1.6-4.4L6 9z"/><circle cx="18.3" cy="15.5" r="1.2"/><circle cx="6" cy="17" r="1"/>',
        ];
        $cta2Label = $this->e(trim((string) ($p['cta2_label'] ?? '')));
        $cta2Url = trim((string) ($p['cta2_url'] ?? ''));

        $out = '<section class="rg-season-guide py-16 md:py-20 bg-gradient-to-b from-white to-slate-50" style="margin-left:calc(50% - 50vw);margin-right:calc(50% - 50vw);width:100vw;max-width:100vw">';
        $out .= '<div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">';
        $out .= '<div class="mb-10 text-center max-w-3xl mx-auto">';
        if ($eyebrow !== '') $out .= '<p class="text-[11px] font-bold uppercase tracking-[0.22em] text-slate-500 mb-3">' . $eyebrow . '</p>';
        if ($heading !== '') $out .= '<h2 class="text-3xl md:text-4xl font-extrabold text-slate-900 mb-3">' . $heading . '</h2>';
        if ($subhead !== '') $out .= '<p class="text-base md:text-lg text-slate-600">' . $subhead . '</p>';
        $out .= '</div>';

        // Build the slides + dots.
        $panes = '';
        $dots = '';
        $count = 0;
        foreach ($seasons as $idx => $s) {
            $sArr = $this->toArrayShapeSimple($s);
            $label = $this->e((string) ($sArr['label'] ?? $sArr['months'] ?? ''));
            $headline = $this->e((string) ($sArr['headline'] ?? ''));
            if ($label === '' && $headline === '') continue;
            $accName = (string) ($sArr['accent'] ?? $cycle[$count % count($cycle)]);
            $rgb = $accentRgb[$accName] ?? $accentRgb['amber'];
            $icon = trim((string) ($sArr['icon'] ?? ''));
            $activities = $sArr['activities'] ?? [];
            if (is_string($activities)) {
                $av = trim($activities);
                $activities = ($av !== '' && $av[0] === '[') ? (json_decode($av, true) ?: []) : array_filter(array_map('trim', preg_split('/\r?\n|,/', $av)));
            }
            if (!is_array($activities)) $activities = [];

            // Crossfade image set: prefer images[], fall back to image.
            $imagesRaw = $sArr['images'] ?? ($sArr['image'] ?? null);
            if (is_string($imagesRaw)) {
                $t2 = trim($imagesRaw);
                $imagesRaw = ($t2 !== '' && $t2[0] === '[') ? json_decode($t2, true) : preg_split('/\s*,\s*/', $t2);
            }
            $slideUrls = [];
            foreach ((is_array($imagesRaw) ? $imagesRaw : []) as $im) {
                $im = trim((string) $im);
                if ($im === '') continue;
                $slideUrls[] = (str_starts_with($im, 'http') || str_starts_with($im, '/')) ? $im : '/storage/' . ltrim($im, '/');
            }

            // Background-image slides carry no native alt, so expose the
            // editor's per-slide alt (fallback: headline/label) as an
            // aria-label on the active slide for SEO / accessibility.
            $slideAlt = trim((string) ($sArr['image_alt'] ?? ''));
            if ($slideAlt === '') $slideAlt = trim((string) ($sArr['headline'] ?? $sArr['label'] ?? $sArr['months'] ?? ''));
            $slideAltAttr = $slideAlt !== '' ? ' role="img" aria-label="' . $this->e($slideAlt) . '"' : '';
            $slideAltAttr .= $this->titleAttr($sArr['image_title'] ?? '');

            $media = '<div class="rg-season-media">';
            foreach ($slideUrls as $si => $su) {
                $a11y = $si === 0 ? $slideAltAttr : ' aria-hidden="true"';
                $media .= '<span class="rg-season-slide' . ($si === 0 ? ' is-on' : '') . '"' . $a11y . ' style="background-image:url(\'' . $this->e($su) . '\')"></span>';
            }
            // Content overlays the image, anchored bottom-left over a
            // dark scrim so it stays readable on any photo.
            $media .= '<div class="rg-season-content">';
            $tagIcon = ($icon !== '' && isset($iconSvgs[$icon]))
                ? '<svg class="rg-season-tag-ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' . $iconSvgs[$icon] . '</svg>'
                : ($icon !== '' ? $this->e($icon) . ' ' : '');
            if ($label !== '') $media .= '<span class="rg-season-tag" style="background:rgb(' . $rgb . ')">' . $tagIcon . $label . '</span>';
            if ($headline !== '') $media .= '<h3 class="rg-season-title">' . $headline . '</h3>';
            if (!empty($activities)) {
                $media .= '<div class="rg-season-acts">';
                foreach ($activities as $act) {
                    $act = trim((string) $act);
                    if ($act === '') continue;
                    $media .= '<span class="rg-season-act">' . $this->e($act) . '</span>';
                }
                $media .= '</div>';
            }
            $media .= '</div>';
            $media .= '</div>';

            $panes .= '<article class="rg-season-pane" aria-roledescription="slide">' . $media . '</article>';
            $dotLabel = $label !== '' ? $label : 'slide ' . ($count + 1);
            $dots .= '<button type="button" class="rg-season-dot" data-i="' . $count . '" aria-label="Show ' . $dotLabel . '"></button>';
            $count++;
        }
        if ($count === 0) return '';

        $out .= '<div class="rg-season-slider" data-count="' . $count . '">';
        $out .= '<div class="rg-season-viewport"><div class="rg-season-track">' . $panes . '</div></div>';
        $out .= '</div>';

        // Image mosaic — square tiles that randomly crossfade through a
        // shared photo pool (no captions). Sits directly below the slider.
        $mosaic = $p['mosaic'] ?? [];
        if (is_string($mosaic)) {
            $mt = trim($mosaic);
            $mosaic = ($mt !== '' && $mt[0] === '[') ? (json_decode($mt, true) ?: []) : array_filter(array_map('trim', preg_split('/\r?\n|,/', $mt)));
        }
        $pool = [];
        foreach ((is_array($mosaic) ? $mosaic : []) as $im) {
            $im = trim((string) $im);
            if ($im === '') continue;
            $pool[] = (str_starts_with($im, 'http') || str_starts_with($im, '/')) ? $im : '/storage/' . ltrim($im, '/');
        }
        if (!empty($pool)) {
            $poolObjs = array_map(fn ($u) => ['u' => $u, 'd' => $this->mosaicCaption($u)], array_values($pool));
            $pc = count($poolObjs);
            $out .= '<div class="rg-mosaic" data-pool="' . $this->e(json_encode($poolObjs)) . '">';
            for ($mi = 0; $mi < 24; $mi++) {
                $obj = $poolObjs[$mi % $pc];
                $seed = $this->e($obj['u']);
                $big = in_array($mi, [0, 4, 8, 12], true) ? ' rg-mosaic__tile--big' : '';
                $out .= '<div class="rg-mosaic__tile' . $big . '" role="button" tabindex="0" aria-label="Expand photo for detail" data-cap="' . $this->e($obj['d']) . '">'
                    . '<span class="rg-mosaic__layer is-on" style="background-image:url(\'' . $seed . '\')"></span>'
                    . '<span class="rg-mosaic__layer"></span>'
                    . '<span class="rg-mosaic__cap"></span>'
                    . '</div>';
            }
            $out .= '</div>';
        }

        // CTAs — moved below the mosaic, at the foot of the section.
        if ($ctaUrl !== '' && $ctaLabel !== '') {
            $arrow = '<svg class="rg-cta-arrow" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M13 5l7 7-7 7"/></svg>';
            $search = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>';
            $out .= '<div class="rg-season-ctawrap">';
            $out .= '<a href="' . $this->e($ctaUrl) . '" class="rg-season-cta">' . $search . $ctaLabel . '</a>';
            if ($cta2Label !== '') {
                $out .= '<span class="rg-season-or">or</span>';
                $out .= '<a href="' . $this->e($cta2Url !== '' ? $cta2Url : '#') . '" class="rg-season-cta2">' . $cta2Label . $arrow . '</a>';
            }
            $out .= '</div>';
        }
        $out .= '</div>';

        $out .= '<style>'
            . '.rg-mosaic{display:grid;grid-template-columns:repeat(3,1fr);gap:.4rem;grid-auto-flow:dense;margin-top:.4rem}'
            . '@media(min-width:640px){.rg-mosaic{grid-template-columns:repeat(4,1fr);gap:.5rem;margin-top:.5rem}}'
            . '@media(min-width:1024px){.rg-mosaic{grid-template-columns:repeat(6,1fr)}}'
            . '.rg-mosaic__tile{position:relative;aspect-ratio:1;overflow:hidden;border-radius:.6rem;background:#0f172a;cursor:pointer;transition:transform .4s cubic-bezier(.34,1.45,.64,1),box-shadow .4s ease,opacity .3s ease}'
            . '@media(min-width:640px){.rg-mosaic__tile--big{grid-column:span 2;grid-row:span 2}}'
            . '.rg-mosaic__layer{position:absolute;inset:0;background-size:cover;background-position:center;opacity:0;transition:opacity 1.1s ease}'
            . '.rg-mosaic__layer.is-on{opacity:1}'
            . '.rg-mosaic__tile.is-open{transform:scale(2);z-index:30;box-shadow:0 24px 60px -15px rgba(0,0,0,.65)}'
            . '@media(min-width:640px){.rg-mosaic__tile--big.is-open{transform:scale(1.4)}}'
            . '.rg-mosaic.is-zoomed .rg-mosaic__tile:not(.is-open){opacity:.5}'
            . '.rg-mosaic__cap{position:absolute;left:0;bottom:0;width:100%;transform-origin:left bottom;z-index:4;padding:.5rem .65rem;font-size:.8rem;line-height:1.3;font-weight:600;color:#fff;background:linear-gradient(180deg,rgba(15,23,42,0),rgba(15,23,42,.92));opacity:0;transition:opacity .3s ease .12s;pointer-events:none}'
            . '.rg-mosaic__tile.is-open .rg-mosaic__cap{opacity:1;width:200%;transform:scale(.5)}'
            . '@media(min-width:640px){.rg-mosaic__tile--big.is-open .rg-mosaic__cap{width:140%;transform:scale(.7143)}}'
            . '@media(prefers-reduced-motion:reduce){.rg-mosaic__layer,.rg-mosaic__tile{transition:none}}'
            . '.rg-season-slider{position:relative}'
            . '.rg-season-viewport{overflow:hidden;border-radius:1.25rem;cursor:grab;touch-action:pan-y;-webkit-user-select:none;user-select:none}'
            . '.rg-season-viewport:active{cursor:grabbing}'
            . '.rg-season-track{display:flex;transition:transform .6s cubic-bezier(.4,0,.2,1)}'
            . '.rg-season-pane{flex:0 0 100%;min-width:100%}'
            . '.rg-season-media{position:relative;min-height:360px;background-color:#0f172a;overflow:hidden}'
            . '@media(min-width:1025px){.rg-season-media{min-height:520px}}'
            . '.rg-season-slide{position:absolute;inset:0;background-size:cover;background-position:center;opacity:0;transition:opacity 1.2s ease}'
            . '.rg-season-slide.is-on{opacity:1}'
            . '.rg-season-media::after{content:"";position:absolute;inset:0;background:linear-gradient(180deg,rgba(15,23,42,0) 0%,rgba(15,23,42,0) 42%,rgba(15,23,42,.45) 70%,rgba(15,23,42,.9) 100%);pointer-events:none;z-index:1}'
            . '.rg-season-content{position:absolute;left:0;right:0;bottom:0;z-index:2;padding:1.75rem;max-width:44rem}'
            . '@media(min-width:768px){.rg-season-content{padding:2.5rem 2.75rem}}'
            . '.rg-season-tag{display:inline-flex;align-items:center;gap:.4rem;padding:.36rem .85rem;border-radius:999px;color:#fff;font-size:.72rem;font-weight:800;letter-spacing:.06em;text-transform:uppercase;box-shadow:0 6px 16px -6px rgba(0,0,0,.6);margin-bottom:.85rem}'
            . '.rg-season-tag-ic{width:.95rem;height:.95rem;flex-shrink:0}'
            . '.rg-season-title{font-size:1.5rem;line-height:1.2;font-weight:800;color:#fff;letter-spacing:-.01em;margin:0;text-shadow:0 2px 14px rgba(0,0,0,.55)}'
            . '@media(min-width:768px){.rg-season-title{font-size:2rem}}'
            . '.rg-season-acts{display:flex;flex-wrap:wrap;gap:.45rem;margin-top:1rem;max-width:40rem}'
            . '.rg-season-act{display:inline-flex;align-items:center;padding:.34rem .75rem;border-radius:999px;font-size:.76rem;font-weight:600;color:#fff;background:rgba(255,255,255,.16);border:1px solid rgba(255,255,255,.3);backdrop-filter:blur(6px);-webkit-backdrop-filter:blur(6px);text-shadow:0 1px 6px rgba(0,0,0,.45)}'
            . '@media(min-width:768px){.rg-season-act{font-size:.83rem;padding:.38rem .85rem}}'
            . '.rg-season-ctawrap{display:flex;flex-wrap:wrap;align-items:center;justify-content:center;gap:.7rem 1rem;margin-top:1.6rem}'
            . '.rg-season-cta{display:inline-flex;align-items:center;gap:.5rem;padding:.85rem 1.7rem;border-radius:.7rem;background:#2980b9;color:#fff;font-weight:700;font-size:.9rem;text-decoration:none;transition:transform .18s}'
            . '.rg-season-cta:hover{transform:translateY(-2px)}'
            . '.rg-season-cta svg{width:1rem;height:1rem;flex-shrink:0}'
            . '.rg-season-or{font-weight:600;color:#64748b;font-size:.9rem}'
            . '.rg-season-cta2{display:inline-flex;align-items:center;gap:.5rem;padding:.85rem 1.7rem;border-radius:.7rem;background:#c0392b;color:#fff;font-weight:700;font-size:.9rem;text-decoration:none;transition:transform .18s,background .18s}'
            . '.rg-season-cta2:hover{transform:translateY(-2px);background:#a93226}'
            . '.rg-season-cta2 svg{width:1rem;height:1rem;flex-shrink:0}'
            . '.rg-word-rotate{display:inline-block;transition:opacity .3s ease;min-width:2.2em;text-align:left}'
            . '@media(prefers-reduced-motion:reduce){.rg-season-track,.rg-season-slide,.rg-season-cta,.rg-season-cta2,.rg-word-rotate{transition:none}}'
            . '</style>';

        // JS — the slider shifts between slides; each slide shows a
        // single photo (no per-slide image crossfade).
        $out .= '<script>(function(){'
            . 'var reduce=window.matchMedia&&window.matchMedia("(prefers-reduced-motion: reduce)").matches;'
            . 'document.querySelectorAll(".rg-word-rotate").forEach(function(el){var w=(el.getAttribute("data-words")||"").split("|").map(function(s){return s.trim();}).filter(Boolean);if(w.length<2||reduce)return;var k=0;setInterval(function(){k=(k+1)%w.length;el.style.opacity="0";setTimeout(function(){el.textContent=w[k];el.style.opacity="1";},300);},2400);});'
            . 'document.querySelectorAll(".rg-mosaic").forEach(function(m){var pool;try{pool=JSON.parse(m.getAttribute("data-pool")||"[]");}catch(e){pool=[];}var openTile=null;function closeOpen(){if(!openTile)return;openTile.classList.remove("is-open");if(openTile._play)openTile._play();openTile=null;m.classList.remove("is-zoomed");}'
            . 'm.querySelectorAll(".rg-mosaic__tile").forEach(function(tile){var L=tile.querySelectorAll(".rg-mosaic__layer");var cap=tile.querySelector(".rg-mosaic__cap");var cur=0;var curCap=tile.getAttribute("data-cap")||"";'
            . 'function tick(){var n=1-cur;var o=pool[Math.floor(Math.random()*pool.length)];if(o){curCap=o.d||curCap;L[n].style.backgroundImage="url(\'"+o.u+"\')";L[n].classList.add("is-on");L[cur].classList.remove("is-on");cur=n;}tile._t=setTimeout(tick,2500+Math.random()*4500);}'
            . 'tile._stop=function(){if(tile._t){clearTimeout(tile._t);tile._t=null;}};tile._play=function(){if(reduce||pool.length<2)return;tile._stop();tile._t=setTimeout(tick,2500+Math.random()*4500);};'
            . 'if(!reduce&&pool.length>1){tile._t=setTimeout(tick,Math.random()*4000);}'
            . 'function toggle(){if(openTile===tile){closeOpen();return;}closeOpen();var r=tile.getBoundingClientRect(),mr=m.getBoundingClientRect();var cx=(r.left+r.width/2-mr.left)/mr.width,cy=(r.top+r.height/2-mr.top)/mr.height;tile.style.transformOrigin=(cx<.28?"left":(cx>.72?"right":"center"))+" "+(cy<.28?"top":(cy>.72?"bottom":"center"));if(cap)cap.textContent=curCap;tile._stop();tile.classList.add("is-open");m.classList.add("is-zoomed");openTile=tile;}'
            . 'tile.addEventListener("click",toggle);tile.addEventListener("keydown",function(e){if(e.key==="Enter"||e.key===" "){e.preventDefault();toggle();}});});'
            . 'document.addEventListener("click",function(e){if(openTile&&!openTile.contains(e.target))closeOpen();});document.addEventListener("keydown",function(e){if(e.key==="Escape")closeOpen();});});'
            . 'document.querySelectorAll(".rg-season-slider").forEach(function(sl){var track=sl.querySelector(".rg-season-track");var panes=sl.querySelectorAll(".rg-season-pane");var n=panes.length;if(n<2)return;var i=0,timer=null;'
            . 'function go(k){i=(k+n)%n;track.style.transform="translateX("+(-i*100)+"%)";}'
            . 'function next(){go(i+1);}function prev(){go(i-1);}'
            . 'function play(){if(reduce)return;stop();timer=setInterval(next,7000);}function stop(){if(timer){clearInterval(timer);timer=null;}}'
            . 'sl.addEventListener("mouseenter",stop);sl.addEventListener("mouseleave",play);'
            . 'var vp=sl.querySelector(".rg-season-viewport")||sl;var sx=0,sy=0,drag=false,moved=false;'
            . 'vp.addEventListener("pointerdown",function(e){if(e.pointerType==="mouse"&&e.button!==0)return;sx=e.clientX;sy=e.clientY;drag=true;moved=false;stop();track.style.transition="none";try{vp.setPointerCapture(e.pointerId);}catch(_){}});'
            . 'vp.addEventListener("pointermove",function(e){if(!drag)return;var dx=e.clientX-sx,dy=e.clientY-sy;if(moved||Math.abs(dx)>Math.abs(dy)){moved=true;track.style.transform="translateX(calc("+(-i*100)+"% + "+dx+"px))";}});'
            . 'function endDrag(e){if(!drag)return;drag=false;track.style.transition="";var dx=e.clientX-sx,dy=e.clientY-sy;if(moved&&Math.abs(dx)>40&&Math.abs(dx)>Math.abs(dy)){dx<0?next():prev();}else{go(i);}play();}'
            . 'vp.addEventListener("pointerup",endDrag);vp.addEventListener("pointercancel",endDrag);'
            . 'vp.addEventListener("dragstart",function(e){e.preventDefault();});'
            . 'go(0);play();'
            . '});'
            . '})();</script>';

        $out .= '</section>';
        return $out;
    }

    /**
     * home_testimonials — 3-up traveler review cards with avatar,
     * star rating, location.
     *
     * Payload: heading, subhead, reviews[] of
     *          { text, author, location, rating, avatar_url }
     */
    private function homeTestimonials(array $p, array $context): string
    {
        if (!self::SHOW_UNVERIFIED_TESTIMONIALS && empty($p['verified'])) return '';
        if (isset($p['reviews']) && is_string($p['reviews'])) {
            $t = trim($p['reviews']);
            if ($t !== '' && ($t[0] === '[' || $t[0] === '{')) {
                $d = json_decode($t, true);
                if (is_array($d)) $p['reviews'] = $d;
            }
        }
        $heading = $this->headingFx((string) ($p['heading'] ?? ''));
        $subhead = $this->e(trim((string) ($p['subhead'] ?? '')));
        $reviews = $p['reviews'] ?? [];
        if (!is_array($reviews) || empty($reviews)) return '';

        // Flush: drop the inner max-w-6xl/padding wrapper so the block spans
        // the page container width (used on /destinations to match the other
        // sections). Homepage leaves this off.
        $flush = !empty($p['flush']);
        $out = '<section class="py-16 md:py-20">';
        if (!$flush) $out .= '<div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">';
        $out .= '<div class="mb-10 text-center max-w-3xl mx-auto">';
        if ($heading !== '') $out .= '<h2 class="text-3xl md:text-4xl font-extrabold text-slate-900 mb-3">' . $heading . '</h2>';
        if ($subhead !== '') $out .= '<p class="text-base md:text-lg text-slate-600">' . $subhead . '</p>';
        $out .= '</div>';
        $out .= '<div class="rg-swipe grid md:grid-cols-2 lg:grid-cols-3 gap-5">';
        foreach ($reviews as $rev) {
            $rArr = $this->toArrayShapeSimple($rev);
            $text = $this->e((string) ($rArr['text'] ?? ''));
            $author = $this->e((string) ($rArr['author'] ?? ''));
            $location = $this->e((string) ($rArr['location'] ?? ''));
            $rating = (int) ($rArr['rating'] ?? 5);
            $rating = max(1, min(5, $rating));
            $avatar = (string) ($rArr['avatar_url'] ?? '');
            $initial = $author !== '' ? mb_strtoupper(mb_substr(strip_tags($author), 0, 1)) : '?';
            if ($text === '') continue;

            $out .= '<figure class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm hover:shadow-md transition-shadow flex flex-col">';
            $out .= '<div class="flex items-center gap-1 mb-3">';
            for ($i = 0; $i < 5; $i++) {
                $color = $i < $rating ? '#f59e0b' : '#e2e8f0';
                $out .= '<svg class="w-4 h-4" viewBox="0 0 24 24" fill="' . $color . '"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg>';
            }
            $out .= '</div>';
            $out .= '<blockquote class="text-sm text-slate-700 leading-relaxed mb-5 flex-1 m-0">';
            $out .= '<svg class="w-5 h-5 text-slate-300 mb-1 inline-block" viewBox="0 0 24 24" fill="currentColor"><path d="M6 17h3l2-4V7H5v6h3l-2 4zm10 0h3l2-4V7h-6v6h3l-2 4z"/></svg> ';
            $out .= $text;
            $out .= '</blockquote>';
            $out .= '<figcaption class="flex items-center gap-3 mt-auto">';
            if ($avatar !== '') {
                $imgUrl = str_starts_with($avatar, 'http') || str_starts_with($avatar, '/') ? $avatar : '/storage/' . ltrim($avatar, '/');
                $out .= '<img src="' . $this->e($imgUrl) . '" alt="' . $author . '" class="w-10 h-10 rounded-full object-cover bg-slate-200">';
            } else {
                $out .= '<div class="w-10 h-10 rounded-full bg-gradient-to-br from-blue-500 to-emerald-500 text-white flex items-center justify-center font-bold text-sm">' . $this->e($initial) . '</div>';
            }
            $out .= '<div>';
            if ($author !== '') $out .= '<div class="text-sm font-bold text-slate-900">' . $author . '</div>';
            if ($location !== '') $out .= '<div class="text-xs text-slate-500">' . $location . '</div>';
            $out .= '</div></figcaption>';
            $out .= '</figure>';
        }
        $out .= '</div>';
        if (!$flush) $out .= '</div>';
        $out .= '</section>';
        return $out;
    }

    /**
     * home_faq — FAQ accordion with schema.org markup baked-in.
     * Each Q is a native <details> for keyboard + screen-reader
     * support. Also emits FAQPage JSON-LD inline so Google can
     * pull the rich-result eligible markup straight from the
     * homepage.
     *
     * Payload: heading, subhead, faqs[] of { question, answer }
     */
    private function homeFaq(array $p, array $context): string
    {
        if (isset($p['faqs']) && is_string($p['faqs'])) {
            $t = trim($p['faqs']);
            if ($t !== '' && ($t[0] === '[' || $t[0] === '{')) {
                $d = json_decode($t, true);
                if (is_array($d)) $p['faqs'] = $d;
            }
        }
        $heading = $this->e(trim((string) ($p['heading'] ?? '')));
        $subhead = $this->e(trim((string) ($p['subhead'] ?? '')));
        $faqs = $p['faqs'] ?? [];
        if (!is_array($faqs) || empty($faqs)) return '';

        // Schema.org FAQPage JSON-LD for rich results
        $jsonLdItems = [];
        foreach ($faqs as $f) {
            $fArr = $this->toArrayShapeSimple($f);
            $q = trim((string) ($fArr['question'] ?? ''));
            $a = trim((string) ($fArr['answer'] ?? ''));
            if ($q === '' || $a === '') continue;
            $jsonLdItems[] = [
                '@type' => 'Question',
                'name' => $q,
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => $a],
            ];
        }

        $out = '<section class="py-16 md:py-20 bg-slate-50" style="margin-left:calc(50% - 50vw);margin-right:calc(50% - 50vw);width:100vw;max-width:100vw">';
        $out .= '<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">';
        $out .= '<div class="mb-10 text-center">';
        if ($heading !== '') $out .= '<h2 class="text-3xl md:text-4xl font-extrabold text-slate-900 mb-3">' . $heading . '</h2>';
        if ($subhead !== '') $out .= '<p class="text-base md:text-lg text-slate-600">' . $subhead . '</p>';
        $out .= '</div>';
        $out .= '<div class="grid md:grid-cols-2 gap-3 items-start">';
        foreach ($faqs as $f) {
            $fArr = $this->toArrayShapeSimple($f);
            $q = $this->e(trim((string) ($fArr['question'] ?? '')));
            $a = $this->e(trim((string) ($fArr['answer'] ?? '')));
            if ($q === '' || $a === '') continue;
            $out .= '<details class="group rounded-xl border border-slate-200 bg-white overflow-hidden">';
            $out .= '<summary class="flex items-center justify-between gap-4 p-5 cursor-pointer select-none hover:bg-slate-50 transition-colors">';
            $out .= '<h3 class="text-base sm:text-lg font-bold text-slate-900 m-0">' . $q . '</h3>';
            $out .= '<svg class="w-5 h-5 text-slate-400 shrink-0 transition-transform group-open:rotate-180" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5"/></svg>';
            $out .= '</summary>';
            $out .= '<div class="px-5 pb-5 pt-1 text-slate-700 leading-relaxed text-sm sm:text-base border-t border-slate-100">' . $a . '</div>';
            $out .= '</details>';
        }
        $out .= '</div></div>';
        if (!empty($jsonLdItems)) {
            $out .= '<script type="application/ld+json">' . json_encode([
                '@context' => 'https://schema.org',
                '@type' => 'FAQPage',
                'mainEntity' => $jsonLdItems,
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) . '</script>';
        }
        $out .= '</section>';
        return $out;
    }

    /**
     * home_owner_inline_band — mid-page lighter owner-conversion
     * surface. Sits between traveler-discovery blocks without
     * stealing the closing CTA's job. Soft warm tint (amber) so
     * it signals a different audience without breaking flow.
     *
     * Payload:
     *   eyebrow, heading, body, cta_label, cta_url, accent
     *   (amber | emerald | teal | brand — default amber)
     */
    private function homeOwnerInlineBand(array $p, array $context): string
    {
        $eyebrow = $this->e(trim((string) ($p['eyebrow'] ?? '')));
        $heading = $this->e(trim((string) ($p['heading'] ?? '')));
        $body = $this->e(trim((string) ($p['body'] ?? '')));
        $ctaLabel = $this->e(trim((string) ($p['cta_label'] ?? '')));
        $ctaUrl = $this->e(trim((string) ($p['cta_url'] ?? '#')));
        $accent = in_array($p['accent'] ?? 'amber', ['amber', 'emerald', 'teal', 'brand'], true) ? $p['accent'] : 'amber';
        if ($heading === '') return '';

        $tint = [
            'amber'   => ['wash' => 'bg-gradient-to-br from-amber-50 to-orange-50', 'ring' => 'border-amber-200', 'eyebrow' => 'text-amber-700', 'btn' => 'bg-amber-600 hover:bg-amber-700'],
            'emerald' => ['wash' => 'bg-gradient-to-br from-emerald-50 to-teal-50', 'ring' => 'border-emerald-200', 'eyebrow' => 'text-emerald-700', 'btn' => 'bg-emerald-600 hover:bg-emerald-700'],
            'teal'    => ['wash' => 'bg-gradient-to-br from-teal-50 to-cyan-50', 'ring' => 'border-teal-200', 'eyebrow' => 'text-teal-700', 'btn' => 'bg-teal-600 hover:bg-teal-700'],
            'brand'   => ['wash' => 'bg-gradient-to-br from-blue-50 to-indigo-50', 'ring' => 'border-blue-200', 'eyebrow' => 'text-blue-700', 'btn' => 'bg-blue-600 hover:bg-blue-700'],
        ][$accent];

        $out = '<section class="py-10 md:py-12">';
        $out .= '<div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">';
        $out .= '<div class="' . $tint['wash'] . ' border ' . $tint['ring'] . ' rounded-2xl px-6 py-7 md:px-10 md:py-8 flex flex-col md:flex-row md:items-center md:justify-between gap-5 md:gap-8 shadow-sm">';
        $out .= '<div class="flex-1 min-w-0">';
        if ($eyebrow !== '') {
            $out .= '<div class="text-[11px] uppercase tracking-[0.18em] font-bold ' . $tint['eyebrow'] . ' mb-2">' . $eyebrow . '</div>';
        }
        $out .= '<h2 class="text-xl md:text-2xl font-extrabold text-slate-900 leading-snug tracking-[-0.01em] mb-2">' . $heading . '</h2>';
        if ($body !== '') {
            $out .= '<p class="text-slate-700 text-sm md:text-base leading-relaxed m-0 max-w-2xl">' . $body . '</p>';
        }
        $out .= '</div>';
        if ($ctaLabel !== '') {
            $out .= '<a href="' . $ctaUrl . '" class="inline-flex items-center gap-2 px-5 py-3 rounded-lg ' . $tint['btn'] . ' text-white font-bold transition-colors shadow-sm hover:shadow shrink-0 whitespace-nowrap">';
            $out .= $ctaLabel;
            $out .= '<svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14M13 5l7 7-7 7"/></svg>';
            $out .= '</a>';
        }
        $out .= '</div></div></section>';
        return $out;
    }

    /**
     * Wide named-icon set (inner SVG paths), shared with the partner-perks
     * icon picker. Keys mirror PERK_ICONS in builder.blade.php.
     *
     * @return array<string,string>
     */
    private function wideIconSvgs(): array
    {
        return [
            'star' => '<path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01z"/>',
            'check' => '<path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><path d="M22 4 12 14.01l-3-3"/>',
            'badgecheck' => '<path d="M3.85 8.62a4 4 0 0 1 4.78-4.77 4 4 0 0 1 6.74 0 4 4 0 0 1 4.78 4.78 4 4 0 0 1 0 6.74 4 4 0 0 1-4.77 4.78 4 4 0 0 1-6.75 0 4 4 0 0 1-4.78-4.77 4 4 0 0 1 0-6.76Z"/><path d="m9 12 2 2 4-4"/>',
            'trophy' => '<path d="M6 9H4.5a2.5 2.5 0 0 1 0-5H6"/><path d="M18 9h1.5a2.5 2.5 0 0 0 0-5H18"/><path d="M4 22h16"/><path d="M10 14.66V17c0 .55-.47.98-.97 1.21C7.85 18.75 7 20.24 7 22"/><path d="M14 14.66V17c0 .55.47.98.97 1.21C16.15 18.75 17 20.24 17 22"/><path d="M18 2H6v7a6 6 0 0 0 12 0V2Z"/>',
            'award' => '<circle cx="12" cy="8" r="6"/><path d="M15.477 12.89 17 22l-5-3-5 3 1.523-9.11"/>',
            'shield' => '<path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/>',
            'trend' => '<path d="M3 17l6-6 4 4 8-8"/><path d="M21 7v6h-6"/>',
            'target' => '<circle cx="12" cy="12" r="10"/><circle cx="12" cy="12" r="6"/><circle cx="12" cy="12" r="2"/>',
            'rocket' => '<path d="M4.5 16.5c-1.5 1.26-2 5-2 5s3.74-.5 5-2c.71-.84.7-2.13-.09-2.91a2.18 2.18 0 0 0-2.91-.09z"/><path d="m12 15-3-3a22 22 0 0 1 2-3.95A12.88 12.88 0 0 1 22 2c0 2.72-.78 7.5-6 11a22.35 22.35 0 0 1-4 2z"/><path d="M9 12H4s.55-3.03 2-4c1.62-1.08 5 0 5 0"/><path d="M12 15v5s3.03-.55 4-2c1.08-1.62 0-5 0-5"/>',
            'zap' => '<path d="M4 14a1 1 0 0 1-.78-1.63l9.9-10.2a.5.5 0 0 1 .86.46l-1.92 6.02A1 1 0 0 0 13 10h7a1 1 0 0 1 .78 1.63l-9.9 10.2a.5.5 0 0 1-.86-.46l1.92-6.02A1 1 0 0 0 11 14z"/>',
            'heart' => '<path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/>',
            'thumbsup' => '<path d="M7 10v12"/><path d="M15 5.88 14 10h5.83a2 2 0 0 1 1.92 2.56l-2.33 8A2 2 0 0 1 17.5 22H4a2 2 0 0 1-2-2v-8a2 2 0 0 1 2-2h2.76a2 2 0 0 0 1.79-1.11L12 2a3.13 3.13 0 0 1 3 3.88Z"/>',
            'gift' => '<rect x="3" y="8" width="18" height="4" rx="1"/><path d="M12 8v13"/><path d="M19 12v7a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2v-7"/><path d="M7.5 8a2.5 2.5 0 0 1 0-5A4.8 8 0 0 1 12 8a4.8 8 0 0 1 4.5-5 2.5 2.5 0 0 1 0 5"/>',
            'tag' => '<path d="M12.586 2.586A2 2 0 0 0 11.172 2H4a2 2 0 0 0-2 2v7.172a2 2 0 0 0 .586 1.414l8.704 8.704a2.426 2.426 0 0 0 3.42 0l6.58-6.58a2.426 2.426 0 0 0 0-3.42z"/><circle cx="7.5" cy="7.5" r="1.4"/>',
            'percent' => '<line x1="19" x2="5" y1="5" y2="19"/><circle cx="6.5" cy="6.5" r="2.5"/><circle cx="17.5" cy="17.5" r="2.5"/>',
            'money' => '<line x1="12" x2="12" y1="2" y2="22"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/>',
            'globe' => '<circle cx="12" cy="12" r="10"/><path d="M12 2a14.5 14.5 0 0 0 0 20 14.5 14.5 0 0 0 0-20"/><path d="M2 12h20"/>',
            'pin' => '<path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/>',
            'users' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
            'briefcase' => '<path d="M16 20V4a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/><rect width="20" height="14" x="2" y="6" rx="2"/>',
            'search' => '<circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>',
            'sparkles' => '<path d="M9.937 15.5A2 2 0 0 0 8.5 14.063l-6.135-1.582a.5.5 0 0 1 0-.962L8.5 9.936A2 2 0 0 0 9.937 8.5l1.582-6.135a.5.5 0 0 1 .963 0L14.063 8.5A2 2 0 0 0 15.5 9.937l6.135 1.581a.5.5 0 0 1 0 .964L15.5 14.063a2 2 0 0 0-1.437 1.437l-1.582 6.135a.5.5 0 0 1-.963 0z"/>',
            'key' => '<path d="m15.5 7.5 2.3 2.3a1 1 0 0 0 1.4 0l2.1-2.1a1 1 0 0 0 0-1.4L19 4"/><path d="m21 2-9.6 9.6"/><circle cx="7.5" cy="15.5" r="5.5"/>',
            'eye' => '<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z"/><circle cx="12" cy="12" r="3"/>',
        ];
    }

    /**
     * Render an icon glyph for a tile. The value may be an uploaded image
     * URL (rendered as <img>), a named icon key (rendered as inline SVG),
     * or a plain emoji / character (rendered as text).
     */
    private function iconGlyph(string $iconVal, string $alt = '', string $imgClass = 'w-7 h-7 object-contain', string $svgAttrs = 'width="22" height="22"'): string
    {
        $iconVal = trim($iconVal);
        if ($iconVal === '') return '';
        $isImg = str_starts_with($iconVal, 'http') || str_starts_with($iconVal, '/') || str_contains($iconVal, '/storage/') || preg_match('/\.(jpe?g|png|webp|gif|avif|svg)(\?|#|$)/i', $iconVal);
        if ($isImg) {
            $src = (str_starts_with($iconVal, 'http') || str_starts_with($iconVal, '/')) ? $iconVal : '/storage/' . ltrim($iconVal, '/');
            return '<img src="' . $this->e($src) . '" alt="' . $this->e($alt) . '" class="' . $imgClass . '" loading="lazy">';
        }
        $map = $this->wideIconSvgs();
        if (isset($map[$iconVal])) {
            return '<svg ' . $svgAttrs . ' viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $map[$iconVal] . '</svg>';
        }
        return '<span aria-hidden="true">' . $this->e($iconVal) . '</span>';
    }

    /**
     * home_how_it_works — "how the site works" explainer. Default layout is
     * an expandable accordion (collapsed by default except the first, so it
     * reads light, not cognitive overload). layout=pillars keeps the legacy
     * 3-card grid. Each item's icon may be a named icon, an uploaded image,
     * or an emoji.
     *
     * Payload:
     *   eyebrow, heading, subhead, layout (accordion|pillars)
     *   pillars[] (alias: items / steps) of { icon, title, body }
     */
    private function homeHowItWorks(array $p, array $context): string
    {
        $items = $p['pillars'] ?? $p['items'] ?? $p['steps'] ?? [];
        if (is_string($items)) {
            $t = trim($items);
            $items = ($t !== '' && ($t[0] === '[' || $t[0] === '{')) ? (json_decode($t, true) ?: []) : [];
        }
        if (!is_array($items) || empty($items)) return '';
        $eyebrow = $this->e(trim((string) ($p['eyebrow'] ?? '')));
        $heading = $this->headingFx((string) ($p['heading'] ?? ''));
        $subhead = $this->e(trim((string) ($p['subhead'] ?? '')));
        $layout = ($p['layout'] ?? 'accordion') === 'pillars' ? 'pillars' : 'accordion';

        $palettes = [
            ['bg' => 'bg-blue-50',    'fg' => 'text-blue-700',    'ring' => 'ring-blue-100'],
            ['bg' => 'bg-emerald-50', 'fg' => 'text-emerald-700', 'ring' => 'ring-emerald-100'],
            ['bg' => 'bg-amber-50',   'fg' => 'text-amber-700',   'ring' => 'ring-amber-100'],
            ['bg' => 'bg-rose-50',    'fg' => 'text-rose-700',    'ring' => 'ring-rose-100'],
            ['bg' => 'bg-violet-50',  'fg' => 'text-violet-700',  'ring' => 'ring-violet-100'],
        ];

        $out = '<section class="py-16 md:py-20 bg-white">';
        $out .= '<div class="' . ($layout === 'accordion' ? 'max-w-3xl' : 'max-w-6xl') . ' mx-auto px-4 sm:px-6 lg:px-8">';
        $out .= '<div class="mb-10 text-center max-w-3xl mx-auto">';
        if ($eyebrow !== '') $out .= '<p class="text-[11px] font-bold uppercase tracking-[0.22em] text-slate-500 mb-3">' . $eyebrow . '</p>';
        if ($heading !== '') $out .= '<h2 class="text-3xl md:text-4xl font-extrabold text-slate-900 leading-tight tracking-[-0.01em] mb-3">' . $heading . '</h2>';
        if ($subhead !== '') $out .= '<p class="text-base md:text-lg text-slate-600 leading-relaxed">' . $subhead . '</p>';
        $out .= '</div>';

        if ($layout === 'pillars') {
            $cols = count($items) === 2 ? 'sm:grid-cols-2' : 'sm:grid-cols-2 lg:grid-cols-3';
            $out .= '<div class="grid ' . $cols . ' gap-5 md:gap-6">';
            foreach ($items as $idx => $pi) {
                $pArr = $this->toArrayShapeSimple($pi);
                $title = $this->e((string) ($pArr['title'] ?? ''));
                if ($title === '') continue;
                $body = $this->e((string) ($pArr['body'] ?? ''));
                $icon = (string) ($pArr['icon'] ?? '✨');
                $pal = $palettes[$idx % count($palettes)];
                $out .= '<div class="rounded-2xl bg-white border border-slate-200 p-7 shadow-sm hover:shadow-md transition-shadow flex flex-col">';
                $out .= '<div class="w-14 h-14 rounded-2xl ' . $pal['bg'] . ' ' . $pal['fg'] . ' flex items-center justify-center text-3xl mb-5 ring-4 ' . $pal['ring'] . ' overflow-hidden">' . $this->iconGlyph($icon, $title, 'w-8 h-8 object-contain', 'width="28" height="28"') . '</div>';
                $out .= '<h3 class="text-lg font-bold text-slate-900 leading-tight mb-2">' . $title . '</h3>';
                if ($body !== '') $out .= '<p class="text-sm text-slate-600 leading-relaxed m-0">' . $body . '</p>';
                $out .= '</div>';
            }
            $out .= '</div>';
        } else {
            $out .= '<div class="space-y-3">';
            $n = 0;
            foreach ($items as $it) {
                $ia = $this->toArrayShapeSimple($it);
                $title = $this->e((string) ($ia['title'] ?? ''));
                if ($title === '') continue;
                $body = $this->e((string) ($ia['body'] ?? ''));
                $icon = (string) ($ia['icon'] ?? '');
                $pal = $palettes[$n % count($palettes)];
                $open = $n === 0 ? ' open' : '';
                $glyph = $icon !== ''
                    ? $this->iconGlyph($icon, $title, 'w-7 h-7 object-contain', 'width="22" height="22"')
                    : '<span class="font-extrabold">' . ($n + 1) . '</span>';
                $out .= '<details' . $open . ' class="group rounded-2xl border border-slate-200 bg-white px-5 py-4 shadow-sm transition-shadow">';
                $out .= '<summary class="flex items-center gap-4 cursor-pointer list-none">';
                $out .= '<span class="flex-shrink-0 w-12 h-12 rounded-xl ' . $pal['bg'] . ' ' . $pal['fg'] . ' ring-4 ' . $pal['ring'] . ' flex items-center justify-center text-xl overflow-hidden">' . $glyph . '</span>';
                $out .= '<span class="flex-1 text-base md:text-lg font-bold text-slate-900 leading-snug">' . $title . '</span>';
                $out .= '<svg class="flex-shrink-0 text-slate-400 group-open:rotate-180 transition-transform" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>';
                $out .= '</summary>';
                if ($body !== '') $out .= '<div class="mt-3 pl-16 pr-2 text-slate-600 leading-relaxed">' . $body . '</div>';
                $out .= '</details>';
                $n++;
            }
            $out .= '</div>';
        }

        $out .= '</div></section>';
        return $out;
    }

    /**
     * home_category_accordion — horizontal image-strip accordion.
     * Six vertical image cards in a row; clicking one expands its
     * width (desktop) or height (tablet/mobile) while the others
     * shrink. The image tiles keep their full size; the active
     * item's content (title + description + CTA) fades in directly
     * BELOW its own image, left-aligned to the expanded card and
     * never overlaying the photo. No kicker/eyebrow pill is
     * rendered.
     *
     * Pattern follows the classic "vertical accordion card"
     * (Stripe / Apple style):
     *   - Desktop  (≥1025px): horizontal flex row, expand on
     *                        click via flex-grow ratio.
     *   - Tablet   (≤1024px): vertical stack, expand on click
     *                        via height transition (500px).
     *   - Mobile   (≤480px):  same as tablet but expand to 380px.
     *
     * Collapsed cards show only the category icon; the expanded card
     * shows the icon before its title (in the content below), and its
     * image crossfades through items[].images[] while it is open.
     *
     * Payload:
     *   eyebrow, heading, subhead
     *   items[] of {
     *     label, eyebrow, description, cta_label, url,
     *     image (path, fallback), images[] (paths, crossfaded when
     *     the card is open), image_alt, accent (brand|amber|emerald|
     *     rose|violet|teal|sky)
     *   }
     */
    private function homeCategoryAccordion(array $p, array $context): string
    {
        if (isset($p['items']) && is_string($p['items'])) {
            $t = trim($p['items']);
            if ($t !== '' && ($t[0] === '[' || $t[0] === '{')) {
                $d = json_decode($t, true);
                if (is_array($d)) $p['items'] = $d;
            }
        }
        $eyebrow = $this->e(trim((string) ($p['eyebrow'] ?? '')));
        $heading = $this->headingFx((string) ($p['heading'] ?? ''));
        $subhead = $this->e(trim((string) ($p['subhead'] ?? '')));
        $items = $p['items'] ?? [];
        $accCta2Label = $this->e(trim((string) ($p['cta2_label'] ?? '')));
        $accCta2Url = trim((string) ($p['cta2_url'] ?? ''));
        if (!is_array($items) || empty($items)) return '';

        $accentRgb = [
            'brand'   => '41,128,185',
            'amber'   => '217,119,6',
            'emerald' => '5,150,105',
            'rose'    => '192,57,43',
            'violet'  => '124,58,237',
            'teal'    => '13,148,136',
            'sky'     => '14,165,233',
        ];

        // Category-specific icon SVG paths (Heroicons-style).
        // Keyed by label so the payload doesn't need to ship them.
        $iconPaths = [
            'Where to Go'      => '<path d="M12 21s-7-7.5-7-13a7 7 0 0 1 14 0c0 5.5-7 13-7 13z"/><circle cx="12" cy="8" r="2.5"/>',
            // Fork + spoon (cutlery)
            'Where to Eat'     => '<path d="M4.5 2v7"/><path d="M8 2v7"/><path d="M11.5 2v7"/><path d="M4.5 9h7"/><path d="M8 9v13"/><path d="M17 2c-1.7 0-3 2-3 4.5S15.3 11 17 11s3-2 3-4.5S18.7 2 17 2z"/><path d="M17 11v11"/>',
            'What to Eat'      => '<path d="M4 11h16a8 8 0 0 1-16 0z"/><path d="M9 7V4M12 7V4M15 7V4"/>',
            // Sea (waves)
            'What to Do'       => '<path d="M2 6c.6.5 1.2 1 2.5 1C7 7 7 5 9.5 5c2.6 0 2.4 2 5 2 1.3 0 1.9-.5 2.5-1"/><path d="M2 12c.6.5 1.2 1 2.5 1 2.5 0 2.5-2 5-2 2.6 0 2.4 2 5 2 1.3 0 1.9-.5 2.5-1"/><path d="M2 18c.6.5 1.2 1 2.5 1 2.5 0 2.5-2 5-2 2.6 0 2.4 2 5 2 1.3 0 1.9-.5 2.5-1"/>',
            'What to Buy'      => '<path d="M5 8h14l-1.5 12.5a2 2 0 0 1-2 1.5h-7a2 2 0 0 1-2-1.5L5 8z"/><path d="M9 8V5a3 3 0 0 1 6 0v3"/>',
            // Single person
            'Cultures to Meet' => '<circle cx="12" cy="8" r="4"/><path d="M5 21v-1a7 7 0 0 1 14 0v1"/>',
        ];

        $out = '<section class="rg-cat-acc py-16 md:py-24" style="background:linear-gradient(180deg,#f8fafc 0%,#ffffff 100%)" aria-label="' . ($heading !== '' ? strip_tags($heading) : 'Explore the Philippines') . '">';
        $out .= '<div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">';

        if ($eyebrow !== '' || $heading !== '' || $subhead !== '') {
            $out .= '<div class="mb-10 md:mb-14 text-center max-w-2xl mx-auto">';
            if ($eyebrow !== '') $out .= '<p class="text-[11px] font-bold uppercase tracking-[0.22em] text-slate-500 mb-3">' . $eyebrow . '</p>';
            if ($heading !== '') $out .= '<h2 class="text-3xl md:text-4xl font-extrabold text-slate-900 tracking-[-0.015em] leading-tight mb-3">' . $heading . '</h2>';
            if ($subhead !== '') $out .= '<p class="text-base md:text-lg text-slate-600 leading-relaxed">' . $subhead . '</p>';
            $out .= '</div>';
        }

        $out .= '<div class="rg-cat-acc__row">';
        foreach ($items as $idx => $item) {
            $arr = $this->toArrayShapeSimple($item);
            $label = (string) ($arr['label'] ?? '');
            if ($label === '') continue;
            $labelEsc = $this->e($label);
            $desc = $this->e((string) ($arr['description'] ?? ''));
            $ctaLabel = $this->e((string) ($arr['cta_label'] ?? 'Open'));
            $url = $this->e((string) ($arr['url'] ?? '#'));
            $image = (string) ($arr['image'] ?? '');
            $imageAlt = $this->e((string) ($arr['image_alt'] ?? $label));
            $accent = $arr['accent'] ?? 'brand';
            if (!isset($accentRgb[$accent])) $accent = 'brand';
            $rgb = $accentRgb[$accent];
            $iconSvg = $iconPaths[$label] ?? '<circle cx="12" cy="12" r="9"/>';

            // Image set for the crossfade. Prefer items[].images[]; fall
            // back to the single image. Only the EXPANDED card cycles
            // through the slides (slideshow JS); collapsed cards rest on
            // the first one.
            $imagesRaw = $arr['images'] ?? null;
            if (is_string($imagesRaw)) {
                $t2 = trim($imagesRaw);
                $imagesRaw = ($t2 !== '' && $t2[0] === '[') ? json_decode($t2, true) : preg_split('/\s*,\s*/', $t2);
            }
            $slideUrls = [];
            foreach ((is_array($imagesRaw) ? $imagesRaw : []) as $im) {
                $im = trim((string) $im);
                if ($im === '') continue;
                $slideUrls[] = (str_starts_with($im, 'http') || str_starts_with($im, '/')) ? $im : '/storage/' . ltrim($im, '/');
            }
            if (empty($slideUrls) && $image !== '') {
                $slideUrls[] = (str_starts_with($image, 'http') || str_starts_with($image, '/')) ? $image : '/storage/' . ltrim($image, '/');
            }
            $isFirst = $idx === 0;
            $cardClass = 'rg-cat-acc__card' . ($isFirst ? ' expanded' : '');

            // Card = image tile (fixed size) + content column directly
            // below it. --acc-rgb lives on the card so the CTA inside the
            // content column inherits the accent. The content sits under
            // the expanded image (its own width), never over the photo.
            $out .= '<div class="' . $cardClass . '" style="--acc-rgb:' . $rgb . '" role="button" tabindex="0" aria-label="' . $labelEsc . '">';
            $out .= '<div class="rg-cat-acc__media">';
            foreach ($slideUrls as $si => $su) {
                $slideTitle = $si === 0 ? $this->titleAttr($arr['image_title'] ?? '') : '';
                $out .= '<span class="rg-cat-acc__slide' . ($si === 0 ? ' is-on' : '') . '"' . $slideTitle . ' style="background-image:url(\'' . $this->e($su) . '\')"></span>';
            }
            // Collapsed state shows only the icon (no title text).
            $out .= '<div class="rg-cat-acc__cardlabel">';
            $out .= '<div class="rg-cat-acc__cardicon" aria-hidden="true">';
            $out .= '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">' . $iconSvg . '</svg>';
            $out .= '</div>';
            $out .= '</div>';
            $out .= '</div>';

            // Content — fades in below the image when the card is expanded.
            $out .= '<div class="rg-cat-acc__inner">';
            $out .= '<div class="rg-cat-acc__innerbox">';
            $out .= '<h3 class="rg-cat-acc__heading">'
                . '<span class="rg-cat-acc__headicon" aria-hidden="true"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">' . $iconSvg . '</svg></span>'
                . '<span>' . $labelEsc . '</span></h3>';
            if ($desc !== '') $out .= '<p class="rg-cat-acc__desc">' . $desc . '</p>';
            $accArrow = '<svg class="rg-cta-arrow" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 5l7 7-7 7"/></svg>';
            $accSearch = '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>';
            $out .= '<div class="rg-cat-acc__ctas">';
            $out .= '<a href="' . $url . '" class="rg-cat-acc__cta">' . $accSearch . $ctaLabel . '</a>';
            if ($accCta2Label !== '') {
                $out .= '<span class="rg-cat-acc__or">or</span>';
                $out .= '<a href="' . $this->e($accCta2Url !== '' ? $accCta2Url : '#') . '" class="rg-cat-acc__cta2">' . $accCta2Label . $accArrow . '</a>';
            }
            $out .= '</div>';
            $out .= '</div></div>';
            $out .= '</div>';
        }
        $out .= '</div></div>';

        // CSS — horizontal slider accordion (flex-grow expand on
        // desktop ≥1025px) that collapses to a vertical accordion
        // (height transition) below 1025px.
        $out .= '<style>'
            . '.rg-cat-acc__row{display:flex;flex-direction:row;align-items:flex-start;gap:.5rem}'
            . '.rg-cat-acc__card{flex:1;min-width:0;cursor:pointer;display:flex;flex-direction:column;transition:flex .5s cubic-bezier(.4,0,.2,1)}'
            . '@media(min-width:1025px){.rg-cat-acc__card.expanded{flex:3.5}}'
            // Image tile — fixed size; the photo is never covered.
            . '.rg-cat-acc__media{position:relative;height:520px;background-color:#0f172a;border-radius:1rem;overflow:hidden}'
            // Crossfading image layers (only the expanded card cycles).
            . '.rg-cat-acc__slide{position:absolute;inset:0;z-index:0;background-size:cover;background-position:center;opacity:0;transition:opacity 1.1s ease}'
            . '.rg-cat-acc__slide.is-on{opacity:1}'
            . '.rg-cat-acc__media::before{content:"";position:absolute;inset:0;background:linear-gradient(180deg,rgba(15,23,42,.08) 0%,rgba(15,23,42,.55) 65%,rgba(15,23,42,.85) 100%);pointer-events:none;z-index:1;transition:opacity .35s ease}'
            . '.rg-cat-acc__card.expanded .rg-cat-acc__media::before{opacity:0}'
            . '.rg-cat-acc__card:focus-visible .rg-cat-acc__media{outline:3px solid rgb(var(--acc-rgb));outline-offset:-3px}'
            // Always-visible card label (icon + title at bottom of image)
            . '.rg-cat-acc__cardlabel{position:absolute;left:1.25rem;right:1.25rem;bottom:1.25rem;z-index:2;color:#fff;display:flex;flex-direction:column;gap:.55rem;transition:opacity .25s ease,transform .35s cubic-bezier(.22,1,.36,1)}'
            . '.rg-cat-acc__card.expanded .rg-cat-acc__cardlabel{opacity:0;transform:translateY(.5rem);pointer-events:none}'
            . '.rg-cat-acc__cardicon{width:2.4rem;height:2.4rem;border-radius:.55rem;background:rgb(var(--acc-rgb));display:flex;align-items:center;justify-content:center;color:#fff;box-shadow:0 4px 14px -4px rgba(0,0,0,.5)}'
            . '.rg-cat-acc__cardtitle{font-size:1rem;font-weight:800;letter-spacing:-.01em;text-shadow:0 2px 10px rgba(0,0,0,.65)}'
            . '@media(min-width:1025px){.rg-cat-acc__cardtitle{font-size:1.1rem}}'
            // Content — sits directly BELOW the expanded image, left-aligned
            // to it and spanning the expanded card width. Collapsed cards
            // keep it at height:0 so every image tile stays the same size.
            // It fades in after the card finishes widening.
            . '.rg-cat-acc__inner{max-height:0;overflow:hidden;opacity:0;pointer-events:none}'
            // Fixed-height content reserve: every expanded card occupies
            // the SAME vertical space regardless of description length, so
            // switching the active item never changes the section height
            // (no layout shift of the content below). overflow:hidden
            // (from the base rule) + the 3-line clamp on .desc keep any
            // longer copy from spilling past the reserve.
            . '.rg-cat-acc__card.expanded .rg-cat-acc__inner{max-height:none;height:190px;box-sizing:border-box;opacity:1;pointer-events:auto;padding:1.25rem .25rem 0;overflow:visible;transition:opacity .45s .3s}'
            . '.rg-cat-acc__innerbox{max-width:60ch}'
            . '.rg-cat-acc__heading{display:flex;align-items:center;gap:.55rem;font-size:1.4rem;font-weight:800;color:#0f172a;margin:0 0 .5rem;letter-spacing:-.02em;line-height:1.2}'
            . '.rg-cat-acc__headicon{display:inline-flex;align-items:center;justify-content:center;width:2.4rem;height:2.4rem;border-radius:.55rem;background:rgb(var(--acc-rgb));color:#fff;flex-shrink:0;box-shadow:0 6px 16px -6px rgba(var(--acc-rgb),.6)}'
            . '.rg-cat-acc__headicon svg{width:1.4rem;height:1.4rem}'
            . '@media(min-width:1025px){.rg-cat-acc__heading{font-size:1.8rem}.rg-cat-acc__headicon{width:2.7rem;height:2.7rem}.rg-cat-acc__headicon svg{width:1.6rem;height:1.6rem}}'
            . '.rg-cat-acc__desc{font-size:.95rem;line-height:1.6;margin:0 0 1.15rem;color:#475569;display:-webkit-box;-webkit-line-clamp:3;-webkit-box-orient:vertical;overflow:hidden}'
            . '@media(min-width:1025px){.rg-cat-acc__desc{font-size:1.02rem}.rg-cat-acc__card.expanded .rg-cat-acc__inner{height:200px}}'
            . '.rg-cat-acc__ctas{display:flex;flex-wrap:nowrap;align-items:center;gap:.6rem .9rem;width:max-content;max-width:none}'
            . '.rg-cat-acc__cta{display:inline-flex;align-items:center;gap:.5rem;padding:.7rem 1.3rem;background:rgb(var(--acc-rgb));color:#fff;border-radius:.6rem;font-weight:700;font-size:.85rem;letter-spacing:.01em;text-decoration:none;transition:transform .18s ease}'
            . '.rg-cat-acc__or{font-weight:600;color:#64748b;font-size:.85rem}'
            . '.rg-cat-acc__cta2{display:inline-flex;align-items:center;gap:.5rem;padding:.7rem 1.3rem;background:#c0392b;color:#fff;border-radius:.6rem;font-weight:700;font-size:.85rem;letter-spacing:.01em;text-decoration:none;transition:transform .18s ease,background .18s ease}'
            . '.rg-cat-acc__cta2:hover{transform:translateX(4px);background:#a93226}'
            . '.rg-cat-acc__cta2 svg{width:.9rem;height:.9rem;flex-shrink:0}'
            . '.rg-cat-acc__cta:hover{transform:translateX(4px)}'
            . '.rg-cat-acc__cta svg{width:.9rem;height:.9rem;flex-shrink:0}'
            // Tablet (≤1024px): vertical stack. Collapsed = short image
            // strip; expanded = full image + content below it.
            . '@media(max-width:1024px){'
            . '.rg-cat-acc__row{flex-direction:column;gap:.4rem}'
            . '.rg-cat-acc__card{flex:none;width:100%}'
            . '.rg-cat-acc__media{height:110px;transition:height .5s cubic-bezier(.4,0,.2,1)}'
            . '.rg-cat-acc__card.expanded .rg-cat-acc__media{height:360px}'
            . '.rg-cat-acc__cardlabel{flex-direction:row;align-items:center;gap:.85rem;bottom:auto;top:50%;transform:translateY(-50%);left:1.25rem;right:1.25rem}'
            . '.rg-cat-acc__card.expanded .rg-cat-acc__cardlabel{transform:translateY(-50%) translateY(.5rem)}'
            . '.rg-cat-acc__cardicon{width:2.2rem;height:2.2rem}'
            . '.rg-cat-acc__cardtitle{font-size:1rem}'
            . '}'
            // Mobile (≤480px): shorter expanded image, full-width CTA.
            . '@media(max-width:480px){'
            . '.rg-cat-acc__card.expanded .rg-cat-acc__media{height:300px}'
            . '.rg-cat-acc__heading{font-size:1.3rem;margin-bottom:.4rem}'
            . '.rg-cat-acc__desc{font-size:.9rem;margin-bottom:.95rem}'
            . '.rg-cat-acc__ctas{flex-direction:column;align-items:stretch;width:auto}'
            . '.rg-cat-acc__cta,.rg-cat-acc__cta2{width:100%;justify-content:center}'
            . '.rg-cat-acc__or{text-align:center}'
            . '.rg-cat-acc__card.expanded .rg-cat-acc__inner{height:205px}'
            . '}'
            // Reduced motion
            . '@media(prefers-reduced-motion:reduce){'
            . '.rg-cat-acc__card,.rg-cat-acc__media,.rg-cat-acc__slide,.rg-cat-acc__cardlabel,.rg-cat-acc__inner,.rg-cat-acc__cta{transition:none!important}'
            . '}'
            . '</style>';

        // JS — click/keyboard expands the chosen card and collapses
        // siblings; links inside the card bubble normally so the
        // CTA still navigates.
        $out .= '<script>(function(){var reduce=window.matchMedia&&window.matchMedia("(prefers-reduced-motion: reduce)").matches;var rows=document.querySelectorAll(".rg-cat-acc__row");rows.forEach(function(row){var cards=row.querySelectorAll(".rg-cat-acc__card");function sl(card){return card.querySelectorAll(".rg-cat-acc__slide");}function stop(card){if(card._rgT){clearInterval(card._rgT);card._rgT=null;}sl(card).forEach(function(el,i){el.classList.toggle("is-on",i===0);});}function start(card){if(reduce||card._rgT)return;var s=sl(card);if(s.length<2)return;var cur=0;s.forEach(function(el,i){el.classList.toggle("is-on",i===0);});card._rgT=setInterval(function(){s[cur].classList.remove("is-on");cur=(cur+1)%s.length;s[cur].classList.add("is-on");},3000);}var expand=function(card){cards.forEach(function(c){if(c===card){c.classList.add("expanded");start(c);}else{c.classList.remove("expanded");stop(c);}})};cards.forEach(function(card){card.addEventListener("click",function(e){if(e.target.closest("a"))return;expand(card)});card.addEventListener("keydown",function(e){if(e.key==="Enter"||e.key===" "){if(e.target.closest("a"))return;e.preventDefault();expand(card)}})});var init=row.querySelector(".rg-cat-acc__card.expanded");if(init)start(init);})})();</script>';

        $out .= '</section>';
        return $out;
    }

    /* ============================================================
     * Hub-page block types (foods/activities/buys/cultures)
     * ============================================================ */

    /**
     * home_values_grid — 4-card grid of editorial principles or
     * mission values. Each card: emoji icon tile + title + body.
     * Per-card accents cycle through a palette so the row reads
     * colorful without competing palettes.
     *
     * Payload:
     *   heading, subhead
     *   values [] of { title, body, icon }
     *   columns (2|3|4 — default 4 on lg+)
     *   bg (none | light | gradient)
     */
    private function homeValuesGrid(array $p, array $context): string
    {
        if (isset($p['values']) && is_string($p['values'])) {
            $t = trim($p['values']);
            if ($t !== '' && ($t[0] === '[' || $t[0] === '{')) {
                $d = json_decode($t, true);
                if (is_array($d)) $p['values'] = $d;
            }
        }
        $heading = $this->e(trim((string) ($p['heading'] ?? '')));
        $subhead = $this->e(trim((string) ($p['subhead'] ?? '')));
        $values = $p['values'] ?? [];
        if (!is_array($values) || empty($values)) return '';
        $columns = max(2, min(4, (int) ($p['columns'] ?? 4)));
        $gridClass = [2 => 'sm:grid-cols-2', 3 => 'sm:grid-cols-2 lg:grid-cols-3', 4 => 'sm:grid-cols-2 lg:grid-cols-4'][$columns];
        $bg = $p['bg'] ?? 'light';
        $bgClass = $bg === 'light' ? 'bg-slate-50' : ($bg === 'gradient' ? 'bg-gradient-to-b from-white to-slate-50' : '');

        // Per-card accent palette — cycles through to give the row
        // some color without overwhelming.
        $palettes = [
            ['bg' => 'bg-blue-50', 'fg' => 'text-blue-700', 'ring' => 'ring-blue-100'],
            ['bg' => 'bg-emerald-50', 'fg' => 'text-emerald-700', 'ring' => 'ring-emerald-100'],
            ['bg' => 'bg-amber-50', 'fg' => 'text-amber-700', 'ring' => 'ring-amber-100'],
            ['bg' => 'bg-rose-50', 'fg' => 'text-rose-700', 'ring' => 'ring-rose-100'],
            ['bg' => 'bg-violet-50', 'fg' => 'text-violet-700', 'ring' => 'ring-violet-100'],
            ['bg' => 'bg-teal-50', 'fg' => 'text-teal-700', 'ring' => 'ring-teal-100'],
        ];

        $out = '<section class="rg-home-values py-16 md:py-20 ' . $bgClass . '" style="margin-left:calc(50% - 50vw);margin-right:calc(50% - 50vw);width:100vw;max-width:100vw">';
        $out .= '<div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">';
        if ($heading !== '' || $subhead !== '') {
            $out .= '<div class="mb-10 text-center max-w-3xl mx-auto">';
            if ($heading !== '') $out .= '<h2 class="text-3xl md:text-4xl font-extrabold text-slate-900 mb-3">' . $heading . '</h2>';
            if ($subhead !== '') $out .= '<p class="text-base md:text-lg text-slate-600">' . $subhead . '</p>';
            $out .= '</div>';
        }
        $out .= '<div class="grid ' . $gridClass . ' gap-5">';
        foreach ($values as $idx => $v) {
            $vArr = $this->toArrayShapeSimple($v);
            $title = $this->e((string) ($vArr['title'] ?? ''));
            $body = $this->e((string) ($vArr['body'] ?? ''));
            $icon = (string) ($vArr['icon'] ?? '✨');
            if ($title === '') continue;
            $pal = $palettes[$idx % count($palettes)];
            $out .= '<div class="rounded-2xl bg-white border border-slate-200 p-6 shadow-sm hover:shadow-md transition-shadow flex flex-col">';
            $out .= '<div class="w-14 h-14 rounded-2xl ' . $pal['bg'] . ' ' . $pal['fg'] . ' flex items-center justify-center text-3xl mb-4 ring-4 ' . $pal['ring'] . '">' . $icon . '</div>';
            $out .= '<h3 class="text-lg font-bold text-slate-900 mb-2 leading-tight">' . $title . '</h3>';
            if ($body !== '') $out .= '<p class="text-sm text-slate-600 leading-relaxed m-0">' . $body . '</p>';
            $out .= '</div>';
        }
        $out .= '</div></div></section>';
        return $out;
    }

    /**
     * hub_hero — eyebrow + colored H1 + paragraphs. Used as the
     * top of each hub page. Title supports {{accent}}…{{/accent}}.
     */
    private function hubHero(array $p, array $context): string
    {
        if (isset($p['paragraphs']) && is_string($p['paragraphs'])) {
            $t = trim($p['paragraphs']);
            $d = json_decode($t, true);
            if (is_array($d)) $p['paragraphs'] = $d;
            elseif ($t !== '') $p['paragraphs'] = array_values(array_filter(preg_split('/\n\n+/', $t)));
        }
        $eyebrow = $this->e(trim((string) ($p['eyebrow'] ?? '')));
        $title = trim((string) ($p['title'] ?? ''));
        $paragraphs = $p['paragraphs'] ?? [];
        if (!is_array($paragraphs)) $paragraphs = [];
        $accent = in_array($p['accent'] ?? 'brand', ['brand', 'amber', 'emerald', 'rose', 'violet', 'teal'], true) ? $p['accent'] : 'brand';
        $accentText = ['brand' => 'text-blue-700', 'amber' => 'text-amber-700', 'emerald' => 'text-emerald-700', 'rose' => 'text-rose-700', 'violet' => 'text-violet-700', 'teal' => 'text-teal-700'][$accent];

        // Opt-in "site hero" treatment (matches the destinations / food-trip
        // heroes): centered, a faded full-bleed background photo, the accent
        // in the Tahu brush script on its own larger line, and Title Case.
        // When none of these payload flags are set the hero renders exactly
        // as before, so the other hub pages are untouched.
        $centered = !empty($p['centered']);
        $cap = !empty($p['title_case']);
        $bgImage = trim((string) ($p['background_image'] ?? ''));
        $bgImageUrl = $bgImage !== '' ? ((str_starts_with($bgImage, 'http') || str_starts_with($bgImage, '/')) ? $bgImage : '/storage/' . ltrim($bgImage, '/')) : '';
        // the hero's photo is not repeated by the hub cards below
        if ($bgImageUrl !== '') $this->hubShown[\App\Support\GuideHtml::photoId(preg_replace('~^https?://[^/]+(?=/storage/)~i', '', $bgImageUrl))] = true;

        // Optional location search (opt-in via payload `search`). Reuses the
        // destinations typeahead over the hub's location-tagged searchIndex,
        // configured per vertical. Type a place → the hub's items for it.
        $searchHtml = '';
        if (!empty($p['search']) && !empty($context['searchIndex'])) {
            $cfg = [
                'foods' => [
                    'search_placeholder' => 'Find food by place, try Cebu, BGC, or Iloilo',
                    'search_tabs' => [['value' => 'all', 'label' => 'All'], ['value' => 'restaurant', 'label' => 'Restaurants'], ['value' => 'guide', 'label' => 'Food guides'], ['value' => 'dish', 'label' => 'Dishes']],
                    'search_chips' => ['Cebu', 'BGC', 'Tagaytay', 'Iloilo', 'Davao', 'Baguio'],
                    'search_labels_json' => '{"dish":"Local dishes","restaurant":"Restaurants","guide":"Food guides"}',
                    'search_empty_hint' => 'Try a city or island like Cebu, Iloilo, Davao, Baguio.',
                ],
                'activities' => [
                    'search_placeholder' => 'Find things to do by place, try Palawan, Cebu, or Baguio',
                    'search_chips' => ['Palawan', 'Cebu', 'Boracay', 'Baguio', 'La Union', 'Davao'],
                    'search_labels_json' => '{"activity":"Things to do"}',
                    'search_empty_hint' => 'Try a place like Palawan, Cebu, Baguio, La Union.',
                ],
                'buys' => [
                    'search_placeholder' => 'Find pasalubong by place, try Cebu, Iloilo, or Baguio',
                    'search_chips' => ['Cebu', 'Iloilo', 'Baguio', 'Davao', 'Pampanga', 'Ilocos'],
                    'search_labels_json' => '{"buy":"What to buy"}',
                    'search_empty_hint' => 'Try a place like Cebu, Iloilo, Baguio, Davao.',
                ],
                'cultures' => [
                    'search_placeholder' => 'Find peoples by place, try Cordillera, Mindanao, or Palawan',
                    'search_chips' => ['Cordillera', 'Cebu', 'Mindanao', 'Palawan', 'Ilocos', 'Bicol'],
                    'search_labels_json' => '{"culture":"Peoples & cultures"}',
                    'search_empty_hint' => 'Try a region or island: Cordillera, Visayas, Mindanao.',
                ],
            ][(string) ($context['hub_slug'] ?? '')] ?? null;
            if ($cfg) {
                if (!isset($cfg['search_tabs'])) $cfg['search_tabs'] = [];
                $searchHtml = $this->renderTypeaheadInline($cfg, $context, $accent);
            }
        }

        $titleHtml = '';
        if ($title !== '') {
            if (preg_match('/(.*?)\{\{accent\}\}(.+?)\{\{\/accent\}\}(.*)/s', $title, $m)) {
                if ($centered) {
                    // Tahu brush accent on its own, larger line.
                    $tahu = '<span class="font-brand" style="color:#c0392b;font-weight:400;font-size:1.6em;line-height:1.05;display:inline-block;margin-top:.1em">';
                    $titleHtml = $this->e(trim($m[1]))
                        . ($m[1] !== '' ? '<br>' : '')
                        . $tahu . $this->e(trim($m[2])) . '</span>'
                        . ($m[3] !== '' ? ' ' : '') . $this->e(trim($m[3]));
                } else {
                    $titleHtml = $this->e(trim($m[1]))
                        . ($m[1] !== '' ? ' ' : '')
                        . '<span class="' . $accentText . '">' . $this->e(trim($m[2])) . '</span>'
                        . ($m[3] !== '' ? ' ' : '')
                        . $this->e(trim($m[3]));
                }
            } else {
                $titleHtml = $this->e($title);
            }
        }

        $h1cls = 'text-3xl sm:text-5xl font-extrabold text-slate-900 leading-[1.1] mb-6 max-w-4xl' . ($cap ? ' capitalize' : '') . ($centered ? ' mx-auto' : '');
        $paraCls = 'rg-hero-lede space-y-5 text-base sm:text-lg leading-relaxed text-slate-700 max-w-3xl [&_p]:m-0' . ($centered ? ' mx-auto' : '');

        $inner = '';
        if ($eyebrow !== '') $inner .= '<div class="rg-hero-lede text-[11px] uppercase tracking-[0.2em] font-bold ' . $accentText . ' mb-3">' . $eyebrow . '</div>';
        if ($titleHtml !== '') $inner .= '<h1 class="' . $h1cls . '">' . $titleHtml . '</h1>';
        if (!empty($paragraphs)) {
            $inner .= '<div class="' . $paraCls . '">';
            foreach ($paragraphs as $para) {
                $p2 = trim((string) $para);
                if ($p2 === '') continue;
                $inner .= '<p>' . $this->e($p2) . '</p>';
            }
            $inner .= '</div>';
        }
        $inner .= $searchHtml;

        if ($bgImageUrl !== '') {
            $darkHero = ($p['hero_style'] ?? 'immersive') !== 'light';
            $scrim = $darkHero ? self::HERO_SCRIM : 'linear-gradient(rgba(255,255,255,.84),rgba(255,255,255,.92))';
            $style = 'margin-left:calc(50% - 50vw);margin-right:calc(50% - 50vw);width:100vw;max-width:100vw;background-image:' . $scrim . ',url(\'' . $this->e($bgImageUrl) . '\');background-size:cover;background-position:center';
            $out = '<header class="rg-hub-hero -mt-8' . ($darkHero ? ' rg-hero-dark' : '') . '" style="' . $style . '">'
                . '<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14 md:py-20' . ($centered ? ' text-center' : '') . '">' . $inner . '</div></header>';
        } else {
            $out = '<header class="rg-hub-hero mb-10' . ($centered ? ' text-center' : '') . '">' . $inner . '</header>';
        }
        return $out;
    }

    /**
     * hub_category_nav — sticky horizontal pill nav jumping to
     * each category section anchor. Pulls categories from
     * $context['categories'].
     */
    private function hubCategoryNav(array $p, array $context): string
    {
        $cats = $context['categories'] ?? [];
        if (!is_array($cats) || empty($cats)) return '';
        $accent = in_array($p['accent'] ?? 'slate', ['rose', 'emerald', 'violet', 'teal', 'amber', 'slate'], true) ? $p['accent'] : 'slate';
        $hover = [
            'rose' => 'hover:border-rose-300 hover:bg-rose-50 hover:text-rose-700',
            'emerald' => 'hover:border-emerald-300 hover:bg-emerald-50 hover:text-emerald-700',
            'violet' => 'hover:border-violet-300 hover:bg-violet-50 hover:text-violet-700',
            'teal' => 'hover:border-teal-300 hover:bg-teal-50 hover:text-teal-700',
            'amber' => 'hover:border-amber-300 hover:bg-amber-50 hover:text-amber-700',
            'slate' => 'hover:border-slate-300 hover:bg-slate-50 hover:text-slate-700',
        ][$accent];
        $sticky = !isset($p['sticky']) || (bool) $p['sticky'];
        $stickyClass = $sticky ? 'sticky top-16 z-10 bg-white/90 backdrop-blur border-y border-slate-200' : '';

        $out = '<nav class="rg-hub-cat-nav ' . $stickyClass . ' -mx-4 sm:-mx-6 lg:-mx-8 px-4 sm:px-6 lg:px-8 py-3 mb-10">';
        $out .= '<div class="flex flex-wrap items-center gap-2 text-sm">';
        $out .= '<span class="text-[10px] uppercase tracking-[0.2em] font-bold text-slate-400 mr-1">' . $this->e($p['label'] ?? 'Jump to') . '</span>';
        foreach ($cats as $cat) {
            $key = (string) ($cat['key'] ?? '');
            $label = $this->e((string) ($cat['label'] ?? ''));
            $icon = trim((string) ($cat['icon'] ?? ''));
            if ($key === '' || $label === '') continue;
            $out .= '<a href="#cat-' . $this->e($key) . '" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full border border-slate-200 bg-white ' . $hover . ' font-semibold text-slate-700 transition">';
            if ($icon !== '') $out .= '<span aria-hidden="true">' . $icon . '</span>';
            $out .= '<span>' . $label . '</span></a>';
        }
        $out .= '</div></nav>';
        return $out;
    }

    /**
     * hub_category_grid — renders ONE category as a collapsible
     * accordion containing a grid of item cards. Looks up the
     * category by category_key from $context['categories'] (which
     * the hub controllers pass to BlockRenderer).
     */
    /**
     * Reusable themed section divider for the hub pages: two rules that fade
     * toward a small centered emblem that animates. One motif per hub, each
     * with its own colour: bowl (foods/amber, rising steam), compass
     * (activities/emerald, spinning needle), bag (buys/violet, gentle bob),
     * sun (cultures/teal, slow-turning Philippine sun). CSS + keyframes are
     * emitted once per request via a static guard.
     */
    private function hubDivider(string $motif): string
    {
        static $emitted = false;
        $motif = in_array($motif, ['bowl', 'compass', 'diver', 'bag', 'sun', 'zigzag'], true) ? $motif : 'bowl';
        $c = ['bowl' => 'rgb(217,119,6)', 'compass' => 'rgb(5,150,105)', 'diver' => 'rgb(5,150,105)', 'bag' => 'rgb(124,58,237)', 'sun' => 'rgb(13,148,136)', 'zigzag' => 'rgb(13,148,136)'][$motif];
        $out = '';
        if (!$emitted) {
            $emitted = true;
            $out .= '<style>'
                . '.rg-hubdiv{display:flex;align-items:center;justify-content:center;width:240px;max-width:75%;margin:0 auto 1.6rem}'
                . '.rg-hubdiv .rl{height:2px;flex:1;border-radius:2px}'
                . '.rg-hubdiv svg{width:30px;height:30px;flex:0 0 auto;margin:0 10px;overflow:visible}'
                . '.rg-hubdiv .rg-st{transform-origin:center bottom;animation:rgSteam 2.6s ease-in-out infinite}'
                . '.rg-hubdiv .rg-st2{animation-delay:.55s}.rg-hubdiv .rg-st3{animation-delay:1.1s}'
                . '.rg-hubdiv .rg-spin{transform-origin:12px 12px;animation:rgSpin 9s linear infinite}'
                . '.rg-hubdiv .rg-sun{transform-origin:12px 12px;animation:rgSpin 24s linear infinite}'
                . '.rg-hubdiv .rg-bob{transform-origin:center;animation:rgBob 2.8s ease-in-out infinite}'
                . '.rg-hubdiv .rg-drop{transform-box:fill-box;transform-origin:center;animation:rgDrop 2.4s ease-in infinite}'
                . '.rg-hubdiv .rg-drop2{animation-delay:.8s}.rg-hubdiv .rg-drop3{animation-delay:1.6s}'
                . '.rg-hubdiv .rg-bub{transform-box:fill-box;transform-origin:center;animation:rgBubble 2.8s ease-in-out infinite}'
                . '.rg-hubdiv .rg-bub2{animation-delay:.7s}.rg-hubdiv .rg-bub3{animation-delay:1.4s}'
                . '@keyframes rgSteam{0%{opacity:0;transform:translateY(2px) scaleY(.6)}35%{opacity:.85}100%{opacity:0;transform:translateY(-4px) scaleY(1.15)}}'
                . '@keyframes rgSpin{to{transform:rotate(360deg)}}'
                . '@keyframes rgBob{0%,100%{transform:translateY(0)}50%{transform:translateY(-2.5px)}}'
                . '@keyframes rgDrop{0%{opacity:0;transform:translateY(-17px) scale(.55)}10%{opacity:1;transform:translateY(-14px) scale(1)}62%{opacity:1;transform:translateY(-1px) scale(.9)}78%,100%{opacity:0;transform:translateY(1.5px) scale(.4)}}'
                . '@keyframes rgBubble{0%{opacity:0;transform:translateY(1px) scale(.5)}30%{opacity:.9}100%{opacity:0;transform:translateY(-5px) scale(1)}}'
                . '.rg-zz{width:240px;max-width:75%;height:14px;margin:0 auto 1.6rem;overflow:hidden}'
                . '.rg-zz i{display:block;height:100%;background-repeat:repeat-x;background-position-y:center;background-size:28px 14px;animation:rgZz 3.2s linear infinite}'
                . '@keyframes rgZz{from{background-position-x:0}to{background-position-x:28px}}'
                . '@media(prefers-reduced-motion:reduce){.rg-hubdiv .rg-st,.rg-hubdiv .rg-spin,.rg-hubdiv .rg-sun,.rg-hubdiv .rg-bob,.rg-hubdiv .rg-drop,.rg-hubdiv .rg-bub,.rg-zz i{animation:none}.rg-hubdiv .rg-drop{opacity:0}}'
                . '</style>';
        }
        // Tribal zigzag: a drifting diamond-chain band (two mirrored zigzags)
        // with a tribal dot set in the centre of each diamond. The dots ride
        // the same scrolling tile, so they drift along with the pattern.
        if ($motif === 'zigzag') {
            $zzSvg = "<svg xmlns='http://www.w3.org/2000/svg' width='28' height='14' viewBox='0 0 28 14'><path d='M0 7 L7 1 L14 7 L21 1 L28 7 M0 7 L7 13 L14 7 L21 13 L28 7' fill='none' stroke='%s' stroke-width='1.6' stroke-linejoin='round'/><circle cx='7' cy='7' r='1.5' fill='%s'/><circle cx='21' cy='7' r='1.5' fill='%s'/></svg>";
            $zzUri = 'data:image/svg+xml,' . rawurlencode(sprintf($zzSvg, $c, $c, $c));
            return $out . '<div class="rg-zz" aria-hidden="true"><i style="background-image:url(\'' . $zzUri . '\')"></i></div>';
        }
        if ($motif === 'bowl') {
            $emblem = '<path class="rg-st rg-st1" d="M9 8.5c-.7-.9-.7-1.7 0-2.6s.7-1.7 0-2.6"/><path class="rg-st rg-st2" d="M12 8.5c-.7-.9-.7-1.7 0-2.6s.7-1.7 0-2.6"/><path class="rg-st rg-st3" d="M15 8.5c-.7-.9-.7-1.7 0-2.6s.7-1.7 0-2.6"/><path d="M3 11h18"/><path d="M5 11a7 7 0 0 0 14 0Z" fill="' . $c . '" stroke="none"/>';
        } elseif ($motif === 'compass') {
            $emblem = '<circle cx="12" cy="12" r="8.5"/><g class="rg-spin"><path d="M12 5.5l2.2 6.5L12 18.5 9.8 12z" fill="' . $c . '" stroke="none"/></g><circle cx="12" cy="12" r="1.1" fill="' . $c . '" stroke="none"/>';
        } elseif ($motif === 'diver') {
            // Scuba diver silhouette gliding just above the sea floor, tilted
            // head-down toward it (a dive), fins kicked out to the left, one
            // arm reaching down, bubbles rising from the regulator. The seabed
            // rule + two coral fronds are static; the diver gives a gentle body
            // sway (rg-bob, nested inside the static dive-tilt rotation so the
            // animated transform does not clobber it) and the bubbles rise (rg-bub).
            $seabed = '<path d="M2 20.6 Q7 19 12 20 T22 19.4"/>'
                . '<path d="M18.4 19.6 q-1 -1.4 .2 -2.4"/>'
                . '<path d="M19.2 19.6 q.5 -1 .1 -2"/>';
            $bubbles = '<circle class="rg-bub rg-bub1" cx="18.2" cy="8.6" r=".8" fill="' . $c . '" stroke="none"/>'
                . '<circle class="rg-bub rg-bub2" cx="19.1" cy="6.9" r=".6" fill="' . $c . '" stroke="none"/>'
                . '<circle class="rg-bub rg-bub3" cx="19.7" cy="5.5" r=".45" fill="' . $c . '" stroke="none"/>';
            $diver = '<g transform="rotate(10 12 11)"><g class="rg-bob">'
                . '<rect x="9.6" y="7.7" width="3" height="1.9" rx=".9" fill="' . $c . '" stroke="none"/>'
                . '<ellipse cx="12" cy="11" rx="3.7" ry="1.95" fill="' . $c . '" stroke="none"/>'
                . '<circle cx="16.3" cy="11" r="2" fill="' . $c . '" stroke="none"/>'
                . '<path d="M17.6 11.9 l1 .5" stroke-width="1.3"/>'
                . '<path d="M14.4 12.2 Q13.6 14.6 12.4 16.2" stroke-width="1.7"/>'
                . '<path d="M8.7 10.3 L5 9.2"/>'
                . '<path d="M8.9 11.9 L5.2 12.8"/>'
                . '<path d="M5 9.2 L2.2 7.9 L2.9 10.4 Z" fill="' . $c . '" stroke="none"/>'
                . '<path d="M5.2 12.8 L2.4 14.1 L3.1 11.6 Z" fill="' . $c . '" stroke="none"/>'
                . '</g></g>';
            $emblem = $seabed . $bubbles . $diver;
        } elseif ($motif === 'bag') {
            // Objects rendered first so the bag body (drawn after) occludes each
            // one as it crosses the mouth at y~8 — reads as "dropping into the bag".
            $drops = '<g fill="' . $c . '" stroke="none">'
                . '<circle class="rg-drop rg-drop1" cx="12" cy="8.5" r="1.5"/>'
                . '<circle class="rg-drop rg-drop2" cx="9.4" cy="8.6" r="1.15"/>'
                . '<circle class="rg-drop rg-drop3" cx="14.6" cy="8.6" r="1.15"/>'
                . '</g>';
            $emblem = $drops . '<g class="rg-bob"><path d="M5.5 8h13l-1.1 12.2a1.5 1.5 0 0 1-1.5 1.3H8.1a1.5 1.5 0 0 1-1.5-1.3z" fill="' . $c . '" stroke="none"/><path d="M8.5 8V6.5a3.5 3.5 0 0 1 7 0V8"/></g>';
        } else {
            $rays = '<line x1="12" y1="4" x2="12" y2="6.5"/><line x1="17.66" y1="6.34" x2="15.9" y2="8.1"/><line x1="20" y1="12" x2="17.5" y2="12"/><line x1="17.66" y1="17.66" x2="15.9" y2="15.9"/><line x1="12" y1="20" x2="12" y2="17.5"/><line x1="6.34" y1="17.66" x2="8.1" y2="15.9"/><line x1="4" y1="12" x2="6.5" y2="12"/><line x1="6.34" y1="6.34" x2="8.1" y2="8.1"/>';
            $emblem = '<g class="rg-sun"><circle cx="12" cy="12" r="3.4" fill="' . $c . '" stroke="none"/>' . $rays . '</g>';
        }
        $out .= '<div class="rg-hubdiv" aria-hidden="true">'
            . '<span class="rl" style="background:linear-gradient(90deg,transparent,' . $c . ')"></span>'
            . '<svg viewBox="0 0 24 24" fill="none" stroke="' . $c . '" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">' . $emblem . '</svg>'
            . '<span class="rl" style="background:linear-gradient(90deg,' . $c . ',transparent)"></span>'
            . '</div>';
        return $out;
    }

    /**
     * One hub item card. When $imageCards is true it renders a photo card
     * (4:3 image on top, name + note below); the image is the item's first
     * `images[]` entry, falling back to a gradient + the category emoji when
     * the item has no photo yet. Otherwise it renders the compact text card.
     */
    private function hubItemCard(array $item, bool $imageCards, string $urlPrefix, string $fallbackIcon, string $catLabel = '', bool $lead = false): string
    {
        $slug = (string) ($item['slug'] ?? '');
        $name = $this->e((string) ($item['name'] ?? ''));
        $note = $this->e((string) ($item['note'] ?? $item['description'] ?? ''));
        if ($slug === '' || $name === '') return '';
        $href = $urlPrefix !== '' ? $this->e($urlPrefix . '/' . $slug) : '#';

        if (!$imageCards) {
            $c = '<a href="' . $href . '" class="block rounded-xl border border-slate-200 bg-white p-4 hover:border-slate-300 hover:shadow-md transition-all">'
                . '<div class="font-bold text-slate-900 text-sm mb-1">' . $name . '</div>';
            if ($note !== '') $c .= '<div class="text-xs text-slate-500 line-clamp-3 leading-snug">' . $note . '</div>';
            return $c . '</a>';
        }

        $imgs = array_values(array_filter(array_map('strval', is_array($item['images'] ?? null) ? $item['images'] : []), fn ($u) => $u !== ''));
        if (!$imgs && is_string($item['image'] ?? null) && $item['image'] !== '') $imgs = [(string) $item['image']];
        $imgs = array_map(fn ($u) => preg_replace('~^https?://[^/]+(?=/storage/)~i', '', $u), $imgs);
        $where = trim((string) ($item['where'] ?? $item['region'] ?? $item['province'] ?? ''));
        $rawNote = trim((string) ($item['note'] ?? ''));
        $rawDesc = trim((string) ($item['description'] ?? ''));
        $id = 'item-' . preg_replace('~[^a-z0-9-]+~', '-', strtolower($slug));
        $data = [
            'name' => (string) ($item['name'] ?? ''),
            'cat' => $catLabel,
            'icon' => $fallbackIcon,
            'where' => $where,
            'desc' => $rawDesc !== '' ? $rawDesc : $rawNote,
            'note' => $rawDesc !== '' && $rawNote !== '' && $rawNote !== $rawDesc ? $rawNote : '',
            'images' => array_slice($imgs, 0, 4),
        ];
        $pin = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 21s-7-5.6-7-11.5A7 7 0 0 1 19 9.5C19 15.4 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.6"/></svg>';

        // the card links to the item's own page (App\Services\HubItems); the in-page quick
        // look is only used when the block has no item_url_prefix
        $pageHub = $urlPrefix !== '' ? \App\Services\HubItems::hubForPath($urlPrefix) : null;
        $c = $pageHub !== null
            ? '<a href="' . $href . '" id="' . $id . '" class="hx-card' . ($lead ? ' hx-card--lead' : '') . '">'
            : '<a href="#' . $id . '" id="' . $id . '" class="hx-card' . ($lead ? ' hx-card--lead' : '') . '" data-hx-item="' . $this->e(json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)) . '">';
        // the card shows the item's first photo that is not already on the page (each photo once)
        $cardImg = null;
        foreach ($imgs as $u) {
            $pid = \App\Support\GuideHtml::photoId($u);
            if (!isset($this->hubShown[$pid])) { $cardImg = $u; $this->hubShown[$pid] = true; break; }
        }
        if ($cardImg !== null) {
            $c .= '<span class="hx-card__img"><img src="' . $this->e($cardImg) . '" alt="' . $name . '" loading="lazy">';
        } else {
            $c .= '<span class="hx-card__img gh-ph gh-ph--' . (crc32($slug) % 4) . '"><span class="hx-card__emoji" aria-hidden="true">' . ($fallbackIcon !== '' ? $fallbackIcon : '🍽') . '</span>';
        }
        if ($where !== '') $c .= '<span class="hx-card__where">' . $pin . '<span>' . $this->e($where) . '</span></span>';
        $c .= '</span><span class="hx-card__body"><span class="hx-card__name">' . $name . '</span>';
        if ($note !== '') $c .= '<span class="hx-card__note">' . $note . '</span>';
        $go = $pageHub === null ? 'Quick look' : (\App\Services\HubItems::written($pageHub, $slug) ? 'Read the guide' : 'Take a look');
        $c .= '<span class="hx-card__go">' . $go . ' <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 5l7 7-7 7"/></svg></span>';
        return $c . '</span></a>';
    }

    /** Old quick-look links (/{hub}#item-{slug}) open the item's page instead (emitted once per page). */
    private function hubItemHashRedirect(): string
    {
        static $done = false;
        if ($done) return '';
        $done = true;
        return '<script>(function(){function go(){var h=location.hash;if(h.indexOf("#item-")!==0)return;var a=document.getElementById(h.slice(1));'
            . 'if(a&&a.tagName==="A"&&(a.getAttribute("href")||"").charAt(0)==="/")location.replace(a.href)}'
            . 'if(document.readyState==="loading")document.addEventListener("DOMContentLoaded",go);else go()})();</script>';
    }

    /** The shared quick-look dialog for hub item cards (emitted once per page). */
    private function hubItemDialog(): string
    {
        static $done = false;
        if ($done) return '';
        $done = true;
        return '<dialog class="hx-dlg" id="hx-dlg" aria-labelledby="hx-dlg-name">'
            . '<div class="hx-dlg__inner">'
            . '<div class="hx-dlg__media" data-hx-media></div>'
            . '<div class="hx-dlg__body">'
            . '<p class="hx-dlg__cat" data-hx-cat></p>'
            . '<h3 class="hx-dlg__name" id="hx-dlg-name" data-hx-name></h3>'
            . '<p class="hx-dlg__where" data-hx-where><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 21s-7-5.6-7-11.5A7 7 0 0 1 19 9.5C19 15.4 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.6"/></svg><span></span></p>'
            . '<p class="hx-dlg__desc" data-hx-desc></p>'
            . '<p class="hx-dlg__note" data-hx-note></p>'
            . '<div class="hx-dlg__actions">' . (\App\Support\Phase::accountsOpen() ? '<a class="rg-btn rg-btn--coral" href="/create-your-adventure">Plan a trip around it</a>' : '') . '<button type="button" class="rg-btn rg-btn--outline" data-hx-close>Close</button></div>'
            . '</div></div>'
            . '<button type="button" class="hx-dlg__x" data-hx-close aria-label="Close"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg></button>'
            . '</dialog>'
            . '<script>(function(){var d=document.getElementById("hx-dlg");if(!d||!d.showModal)return;'
            . 'var q=function(s){return d.querySelector(s)},media=q("[data-hx-media]"),cur=0,timer=null;'
            . 'function show(i){var ims=media.querySelectorAll("img"),ds=media.querySelectorAll(".hx-dlg__dots button");if(!ims.length)return;cur=(i+ims.length)%ims.length;ims.forEach(function(m,k){m.classList.toggle("is-on",k===cur)});ds.forEach(function(b,k){b.setAttribute("aria-current",k===cur?"true":"false")})}'
            . 'function txt(sel,v){var el=q(sel);if(!el)return;var t=el.querySelector("span")||el;t.textContent=v||"";el.hidden=!v}'
            . 'function open(card){var x;try{x=JSON.parse(card.getAttribute("data-hx-item"))}catch(e){return false}'
            . 'media.innerHTML="";clearInterval(timer);var imgs=x.images||[];'
            . 'if(imgs.length){imgs.forEach(function(src){var m=new Image();m.src=src;m.alt=x.name||"";media.appendChild(m)});'
            . 'if(imgs.length>1){var dots=document.createElement("div");dots.className="hx-dlg__dots";imgs.forEach(function(_,k){var b=document.createElement("button");b.type="button";b.setAttribute("aria-label","Photo "+(k+1));b.addEventListener("click",function(){show(k);clearInterval(timer)});dots.appendChild(b)});media.appendChild(dots);timer=setInterval(function(){show(cur+1)},4000)}}'
            . 'else{var em=document.createElement("span");em.className="hx-dlg__emoji";em.textContent=x.icon||"";media.appendChild(em)}'
            . 'media.classList.toggle("gh-ph",!imgs.length);media.classList.toggle("gh-ph--0",!imgs.length);'
            . 'txt("[data-hx-cat]",x.cat);txt("[data-hx-name]",x.name);txt("[data-hx-where]",x.where);txt("[data-hx-desc]",x.desc);txt("[data-hx-note]",x.note);'
            . 'd.showModal();show(0);try{history.replaceState(null,"","#"+card.id)}catch(e){}return true}'
            . 'document.addEventListener("click",function(e){var c=e.target.closest&&e.target.closest("[data-hx-item]");if(c&&open(c))e.preventDefault()});'
            . 'd.addEventListener("click",function(e){if(e.target===d||e.target.closest("[data-hx-close]"))d.close()});'
            . 'd.addEventListener("close",function(){clearInterval(timer);if(location.hash.indexOf("#item-")===0){try{history.replaceState(null,"",location.pathname+location.search)}catch(e){}}});'
            . 'function fromHash(){if(location.hash.indexOf("#item-")!==0||d.open)return;var c=document.getElementById(location.hash.slice(1));if(c&&c.hasAttribute("data-hx-item"))open(c)}'
            . 'if(document.readyState==="loading")document.addEventListener("DOMContentLoaded",fromHash);else fromHash();window.addEventListener("hashchange",fromHash);'
            . '})();</script>';
    }

    private function hubCategoryGrid(array $p, array $context): string
    {
        $key = (string) ($p['category_key'] ?? '');
        $cats = $context['categories'] ?? [];
        if ($key === '' || !is_array($cats) || empty($cats)) return '';
        $match = null;
        foreach ($cats as $cat) {
            if (($cat['key'] ?? null) === $key) { $match = $cat; break; }
        }
        if (!$match) return '';

        $urlPrefix = rtrim((string) ($p['item_url_prefix'] ?? ''), '/');
        $perRow = max(2, min(6, (int) ($p['cards_per_row'] ?? 4)));
        $gridClass = [
            2 => 'grid-cols-2',
            3 => 'grid-cols-2 md:grid-cols-3',
            4 => 'grid-cols-2 md:grid-cols-3 lg:grid-cols-4',
            5 => 'grid-cols-2 md:grid-cols-3 lg:grid-cols-5',
            6 => 'grid-cols-2 md:grid-cols-3 lg:grid-cols-6',
        ][$perRow];
        $asAccordion = !isset($p['as_accordion']) || (bool) $p['as_accordion'];
        $imageCards = !empty($p['image_cards']);

        $label = $this->e(trim((string) ($match['label'] ?? '')));
        $icon = trim((string) ($match['icon'] ?? ''));
        $intro = $this->e(trim((string) ($match['intro'] ?? '')));
        $items = $match['items'] ?? [];

        if ($asAccordion) {
            $out = '<details class="rg-accordion rg-hub-category mb-4 scroll-mt-32 rounded-2xl border border-slate-200 bg-white overflow-hidden" id="cat-' . $this->e($key) . '" data-rg-accordion-group="categories">';
            $out .= '<summary class="flex items-center justify-between gap-4 p-5 sm:p-6 cursor-pointer select-none hover:bg-slate-50 transition">';
            $out .= '<div class="flex items-center gap-3 min-w-0">';
            if ($icon !== '') $out .= '<span class="text-2xl sm:text-3xl shrink-0" aria-hidden="true">' . $icon . '</span>';
            $out .= '<div class="min-w-0">';
            if ($label !== '') $out .= '<div class="text-lg sm:text-xl font-extrabold text-slate-900 truncate">' . $label . '</div>';
            if ($intro !== '') $out .= '<div class="text-sm text-slate-500 truncate">' . $intro . '</div>';
            $out .= '</div></div>';
            $out .= '<svg class="w-5 h-5 text-slate-400 shrink-0 transition-transform group-open:rotate-180" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5"/></svg>';
            $out .= '</summary>';
            $out .= '<div class="p-5 sm:p-6 pt-2 border-t border-slate-100">';
            if (!empty($items)) {
                $out .= '<div class="grid ' . $gridClass . ' gap-3">';
                foreach ($items as $item) {
                    $out .= $this->hubItemCard((array) $item, $imageCards, $urlPrefix, $icon);
                }
                $out .= '</div>';
            }
            $out .= '</div></details>';
        } else {
            $out = !empty($p['divider']) ? $this->hubDivider((string) $p['divider']) : '';
            if (!$imageCards) {
                $out .= '<section class="rg-hub-category my-12" id="cat-' . $this->e($key) . '">';
                $out .= '<div class="mb-6">';
                if ($icon !== '') $out .= '<div class="text-3xl mb-2" aria-hidden="true">' . $icon . '</div>';
                if ($label !== '') $out .= '<h2 class="text-2xl md:text-3xl font-extrabold text-slate-900 leading-tight">' . $label . '</h2>';
                if ($intro !== '') $out .= '<p class="text-slate-600 leading-relaxed mt-2 max-w-3xl">' . $intro . '</p>';
                $out .= '</div>';
                $out .= '<div class="grid ' . $gridClass . ' gap-3">';
                foreach ($items as $item) {
                    $out .= $this->hubItemCard((array) $item, $imageCards, $urlPrefix, $icon);
                }
                return $out . '</div></section>';
            }
            $noun = ['buys' => 'finds', 'foods' => 'dishes', 'cultures' => 'groups', 'activities' => 'experiences'][(string) ($context['hub_slug'] ?? '')] ?? 'picks';
            // every card has a photo: items with no usable photo are left out of the grid
            $all = array_map(function ($it) {
                $it = (array) $it;
                $it['images'] = array_values(array_filter((array) ($it['images'] ?? []), fn ($u) => \App\Support\GuideHtml::usable((string) preg_replace('~^https?://[^/]+(?=/storage/)~i', '', (string) $u))));
                return $it;
            }, (array) $items);
            $items = array_values(array_filter($all, fn ($it) => $it['images'] !== []));
            // ...but an item with a written page of its own is still linked, by name, under the grid
            // (otherwise that page has no link pointing at it)
            $hubKey = \App\Services\HubItems::hubForPath($urlPrefix);
            $textOnly = $hubKey === null ? [] : array_values(array_filter($all, fn ($it) => $it['images'] === []
                && ($it['slug'] ?? '') !== '' && \App\Services\HubItems::written($hubKey, (string) $it['slug'])));
            if (!$items && !$textOnly) return '';
            $n = count($items);
            $leadAt = -1;
            if ($n >= 5) {
                foreach (array_values($items) as $i => $it) {
                    if (!empty(((array) $it)['images'])) { $leadAt = $i; break; }
                }
            }
            $out .= '<section class="rg-hub-category hx-cat" id="cat-' . $this->e($key) . '">';
            $out .= '<header class="hx-cat__head">';
            if ($icon !== '') $out .= '<span class="hx-cat__icon" aria-hidden="true">' . $icon . '</span>';
            $out .= '<div class="min-w-0"><p class="hx-cat__count">' . ($n + count($textOnly)) . ' ' . $noun . '</p>';
            if ($label !== '') $out .= '<h2 class="hx-cat__title">' . $label . '</h2>';
            if ($intro !== '') $out .= '<p class="hx-cat__intro">' . $intro . '</p>';
            $out .= '</div></header>';
            $out .= '<div class="hx-grid hx-grid--' . $perRow . '">';
            foreach (array_values($items) as $i => $item) {
                $out .= $this->hubItemCard((array) $item, true, $urlPrefix, $icon, $label !== '' ? html_entity_decode($label, ENT_QUOTES, 'UTF-8') : '', $i === $leadAt);
            }
            $out .= '</div>';
            if ($textOnly) {
                $links = array_map(fn ($it) => '<a href="' . $this->e($urlPrefix . '/' . $it['slug']) . '" class="font-semibold text-brand-700 hover:underline">' . $this->e(html_entity_decode((string) ($it['name'] ?? $it['slug']), ENT_QUOTES, 'UTF-8')) . '</a>', $textOnly);
                $out .= '<p class="mt-4 text-sm text-slate-600">' . ($items ? 'Also in this guide: ' : '') . implode(', ', $links) . '</p>';
            }
            $out .= '</section>' .(\App\Services\HubItems::hubForPath($urlPrefix) !== null ? $this->hubItemHashRedirect() : $this->hubItemDialog());
        }
        return $out;
    }

    /**
     * hub_footer_rail — heading + body + pill link rail. Closes
     * out a hub page with related-pages CTAs.
     */
    private function hubFooterRail(array $p, array $context): string
    {
        if (isset($p['links']) && is_string($p['links'])) {
            $t = trim($p['links']);
            if ($t !== '' && ($t[0] === '[' || $t[0] === '{')) {
                $d = json_decode($t, true);
                if (is_array($d)) $p['links'] = $d;
            }
        }
        $heading = $this->e(trim((string) ($p['heading'] ?? '')));
        $body = $this->e(trim((string) ($p['body'] ?? '')));
        $links = $p['links'] ?? [];
        if (!is_array($links)) $links = [];
        $themeMap = [
            'slate' => 'bg-slate-100 hover:bg-slate-200 text-slate-800',
            'amber' => 'bg-amber-100 hover:bg-amber-200 text-amber-900',
            'indigo' => 'bg-indigo-100 hover:bg-indigo-200 text-indigo-900',
            'rose' => 'bg-rose-100 hover:bg-rose-200 text-rose-900',
            'emerald' => 'bg-emerald-100 hover:bg-emerald-200 text-emerald-900',
            'violet' => 'bg-violet-100 hover:bg-violet-200 text-violet-900',
            'teal' => 'bg-teal-100 hover:bg-teal-200 text-teal-900',
        ];

        // Tinted, rounded panel so the closing rail reads as its own block,
        // creating a clear division from the #Tags section that precedes it.
        $out = '<section class="rg-hub-footer mt-12 rounded-2xl border border-slate-200 bg-slate-50 px-6 py-8 sm:px-8 sm:py-9">';
        if ($heading !== '') $out .= '<h2 class="text-xl sm:text-2xl font-bold text-slate-900 mb-3">' . $heading . '</h2>';
        if ($body !== '') $out .= '<p class="text-slate-700 leading-relaxed max-w-3xl mb-5">' . $body . '</p>';
        if (!empty($links)) {
            $out .= '<div class="flex flex-wrap gap-2 text-sm">';
            foreach ($links as $link) {
                $label = $this->e((string) ($link['label'] ?? ''));
                $url = $this->e((string) ($link['url'] ?? '#'));
                $theme = $link['theme'] ?? 'slate';
                $cls = $themeMap[$theme] ?? $themeMap['slate'];
                if ($label === '') continue;
                $out .= '<a href="' . $url . '" class="inline-flex items-center gap-1 px-4 py-2 rounded-full ' . $cls . ' font-semibold">' . $label . '</a>';
            }
            $out .= '</div>';
        }
        $out .= '</section>';
        return $out;
    }

    /* ============================================================
     * Partner-program blocks (the /become-a-partner page). Each is
     * self-contained from its own payload (no controller context),
     * so the whole page is editable in the mother-app block builder.
     * Design ported 1:1 from the original become-partner landing view.
     * ============================================================ */

    /** Resolve a media path/URL for a partner block image slot. */
    private function partnerImg(string $path): string
    {
        $path = trim($path);
        if ($path === '') return '';
        return (str_starts_with($path, 'http') || str_starts_with($path, '/')) ? $path : '/storage/' . ltrim($path, '/');
    }

    /**
     * partner_hero — split hero: eyebrow chip, title with a
     * {{accent}}…{{/accent}} brush line, subhead, two CTAs, trust
     * points, and an image with a floating verified-badge card.
     */
    private function partnerHero(array $p, array $context): string
    {
        $eyebrow = $this->e(trim((string) ($p['eyebrow'] ?? '')));
        $title = trim((string) ($p['title'] ?? ''));
        $subhead = $this->e(trim((string) ($p['subhead'] ?? '')));
        $cpLabel = $this->e(trim((string) ($p['cta_primary_label'] ?? '')));
        $cpUrl = $this->e(trim((string) ($p['cta_primary_url'] ?? '#')) ?: '#');
        $csLabel = $this->e(trim((string) ($p['cta_secondary_label'] ?? '')));
        $csUrl = $this->e(trim((string) ($p['cta_secondary_url'] ?? '#')) ?: '#');
        $img = $this->partnerImg((string) ($p['image'] ?? ''));
        $imgAlt = $this->e(trim((string) ($p['image_alt'] ?? '')));
        $badgeTitle = $this->e(trim((string) ($p['badge_title'] ?? '')));
        $badgeSub = $this->e(trim((string) ($p['badge_subtitle'] ?? '')));
        $trust = $p['trust_points'] ?? [];
        if (is_string($trust)) $trust = array_filter(array_map('trim', explode("\n", $trust)));
        if (!is_array($trust)) $trust = [];

        $titleHtml = '';
        if (preg_match('/(.*?)\{\{accent\}\}(.+?)\{\{\/accent\}\}(.*)/s', $title, $m)) {
            $titleHtml = $this->e(trim($m[1])) . ($m[1] !== '' ? '<br>' : '')
                . '<span class="font-brand" style="color:#c0392b;font-weight:400;font-size:1.5em;line-height:1;display:inline-block;margin-top:.12em">' . $this->e(trim($m[2])) . '</span>'
                . ($m[3] !== '' ? ' ' . $this->e(trim($m[3])) : '');
        } else {
            $titleHtml = $this->e($title);
        }

        $out = '<section class="relative overflow-hidden" style="background:linear-gradient(120deg,#eef6fb 0%,#fdfbf7 55%,#fff3ef 100%)">';
        $out .= '<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14 md:py-20"><div class="grid lg:grid-cols-2 gap-10 lg:gap-14 items-center">';
        $out .= '<div>';
        if ($eyebrow !== '') {
            $out .= '<div class="inline-flex items-center gap-2 text-[11px] uppercase tracking-[0.2em] font-bold text-brand-700 bg-white/70 border border-brand-100 rounded-full px-3 py-1.5 mb-5">'
                . '<svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m9 12 2 2 4-4"/><circle cx="12" cy="12" r="9"/></svg>' . $eyebrow . '</div>';
        }
        if ($titleHtml !== '') $out .= '<h1 class="text-4xl md:text-5xl lg:text-[3.4rem] font-extrabold text-slate-900 leading-[1.05] mb-5">' . $titleHtml . '</h1>';
        if ($subhead !== '') $out .= '<p class="text-lg text-slate-600 leading-relaxed max-w-xl mb-7">' . $subhead . '</p>';
        if ($cpLabel !== '' || $csLabel !== '') {
            $out .= '<div class="flex flex-wrap gap-3">';
            if ($cpLabel !== '') $out .= '<a href="' . $cpUrl . '" class="rg-btn rg-btn--coral rg-btn--lg">' . $cpLabel . '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M13 5l7 7-7 7"/></svg></a>';
            if ($csLabel !== '') $out .= '<a href="' . $csUrl . '" class="inline-flex items-center gap-2 px-6 py-3.5 rounded-full bg-white text-slate-800 font-bold text-base border border-slate-200 hover:border-slate-300 hover:bg-slate-50 transition">' . $csLabel . '</a>';
            $out .= '</div>';
        }
        if (!empty($trust)) {
            $out .= '<div class="flex flex-wrap items-center gap-x-5 gap-y-2 mt-6 text-sm text-slate-500 font-medium">';
            foreach ($trust as $tp) {
                $tp = $this->e(trim((string) $tp));
                if ($tp === '') continue;
                $out .= '<span class="inline-flex items-center gap-1.5"><svg class="w-4 h-4 text-emerald-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>' . $tp . '</span>';
            }
            $out .= '</div>';
        }
        $out .= '</div>';
        $out .= '<div class="relative"><div class="absolute -inset-4 bg-gradient-to-tr from-brand-200/40 to-emerald-200/40 rounded-[2rem] blur-2xl" aria-hidden="true"></div>';
        $out .= $img !== '' ? '<img src="' . $this->e($img) . '" alt="' . $imgAlt . '" class="relative w-full rounded-3xl shadow-2xl ring-1 ring-black/5 object-cover">' : '<div class="relative w-full aspect-[2/1] rounded-3xl bg-slate-100 ring-1 ring-black/5"></div>';
        if ($badgeTitle !== '' || $badgeSub !== '') {
            $out .= '<div class="hidden sm:flex absolute -bottom-5 -left-5 items-center gap-3 bg-white rounded-2xl shadow-xl ring-1 ring-black/5 px-4 py-3">'
                . '<div class="w-10 h-10 rounded-full bg-emerald-100 text-emerald-700 flex items-center justify-center shrink-0"><svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="m9 12 2 2 4-4"/><circle cx="12" cy="12" r="9"/></svg></div><div class="leading-tight">';
            if ($badgeTitle !== '') $out .= '<div class="text-sm font-bold text-slate-900">' . $badgeTitle . '</div>';
            if ($badgeSub !== '') $out .= '<div class="text-xs text-slate-500">' . $badgeSub . '</div>';
            $out .= '</div></div>';
        }
        $out .= '</div></div></div></section>';
        return $out;
    }

    /** partner_audience — "who can join" icon-card grid. */
    private function partnerAudience(array $p, array $context): string
    {
        $eyebrow = $this->e(trim((string) ($p['eyebrow'] ?? '')));
        $heading = $this->headingFx((string) ($p['heading'] ?? ''));
        $subhead = $this->e(trim((string) ($p['subhead'] ?? '')));
        $items = $p['items'] ?? [];
        if (is_string($items)) { $d = json_decode($items, true); $items = is_array($d) ? $d : []; }
        if (!is_array($items)) $items = [];

        $out = '<section class="py-16 md:py-24 bg-white"><div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">';
        $out .= '<div class="max-w-2xl mb-10 md:mb-12">';
        if ($eyebrow !== '') $out .= '<div class="text-[11px] uppercase tracking-[0.2em] font-bold text-brand-700 mb-3">' . $eyebrow . '</div>';
        if ($heading !== '') $out .= '<h2 class="text-3xl md:text-4xl font-extrabold text-slate-900 leading-tight mb-3">' . $heading . '</h2>';
        if ($subhead !== '') $out .= '<p class="text-lg text-slate-600">' . $subhead . '</p>';
        $out .= '</div>';
        if (!empty($items)) {
            $out .= '<div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-3 gap-4">';
            foreach ($items as $it) {
                $it = $this->toArrayShapeSimple($it);
                $icon = $this->e(trim((string) ($it['icon'] ?? '')));
                $title = $this->e(trim((string) ($it['title'] ?? '')));
                $subtitle = $this->e(trim((string) ($it['subtitle'] ?? '')));
                if ($title === '') continue;
                $out .= '<div class="group flex items-start gap-4 rounded-2xl border border-slate-200 bg-white p-5 hover:border-brand-300 hover:shadow-md transition">'
                    . '<div class="w-11 h-11 rounded-xl bg-brand-50 text-brand-600 flex items-center justify-center shrink-0 group-hover:bg-brand-600 group-hover:text-white transition-colors"><svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="' . $icon . '"/></svg></div>'
                    . '<div class="min-w-0"><div class="font-bold text-slate-900 leading-tight">' . $title . '</div>';
                if ($subtitle !== '') $out .= '<div class="text-sm text-slate-500 mt-0.5">' . $subtitle . '</div>';
                $out .= '</div></div>';
            }
            $out .= '</div>';
        }
        $out .= '</div></section>';
        return $out;
    }

    /** partner_steps — numbered 1-2-3 funnel cards. */
    private function partnerSteps(array $p, array $context): string
    {
        $eyebrow = $this->e(trim((string) ($p['eyebrow'] ?? '')));
        $heading = $this->headingFx((string) ($p['heading'] ?? ''));
        $steps = $p['steps'] ?? [];
        if (is_string($steps)) { $d = json_decode($steps, true); $steps = is_array($d) ? $d : []; }
        if (!is_array($steps)) $steps = [];
        $colorMap = ['brand' => 'bg-brand-600', 'amber' => 'bg-amber-500', 'emerald' => 'bg-emerald-600', 'rose' => 'bg-rose-600', 'violet' => 'bg-violet-600', 'teal' => 'bg-teal-600'];

        $out = '<section class="py-16 md:py-24 bg-slate-50 border-y border-slate-100"><div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">';
        $out .= '<div class="text-center max-w-2xl mx-auto mb-12">';
        if ($eyebrow !== '') $out .= '<div class="text-[11px] uppercase tracking-[0.2em] font-bold text-brand-700 mb-3">' . $eyebrow . '</div>';
        if ($heading !== '') $out .= '<h2 class="text-3xl md:text-4xl font-extrabold text-slate-900 leading-tight">' . $heading . '</h2>';
        $out .= '</div>';
        if (!empty($steps)) {
            $out .= '<div class="grid md:grid-cols-3 gap-6">';
            foreach ($steps as $s) {
                $s = $this->toArrayShapeSimple($s);
                $num = $this->e(trim((string) ($s['number'] ?? '')));
                $bg = $colorMap[(string) ($s['color'] ?? 'brand')] ?? $colorMap['brand'];
                $title = $this->e(trim((string) ($s['title'] ?? '')));
                $body = $this->e(trim((string) ($s['body'] ?? '')));
                $out .= '<div class="relative rounded-2xl bg-white border border-slate-200 p-7 shadow-sm">'
                    . '<div class="w-12 h-12 rounded-full ' . $bg . ' text-white flex items-center justify-center text-xl font-extrabold mb-5 shadow-md">' . $num . '</div>';
                if ($title !== '') $out .= '<h3 class="text-xl font-bold text-slate-900 mb-2">' . $title . '</h3>';
                if ($body !== '') $out .= '<p class="text-slate-600 leading-relaxed">' . $body . '</p>';
                $out .= '</div>';
            }
            $out .= '</div>';
        }
        $out .= '</div></section>';
        return $out;
    }

    /** partner_badge — image + heading + body + checklist (image side selectable). */
    private function partnerBadge(array $p, array $context): string
    {
        $eyebrow = $this->e(trim((string) ($p['eyebrow'] ?? '')));
        $eyeColor = in_array($p['eyebrow_color'] ?? 'amber', ['brand', 'amber', 'emerald', 'rose', 'violet', 'teal'], true) ? $p['eyebrow_color'] : 'amber';
        $eyeClass = ['brand' => 'text-brand-700', 'amber' => 'text-amber-700', 'emerald' => 'text-emerald-700', 'rose' => 'text-rose-700', 'violet' => 'text-violet-700', 'teal' => 'text-teal-700'][$eyeColor];
        $heading = $this->headingFx((string) ($p['heading'] ?? ''));
        $body = $this->e(trim((string) ($p['body'] ?? '')));
        $img = $this->partnerImg((string) ($p['image'] ?? ''));
        $imgAlt = $this->e(trim((string) ($p['image_alt'] ?? '')));
        $side = ($p['image_side'] ?? 'left') === 'right' ? 'right' : 'left';
        $points = $p['points'] ?? [];
        if (is_string($points)) $points = array_filter(array_map('trim', explode("\n", $points)));
        if (!is_array($points)) $points = [];

        $imgOrderCls = $side === 'left' ? ' order-2 lg:order-1' : '';
        $txtOrderCls = $side === 'left' ? ' order-1 lg:order-2' : '';
        $imgCol = '<div class="relative' . $imgOrderCls . '"><div class="absolute -inset-3 bg-gradient-to-br from-amber-200/40 to-brand-200/40 rounded-[2rem] blur-2xl" aria-hidden="true"></div>'
            . ($img !== '' ? '<img src="' . $this->e($img) . '" alt="' . $imgAlt . '" class="relative w-full rounded-3xl shadow-xl ring-1 ring-black/5 object-cover">' : '<div class="relative w-full aspect-[2/1] rounded-3xl bg-slate-100 ring-1 ring-black/5"></div>')
            . '</div>';
        $txtCol = '<div class="' . ltrim($txtOrderCls) . '">';
        if ($eyebrow !== '') $txtCol .= '<div class="text-[11px] uppercase tracking-[0.2em] font-bold ' . $eyeClass . ' mb-3">' . $eyebrow . '</div>';
        if ($heading !== '') $txtCol .= '<h2 class="text-3xl md:text-4xl font-extrabold text-slate-900 leading-tight mb-4">' . $heading . '</h2>';
        if ($body !== '') $txtCol .= '<p class="text-lg text-slate-600 leading-relaxed mb-6">' . $body . '</p>';
        if (!empty($points)) {
            $txtCol .= '<ul class="space-y-3">';
            foreach ($points as $pt) {
                $pt = $this->e(trim((string) $pt));
                if ($pt === '') continue;
                $txtCol .= '<li class="flex items-start gap-3 text-slate-700"><svg class="w-5 h-5 text-emerald-600 mt-0.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m9 12 2 2 4-4"/><circle cx="12" cy="12" r="9"/></svg><span>' . $pt . '</span></li>';
            }
            $txtCol .= '</ul>';
        }
        $txtCol .= '</div>';

        $out = '<section class="py-16 md:py-24 bg-white overflow-hidden"><div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">';
        $out .= '<div class="grid lg:grid-cols-2 gap-10 lg:gap-16 items-center">' . ($side === 'left' ? ($imgCol . $txtCol) : ($txtCol . $imgCol)) . '</div>';
        $out .= '</div></section>';
        return $out;
    }

    /** partner_perks — 3-up perk cards (icon tile + title + body). */
    private function partnerPerks(array $p, array $context): string
    {
        $eyebrow = $this->e(trim((string) ($p['eyebrow'] ?? '')));
        $heading = $this->headingFx((string) ($p['heading'] ?? ''));
        $subhead = $this->e(trim((string) ($p['subhead'] ?? '')));
        $perks = $p['perks'] ?? [];
        if (is_string($perks)) { $d = json_decode($perks, true); $perks = is_array($d) ? $d : []; }
        if (!is_array($perks)) $perks = [];

        $out = '<section class="py-16 md:py-24 bg-slate-50 border-y border-slate-100"><div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">';
        $out .= '<div class="text-center max-w-2xl mx-auto mb-12">';
        if ($eyebrow !== '') $out .= '<div class="text-[11px] uppercase tracking-[0.2em] font-bold text-brand-700 mb-3">' . $eyebrow . '</div>';
        if ($heading !== '') $out .= '<h2 class="text-3xl md:text-4xl font-extrabold text-slate-900 leading-tight">' . $heading . '</h2>';
        if ($subhead !== '') $out .= '<p class="text-lg text-slate-600 mt-3">' . $subhead . '</p>';
        $out .= '</div>';
        if (!empty($perks)) {
            $out .= '<div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-5">';
            foreach ($perks as $pk) {
                $pk = $this->toArrayShapeSimple($pk);
                $icon = $this->e(trim((string) ($pk['icon'] ?? '')));
                $title = $this->e(trim((string) ($pk['title'] ?? '')));
                $body = $this->e(trim((string) ($pk['body'] ?? '')));
                if ($title === '') continue;
                $out .= '<div class="rounded-2xl bg-white border border-slate-200 p-6 hover:shadow-md transition">'
                    . '<div class="w-11 h-11 rounded-xl bg-emerald-50 text-emerald-700 flex items-center justify-center mb-4"><svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="' . $icon . '"/></svg></div>'
                    . '<h3 class="text-lg font-bold text-slate-900 mb-1.5">' . $title . '</h3>';
                if ($body !== '') $out .= '<p class="text-slate-600 leading-relaxed text-[15px]">' . $body . '</p>';
                $out .= '</div>';
            }
            $out .= '</div>';
        }
        $out .= '</div></section>';
        return $out;
    }
}
