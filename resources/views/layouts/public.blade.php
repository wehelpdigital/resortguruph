<!doctype html>
<html lang="en-PH">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    {{-- Light-only site: stops Chrome/Edge "Auto Dark Mode" from inverting images (green photos -> purple). --}}
    <meta name="color-scheme" content="light">
    <meta name="darkreader-lock">

    @php
        // Views write @section('title') {{ ... }} @endsection, which pads the value with spaces: trim
        // what goes into the head (the section text is already escaped, the defaults are escaped by yieldContent).
        $headTitle = trim($__env->yieldContent('title', config('app.name')));
        $headDesc = trim(preg_replace('~\s+~', ' ', $__env->yieldContent('meta_description', \App\Models\RgSetting::get('site_tagline', 'Find the best resorts and hotels in the Philippines'))));
        // Canonical: the page's own URL when the view sets none, always absolute and without a query
        // string (tracking tags, ?_lt=, filters), except the page number of a paginated list (?page=2).
        $headCanonical = html_entity_decode(trim($__env->yieldContent('canonical')), ENT_QUOTES);
        if ($headCanonical === '') $headCanonical = url()->current();
        if (str_starts_with($headCanonical, '/') && !str_starts_with($headCanonical, '//')) $headCanonical = url($headCanonical);
        $headCanonical = preg_replace('~[?#].*$~s', '', $headCanonical);
        $headPage = (int) request()->query('page');
        if ($headPage > 1 && $headCanonical === url()->current()) $headCanonical .= '?page=' . $headPage;
        // Share picture (App\Support\SocialImage): the view's og_image, else the page's hero or first big photo,
        // else the default; served as a 1200 x 630 card so every app shows it whole, light and at once.
        $ogSrc = html_entity_decode(trim($__env->yieldContent('og_image')), ENT_QUOTES);
        if ($ogSrc === '') $ogSrc = \App\Support\SocialImage::pagePhoto($__env->yieldContent('content'));
        if ($ogSrc === '') $ogSrc = asset(\App\Support\SocialImage::DEFAULT);
        $ogCard = \App\Support\SocialImage::card($ogSrc);
        $headImage = $ogCard['url'] ?? $ogSrc;
        // Open Graph wants an absolute URL; pages often pass a root-relative /storage/... path
        if (str_starts_with($headImage, '/') && !str_starts_with($headImage, '//')) $headImage = url($headImage);
        $headSiteName = \App\Models\RgSetting::get('site_name', 'Tourist Guide Ph');
        // the apps print the site name beside the title themselves: no " | Tourist Guide Ph" in og:title
        $ogTitle = preg_replace('~\s+[|\x{2013}\x{2014}-]\s+' . preg_quote(e($headSiteName), '~') . '\s*$~iu', '', $headTitle) ?: $headTitle;
        $ogAlt = e(\App\Support\SocialImage::alt($ogSrc) ?: \App\Support\Img::altFor($ogSrc) ?:html_entity_decode(strip_tags($ogTitle), ENT_QUOTES));
        // Robots: a view may set @section('robots'); sign in, member, admin and preview pages are never indexed.
        $headRobots = trim($__env->yieldContent('robots'));
        if ($headRobots === '') {
            $headRobots = request()->is(...\App\Support\Phase::hiddenPaths())
                ? 'noindex, nofollow'
                : 'index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1';
        }
        // og:type article for guides and posts (their JSON-LD is an Article / BlogPosting)
        $headOgType = trim($__env->yieldContent('og_type'))
            ?: (preg_match('~"@type"\s*:\s*"(?:Article|BlogPosting|NewsArticle)"~', $__env->yieldContent('jsonld')) ? 'article' : 'website');
    @endphp
    <title>{!! $headTitle !!}</title>
    <meta name="description" content="{!! $headDesc !!}">
    <meta name="robots" content="{{ $headRobots }}">
    @hasSection('meta_keywords')<meta name="keywords" content="@yield('meta_keywords')">@endif
    <link rel="canonical" href="{{ $headCanonical }}">

    <!-- Open Graph -->
    <meta property="og:site_name" content="{{ $headSiteName }}">
    <meta property="og:locale" content="en_PH">
    <meta property="og:type" content="{{ $headOgType }}">
    <meta property="og:title" content="{!! $ogTitle !!}">
    <meta property="og:description" content="{!! $headDesc !!}">
    <meta property="og:url" content="{{ $headCanonical }}">
    <meta property="og:image" content="{{ $headImage }}">
    @if($ogCard)
    <meta property="og:image:type" content="{{ $ogCard['type'] }}">
    <meta property="og:image:width" content="{{ $ogCard['w'] }}">
    <meta property="og:image:height" content="{{ $ogCard['h'] }}">
    @endif
    <meta property="og:image:alt" content="{!! $ogAlt !!}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{!! $ogTitle !!}">
    <meta name="twitter:description" content="{!! $headDesc !!}">
    <meta name="twitter:image" content="{{ $headImage }}">
    <meta name="twitter:image:alt" content="{!! $ogAlt !!}">
    {{-- the page photo itself (Save to trip reads it; og:image is the share card made from it); empty for the branded cards --}}
    <meta name="rg-photo" content="{{ str_contains($ogSrc, '/images/og/') ? '' : preg_replace('~^https?://[^/]+(?=/storage/|/images/)~i', '', $ogSrc) }}">
    {{-- search-engine verification (btc-check: Resort Guru > Settings > Search verification) --}}
    {!! \App\Support\SiteTags::verificationTags() !!}

    <link rel="icon" type="image/svg+xml" href="{{ asset('images/brand/favicon.svg') }}">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('images/brand/favicon-32.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/brand/apple-touch-icon.png') }}">
    <meta name="theme-color" content="#13669c">

    {{-- Tailwind: the precompiled public/css/rg-tailwind.css (`php artisan rg:build-css`), linked at the
         END of <head> where the play runtime used to append its <style>, so the cascade is unchanged.
         The play runtime itself (design tokens in public/vendor/tailwind/rg-tailwind-config.js) is kept
         for the live editor (?_lt=) and ?_tw=play outside production; App\Http\Middleware\TailwindFallback
         adds it deferred when a page uses a class the build has not seen. --}}
    @php
        $twPlay = \App\Support\TailwindCss::usePlayRuntime();
        // keyword guides carry the stylesheet in the page itself (same place in the head), so nothing waits for the file
        $twInline = !$twPlay && request()->routeIs('keyword.show') ? \App\Support\PageAssets::tailwindCss() : '';
    @endphp
    @if($twPlay)
        {!! \App\Support\TailwindCss::runtimeTags(false) !!}
    @elseif($twInline === '')
        <link rel="preload" href="{{ \App\Support\TailwindCss::stylesheetUrl() }}" as="style">
    @endif
    {{-- the hero photo (LCP): fetched with the first bytes of the page instead of after the inline CSS --}}
    {!! \App\Support\PageAssets::lcpPreload($__env->yieldContent('content'), $__env->yieldPushContent('head')) !!}
    {{-- Fonts: the two files the first screen paints with are preloaded; the @font-face rules
         (public/vendor/fonts/fonts.css, font-display: swap) are inlined to save a blocking request. --}}
    @foreach(\App\Support\PageAssets::PRELOAD_FONTS as $font)
    <link rel="preload" href="{{ $font }}" as="font" type="font/woff2" crossorigin>
    @endforeach
    <style>{!! \App\Support\PageAssets::fontFaceCss() !!}</style>
    {{-- Masonry for card grids whose cards differ a lot in height ([data-rg-masonry], or rgMasonry(el) right
         after the grid so it applies before the first paint): each card keeps its own height and stacks
         under the shorter column, instead of being stretched to the tallest card of its row with empty space
         at the bottom. Rows are 4px; a card spans ceil((height + gap) / 4) of them. Off on one column. --}}
    <style>.rg-masonry-on{grid-auto-rows:4px;row-gap:0!important;align-items:start}.rg-masonry-on>*{margin-bottom:var(--rg-mgap,0px)}</style>
    <script>
        window.rgMasonry = function (g) {
            if (!g || g.__rgm) return; g.__rgm = 1;
            var gap = 0;
            function lay() {
                var cs = getComputedStyle(g), on = g.classList.contains('rg-masonry-on'), c;
                if (cs.gridTemplateColumns.split(' ').filter(Boolean).length < 2) {
                    if (on) { g.classList.remove('rg-masonry-on'); for (c of g.children) c.style.gridRowEnd = ''; }
                    return;
                }
                if (!on) { gap = parseFloat(cs.rowGap) || 0; g.style.setProperty('--rg-mgap', gap + 'px'); g.classList.add('rg-masonry-on'); }
                for (c of g.children) { var h = c.getBoundingClientRect().height; c.style.gridRowEnd = h ? 'span ' + Math.ceil((h + gap) / 4) : ''; }
            }
            lay();
            if (window.ResizeObserver) {
                var ro = new ResizeObserver(function () { cancelAnimationFrame(g.__rgf); g.__rgf = requestAnimationFrame(lay); });
                ro.observe(g); for (var c of g.children) ro.observe(c);
            }
        };
        document.addEventListener('DOMContentLoaded', function () { document.querySelectorAll('[data-rg-masonry]').forEach(rgMasonry); });
    </script>

    {{-- Splide carousel (hero galleries, sliders): only on pages that have one. The page body and
         pushed scripts are rendered before this head, so their HTML can be checked here. --}}
    @if($twPlay || str_contains($__env->yieldContent('content'), 'splide') || str_contains($__env->yieldPushContent('scripts'), 'splide'))
    <link rel="stylesheet" href="/vendor/splide/splide.min.css">
    <script defer src="/vendor/splide/splide.min.js"></script>
    @endif
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('.rg-hero-splide').forEach(function (el) {
                if (typeof Splide !== 'undefined') {
                    // fixedHeight (vs heightRatio) gives predictable carousel
                    // dimensions and removes the bottom-cut-off bug where the
                    // ratio-driven track padding fought with min-height CSS.
                    new Splide(el, {
                        type: 'loop',
                        autoplay: true,
                        interval: 4500,
                        speed: 800,
                        pauseOnHover: true,
                        arrows: true,
                        pagination: false,
                        fixedHeight: '480px',
                        breakpoints: { 640: { fixedHeight: '320px' } },
                    }).mount();
                }
            });
        });
    </script>

    {{-- TLDR / WWWW accordion animator. Native <details> snaps open/closed;
         this measures the body content and animates max-height + opacity so
         expand/contract feels smooth in both directions. --}}
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('details.rg-accordion').forEach(function (det) {
                const body = det.querySelector('.rg-accordion-body');
                const inner = det.querySelector('.rg-accordion-body-inner');
                if (!body || !inner) return;
                const summary = det.querySelector('summary');
                summary.addEventListener('click', function (e) {
                    e.preventDefault();
                    if (det.open) {
                        // Closing: set max-height to current pixel value (so transition has a starting point), then drop to 0
                        body.style.maxHeight = inner.scrollHeight + 'px';
                        det.setAttribute('data-anim', 'closing');
                        requestAnimationFrame(function () {
                            body.style.maxHeight = '0px';
                        });
                        body.addEventListener('transitionend', function handler(ev) {
                            if (ev.propertyName !== 'max-height') return;
                            body.removeEventListener('transitionend', handler);
                            det.open = false;
                            det.removeAttribute('data-anim');
                            body.style.maxHeight = '';
                        });
                    } else {
                        // Opening: set open, measure, then animate to target
                        det.open = true;
                        const target = inner.scrollHeight + 16; // +pad for safety
                        body.style.maxHeight = '0px';
                        requestAnimationFrame(function () {
                            body.style.maxHeight = target + 'px';
                        });
                        body.addEventListener('transitionend', function handler(ev) {
                            if (ev.propertyName !== 'max-height') return;
                            body.removeEventListener('transitionend', handler);
                            body.style.maxHeight = ''; // let it size naturally after
                        });
                    }
                });
            });
        });
    </script>

    {{-- Global UX animations + smooth scrolling --}}
    <style>
        @font-face {
            font-family: 'Tahu';
            src: url('{{ asset('fonts/Tahu.ttf') }}') format('truetype');
            font-weight: normal;
            font-style: normal;
            font-display: swap;
        }
        .font-brand { font-family: 'Tahu', cursive; }
        @keyframes rgCtaArrow { 0%, 100% { transform: translateX(0); } 50% { transform: translateX(5px); } }
        .rg-cta-arrow { animation: rgCtaArrow 1.2s ease-in-out infinite; }
        a:hover > .rg-cta-arrow { animation-duration: .7s; }
        @media (prefers-reduced-motion: reduce) { .rg-cta-arrow { animation: none; } }
        /* Water-ripple border pulse for the corner check badge */
        @keyframes rgRipple {
            0%   { transform: scale(1);   opacity: .6; }
            100% { transform: scale(2.1); opacity: 0; }
        }
        .rg-ripple::before, .rg-ripple::after {
            content: ''; position: absolute; inset: 0;
            border-radius: 9999px; border: 2px solid #10b981;
            animation: rgRipple 2.6s ease-out infinite; pointer-events: none;
        }
        .rg-ripple::after { animation-delay: 1.3s; }
        @media (prefers-reduced-motion: reduce) {
            .rg-ripple::before, .rg-ripple::after { animation: none; display: none; }
        }
        :root { color-scheme: light; }
        html { scroll-behavior: smooth; }
        /* Kill the horizontal scrollbar and stop centered content from
           jumping sideways:
           - full-bleed `width:100vw` sections are ~one scrollbar-width wider
             than the content area; `overflow-x: hidden` on the root scroller
             trims that overflow (the sticky header still works because html
             stays the vertical scroll container).
           - `overflow-y: scroll` always shows the vertical scrollbar, so the
             content width never changes when the page gets taller/shorter
             (e.g. opening an accordion card) — no horizontal shift. */
        html { overflow-x: hidden; overflow-y: scroll; }
        @media (prefers-reduced-motion: reduce) {
            html { scroll-behavior: auto; }
            *, *::before, *::after { animation-duration: 0.01ms !important; animation-iteration-count: 1 !important; transition-duration: 0.01ms !important; }
        }
        /* Page entrance fade. Opacity only: a transform on <body> (even
           translateY(0) left behind by fill-mode) turns body into the
           containing block for position:fixed, which breaks the mobile
           drawer and any other fixed overlay. */
        body { animation: rgBodyIn 0.4s ease-out both; }
        @keyframes rgBodyIn { from { opacity: 0; } to { opacity: 1; } }
        @keyframes rgFadeIn { from { opacity: 0; transform: translateY(8px); } to { opacity: 1; transform: translateY(0); } }

        /* Reveal on scroll (toggled by IntersectionObserver) */
        .rg-reveal { opacity: 0; transform: translateY(24px); transition: opacity 0.7s ease-out, transform 0.7s ease-out; }
        .rg-reveal.is-visible { opacity: 1; transform: translateY(0); }

        /* Stagger children,each child gets an incremental delay */
        .rg-stagger > * { opacity: 0; transform: translateY(20px); transition: opacity 0.6s ease-out, transform 0.6s ease-out; }
        .rg-stagger.is-visible > *:nth-child(1) { opacity: 1; transform: translateY(0); transition-delay: 0.05s; }
        .rg-stagger.is-visible > *:nth-child(2) { opacity: 1; transform: translateY(0); transition-delay: 0.12s; }
        .rg-stagger.is-visible > *:nth-child(3) { opacity: 1; transform: translateY(0); transition-delay: 0.19s; }
        .rg-stagger.is-visible > *:nth-child(4) { opacity: 1; transform: translateY(0); transition-delay: 0.26s; }
        .rg-stagger.is-visible > *:nth-child(5) { opacity: 1; transform: translateY(0); transition-delay: 0.33s; }
        .rg-stagger.is-visible > *:nth-child(6) { opacity: 1; transform: translateY(0); transition-delay: 0.40s; }
        .rg-stagger.is-visible > *:nth-child(7) { opacity: 1; transform: translateY(0); transition-delay: 0.47s; }
        .rg-stagger.is-visible > *:nth-child(8) { opacity: 1; transform: translateY(0); transition-delay: 0.54s; }
        .rg-stagger.is-visible > *:nth-child(9) { opacity: 1; transform: translateY(0); transition-delay: 0.61s; }
        .rg-stagger.is-visible > *:nth-child(10) { opacity: 1; transform: translateY(0); transition-delay: 0.68s; }
        .rg-stagger.is-visible > *:nth-child(n+11) { opacity: 1; transform: translateY(0); transition-delay: 0.75s; }

        /* Card hover lift */
        .rg-card-lift { transition: transform 0.25s ease-out, box-shadow 0.25s ease-out, border-color 0.25s ease-out; will-change: transform; }
        .rg-card-lift:hover { transform: translateY(-3px); box-shadow: 0 12px 28px -8px rgba(15, 23, 42, 0.18); }

        /* Button micro-interaction */
        a, button { transition: background-color 0.18s ease-out, color 0.18s ease-out, transform 0.12s ease-out, box-shadow 0.18s ease-out; }
        a:active, button:active { transform: translateY(1px); }
        /* Splide arrows must not press-down,they're absolutely-positioned
           overlay controls and shifting them 1px on click made each retry
           feel like the button was dodging the cursor. */
        .splide__arrow,
        .splide__arrow:active,
        .splide__arrow:hover,
        .rg-hero-splide .splide__arrow,
        .rg-hero-splide .splide__arrow:active { transform: translateY(-50%) !important; }

        /* Listings band: tinted background container above the hero slider.
           Soft cream-amber gradient,no border (user feedback: orange edge
           read as a warning state). Keep just the rounded corners and a
           gentle inset shadow so the band still pops out of the white body. */
        .rg-listings-band {
            background: linear-gradient(160deg, #fbf6ee 0%, #fff3ef 100%);
            border: 1px solid #f0e4cf;
            border-radius: 1.5rem;
        }

        /* 4-strip fade animation on each listing row. Each strip cycles
           between its two images. Cycle bumped to 14s (was 7.2s) so each
           image lingers ~7 seconds before fading,calmer, less distracting.
           Strips are offset by 3.5s so the row always has motion but never
           all four changing at once. */
        .rg-fade-strip { position: relative; }
        .rg-fade-strip img {
            opacity: 0;
            animation: rg-fade-cycle 14s infinite ease-in-out;
        }
        @keyframes rg-fade-cycle {
            0%, 45%  { opacity: 1; }
            55%, 95% { opacity: 0; }
            100%     { opacity: 1; }
        }
        .rg-fade-strip[data-strip-index="0"] img:nth-child(1) { opacity: 1; animation-delay: 0s; }
        .rg-fade-strip[data-strip-index="0"] img:nth-child(2) { animation-delay: 7s; }
        .rg-fade-strip[data-strip-index="1"] img:nth-child(1) { opacity: 1; animation-delay: 3.5s; }
        .rg-fade-strip[data-strip-index="1"] img:nth-child(2) { animation-delay: 10.5s; }
        .rg-fade-strip[data-strip-index="2"] img:nth-child(1) { opacity: 1; animation-delay: 7s; }
        .rg-fade-strip[data-strip-index="2"] img:nth-child(2) { animation-delay: 0s; }
        .rg-fade-strip[data-strip-index="3"] img:nth-child(1) { opacity: 1; animation-delay: 10.5s; }
        .rg-fade-strip[data-strip-index="3"] img:nth-child(2) { animation-delay: 3.5s; }

        /* Per-spot review fader on keyword-page tourist spots cards: smaller
           than the listing-row review fader, with a brand-blue left rule so
           it visually anchors as a quoted reader review. */
        .rg-spot-review-fader {
            position: relative;
            min-height: 100px;
            margin-top: 0.5rem;
            padding: 0.7rem 1rem;
            background: #f8fafc;
            border-left: 3px solid #2563eb;
            border-radius: 0.5rem;
        }
        .rg-spot-review-fader .rg-spot-review-slide {
            position: absolute;
            inset: 0.7rem 1rem;
            opacity: 0;
            transition: opacity 0.9s ease-in-out;
            animation: rg-spot-review-cycle 18s infinite;
        }
        .rg-spot-review-fader .rg-spot-review-slide[data-review-index="0"] { animation-delay: 0s; opacity: 1; }
        .rg-spot-review-fader .rg-spot-review-slide[data-review-index="1"] { animation-delay: 6s; }
        .rg-spot-review-fader .rg-spot-review-slide[data-review-index="2"] { animation-delay: 12s; }
        @keyframes rg-spot-review-cycle {
            0%, 28% { opacity: 1; }
            33%, 95% { opacity: 0; }
            100% { opacity: 1; }
        }

        /* Review fader: cycles through 3 review slides on each listing card,
           one visible at a time with a slow cross-fade. */
        .rg-review-fader { position: relative; }
        .rg-review-fader .rg-review-slide {
            position: absolute;
            inset: 1rem 1.75rem;
            opacity: 0;
            transition: opacity 0.9s ease-in-out;
            animation: rg-review-cycle 18s infinite;
        }
        .rg-review-fader .rg-review-slide[data-review-index="0"] { animation-delay: 0s; opacity: 1; }
        .rg-review-fader .rg-review-slide[data-review-index="1"] { animation-delay: 6s; }
        .rg-review-fader .rg-review-slide[data-review-index="2"] { animation-delay: 12s; }
        @keyframes rg-review-cycle {
            0%, 28% { opacity: 1; }
            33%, 95% { opacity: 0; }
            100% { opacity: 1; }
        }

        /* CTA buttons inside listing rows,three distinct colored buttons.
           Each is a full-width block so the description column reads as a
           clean stack. */
        .rg-cta {
            display: inline-flex; align-items: center; justify-content: center; gap: 0.5rem;
            padding: 0.55rem 0.85rem;
            border-radius: 0.55rem;
            font-size: 0.82rem;
            font-weight: 700;
            line-height: 1.1;
            text-align: center;
            transition: background-color 0.18s ease-out, color 0.18s ease-out, transform 0.12s ease-out, box-shadow 0.18s ease-out;
        }
        .rg-cta-reserve {
            background: #059669; color: #ffffff;
            box-shadow: 0 1px 2px rgba(5, 150, 105, 0.25);
        }
        .rg-cta-reserve:hover { background: #047857; }
        .rg-cta-amenities {
            background: #2563eb; color: #ffffff;
            box-shadow: 0 1px 2px rgba(37, 99, 235, 0.25);
        }
        .rg-cta-amenities:hover { background: #1d4ed8; }
        .rg-cta-experiences {
            background: #ea580c; color: #ffffff;
            box-shadow: 0 1px 2px rgba(234, 88, 12, 0.25);
        }
        .rg-cta-experiences:hover { background: #c2410c; }

        /* Image lazy-load fade */
        img[loading="lazy"] { opacity: 0; transition: opacity 0.5s ease-out; }
        img[loading="lazy"].loaded, img[loading="lazy"][complete] { opacity: 1; }

        /* FAQ smooth expand animation (native <details> + summary) */
        details > summary { list-style: none; }
        details > summary::-webkit-details-marker { display: none; }
        details[open] > div, details[open] > p { animation: faqSlideDown 0.28s ease-out; }
        @keyframes faqSlideDown {
            from { opacity: 0; transform: translateY(-6px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* Image hover zoom: smooth, silky scale. Previous setup used 0.4s
           ease-out which felt snappy and Tailwind's default `transition`
           utility on spot/festival card imgs runs at 150ms,way too fast,
           hence the jerky feel. We override globally with a longer duration
           and an ease-out-quart curve, plus GPU hints (will-change +
           backface-visibility) to prevent sub-pixel jitter during the scale. */
        .splide__slide img,
        figure img,
        .spot-card img,
        article.group img,
        a.group img {
            transition: transform 0.7s cubic-bezier(0.22, 1, 0.36, 1);
            will-change: transform;
            backface-visibility: hidden;
            transform: translateZ(0); /* force compositor layer */
        }
        .splide__slide:hover img { transform: scale(1.05); }
        .spot-card:hover img,
        article.group:hover img,
        a.group:hover img { transform: scale(1.05); }
        aside.field-notes a:hover img,
        aside:has(> a) a:hover img { transform: scale(1.05); }

        /* Reduced-motion respect: kill the zoom entirely for users who opt out */
        @media (prefers-reduced-motion: reduce) {
            .splide__slide:hover img,
            .spot-card:hover img,
            article.group:hover img,
            a.group:hover img,
            aside.field-notes a:hover img,
            aside:has(> a) a:hover img { transform: none; }
        }

        /* Blog visual decorations injected by BlogContentEnhancer */
        .prose hr.rg-divider {
            border: 0;
            border-top: 1px solid #e2e8f0;   /* slate-200 */
            margin: 2.5rem auto;
            max-width: 5rem;                  /* visual mid-section pause */
            opacity: 0.9;
        }
        .prose h2.rg-h2-iconized {
            display: flex;
            align-items: baseline;
            gap: 0.5rem;
            scroll-margin-top: 5rem;          /* avoid sticky header overlap on TOC clicks */
        }
        .prose h2.rg-h2-iconized > span[aria-hidden] {
            color: #2563eb;                   /* brand-600 */
            flex: 0 0 auto;
            transform: translateY(2px);
        }
        .prose a.rg-loc-linked {
            text-decoration-style: dotted;
            text-decoration-color: #94a3b8;   /* slate-400 */
            text-underline-offset: 3px;
        }
        .prose a.rg-loc-linked:hover { color: #2563eb; }

        /* Blog content containers,give real top/bottom padding so the wrapped
           content (rg-tinted-section callouts, the appended "Where to stay
           near" block, accordions) doesn't visually slam against the
           container edges. User feedback: prior padding was too thin. */
        .prose aside.rg-tinted-section {
            padding: 1.75rem 1.5rem !important;
            margin-top: 2rem;
            margin-bottom: 2rem;
        }
        .prose aside.rg-tinted-section > .prose {
            margin: 0;
        }
        .prose aside.rg-tinted-section > .prose > :first-child {
            margin-top: 0;
        }
        .prose aside.rg-tinted-section > .prose > :last-child {
            margin-bottom: 0;
        }
        /* Where-to-stay block appended by BlogContentSeeder */
        .prose .rg-stay-block {
            margin-top: 2.5rem;
            padding: 1.75rem 1.5rem;
            border-radius: 1rem;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
        }
        .prose .rg-stay-block > :first-child { margin-top: 0; }
        .prose .rg-stay-block > :last-child { margin-bottom: 0; }
        /* Per-blog figures injected by the bespoke image pass */
        .prose figure.rg-figure {
            margin: 1.75rem 0;
        }
        .prose figure.rg-figure img {
            width: 100%;
            height: auto;
            border-radius: 0.75rem;
            box-shadow: 0 2px 8px -2px rgba(15, 23, 42, 0.08);
        }
        .prose figure.rg-figure figcaption {
            font-size: 0.78rem;
            color: #64748b;                   /* slate-500 */
            margin-top: 0.5rem;
            text-align: center;
            line-height: 1.4;
        }
        .prose figure.rg-figure figcaption a {
            color: #475569;                   /* slate-600 */
            text-decoration: underline;
            text-decoration-color: #cbd5e1;   /* slate-300 */
        }

        /* Hero slider: Splide's fixedHeight controls the track size, so the
           CSS just needs to round the outer corners and make the inner slide
           markup fill the carousel. No min-heights, no aspect-ratio fights. */
        .rg-hero-splide { border-radius: 1rem; overflow: hidden; position: relative; }
        .rg-hero-splide .splide__track { border-radius: 1rem; overflow: hidden; }
        .rg-hero-splide .splide__slide,
        .rg-hero-splide .splide__slide > div { height: 100%; width: 100%; }

        /* Card-style hero slider used by food / keyword pages. Lives in
           hero_slider blocks (style: card). Originally these styles
           shipped inline inside the seeded hero_html column; after
           migrating to a structured block we lift them to the layout so
           every page gets the same look. */
        .rg-area-hero { width: 100%; }
        .rg-area-hero__splide .splide__list { align-items: stretch; }
        .rg-area-hero__slide {
            position: relative;
            margin: 0;
            border-radius: 1rem;
            overflow: hidden;
            background: #f1f5f9;
        }
        .rg-area-hero__slide img {
            width: 100%;
            aspect-ratio: 21/9;
            object-fit: cover;
            display: block;
            height: auto;
        }
        @media (max-width: 640px) {
            .rg-area-hero__slide img { aspect-ratio: 16/10; }
        }
        .rg-area-hero__slide figcaption {
            position: absolute;
            bottom: 0; left: 0; right: 0;
            padding: 1.1rem 1.5rem 1.3rem;
            background: linear-gradient(180deg, transparent 0%, rgba(15,23,42,0.93) 100%);
            color: #fff;
        }
        .rg-area-hero__slide figcaption strong {
            display: block;
            font-size: 1.1rem;
            margin-bottom: 0.2rem;
            font-weight: 700;
        }
        .rg-area-hero__slide figcaption span,
        .rg-area-hero__slide figcaption small {
            font-size: 0.85rem;
            opacity: 0.92;
            display: block;
            line-height: 1.35;
        }
        .rg-area-hero__splide .splide__arrow {
            background: rgba(15,23,42,0.75);
            width: 2.75rem;
            height: 2.75rem;
            opacity: 0.95;
        }
        .rg-area-hero__splide .splide__arrow:hover { background: rgb(37, 99, 235); }
        .rg-area-hero__splide .splide__arrow svg { fill: #fff; width: 1rem; height: 1rem; }
        .rg-area-hero__splide .splide__pagination { bottom: -1.5rem; }
        .rg-area-hero__splide .splide__pagination__page { background: #cbd5e1; opacity: 1; }
        .rg-area-hero__splide .splide__pagination__page.is-active {
            background: #fbbf24;
            transform: scale(1.3);
        }

        /* H1 line-height set globally to 60px (user request). On desktop
           where H1 hits text-5xl (~48px) this gives a 1.25 ratio which
           reads as airy-not-cramped; on mobile where H1 is ~30px it
           reads as generous spacing, which the user prefers over the
           default tight leading. The !important is necessary because
           Tailwind's `leading-[*]` utility (specificity 0,1,0) on most
           page H1s beats a plain element selector (0,0,1). The user
           explicitly asked for this to apply to ALL H1 titles, so the
           heavy-handed override is the right call. */
        /* Desktop keeps the requested 60px. On phones, where H1s wrap to
           2-3 lines at ~30-36px, 60px opened gaps wider than the text
           itself, so mobile uses a proportional 1.2. */
        h1 { line-height: 1.2 !important; }
        @media (min-width: 1024px) { h1 { line-height: 60px !important; } }

        /* H2 spacing,tightened globally. Previous values pushed H2s way
           down because Tailwind prose defaults compound with section gaps and
           the page-scoped CSS. We now override prose + page-scope with a near-
           zero top margin; preceding block elements provide the visual gap. */
        .prose h2,
        article h2,
        section h2 { margin-top: 0.5rem; margin-bottom: 0.75rem; }
        .prose h3 { margin-top: 1rem; margin-bottom: 0.5rem; }
        .prose > section.not-prose + h2,
        .prose > h2 + section.not-prose,
        .prose > section.not-prose:first-of-type { margin-top: 0.75rem; }
        .prose > h2:first-child,
        article > h2:first-child { margin-top: 0; }

        /* Alternating soft tints on keyword + blog `rg-tinted` containers so
           the page doesn't read as a single flat white column end-to-end. */
        .rg-tinted-1 { background: #f8fafc; border-color: #e2e8f0; } /* slate-50 */
        .rg-tinted-2 { background: #fff7ed; border-color: #fed7aa; } /* orange-50 */
        .rg-tinted-3 { background: #ecfeff; border-color: #cffafe; } /* cyan-50  */
        .rg-tinted-4 { background: #fdf4ff; border-color: #f5d0fe; } /* fuchsia-50 */

        /* Collapsible TL;DR + WWWW sections. Each is an independent <details>
           with a JS-animated max-height transition (Splide-style smooth open
           and close,native <details> snaps instantly, which feels janky).
           The chevron icon rotates 180° when open. */
        .rg-accordion { box-shadow: 0 1px 2px rgba(15,23,42,0.04); transition: box-shadow .2s ease, border-color .2s ease; }
        .rg-accordion:hover { border-color: #cbd5e1; }
        .rg-accordion > summary { list-style: none; }
        .rg-accordion > summary::-webkit-details-marker { display: none; }
        .rg-accordion[open] > summary .rg-accordion-chevron { transform: rotate(180deg); }
        .rg-accordion-body {
            overflow: hidden;
            max-height: 0;
            transition: max-height 0.42s cubic-bezier(0.22, 1, 0.36, 1);
        }
        .rg-accordion[open] .rg-accordion-body {
            max-height: var(--rg-accordion-target, 1500px);
        }
        .rg-accordion[data-anim="closing"] .rg-accordion-body { max-height: 0; }
        /* Subtle inner fade so content doesn't pop */
        .rg-accordion-body-inner {
            opacity: 0;
            transform: translateY(-4px);
            transition: opacity .35s ease-out .08s, transform .35s ease-out .08s;
        }
        .rg-accordion[open] .rg-accordion-body-inner {
            opacity: 1;
            transform: translateY(0);
        }

        /* Social share row */
        .rg-share-btn { display:inline-flex; align-items:center; gap:.4rem; padding:.45rem .75rem; border-radius:.5rem; font-size:.8rem; font-weight:600; border:1px solid #e2e8f0; color:#475569; background:#fff; transition:background .15s, color .15s, border-color .15s; }
        .rg-share-btn:hover { background:#f8fafc; border-color:#cbd5e1; color:#0f172a; }
        .rg-share-btn svg { width: 1rem; height: 1rem; }

        /* Star rating display + input */
        .rg-stars { display:inline-flex; gap:.1rem; color:#f59e0b; font-size:.9rem; line-height:1; }
        .rg-star-input { display:inline-flex; gap:.25rem; flex-direction:row-reverse; }
        .rg-star-input input { display:none; }
        .rg-star-input label { cursor:pointer; color:#cbd5e1; font-size:1.4rem; line-height:1; transition:color .15s; }
        .rg-star-input label:hover,
        .rg-star-input label:hover ~ label,
        .rg-star-input input:checked ~ label { color:#f59e0b; }

        /* Top progress bar shown briefly during navigation */
        #rgTopBar { position: fixed; top: 0; left: 0; right: 0; height: 3px; background: linear-gradient(90deg, transparent, #ef5b3a, #f5a524, transparent); transform: scaleX(0); transform-origin: left; z-index: 100; pointer-events: none; transition: transform 0.6s ease-out; }
        #rgTopBar.active { transform: scaleX(1); }

        /* View Transitions API (Chromium 111+) */
        @view-transition { navigation: auto; }
        ::view-transition-old(root) { animation: rgFadeOut 0.2s ease-in both; }
        ::view-transition-new(root) { animation: rgFadeIn 0.35s ease-out both; }
        @keyframes rgFadeOut { to { opacity: 0; transform: translateY(-6px); } }
    </style>

    @include('layouts.partials.public-theme')
    @include('layouts.partials.page-kit')

    @stack('head')
    @yield('jsonld')
    @unless($twPlay)
    @if($twInline !== '')
    <style>{!! $twInline !!}</style>
    @else
    <link rel="stylesheet" href="{{ \App\Support\TailwindCss::stylesheetUrl() }}">
    @endif
    {!! \App\Support\TailwindCss::MARKER !!}
    @endunless
    {{-- analytics and tracking (Settings > Analytics): production only, never on private or live-editor pages --}}
    {!! \App\Support\SiteTags::headScripts() !!}
    @include('layouts.partials.sign-up-event')
    {{-- visitor behavior (first-party, App\Support\Behavior): reading time, scroll, sections, clicks, actions --}}
    {!! \App\Support\Behavior::tags() !!}
    {{-- Google AdSense Auto ads (Settings > Ads): the library on every page that may carry ads --}}
    @if(\App\Support\Ads::autoAds()){!! \App\Support\Ads::libraryTag() !!}@endif
</head>
<body class="bg-white text-slate-800 antialiased min-h-screen flex flex-col">
{!! \App\Support\SiteTags::bodyStart() !!}

<div id="rgTopBar"></div>

@include('layouts.partials.public-header')

<main class="flex-1">
    @yield('content')
</main>

@php
    $footerRegions = \Illuminate\Support\Facades\Cache::remember('footer_regions_v4_resort', 600, function () {
        $meta = \App\Http\Controllers\DestinationsController::clusterMetadata();
        return \App\Models\RgKeyword::query()
            ->where('category', 'resort')
            ->whereHas('seoPage', fn($q) => $q->where('is_published', true)->where(fn($c) => $c->whereNull('canonical_url')->orWhere('canonical_url', '')))
            ->get()
            ->groupBy(fn($k) => \App\Support\RegionResolver::resolve($k->cluster_tag, $k->phrase))
            ->map(function ($kws, $slug) use ($meta) {
                if (!isset($meta[$slug])) return null;
                return [
                    'slug' => $slug,
                    'name' => $meta[$slug]['name'],
                    'top_keywords' => $kws->sortByDesc('search_volume_monthly')->take(4)->values(),
                    'total_volume' => $kws->sum('search_volume_monthly'),
                ];
            })
            ->filter()
            ->sortByDesc('total_volume')
            ->take(6)
            ->values();
    });
    $footerTopKeywords = \Illuminate\Support\Facades\Cache::remember('footer_top_keywords_v3_resort', 600, function () {
        return \App\Models\RgKeyword::query()
            ->where('category', 'resort')
            ->whereHas('seoPage', fn($q) => $q->where('is_published', true)->where(fn($c) => $c->whereNull('canonical_url')->orWhere('canonical_url', '')))
            ->orderByDesc('search_volume_monthly')
            ->limit(20)
            ->get();
    });
    // Full RESORT keyword cloud grouped by cluster,every page's footer
    // renders the complete internal-link surface for resort-side crawlability.
    // Food keywords have their own /food-trip index and are intentionally
    // kept out of the destination/resort footer cloud.
    $footerAllKeywords = \Illuminate\Support\Facades\Cache::remember('footer_all_keywords_v5_resort', 600, function () {
        return \App\Models\RgKeyword::query()
            ->where('category', 'resort')
            ->whereHas('seoPage', fn($q) => $q->where('is_published', true)->where(fn($c) => $c->whereNull('canonical_url')->orWhere('canonical_url', '')))
            ->orderByDesc('search_volume_monthly')
            ->get(['slug', 'phrase', 'cluster_tag', 'search_volume_monthly'])
            ->groupBy(fn($k) => \App\Support\RegionResolver::resolve($k->cluster_tag, $k->phrase));
    });
    // Footer hashtag cloud — all active tags from rg_tags (populated by
    // RgTagsSeeder from the published keyword pages, editable later in admin).
    $footerHashtags = \Illuminate\Support\Facades\Cache::remember('footer_hashtags_v3_resort', 600, function () {
        if (!\Illuminate\Support\Facades\Schema::hasTable('rg_tags')) return collect();
        // a tag whose page was merged links straight to the page that replaced it (no 301 hop on
        // every page of the site), and a page gets one tag
        return \App\Models\RgTag::query()
            ->where('is_active', true)
            ->orderBy('position')
            ->orderByDesc('search_volume_monthly')
            ->get(['tag', 'slug'])
            ->map(fn ($t) => ['tag' => $t->tag, 'slug' => ltrim(\App\Support\Redirects::target(ltrim((string) $t->slug, '/')) ?? (string) $t->slug, '/')])
            ->unique('slug')
            ->values();
    });
@endphp

@include('layouts.partials.public-footer')
@accounts @include('partials.save-to-trip') @endaccounts

@stack('scripts')

{{-- UX animations: reveal-on-scroll, smooth nav, image fade-in --}}
<script>
(function() {
    // 1. Reveal-on-scroll (IntersectionObserver)
    const revealEls = document.querySelectorAll('.rg-reveal, .rg-stagger');
    if ('IntersectionObserver' in window && revealEls.length > 0) {
        const io = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    io.unobserve(entry.target);
                }
            });
        }, { threshold: 0.1, rootMargin: '0px 0px -50px 0px' });
        revealEls.forEach(el => io.observe(el));
    } else {
        // No IO support,just show everything
        revealEls.forEach(el => el.classList.add('is-visible'));
    }

    // 2. Image lazy-load fade-in. Listening on the document (capture phase) also covers images that
    // are added or cloned later, such as Splide's loop clones, which never get a listener of their own.
    const markLoaded = (e) => {
        const t = e.target;
        if (t && t.tagName === 'IMG' && t.getAttribute('loading') === 'lazy') t.classList.add('loaded');
    };
    document.addEventListener('load', markLoaded, true);
    document.addEventListener('error', markLoaded, true);
    document.querySelectorAll('img[loading="lazy"]').forEach(img => {
        if (img.complete && img.naturalHeight !== 0) img.classList.add('loaded');
    });

    // 3. Top progress bar on internal navigation
    const topBar = document.getElementById('rgTopBar');
    if (topBar) {
        document.addEventListener('click', (e) => {
            const link = e.target.closest('a');
            if (!link) return;
            const href = link.getAttribute('href');
            if (!href || href.startsWith('#') || href.startsWith('javascript:') || link.target === '_blank') return;
            try {
                const url = new URL(href, location.href);
                if (url.origin !== location.origin) return;
                if (url.pathname === location.pathname && url.search === location.search) return;
                // Trigger progress bar
                topBar.classList.add('active');
            } catch (_) {}
        });
        // Hide bar when navigated away (handled by pageshow on bfcache return)
        window.addEventListener('pageshow', () => topBar.classList.remove('active'));
    }

    // 4. Smooth-scroll for ALL same-page anchor links (fallback to CSS scroll-behavior)
    document.querySelectorAll('a[href^="#"]').forEach(a => {
        a.addEventListener('click', (e) => {
            const id = a.getAttribute('href').slice(1);
            if (!id) return;
            const target = document.getElementById(id);
            if (!target) return;
            e.preventDefault();
            target.scrollIntoView({ behavior: 'smooth', block: 'start' });
            history.replaceState(null, '', '#' + id);
        });
    });
})();
</script>
{!! \App\Support\SiteTags::bodyEnd() !!}
</body>
</html>
