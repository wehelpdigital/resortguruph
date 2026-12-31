@extends('layouts.public')

@php
    $place = trim(($fiesta->city_or_town ?? '') . ($fiesta->province ? (($fiesta->city_or_town ? ', ' : '') . $fiesta->province) : ''));
@endphp
@section('title', $fiesta->meta_title ?: ($fiesta->name . ($fiesta->city_or_town ? ' in ' . $fiesta->city_or_town : '') . ' | Tourist Guide Ph'))
@section('meta_description'){{ $fiesta->meta_description ?: $fiesta->summary }}@endsection
@section('canonical'){{ route('fiestas.show', $fiesta->slug) }}@endsection
@if($fiesta->og_image_path ?: $fiesta->coverUrl())
    @section('og_image'){{ url($fiesta->og_image_path ? '/storage/' . ltrim($fiesta->og_image_path, '/') : $fiesta->coverUrl()) }}@endsection
@endif

@section('content')
@include('partials.page-hero', [
    // a stand-in photo of the town (no cover of its own) is described as the place, not as the festival
    'slides' => $fiesta->coverUrl() !== '' ? [['src' => $fiesta->coverUrl(), 'alt' => $fiesta->hasOwnCover() ? $fiesta->name . ($place ? ', ' . $place : '') : (\App\Support\Img::altFor($fiesta->coverUrl()) ?: $place)]] : [],
    'crumbs' => [['Home', url('/')], ['Festivals', route('fiestas.index')], [$fiesta->name, null]],
    'kicker' => $fiesta->regionLabel() . ($place ? ' · ' . $place : ''),
    'title' => $fiesta->h1 ?: $fiesta->name,
    'lede' => $fiesta->summary,
    // the pages with a short answer about the dates below: it starts on a phone's first screen
    'compact' => in_array($fiesta->slug, ['ati-atihan', 'dinengdeng-festival'], true),
    'chips' => [
        ['icon' => 'calendar', 'sun' => true, 'text' => $fiesta->date_label ?: $fiesta->monthLabel()],
        ['icon' => 'pin', 'text' => $place],
    ],
    'actions' => [
        ['label' => 'Save to trip', 'url' => '#save-trip', 'style' => 'coral'],
        ['label' => 'All festivals', 'url' => route('fiestas.index'), 'style' => 'glass'],
    ],
])

<nav class="pk-jump pk-jump--auto" data-pk-toc-box aria-label="Jump to a section"><div class="pk-jump__row max-w-7xl mx-auto" data-pk-toc></div></nav>

<div class="pk-wrap pt-10 pb-16 lg:pt-14">
    <div class="pk-grid pk-grid--narrow">
        <article class="pk-main pk-guide page-fiesta-{{ $fiesta->slug }}" data-pk-main>
            @if($fiesta->slug === 'hundred-islands-festival')
                @php $hiPost = \App\Support\GuideExtras::live(['post:Hundred Islands@2026-12-23' => ''])[0] ?? null; @endphp
                <p class="pk-card pk-card--sand sm:p-6 mb-8 text-slate-700 text-lg">Planning a visit? <a href="{{ url('/hundred-islands-alaminos-pangasinan') }}" class="font-bold text-brand-700 underline">See our Hundred Islands tour guide</a> for the way there, the fees and a one-day plan.@if($hiPost) Also read: <a href="{{ url($hiPost['slug']) }}" class="font-bold text-brand-700 underline">{{ $hiPost['label'] }}</a>@endif</p>
            @endif
            @if($fiesta->slug === 'panagbenga')
                {{-- the short answer; put the official dates in once the Baguio Flower Festival Foundation has published them --}}
                <section class="pk-card pk-card--sand sm:p-6 mb-8">
                    <h2 class="pk-h2 !text-2xl sm:!text-3xl !mt-0 !mb-0">When is the Panagbenga Festival in 2027?</h2>
                    <p class="text-slate-700 text-lg leading-relaxed mt-3">The Panagbenga Festival is Baguio City's flower festival, held every February. The street dance is usually on the last Saturday of the month and the flower float parade the next day. For 2027 that points to February 27 and 28, but the official schedule was not out when we checked in December 2026.</p>
                    <ul class="mt-3 space-y-3 text-slate-700">
                        <li><strong>Where:</strong> Session Road, Harrison Road and Burnham Park, Baguio City</li>
                        <li><strong>Last edition:</strong> In 2026 the street dance was on February 28, the float parade on March 1, and Session Road in Bloom from March 2 to 8</li>
                        <li><strong>Before you book:</strong> Check the parade dates with the Baguio Flower Festival Foundation, and plan the rest of the trip with our guide to <a href="{{ url('/tourist-spots-in-baguio') }}" class="font-bold text-brand-700 underline">tourist spots in Baguio City</a></li>
                    </ul>
                </section>
            @endif
            @if($fiesta->slug === 'ati-atihan')
                {{-- the short answer; put the official program in once Kalibo has published it --}}
                <section class="pk-card pk-card--sand sm:p-6 mb-8">
                    <h2 class="pk-h2 !text-2xl sm:!text-3xl !mt-0 !mb-0">When is the Ati-Atihan Festival in 2027?</h2>
                    <p class="text-slate-700 text-lg leading-relaxed mt-3">The Ati-Atihan Festival is held in Kalibo, Aklan, and its main day is the third Sunday of January. In 2027 that is Sunday, January 17, with the biggest crowds expected that weekend. We had not found the official program from Kalibo when we checked in December 2026.</p>
                    <ul class="mt-3 space-y-3 text-slate-700">
                        <li><strong>Schedule:</strong> The street dancing builds up over the week before. The main Sunday has the High Mass and the procession of Santo Niño images</li>
                        <li><strong>Where:</strong> Pastrana Park, Kalibo Cathedral and the streets around them, in the center of Kalibo</li>
                        <li><strong>By plane:</strong> Fly to Kalibo International Airport, about 10 minutes by road from the plaza</li>
                        <li><strong>From Boracay:</strong> Take the boat to Caticlan, then a van or bus to Kalibo, about 1.5 to 2 hours</li>
                        <li><strong>Before you book:</strong> Check the program with the Municipality of Kalibo, and reserve a room early, because the town fills up</li>
                    </ul>
                </section>
            @endif
            @if($fiesta->slug === 'dinengdeng-festival')
                {{-- the short answer; put the 2027 dates in once Agoo has published them --}}
                <section class="pk-card pk-card--sand sm:p-6 mb-8">
                    <h2 class="pk-h2 !text-2xl sm:!text-3xl !mt-0 !mb-0">When is the Dinengdeng Festival?</h2>
                    <p class="text-slate-700 text-lg leading-relaxed mt-3">The Dinengdeng Festival is held in Agoo, La Union every year from late April to early May, and the cook-off has fallen on May 1. In 2026 it ran from April 30 to May 4. We had not found the 2027 dates when we checked in December 2026, so ask the Agoo municipal office before you book.</p>
                </section>
            @endif
            <div class="prose prose-slate prose-lg max-w-none text-slate-700 leading-relaxed rg-fiesta-prose">
                @php $fiestaHtml = ''; foreach ($blocks as $block) { $fiestaHtml .= $renderer->renderBlock($block, ['fiesta' => $fiesta]); } @endphp
                {{-- ads: in-article units between the blocks of longer fiesta pages --}}
                {!! \App\Support\Ads::weave(\App\Support\PageKit::balance($fiestaHtml), 'fiesta-inarticle', ['first' => 900, 'gap' => 2200, 'tail' => 800, 'tailShare' => 0.3]) !!}
            </div>
            {{-- the town and province guides of the festival's place (App\Support\GuideLinks), then the stay and eat
                 guides written for this festival (database/data/page_links.php) --}}
            @include('partials.guide-links', [
                'guides' => array_merge(\App\Support\GuideLinks::forPlace($fiesta->city_or_town, $fiesta->province),
                    array_map(fn ($l) => ['url' => '/' . $l['slug'], 'label' => $l['label']], \App\Support\GuideExtras::pageLinks('fiestas/' . $fiesta->slug))),
                'heading' => 'Make a trip of it',
                'intro' => 'Our guides to the town and province: tourist spots, local food and how to get there.',
            ])
            <div class="xl:hidden">
                @include('partials.social-share', ['url' => route('fiestas.show', $fiesta->slug), 'title' => $fiesta->name])
            </div>
        </article>
        @php
            // the planner card opens on the festival's province (when the planner covers it) with Culture picked
            $fiestaPlan = null;
            try {
                if ($fiesta->province && in_array($fiesta->province, array_column(app(\App\Services\TripRecommender::class)->destinations(), 'p'), true)) {
                    $fiestaPlan = ['title' => 'Plan a trip for the festival', 'url' => route('dashboard.trips.create', ['prov' => $fiesta->province, 'interest' => 'culture']),
                        'text' => 'Start a ' . $fiesta->province . ' trip with the free planner: pick the dates and it suggests the festivals that month, with places and food nearby.'];
                }
            } catch (\Throwable $e) {
                report($e);
            }
        @endphp
        @include('partials.page-aside', ['shareTitle' => $fiesta->name, 'shareUrl' => route('fiestas.show', $fiesta->slug), 'plan' => $fiestaPlan])
    </div>
</div>

@if(!empty($more) && $more->isNotEmpty())
<section class="relative overflow-hidden bg-ink-900 text-white py-16 md:py-20 isolate">
    <div class="absolute -right-40 -top-40 w-[34rem] h-[34rem] rounded-full -z-10" style="background: radial-gradient(circle, rgba(239,91,58,.32), transparent 65%)"></div>
    <div class="pk-wrap">
        <div class="flex items-end justify-between gap-4 mb-8 flex-wrap">
            <div>
                <p class="pk-eyebrow !text-sun-300">Keep celebrating</p>
                <h2 class="pk-h2 !text-white">More festivals</h2>
            </div>
            <a href="{{ route('fiestas.index') }}" class="rg-btn rg-btn--glass">Festival calendar</a>
        </div>
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-5">
            @foreach($more as $f)
                <a href="{{ route('fiestas.show', $f->slug) }}" class="group block rg-card-fill rounded-[1.25rem] overflow-hidden bg-white/5 border border-white/10 hover:bg-white/10 transition">
                    <span class="block aspect-[4/3] overflow-hidden"><img{!! \App\Support\Img::attrs($f->coverUrl(), ['sizes' => 'quarter']) !!} alt="{{ preg_replace('/\s*\(.*\)$/', '', $f->name) }}{{ ($f->city_or_town ?: $f->province) ? ', ' . ($f->city_or_town ?: $f->province) : '' }}" class="w-full h-full object-cover transition duration-700 group-hover:scale-105"></span>
                    <span class="block p-4">
                        <span class="block text-[.7rem] font-bold uppercase tracking-wider text-sun-300">{{ $f->monthLabel() }}</span>
                        <span class="block mt-1 font-display font-extrabold leading-snug">{{ preg_replace('/\s*\(.*\)$/', '', $f->name) }}</span>
                        <span class="block mt-1 text-xs text-white/65">{{ trim(($f->city_or_town ?: '') . ($f->province ? ', ' . $f->province : ''), ', ') }}</span>
                    </span>
                </a>
            @endforeach
        </div>
    </div>
</section>
@endif

@php
    // Structured data: an Article about the festival and its town. Not an Event: a fiesta page knows the
    // month (or that the date moves), not the days of the next edition, and an Event needs a full start
    // date (a year-month or a missing date would read as a one-day event on the 1st, or as invalid).
    $sg = app(\App\Services\SchemaGenerator::class);
    $fUrl = route('fiestas.show', $fiesta->slug);
    $fAuthor = $fiesta->author_id ? \App\Models\RgAuthor::find($fiesta->author_id) : null;
    $ld = array_filter([
        "\x40context" => 'https://schema.org',
        '@type' => 'Article',
        'headline' => $fiesta->h1 ?: $fiesta->name,
        'description' => $fiesta->meta_description ?: $fiesta->summary,
        'url' => $fUrl,
        'mainEntityOfPage' => ['@type' => 'WebPage', '@id' => $fUrl],
        'datePublished' => optional($fiesta->published_at ?? $fiesta->created_at)->toIso8601String(),
        'dateModified' => optional($fiesta->updated_at)->toIso8601String(),
        'inLanguage' => 'en-PH',
        'author' => $fAuthor ? $sg->person($fAuthor) : $sg->publisher(),
        'publisher' => $sg->publisher(),
        'isPartOf' => $sg->websiteRef(),
        'about' => array_filter([
            '@type' => 'Place',
            'name' => trim(($fiesta->city_or_town ?? '') . ($fiesta->province ? (($fiesta->city_or_town ? ', ' : '') . $fiesta->province) : '')) . ', Philippines',
            'address' => array_filter([
                '@type' => 'PostalAddress',
                'addressLocality' => $fiesta->city_or_town ?: null,
                'addressRegion' => $fiesta->province ?: null,
                'addressCountry' => 'PH',
            ]),
        ]),
    ], fn ($v) => $v !== null && $v !== '' && $v !== []);
    // the festival's own cover with its photo credit; a stand-in photo of the town (RgFiesta::coverUrl()
    // when the fiesta has none) is not the festival, so it keeps the library's own caption of the place
    $fCover = $fiesta->coverUrl();
    if ($fCover !== '') $ld['image'] = \App\Support\Img::object($fCover, $fiesta->hasOwnCover() ? $fiesta->name . ($place ? ', ' . $place : '') : '');
    $crumbLd = ["\x40context" => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => [
        ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => url('/')],
        ['@type' => 'ListItem', 'position' => 2, 'name' => 'Festivals', 'item' => route('fiestas.index')],
        ['@type' => 'ListItem', 'position' => 3, 'name' => $fiesta->name, 'item' => $fUrl],
    ]];
@endphp
<script type="application/ld+json">{!! json_encode($ld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
<script type="application/ld+json">{!! json_encode($crumbLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>

@push('head')
<style>
    .rg-fiesta-prose > *:first-child { margin-top: 0; }
    .rg-fiesta-prose h2 { font-weight: 800; letter-spacing: -0.02em; color: #0b1b2b; }
    .rg-fiesta-prose p { line-height: 1.8; }
</style>
@endpush
@endsection
