@extends('layouts.public')
@php
    $siteName = \App\Models\RgSetting::get('site_name', 'Tourist Guide Ph');
    $s = $data['stats'];
    $fmt = fn ($n) => $n >= 1000 ? number_format(floor($n / 100) * 100) . '+' : number_format($n);
    $arrow = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 5l7 7-7 7"/></svg>';
    $stars = fn ($n = 5) => str_repeat('<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01z"/></svg>', $n);
@endphp

@section('title'){{ $siteName }}: Philippines Travel Guide and Tourist Spots @endsection
{{-- counts only when there is something to count (a fresh database has none), reviews only when real ones are published --}}
@section('meta_description')Plan your Philippines trip with {{ $s['guides'] > 0 ? $fmt($s['guides']) . ' ' : '' }}local guides to destinations, tourist spots, food and festivals{{ $s['reviews'] > 0 ? ', backed by ' . number_format($s['reviews']) . ' traveler reviews' : '' }}. Free to use, no sign-up needed.@endsection
@section('canonical'){{ url('/') }}@endsection
@section('header_overlay', '1')
{{-- shared links show the site card: the hero line and the logo over El Nido --}}
@section('og_image'){{ asset(\App\Support\SocialImage::DEFAULT) }}@endsection
@section('jsonld')
{!! $jsonld !!}
@if(!empty($data['faqs']))
<script type="application/ld+json">{!! json_encode(["\x40context" => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => array_map(fn ($f) => ['@type' => 'Question', 'name' => $f['q'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['a']]], $data['faqs'])], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@endif
@endsection

{{-- the hero poster is a CSS background (the LCP image): preload the copy each screen size uses, at high priority --}}
@push('head')
<link rel="preload" as="image" href="{{ asset('images/hero-palawan-960.webp') }}" media="(max-width: 767px)" fetchpriority="high">
<link rel="preload" as="image" href="{{ asset('images/hero-palawan-1600.webp') }}" media="(min-width: 768px)" fetchpriority="high">
@endpush

@section('content')
{{-- ============ HERO ============ --}}
<section class="sx-hero relative isolate overflow-hidden text-white">
    <div class="sx-hero__media" id="sxHeroMedia" aria-hidden="true">
        <video muted loop playsinline preload="none" disablepictureinpicture tabindex="-1" data-src="{{ asset('videos/hero-philippines.mp4') }}?v=2"></video>
        <div class="sx-hero__poster"></div>
    </div>
    <div class="sx-hero__shade" aria-hidden="true"></div>

    <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-14 pb-10 sm:pt-20 md:pt-28 md:pb-16 lg:pt-32 lg:pb-24">
        <div class="max-w-2xl">
            @if($s['reviews'] > 0)
            <p class="inline-flex items-center gap-2 rounded-full bg-white/10 ring-1 ring-white/25 backdrop-blur px-3.5 py-1.5 text-xs sm:text-sm font-semibold">
                <span class="sx-stars text-sun-300">{!! $stars() !!}</span>
                {{ $s['rating'] }} from {{ number_format($s['reviews']) }} traveler reviews
            </p>
            @endif
            <h1 class="{{ $s['reviews'] > 0 ? 'mt-6' : '' }} font-extrabold tracking-tight text-[2.6rem] sm:text-6xl lg:text-[4.4rem]">7,641 islands.<br><span class="text-sun-300">One guide.</span></h1>
            <p class="mt-5 text-lg sm:text-xl leading-relaxed text-white/85 max-w-xl">Where to go, what to eat and where to stay, from the famous beaches to the small towns. Free, no sign-up.</p>

            <div class="relative mt-8 rg-ta--dropdown" data-rg-typeahead>
                <div class="sx-search">
                    <svg class="w-5 h-5 text-slate-400 shrink-0 ml-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 21s-7-7.5-7-13a7 7 0 0 1 14 0c0 5.5-7 13-7 13z"/><circle cx="12" cy="8" r="2.5"/></svg>
                    <input data-ta-input type="search" autocomplete="off" spellcheck="false" placeholder="Where are you going?" aria-label="Where are you going? Search destinations, food and festivals" role="combobox" aria-expanded="false" aria-autocomplete="list" class="flex-1 min-w-0 bg-transparent border-0 focus:ring-0 text-slate-900 placeholder-slate-400 text-base sm:text-lg px-3 py-3">
                    <button data-ta-clear type="button" class="hidden" aria-label="Clear"></button>
                    <button data-ta-submit type="button" class="rg-btn rg-btn--coral rg-btn--lg shrink-0">Explore{!! $arrow !!}</button>
                </div>
                <div data-ta-panel class="rg-ta-panel hidden" role="listbox" aria-label="Search suggestions"></div>
            </div>
            <div class="mt-5 flex flex-wrap gap-3">
                @accounts
                <a href="{{ route('create-your-adventure') }}" class="rg-btn rg-btn--lg sx-plan">Plan your trip{!! $arrow !!}</a>
                @endaccounts
                <a href="{{ route('map.index') }}" class="rg-btn rg-btn--glass rg-btn--lg">Find tourist spots by province</a>
            </div>
            <div class="mt-4 flex flex-wrap items-center gap-2 text-sm">
                <span class="text-white/70 font-medium mr-1">Start with:</span>
                @foreach([['Tourist spots', route('destinations.index')], ['Restaurant guides', route('food-trip.index')], ['Fiestas', route('fiestas.index')]] as [$label, $href])
                    <a href="{{ $href }}" class="rounded-full bg-white/10 ring-1 ring-white/25 hover:bg-white hover:text-ink-900 px-3 py-1 font-semibold">{{ $label }}</a>
                @endforeach
            </div>
            <div class="mt-4 flex flex-wrap items-center gap-2 text-sm">
                <span class="text-white/70 font-medium mr-1">Popular:</span>
                @foreach(array_slice($data['trending'], 0, 5) as $t)
                    <a href="{{ $t['url'] }}" class="rounded-full bg-white/10 ring-1 ring-white/25 hover:bg-white hover:text-ink-900 px-3 py-1 font-semibold">{{ $t['name'] }}</a>
                @endforeach
            </div>
        </div>
    </div>

    {{-- the counts that are above zero; the strip stays out when none are (a fresh database) --}}
    @php
        $sxStats = array_values(array_filter([
            $s['guides'] > 0 ? [$fmt($s['guides']), 'local travel guides'] : null,
            $s['spots'] > 0 ? [$fmt($s['spots']), 'tourist spots mapped'] : null,
            $s['fiestas'] > 0 ? [$s['fiestas'], 'fiestas and festivals'] : null,
        ]));
        if ($sxStats) $sxStats[] = ['Free', 'no sign-up needed'];
        $sxCols = [2 => 'md:grid-cols-2', 3 => 'md:grid-cols-3', 4 => 'md:grid-cols-4'][count($sxStats)] ?? 'md:grid-cols-4';
    @endphp
    @if($sxStats)
    <div class="relative border-t border-white/15 bg-ink-950/40 backdrop-blur-sm">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid grid-cols-2 {{ $sxCols }}">
            @foreach($sxStats as $i => [$v, $l])
                <div class="py-4 md:py-5 {{ $i % 2 ? 'pl-4 md:pl-6 border-l border-white/10' : ($i ? 'md:pl-6 md:border-l md:border-white/10' : '') }}">
                    <p class="font-display text-xl md:text-2xl font-extrabold">{{ $v }}</p>
                    <p class="text-xs md:text-sm text-white/70">{{ $l }}</p>
                </div>
            @endforeach
        </div>
    </div>
    @endif
</section>

{{-- ============ TRENDING ============ --}}
@if(!empty($data['trending']))
<section class="relative isolate py-16 md:py-24 overflow-hidden" data-sx-bg>
    @include('home.section-bg', ['kind' => 'waves'])
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex items-end justify-between gap-4 mb-8">
            <div>
                <p class="sx-eyebrow text-coral-600">Trending now</p>
                <h2 class="sx-h2">Where travelers are heading</h2>
            </div>
            <div class="hidden md:flex items-center gap-2">
                <button type="button" class="sx-arrow" data-sx-rail-prev="trend" aria-label="Previous"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5M11 19l-7-7 7-7"/></svg></button>
                <button type="button" class="sx-arrow" data-sx-rail-next="trend" aria-label="Next"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M13 5l7 7-7 7"/></svg></button>
            </div>
        </div>
        <div class="sx-rail no-scrollbar" data-sx-rail="trend">
            @foreach($data['trending'] as $t)
                <a href="{{ $t['url'] }}" class="sx-dest group">
                    <img{!! \App\Support\Img::attrs($t['image'], ['sizes' => '(min-width: 640px) 300px, 70vw']) !!} alt="{{ $t['name'] }}, {{ $t['area'] }}">
                    <span class="sx-dest__shade"></span>
                    <span class="sx-dest__pill">{{ $t['guides'] }} guide{{ $t['guides'] === 1 ? '' : 's' }}</span>
                    <span class="sx-dest__body">
                        <span class="sx-dest__name">{{ $t['name'] }}</span>
                        <span class="sx-dest__area">{{ $t['area'] }}</span>
                    </span>
                    <span class="sx-dest__go">{!! $arrow !!}</span>
                </a>
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- ============ TRAVEL STYLES ============ --}}
<section class="relative isolate pb-16 md:pb-24 overflow-hidden" data-sx-bg>
    @include('home.section-bg', ['kind' => 'contours'])
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="max-w-4xl mb-8">
            <p class="sx-eyebrow text-brand-600">Travel your way</p>
            <h2 class="sx-h2">Discover your next Philippine adventure</h2>
        </div>
        <div class="grid grid-cols-2 lg:grid-cols-3 gap-3 sm:gap-5">
            @foreach($data['styles'] as $i => $st)
                <a href="{{ $st['url'] }}" class="sx-style group" style="--c:{{ $st['c'] }}">
                    <img{!! \App\Support\Img::attrs($st['image'], ['sizes' => '(min-width: 1024px) 33vw, 50vw']) !!} alt="{{ $st['title'] }} in the Philippines">
                    <span class="sx-style__shade"></span>
                    <span class="sx-style__body">
                        <span class="sx-style__title">{{ $st['title'] }}</span>
                        <span class="sx-style__text">{{ $st['text'] }}</span>
                    </span>
                </a>
            @endforeach
        </div>
    </div>
    {{-- ad: after the travel styles --}}
    @include('partials.ad-slot', ['format' => 'leaderboard', 'slot' => 'home-styles', 'ad_band' => true, 'ad_class' => 'mt-12 md:mt-16'])
</section>

{{-- ============ HOW IT WORKS ============ --}}
<section class="relative isolate bg-sand-100 py-16 md:py-24 overflow-hidden" data-sx-bg>
    @include('home.section-bg', ['kind' => 'route'])
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid lg:grid-cols-2 gap-12 lg:gap-16 items-center">
        <div class="relative order-2 lg:order-1 h-[22rem] sm:h-[28rem]">
            @php
                // collage photos: the first candidate that no other section of the homepage shows
                $homeUsed = [];
                array_walk_recursive($data, function ($v) use (&$homeUsed) {
                    if (is_string($v) && str_contains($v, '/storage/')) $homeUsed[\App\Support\GuideHtml::photoId($v)] = true;
                });
                $collage = function (array $cands) use (&$homeUsed) {
                    foreach ($cands as [$path, $alt]) {
                        $src = '/storage/' . $path;
                        $id = \App\Support\GuideHtml::photoId($src);
                        if (!isset($homeUsed[$id]) && is_file(storage_path('app/public/' . $path))) { $homeUsed[$id] = true; return [$src, $alt]; }
                    }
                    return [null, ''];
                };
                [$cA, $aA] = $collage([['rg-media/destinations/el-nido-1.jpg', 'Beach in El Nido, Palawan'], ['rg-media/destinations/el-nido-2.jpg', 'Lagoon in El Nido, Palawan'], ['rg-media/destinations/boracay-2.jpg', 'Boracay, Aklan'], ['rg-media/destinations/siargao-1.jpg', 'Siargao, Surigao del Norte']]);
                [$cB, $aB] = $collage([['rg-media/foods/adobo-2.jpg', 'Filipino adobo'], ['rg-media/foods/halo-halo-2.jpg', 'Halo-halo'], ['rg-media/foods/kare-kare-1.jpg', 'Kare-kare'], ['rg-media/foods/cebu-city-lechon.jpg', 'Cebu lechon']]);
                [$cC, $aC] = $collage([['rg-media/fiestas/ati-atihan.jpg', 'Ati-Atihan festival'], ['rg-media/fiestas/dinagyang.jpg', 'Dinagyang festival'], ['rg-media/fiestas/giant-lantern-festival.jpg', 'Giant Lantern Festival'], ['rg-media/fiestas/higantes-festival.jpg', 'Higantes Festival'], ['rg-media/fiestas/hot-air-balloon-festival.jpg', 'Hot air balloon festival']]);
            @endphp
            @if($cA)<img{!! \App\Support\Img::attrs($cA, ['sizes' => '(min-width: 1024px) 400px, 68vw']) !!} alt="{{ $aA }}" class="sx-collage sx-collage--a">@endif
            @if($cB)<img{!! \App\Support\Img::attrs($cB, ['sizes' => '(min-width: 1024px) 260px, 42vw']) !!} alt="{{ $aB }}" class="sx-collage sx-collage--b">@endif
            @if($cC)<img{!! \App\Support\Img::attrs($cC, ['sizes' => '(min-width: 1024px) 280px, 46vw']) !!} alt="{{ $aC }}" class="sx-collage sx-collage--c">@endif
        </div>
        <div class="order-1 lg:order-2">
            <p class="sx-eyebrow text-coral-600">Plan in minutes</p>
            <h2 class="sx-h2">Your trip in three steps</h2>
            <ol class="mt-8 space-y-6">
                @foreach([['Pick a place', 'Browse destinations by region, style or season and find the spots worth the trip.'], ['Read the local take', 'Real guides on getting there, what to eat, where to stay and what to skip.'], \App\Support\Phase::accountsOpen() ? ['Save your plan', 'Build a free itinerary with Create Your Adventure and take it with you.'] : ['Set your days', 'Use the travel times, maps and local tips in each guide to plan the days that suit you.']] as $n => [$h, $t])
                    <li class="flex gap-4">
                        <span class="sx-step">{{ $n + 1 }}</span>
                        <span><span class="block text-lg font-bold text-slate-900 font-display">{{ $h }}</span><span class="block mt-1 text-slate-600 leading-relaxed">{{ $t }}</span></span>
                    </li>
                @endforeach
            </ol>
            <div class="mt-9 flex flex-wrap gap-3">
                @accounts
                    <a href="{{ route('create-your-adventure') }}" class="rg-btn rg-btn--coral rg-btn--lg">Create your free trip plan{!! $arrow !!}</a>
                    <a href="{{ route('destinations.index') }}" class="rg-btn rg-btn--outline rg-btn--lg">Browse destinations</a>
                @else
                    <a href="{{ route('destinations.index') }}" class="rg-btn rg-btn--coral rg-btn--lg">Browse destinations{!! $arrow !!}</a>
                @endaccounts
            </div>
        </div>
    </div>
</section>

{{-- ============ FESTIVALS ============ --}}
@if(!empty($data['fiestas']['items']))
<section class="bg-ink-900 text-white py-16 md:py-24 relative isolate overflow-hidden" data-sx-bg>
    @include('home.section-bg', ['kind' => 'fiesta'])
    <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col md:flex-row md:items-end md:justify-between gap-4 mb-8">
            <div class="max-w-2xl">
                <p class="sx-eyebrow text-sun-300">Happening in {{ $data['fiestas']['month'] }}</p>
                <h2 class="sx-h2 text-white">Catch a fiesta</h2>
                <p class="mt-3 text-white/70 text-lg">Street dancing, food stalls and the whole town out in color. Plan your dates around one of these.</p>
            </div>
            <a href="{{ route('fiestas.index') }}" class="rg-btn rg-btn--glass shrink-0 self-start md:self-auto">Full festival calendar{!! $arrow !!}</a>
        </div>
        <div class="rg-swipe grid sm:grid-cols-2 {{ count($data['fiestas']['items']) >= 4 ? 'lg:grid-cols-4' : 'lg:grid-cols-3' }} gap-5">
            @foreach($data['fiestas']['items'] as $f)
                <a href="{{ $f['url'] }}" class="sx-fiesta rg-card-fill group">
                    <span class="sx-fiesta__img"><img{!! \App\Support\Img::attrs($f['image'], ['sizes' => '(min-width: 1024px) 300px, (min-width: 640px) 50vw, 85vw']) !!} alt="{{ $f['place'] ? $f['name'] . ', ' . $f['place'] : $f['name'] }}"></span>
                    <span class="block p-4">
                        <span class="block text-xs font-bold uppercase tracking-wider text-sun-300 line-clamp-1">{{ $f['when'] }}</span>
                        <span class="block mt-1 text-lg font-bold font-display">{{ $f['name'] }}</span>
                        <span class="block text-sm text-white/65">{{ $f['place'] }}</span>
                    </span>
                </a>
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- ============ REGIONS ============ --}}
@if(!empty($data['regions']))
<section class="relative isolate py-16 md:py-24 overflow-hidden" data-sx-bg>
    @include('home.section-bg', ['kind' => 'map'])
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex items-end justify-between gap-4 mb-8">
            <div>
                <p class="sx-eyebrow text-brand-600">Explore by region</p>
                <h2 class="sx-h2">Start from the map</h2>
            </div>
            <a href="{{ route('destinations.index') }}" class="hidden sm:inline-flex rg-btn rg-btn--outline">All destinations{!! $arrow !!}</a>
        </div>
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3">
            @foreach($data['regions'] as $r)
                <a href="{{ $r['url'] }}" class="sx-region group">
                    <img{!! \App\Support\Img::attrs($r['image'], ['sizes' => '52px']) !!} alt="{{ \App\Support\Img::altFor($r['image']) ?: $r['name'] . ', Philippines' }}">
                    <span class="min-w-0"><span class="block font-bold text-slate-900 truncate">{{ $r['name'] }}</span><span class="block text-xs text-slate-500">{{ number_format($r['count']) }} guides</span></span>
                </a>
            @endforeach
        </div>
    </div>
    {{-- ad: after the regions --}}
    @include('partials.ad-slot', ['format' => 'leaderboard', 'slot' => 'home-regions', 'ad_band' => true, 'ad_class' => 'mt-12 md:mt-16'])
</section>
@endif

{{-- ============ HISTORY: trails, markers, heroes ============ --}}
@php $hist = $data['history'] ?? []; @endphp
@if(!empty($hist['trails']))
<section class="sx-hist relative isolate py-16 md:py-24 overflow-hidden" data-sx-bg>
    @include('home.section-bg', ['kind' => 'history'])
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 sx-hist__grid">
        <div class="sx-hist__head">
            <p class="sx-eyebrow sx-hist__eyebrow">History</p>
            <h2 class="sx-h2">Where history happened</h2>
            <p class="mt-3 text-lg text-slate-600 leading-relaxed">Follow trails from the sultanates to EDSA, find the markers on the spot, and trace the lives of the heroes.</p>
        </div>

        <div class="sx-hist__cards">
            <a href="{{ route('markers.index') }}" class="sx-hcard group">
                @if(!empty($hist['marker']))
                    <span class="sx-hcard__img"><img{!! \App\Support\Img::attrs($hist['marker']['src'], ['sizes' => '112px']) !!} alt="{{ $hist['marker']['alt'] }}"></span>
                @endif
                <span class="min-w-0">
                    <span class="sx-hcard__title">Historical markers {!! $arrow !!}</span>
                    <span class="sx-hcard__text">The plaques where it happened, on one map, with their inscriptions and what they mean.</span>
                </span>
            </a>

            @if(!empty($hist['heroes']))
            <div class="sx-hcard sx-hcard--heroes">
                <a href="{{ route('heroes.index') }}" class="block group">
                    <span class="sx-hcard__title">Philippine heroes {!! $arrow !!}</span>
                    <span class="sx-hcard__text">Their lives on a map, and the places you can visit today.</span>
                </a>
                <ul class="sx-heroes">
                    @foreach($hist['heroes'] as $h)
                        <li><a href="{{ $h['url'] }}" class="sx-hero-tile">
                            @if($h['portrait'])<img{!! \App\Support\Img::attrs($h['portrait'], ['sizes' => '64px']) !!} alt="Portrait of {{ $h['name'] }}">@else<i aria-hidden="true">{{ mb_substr($h['name'], 0, 1) }}</i>@endif
                            <b>{{ $h['name'] }}</b>@if($h['years'])<small>{{ $h['years'] }}</small>@endif
                        </a></li>
                    @endforeach
                </ul>
            </div>
            @endif
        </div>

        <div class="sx-atlas" data-sx-atlas>
            <div class="sx-atlas__map">
                <span class="sx-atlas__land" aria-hidden="true"></span>
                <svg viewBox="0 0 1000 1753" aria-hidden="true" focusable="false">
                    <g class="sx-atlas__dots">
                        @foreach($hist['dots'] as [$x, $y])<circle cx="{{ $x }}" cy="{{ $y }}" r="5.5"/>@endforeach
                    </g>
                    @foreach($hist['trails'] as $i => $t)
                        <g class="sx-atlas__trail" data-trail="{{ $t['slug'] }}" style="--c:{{ $t['color'] }};--d:{{ .4 + $i * .55 }}s">
                            <path class="sx-atlas__line" d="{{ $t['d'] }}" pathLength="1"/>
                            @foreach($t['pins'] as $k => [$x, $y, $at])
                                <circle class="sx-atlas__pin" cx="{{ $x }}" cy="{{ $y }}" r="{{ $k === 0 ? 11 : 8 }}" style="--at:{{ $at }}"/>
                            @endforeach
                            <circle class="sx-atlas__ping" cx="{{ $t['pins'][0][0] }}" cy="{{ $t['pins'][0][1] }}" r="11"/>
                        </g>
                    @endforeach
                </svg>
            </div>
            <div class="sx-atlas__side">
                <p class="sx-atlas__label">History trails</p>
                <ul class="sx-atlas__legend">
                    @foreach($hist['trails'] as $t)
                        <li><a href="{{ $t['url'] }}" data-trail="{{ $t['slug'] }}" style="--c:{{ $t['color'] }}"><i aria-hidden="true"></i><span>{{ preg_replace('~,\s*[\d\s]+(to\s+\d+)?$~', '', $t['title']) }}@if($t['period'])<small>{{ $t['period'] }}</small>@endif</span></a></li>
                    @endforeach
                </ul>
                <a href="{{ route('history.index') }}" class="rg-btn rg-btn--coral sx-atlas__cta">All history trails{!! $arrow !!}</a>
            </div>
        </div>
    </div>
</section>
@endif

{{-- ============ REVIEWS ============ --}}
@if(!empty($data['reviews']))
<section class="relative isolate bg-slate-50 py-16 md:py-24 border-y border-slate-100 overflow-hidden" data-sx-bg>
    @include('home.section-bg', ['kind' => 'blobs'])
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid lg:grid-cols-[20rem_1fr] gap-8 lg:gap-12 items-start">
        <div class="lg:sticky" style="top:calc(var(--rg-header-h) + 1.5rem)">
            <p class="sx-eyebrow text-coral-600">Traveler reviews</p>
            <h2 class="sx-h2">Real trips, honest tips</h2>
            <div class="mt-6 flex items-end gap-3">
                <span class="font-display text-6xl font-extrabold text-slate-900 leading-none">{{ $s['rating'] }}</span>
                <span class="pb-1"><span class="sx-stars text-sun-400">{!! $stars() !!}</span><span class="block text-sm text-slate-500">from {{ number_format($s['reviews']) }} reviews</span></span>
            </div>
            <p class="mt-4 text-slate-600 leading-relaxed">Travelers rate the places they visit and share what actually helped, so the next person plans a better trip.</p>
        </div>
        <div class="rg-swipe grid sm:grid-cols-2 xl:grid-cols-3 gap-4">
            @foreach($data['reviews'] as $r)
                <figure class="sx-review">
                    <span class="sx-stars text-sun-400">{!! $stars($r['rating']) !!}</span>
                    <blockquote class="mt-3 text-slate-700 leading-relaxed">"{{ $r['text'] }}"</blockquote>
                    <figcaption class="mt-5 flex items-center gap-3">
                        <img{!! \App\Support\Img::attrs($r['avatar'], ['sizes' => '40px']) !!} alt="" class="w-10 h-10 rounded-full object-cover bg-slate-100">
                        <span class="min-w-0 text-sm"><span class="block font-semibold text-slate-900">{{ $r['name'] }}</span>
                        <span class="block text-slate-500 truncate">{{ $r['from'] }}@if($r['about']) · <a href="{{ $r['url'] }}" class="text-brand-600 hover:underline">{{ $r['about'] }}</a>@endif</span></span>
                    </figcaption>
                </figure>
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- ============ BLOG ============ --}}
@if(!empty($data['posts']))
<section class="relative isolate py-16 md:py-24 overflow-hidden" data-sx-bg>
    @include('home.section-bg', ['kind' => 'blobs'])
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex items-end justify-between gap-4 mb-8">
            <div>
                <p class="sx-eyebrow text-brand-600">From the blog</p>
                <h2 class="sx-h2">Fresh trip ideas</h2>
            </div>
            <a href="{{ route('blog.index') }}" class="hidden sm:inline-flex rg-btn rg-btn--outline">Read the blog{!! $arrow !!}</a>
        </div>
        <div class="rg-swipe grid sm:grid-cols-2 lg:grid-cols-3 gap-6">
            @foreach($data['posts'] as $p)
                <a href="{{ $p['url'] }}" class="sx-post group">
                    <span class="sx-post__img"><img{!! \App\Support\Img::attrs($p['image'], ['sizes' => 'third']) !!} alt="{{ $p['title'] }}"></span>
                    <span class="block pt-4">
                        @if($p['date'])<span class="block text-xs font-semibold text-slate-400 uppercase tracking-wider">{{ $p['date'] }}</span>@endif
                        <span class="block mt-1 text-lg font-bold text-slate-900 font-display leading-snug group-hover:text-brand-600">{{ $p['title'] }}</span>
                        @if($p['excerpt'])<span class="block mt-2 text-sm text-slate-600 line-clamp-2">{{ $p['excerpt'] }}</span>@endif
                    </span>
                </a>
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- ============ PARTNER ============ --}}
<section class="relative isolate pb-16 md:pb-24" data-sx-bg>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="sx-partner rounded-3xl px-6 py-8 sm:px-10 sm:py-10 flex flex-col md:flex-row md:items-center justify-between gap-6">
            <div class="max-w-2xl">
                <p class="sx-eyebrow text-brand-600">For business owners</p>
                <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900">Run a resort, restaurant or tour?</h2>
                <p class="mt-2 text-slate-600 leading-relaxed">Get in front of travelers who are already reading about your area. Listing is free, and verified partners earn our recommended badge.</p>
            </div>
            <div class="flex flex-wrap gap-3 shrink-0">
                @listings
                    <a href="{{ route('become-a-partner') }}" class="rg-btn rg-btn--ocean rg-btn--lg">List your business free{!! $arrow !!}</a>
                    <a href="{{ route('partner-directory') }}" class="rg-btn rg-btn--outline rg-btn--lg">See partners</a>
                @else
                    <a href="{{ route('business.inquiry') }}" class="rg-btn rg-btn--ocean rg-btn--lg">List your business free{!! $arrow !!}</a>
                @endlistings
            </div>
        </div>
    </div>
</section>

{{-- ============ FAQ ============ --}}
@if(!empty($data['faqs']))
<section class="relative isolate pb-20 md:pb-28 overflow-hidden" data-sx-bg>
    @include('home.section-bg', ['kind' => 'compass'])
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center mb-8">
            <p class="sx-eyebrow text-brand-600">Good to know</p>
            <h2 class="sx-h2">Questions before you go</h2>
        </div>
        <div class="divide-y divide-slate-200 border-y border-slate-200">
            @foreach($data['faqs'] as $f)
                <details class="sx-faq group">
                    <summary class="flex items-center justify-between gap-4 py-5 cursor-pointer">
                        <span class="font-semibold text-slate-900 text-base sm:text-lg">{{ $f['q'] }}</span>
                        <span class="sx-faq__icon" aria-hidden="true"></span>
                    </summary>
                    <div class="pb-5 -mt-1 text-slate-600 leading-relaxed">{{ $f['a'] }}</div>
                </details>
            @endforeach
        </div>
    </div>
</section>
@endif

<style>
    /* sits under the transparent header */
    .sx-hero { background: #0c2438; margin-top: calc(-1 * var(--rg-header-h, 76px)); padding-top: var(--rg-header-h, 76px); }
    .sx-hero h1 { line-height: 1.04 !important; letter-spacing: -0.03em; text-shadow: 0 2px 30px rgba(7, 18, 29, .35); }
    .sx-hero__media { position: absolute; inset: 0; z-index: -2; }
    .sx-hero__media video { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; }
    .sx-hero__poster { position: absolute; inset: 0; background: url('{{ asset('images/hero-palawan-960.webp') }}') center 60% / cover no-repeat; transition: opacity 1.2s ease; }
    @media (min-width: 768px) { .sx-hero__poster { background-image: url('{{ asset('images/hero-palawan-1600.webp') }}'); } }
    .sx-hero__poster.is-hidden { opacity: 0; }
    .sx-hero__shade { position: absolute; inset: 0; z-index: -1; background: linear-gradient(90deg, rgba(7, 18, 29, .86) 0%, rgba(7, 18, 29, .6) 45%, rgba(7, 18, 29, .15) 100%), linear-gradient(180deg, rgba(7, 18, 29, .35) 0%, rgba(7, 18, 29, 0) 30%, rgba(7, 18, 29, .45) 100%); }
    @media (max-width: 767px) { .sx-hero__shade { background: linear-gradient(180deg, rgba(7, 18, 29, .55) 0%, rgba(7, 18, 29, .7) 60%, rgba(7, 18, 29, .85) 100%); } }
    .sx-stars { display: inline-flex; gap: .1rem; }
    .sx-stars svg { width: .95rem; height: .95rem; }
    .sx-search { display: flex; align-items: center; background: #fff; border-radius: 1.1rem; padding: .4rem; box-shadow: 0 30px 60px -20px rgba(0, 0, 0, .55), 0 0 0 6px rgba(255, 255, 255, .12); }
    .sx-search:focus-within { box-shadow: 0 30px 60px -20px rgba(0, 0, 0, .55), 0 0 0 6px rgba(255, 209, 102, .5); }
    .sx-search input::-webkit-search-cancel-button { -webkit-appearance: none; display: none; }
    @media (max-width: 480px) { .sx-search .rg-btn { padding: .8rem 1rem; } .sx-search .rg-btn span { display: none; } }
    .sx-hero .rg-ta-panel { color: #0f172a; }
    .sx-plan { background: #ffc74a; color: #0b1b2b; }
    .sx-plan:hover { background: #ffd166; color: #0b1b2b; }

    .sx-eyebrow { font-size: .72rem; font-weight: 800; letter-spacing: .2em; text-transform: uppercase; margin-bottom: .6rem; }
    .sx-h2 { font-size: clamp(1.85rem, 3.4vw, 2.75rem); line-height: 1.1; font-weight: 800; color: #0b1b2b; letter-spacing: -0.025em; }
    /* on dark bands ("Catch a fiesta"): this rule loads after Tailwind, so .text-white alone lost to the ink color */
    .sx-h2.text-white { color: #fff; }

    .sx-arrow { display: inline-flex; align-items: center; justify-content: center; width: 2.9rem; height: 2.9rem; border-radius: 999px; border: 1.5px solid #e2e8f0; color: #0f172a; background: #fff; }
    .sx-arrow:hover { border-color: #0f172a; }
    .sx-arrow svg { width: 1.1rem; height: 1.1rem; }

    .sx-rail { display: flex; gap: 1rem; overflow-x: auto; scroll-snap-type: x mandatory; scroll-behavior: smooth; margin: 0 -1rem; padding: .25rem 1rem 1.25rem; }
    @media (min-width: 640px) { .sx-rail { margin: 0 -1.5rem; padding-left: 1.5rem; padding-right: 1.5rem; } }
    @media (min-width: 1024px) { .sx-rail { margin: 0; padding: .25rem 0 1.25rem; } }
    .sx-dest { position: relative; flex: 0 0 74%; aspect-ratio: 4 / 5; border-radius: 1.5rem; overflow: hidden; scroll-snap-align: start; background: #0c2438; isolation: isolate; }
    @media (min-width: 640px) { .sx-dest { flex-basis: 16.5rem; } }
    .sx-dest img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; transition: transform .9s cubic-bezier(.22, 1, .36, 1); }
    .sx-dest:hover img { transform: scale(1.07); }
    .sx-dest__shade { position: absolute; inset: 0; background: linear-gradient(180deg, rgba(7, 18, 29, .1) 40%, rgba(7, 18, 29, .85) 100%); }
    .sx-dest__pill { position: absolute; top: .9rem; left: .9rem; font-size: .72rem; font-weight: 700; color: #fff; background: rgba(7, 18, 29, .45); backdrop-filter: blur(6px); -webkit-backdrop-filter: blur(6px); padding: .25rem .6rem; border-radius: 999px; }
    .sx-dest__body { position: absolute; left: 1.15rem; right: 3.8rem; bottom: 1.15rem; color: #fff; }
    .sx-dest__name { display: block; font-family: "Plus Jakarta Sans", Inter, sans-serif; font-size: 1.6rem; font-weight: 800; line-height: 1.05; letter-spacing: -0.02em; }
    .sx-dest__area { display: block; margin-top: .25rem; font-size: .85rem; color: rgba(255, 255, 255, .8); }
    .sx-dest__go { position: absolute; right: 1rem; bottom: 1.1rem; width: 2.5rem; height: 2.5rem; border-radius: 999px; background: #fff; color: #0b1b2b; display: inline-flex; align-items: center; justify-content: center; transition: transform .2s ease, background-color .2s ease; }
    .sx-dest__go svg { width: 1rem; height: 1rem; }
    .sx-dest:hover .sx-dest__go { background: #ffc74a; transform: translateX(2px); }

    .sx-style { position: relative; display: block; overflow: hidden; border-radius: 1.4rem; aspect-ratio: 1 / 1; isolation: isolate; background: #0c2438; }
    @media (min-width: 640px) { .sx-style { aspect-ratio: 4 / 3; } }
    @media (min-width: 1024px) { .sx-style.lg\:row-span-2 { aspect-ratio: auto; } }
    .sx-style img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; transition: transform .9s cubic-bezier(.22, 1, .36, 1); }
    .sx-style:hover img { transform: scale(1.06); }
    .sx-style__shade { position: absolute; inset: 0; background: linear-gradient(180deg, rgba(7, 18, 29, 0) 35%, rgba(7, 18, 29, .82) 100%); }
    .sx-style__body { position: absolute; left: 1rem; right: 1rem; bottom: 1rem; color: #fff; }
    @media (min-width: 640px) { .sx-style__body { left: 1.4rem; right: 1.4rem; bottom: 1.3rem; } }
    .sx-style__title { display: flex; align-items: center; gap: .5rem; font-family: "Plus Jakarta Sans", Inter, sans-serif; font-weight: 800; font-size: 1.1rem; line-height: 1.15; }
    .sx-style__title::before { content: ""; width: .6rem; height: .6rem; border-radius: 999px; background: var(--c); box-shadow: 0 0 0 3px rgba(255, 255, 255, .85); flex-shrink: 0; }
    @media (min-width: 640px) { .sx-style__title { font-size: 1.4rem; } }
    .sx-style__text { display: block; margin-top: .3rem; font-size: .85rem; color: rgba(255, 255, 255, .82); }
    @media (max-width: 639px) { .sx-style__text { display: none; } }

    .sx-collage { position: absolute; object-fit: cover; border-radius: 1.5rem; box-shadow: 0 30px 60px -25px rgba(11, 27, 43, .55); border: 6px solid #fff; }
    .sx-collage--a { left: 0; top: 0; width: 68%; height: 72%; }
    .sx-collage--b { right: 0; top: 12%; width: 42%; height: 46%; }
    .sx-collage--c { left: 22%; bottom: 0; width: 46%; height: 42%; }
    .sx-float { position: absolute; right: 4%; bottom: 6%; background: #fff; border-radius: 1rem; padding: .85rem 1rem; box-shadow: 0 20px 40px -18px rgba(11, 27, 43, .45); max-width: 14rem; }
    .sx-step { flex-shrink: 0; width: 2.6rem; height: 2.6rem; border-radius: 999px; background: #0b1b2b; color: #ffc74a; display: inline-flex; align-items: center; justify-content: center; font-family: "Plus Jakarta Sans", Inter, sans-serif; font-weight: 800; }

    .sx-fiesta { display: block; border-radius: 1.25rem; overflow: hidden; background: rgba(255, 255, 255, .06); border: 1px solid rgba(255, 255, 255, .1); transition: background-color .2s ease, transform .25s ease; }
    .sx-fiesta:hover { background: rgba(255, 255, 255, .1); transform: translateY(-3px); }
    .sx-fiesta__img { display: block; aspect-ratio: 4 / 3; overflow: hidden; }
    .sx-fiesta__img img { width: 100%; height: 100%; object-fit: cover; transition: transform .9s cubic-bezier(.22, 1, .36, 1); }
    .sx-fiesta:hover .sx-fiesta__img img { transform: scale(1.06); }

    .sx-region { display: flex; align-items: center; gap: .75rem; padding: .6rem; border-radius: 1rem; border: 1px solid #e2e8f0; background: #fff; transition: border-color .2s ease, box-shadow .2s ease, transform .2s ease; }
    .sx-region:hover { border-color: #afd5ec; box-shadow: 0 12px 24px -16px rgba(11, 27, 43, .3); transform: translateY(-2px); }
    .sx-region img { width: 3.25rem; height: 3.25rem; border-radius: .75rem; object-fit: cover; flex-shrink: 0; }

    .sx-review { background: #fff; border: 1px solid #e2e8f0; border-radius: 1.25rem; padding: 1.4rem; display: flex; flex-direction: column; justify-content: space-between; }

    .sx-post__img { display: block; aspect-ratio: 16 / 10; border-radius: 1.25rem; overflow: hidden; background: #e2e8f0; }
    .sx-post__img img { width: 100%; height: 100%; object-fit: cover; transition: transform .9s cubic-bezier(.22, 1, .36, 1); }
    .sx-post:hover .sx-post__img img { transform: scale(1.05); }

    .sx-partner { position: relative; overflow: hidden; isolation: isolate; border: 1px solid #d6eaf5; background: linear-gradient(120deg, #eef6fb 0%, #fdfbf7 30%, #fff3ef 50%, #fdfbf7 70%, #eef6fb 100%) 0 0 / 300% 100%; animation: sx-pan 18s ease-in-out infinite alternate; }
    .sx-partner::before { content: ""; position: absolute; z-index: -1; right: -5rem; top: -8rem; width: 20rem; height: 20rem; border-radius: 999px; background: radial-gradient(circle, rgba(255, 199, 74, .38), rgba(255, 199, 74, 0) 65%); animation: sx-glow 15s ease-in-out infinite alternate; }

    /* history band: the markers and heroes beside an atlas of trails */
    .sx-hist { background: linear-gradient(180deg, #fcf9f3 0%, #f6efe2 100%); }
    .sx-hist__eyebrow { color: #9a4b09; }
    /* phones: heading, map, cards; desktop: heading and cards beside the map */
    .sx-hist__grid { display: grid; gap: 2rem; grid-template-areas: "head" "atlas" "cards"; }
    .sx-hist__head { grid-area: head; }
    .sx-hist__cards { grid-area: cards; }
    .sx-atlas { grid-area: atlas; }
    @media (min-width: 1024px) {
        .sx-hist__grid { grid-template-columns: minmax(0, 1fr) minmax(0, 1.08fr); grid-template-areas: "head atlas" "cards atlas"; column-gap: 4rem; row-gap: 2rem; }
        .sx-hist__head { align-self: end; }
        .sx-hist__cards { align-self: start; }
        .sx-atlas { align-self: center; }
    }
    .sx-hcard { display: flex; align-items: center; gap: 1rem; padding: 1rem; border-radius: 1.25rem; background: #fff; border: 1px solid #ece3d3; box-shadow: 0 16px 32px -26px rgba(76, 52, 22, .5); transition: border-color .2s ease, box-shadow .2s ease, transform .2s ease; }
    .sx-hcard + .sx-hcard { margin-top: 1.1rem; }
    a.sx-hcard:hover { border-color: #e2c79c; transform: translateY(-2px); box-shadow: 0 22px 36px -24px rgba(76, 52, 22, .55); }
    .sx-hcard--heroes { display: block; padding: 1.1rem 1.1rem 1rem; }
    .sx-hcard__img { flex: 0 0 auto; width: 6.5rem; height: 6.5rem; border-radius: .95rem; overflow: hidden; background: #e8dfcf; }
    .sx-hcard__img img { width: 100%; height: 100%; object-fit: cover; transition: transform .9s cubic-bezier(.22, 1, .36, 1); }
    a.sx-hcard:hover .sx-hcard__img img { transform: scale(1.07); }
    .sx-hcard__title { display: flex; align-items: center; gap: .45rem; font-family: "Plus Jakarta Sans", Inter, sans-serif; font-size: 1.15rem; font-weight: 800; color: #0b1b2b; letter-spacing: -0.01em; }
    .sx-hcard__title svg { width: 1rem; height: 1rem; color: #d9432a; transition: transform .2s ease; }
    .group:hover .sx-hcard__title svg { transform: translateX(3px); }
    .sx-hcard__text { display: block; margin-top: .25rem; font-size: .93rem; line-height: 1.5; color: #475569; }
    .sx-heroes { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: .9rem .5rem; margin-top: 1.1rem; }
    @media (min-width: 640px) { .sx-heroes { grid-template-columns: repeat(6, minmax(0, 1fr)); } }
    .sx-hero-tile { display: flex; flex-direction: column; align-items: center; text-align: center; }
    .sx-hero-tile img, .sx-hero-tile i { width: 3.6rem; height: 3.6rem; border-radius: 999px; object-fit: cover; object-position: 50% 18%; background: #e8dfcf; box-shadow: 0 0 0 3px #fff, 0 0 0 4px #ecdcc0; transition: box-shadow .2s ease, transform .2s ease; }
    .sx-hero-tile:hover img, .sx-hero-tile:hover i { transform: translateY(-2px); box-shadow: 0 0 0 3px #fff, 0 0 0 5px #d9432a; }
    .sx-hero-tile i { display: inline-flex; align-items: center; justify-content: center; font-style: normal; font-weight: 800; color: #9a4b09; }
    .sx-hero-tile b { display: block; margin-top: .55rem; font-size: .8rem; font-weight: 700; line-height: 1.2; color: #0f172a; }
    .sx-hero-tile:hover b { color: #13669c; }
    .sx-hero-tile small { display: block; margin-top: .15rem; font-size: .68rem; line-height: 1.25; color: #64748b; }

    .sx-atlas { display: grid; gap: 1.25rem; padding: 1.25rem; border-radius: 1.75rem; background: rgba(255, 255, 255, .78); border: 1px solid #ece3d3; box-shadow: 0 34px 64px -40px rgba(76, 52, 22, .55); }
    @media (min-width: 640px) { .sx-atlas { grid-template-columns: auto minmax(0, 1fr); align-items: center; gap: 1.75rem; padding: 1.5rem 1.75rem; } }
    .sx-atlas__map { position: relative; height: 25rem; aspect-ratio: 1000 / 1753; margin: 0 auto; }
    @media (min-width: 1024px) { .sx-atlas__map { height: 33rem; } }
    .sx-atlas__land { position: absolute; inset: 0; background: linear-gradient(115deg, #e6d9c0 35%, #f1e7d4 48%, #e6d9c0 61%) 0 0 / 300% 100%; -webkit-mask: url('{{ asset('images/ph-map-outline.svg') }}') center / contain no-repeat; mask: url('{{ asset('images/ph-map-outline.svg') }}') center / contain no-repeat; animation: sx-pan 9s ease-in-out infinite alternate; }
    .sx-atlas__map svg { position: absolute; inset: 0; width: 100%; height: 100%; overflow: visible; }
    .sx-atlas__dots { fill: #9a4b09; fill-opacity: .26; animation: sx-hdot 1.2s ease-out both; }
    @keyframes sx-hdot { from { opacity: 0; } }
    .sx-atlas__trail { transition: opacity .25s ease; }
    .sx-atlas__line { fill: none; stroke: var(--c); stroke-width: 6.5; stroke-linecap: round; stroke-linejoin: round; stroke-dasharray: 1; animation: sx-hdraw 2.6s linear var(--d) both; transition: stroke-width .25s ease; }
    @keyframes sx-hdraw { from { stroke-dashoffset: 1; } to { stroke-dashoffset: 0; } }
    .sx-atlas__pin { fill: #fff; stroke: var(--c); stroke-width: 4.5; transform-box: fill-box; transform-origin: center; animation: sx-hpin .4s cubic-bezier(.34, 1.56, .64, 1) both; animation-delay: calc(var(--d) + var(--at) * 2.6s); }
    @keyframes sx-hpin { from { opacity: 0; transform: scale(.2); } }
    .sx-atlas__ping { fill: none; stroke: var(--c); stroke-width: 4; opacity: 0; transform-box: fill-box; transform-origin: center; animation: sx-hping 3.4s ease-out calc(var(--d) + 2.8s) infinite; }
    @keyframes sx-hping { 0% { transform: scale(1); opacity: .75; } 100% { transform: scale(3.6); opacity: 0; } }
    .sx-atlas.is-hl .sx-atlas__trail { opacity: .16; }
    .sx-atlas.is-hl .sx-atlas__trail.is-on { opacity: 1; }
    .sx-atlas__trail.is-on .sx-atlas__line { stroke-width: 10; }
    .sx-atlas__label { font-size: .72rem; font-weight: 800; letter-spacing: .18em; text-transform: uppercase; color: #9a4b09; }
    .sx-atlas__legend { display: grid; gap: .15rem; margin-top: .6rem; }
    @media (max-width: 639px) { .sx-atlas__legend { grid-template-columns: repeat(2, minmax(0, 1fr)); column-gap: 1.2rem; } .sx-atlas__legend a { gap: .55rem; } .sx-atlas__legend i { width: 1.1rem; } .sx-atlas__legend span { font-size: .86rem; } }
    .sx-atlas__legend a { display: flex; align-items: center; gap: .8rem; padding: .55rem .65rem; margin: 0 -.65rem; border-radius: .85rem; transition: background-color .2s ease; }
    .sx-atlas__legend a:hover, .sx-atlas__legend a.is-on { background: #f6efe2; }
    .sx-atlas__legend i { position: relative; flex: 0 0 auto; width: 1.7rem; height: .3rem; border-radius: 999px; background: var(--c); }
    .sx-atlas__legend i::after { content: ""; position: absolute; right: -3px; top: 50%; width: .65rem; height: .65rem; margin-top: -.325rem; border-radius: 999px; background: #fff; border: 2px solid var(--c); }
    .sx-atlas__legend span { font-size: .95rem; font-weight: 700; line-height: 1.25; color: #0f172a; }
    .sx-atlas__legend small { display: block; font-size: .78rem; font-weight: 500; color: #64748b; }
    .sx-atlas__cta { margin-top: 1.1rem; }

    /* ---- section backgrounds (home/section-bg): faint, slow, faded at the edges ---- */
    .sx-bg { position: absolute; inset: 0; z-index: -1; overflow: hidden; pointer-events: none; -webkit-mask-image: linear-gradient(180deg, transparent 0, #000 16%, #000 84%, transparent 100%); mask-image: linear-gradient(180deg, transparent 0, #000 16%, #000 84%, transparent 100%); }
    .sx-bg svg { display: block; }
    [data-sx-bg].is-idle .sx-bg *, [data-sx-bg].is-idle .sx-partner, [data-sx-bg].is-idle .sx-partner::before, [data-sx-bg].is-idle .sx-atlas * { animation-play-state: paused !important; }

    .sx-blob { position: absolute; left: var(--x); top: var(--y); width: min(38rem, 95vw); aspect-ratio: 1; border-radius: 999px; transform: translate(-50%, -50%); animation: sx-drift 28s ease-in-out infinite; }
    .sx-blob--sea { background: radial-gradient(circle, rgba(33, 125, 182, .15), rgba(33, 125, 182, 0) 68%); }
    .sx-blob--sun { background: radial-gradient(circle, rgba(255, 199, 74, .24), rgba(255, 199, 74, 0) 68%); animation-duration: 34s; animation-direction: reverse; }
    .sx-blob--coral { background: radial-gradient(circle, rgba(239, 91, 58, .12), rgba(239, 91, 58, 0) 68%); animation-duration: 31s; animation-delay: -9s; }
    .sx-bg--fiesta .sx-blob, .sx-bg--blobs .sx-blob--sea { animation-delay: -14s; }
    @keyframes sx-drift {
        0%, 100% { transform: translate(-50%, -50%) scale(1); }
        33% { transform: translate(calc(-50% + 4rem), calc(-50% - 3rem)) scale(1.12); }
        66% { transform: translate(calc(-50% - 3rem), calc(-50% + 2.5rem)) scale(.92); }
    }

    /* trending: rolling sea */
    .sx-wave { position: absolute; left: 0; bottom: 0; width: 200%; fill: #217db6; animation: sx-roll 26s linear infinite; }
    .sx-wave--a { height: 10rem; opacity: .05; animation-duration: 38s; }
    .sx-wave--b { height: 7.5rem; opacity: .06; animation-duration: 27s; animation-direction: reverse; }
    .sx-wave--c { height: 5rem; opacity: .07; animation-duration: 19s; }
    @keyframes sx-roll { to { transform: translateX(-50%); } }

    /* travel styles: turning contour lines */
    .sx-topo { position: absolute; width: 48rem; height: 48rem; color: #217db6; opacity: .11; animation: sx-spin 150s linear infinite; }
    .sx-topo--a { left: -16rem; top: -14rem; }
    .sx-topo--b { right: -18rem; bottom: -20rem; color: #ef5b3a; opacity: .08; animation-duration: 190s; animation-direction: reverse; }
    @keyframes sx-spin { to { transform: rotate(360deg); } }

    /* three steps: a dotted trip line with a plane on it */
    .sx-route { position: absolute; inset: 0; width: 100%; height: 100%; }
    /* stacked layout: the line would run through the text */
    @media (max-width: 1023px) { .sx-route { display: none; } }
    .sx-route__line { fill: none; stroke: #ef5b3a; stroke-opacity: .34; stroke-width: 3; stroke-linecap: round; stroke-dasharray: 1 14; animation: sx-dash 2.2s linear infinite; }
    @keyframes sx-dash { to { stroke-dashoffset: -30; } }
    .sx-route__pin { fill: #fff; stroke: #ef5b3a; stroke-width: 3; stroke-opacity: .45; }
    .sx-route__ping { fill: #ef5b3a; opacity: 0; transform-box: fill-box; transform-origin: center; animation: sx-ping 3.6s ease-out infinite; }
    @keyframes sx-ping { 0% { transform: scale(.3); opacity: .3; } 100% { transform: scale(2.3); opacity: 0; } }
    .sx-route__plane { fill: #13669c; opacity: .3; }

    /* fiesta: banderitas, confetti and warm light */
    .sx-bg--fiesta { -webkit-mask-image: linear-gradient(180deg, #000 78%, transparent 100%); mask-image: linear-gradient(180deg, #000 78%, transparent 100%); }
    .sx-glow { position: absolute; right: -10rem; top: -10rem; width: 34rem; height: 34rem; border-radius: 999px; background: radial-gradient(circle, rgba(239, 91, 58, .35), transparent 65%); animation: sx-glow 18s ease-in-out infinite alternate; }
    .sx-glow--b { right: auto; top: auto; left: -12rem; bottom: -14rem; background: radial-gradient(circle, rgba(68, 153, 204, .26), transparent 65%); animation-name: sx-glow-b; animation-duration: 23s; }
    @keyframes sx-glow { to { transform: translate(-6rem, 5rem) scale(1.15); } }
    @keyframes sx-glow-b { to { transform: translate(7rem, -4rem) scale(1.12); } }
    .sx-bunting { position: absolute; left: 0; top: 0; width: 100%; height: 170px; }
    .sx-bunting__line { fill: none; stroke: rgba(255, 255, 255, .28); stroke-width: 1.5; }
    .sx-bunting__row--0 { opacity: .42; }
    .sx-flag { transform-box: fill-box; transform-origin: 50% 0; animation: sx-flutter 4s ease-in-out infinite alternate; }
    @keyframes sx-flutter { from { transform: rotate(-8deg); } to { transform: rotate(8deg); } }
    .sx-confetti { position: absolute; top: -1.5rem; left: var(--l); width: var(--s); height: calc(var(--s) * .6); border-radius: 2px; background: var(--c); opacity: .4; animation: sx-fall 22s linear infinite; }
    @keyframes sx-fall {
        0% { transform: translate3d(0, 0, 0) rotate(0); }
        50% { transform: translate3d(2rem, 850px, 0) rotate(240deg); }
        100% { transform: translate3d(-1rem, 1700px, 0) rotate(480deg); }
    }

    /* regions: the islands, a passing light and pinging places */
    .sx-map { position: absolute; right: -3rem; top: 50%; height: 150%; aspect-ratio: 1000 / 1753; transform: translateY(-50%) rotate(-4deg); animation: sx-bob 16s ease-in-out infinite alternate; }
    @media (max-width: 767px) { .sx-map { right: -35%; height: 125%; } }
    @keyframes sx-bob { to { transform: translateY(-47%) rotate(-1.5deg); } }
    .sx-map__land { position: absolute; inset: 0; background: linear-gradient(110deg, rgba(33, 125, 182, .09) 35%, rgba(33, 125, 182, .24) 48%, rgba(33, 125, 182, .09) 61%) 0 0 / 300% 100%; -webkit-mask: url('{{ asset('images/ph-map-outline.svg') }}') center / contain no-repeat; mask: url('{{ asset('images/ph-map-outline.svg') }}') center / contain no-repeat; animation: sx-pan 9s ease-in-out infinite alternate; }
    @keyframes sx-pan { from { background-position: 100% 0; } to { background-position: 0 0; } }
    .sx-map__pin { position: absolute; width: 10px; height: 10px; margin: -5px 0 0 -5px; border-radius: 999px; background: #ef5b3a; opacity: .5; }
    .sx-map__pin::after { content: ""; position: absolute; inset: 0; border-radius: inherit; border: 2px solid #ef5b3a; animation: sx-pinring 4.2s ease-out infinite; animation-delay: inherit; }
    @keyframes sx-pinring { from { transform: scale(1); opacity: .7; } to { transform: scale(4.5); opacity: 0; } }

    /* history: an old chart's graticule, drifting */
    .sx-grat { position: absolute; left: -3rem; top: -3rem; width: calc(100% + 6rem); height: calc(100% + 6rem); fill: none; stroke: #9a4b09; stroke-opacity: .1; stroke-width: 1.2; animation: sx-gdrift 50s ease-in-out infinite alternate; }
    @keyframes sx-gdrift { to { transform: translate(-2.5rem, -1.5rem); } }

    /* questions: a slow compass */
    .sx-compass { position: absolute; left: 50%; top: -5rem; width: 40rem; height: 40rem; margin-left: -20rem; color: #13669c; opacity: .07; animation: sx-spin 170s linear infinite; }
    @media (max-width: 639px) { .sx-compass { width: 28rem; height: 28rem; margin-left: -14rem; } }

    @media (prefers-reduced-motion: reduce) {
        .sx-bg *, .sx-bg *::after, .sx-partner, .sx-partner::before, .sx-atlas * { animation: none !important; }
        .sx-confetti { display: none; }
    }

    .sx-faq > summary { list-style: none; }
    .sx-faq > summary::-webkit-details-marker { display: none; }
    .sx-faq__icon { position: relative; width: 1.75rem; height: 1.75rem; border-radius: 999px; border: 1.5px solid #cbd5e1; flex-shrink: 0; transition: transform .25s ease, background-color .2s ease; }
    .sx-faq__icon::before, .sx-faq__icon::after { content: ""; position: absolute; left: 50%; top: 50%; width: .7rem; height: 2px; background: #0f172a; transform: translate(-50%, -50%); }
    .sx-faq__icon::after { transform: translate(-50%, -50%) rotate(90deg); transition: opacity .2s ease; }
    .sx-faq[open] .sx-faq__icon { transform: rotate(180deg); background: #0b1b2b; border-color: #0b1b2b; }
    .sx-faq[open] .sx-faq__icon::before { background: #fff; }
    .sx-faq[open] .sx-faq__icon::after { opacity: 0; }
</style>

<script>
(function () {
    // Hero video: desktop only, motion allowed, no data saver; poster until playing.
    var wrap = document.getElementById('sxHeroMedia');
    if (wrap) {
        var v = wrap.querySelector('video'), p = wrap.querySelector('.sx-hero__poster');
        var mm = window.matchMedia || function () { return { matches: false }; };
        if (mm('(min-width: 768px)').matches && !mm('(prefers-reduced-motion: reduce)').matches && !(navigator.connection && navigator.connection.saveData)) {
            v.addEventListener('playing', function () { p.classList.add('is-hidden'); }, { once: true });
            v.src = v.getAttribute('data-src');
            var pr = v.play(); if (pr && pr.catch) pr.catch(function () {});
        }
    }
    // Section backgrounds: run only while on screen; the route plane is SVG animation, paused the same way
    var still = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var bgs = document.querySelectorAll('[data-sx-bg]');
    var smil = function (sec, on) { sec.querySelectorAll('svg.sx-route').forEach(function (g) { if (!g.pauseAnimations) return; if (on && !still) g.unpauseAnimations(); else g.pauseAnimations(); }); };
    if ('IntersectionObserver' in window) {
        var io = new IntersectionObserver(function (es) {
            es.forEach(function (e) { e.target.classList.toggle('is-idle', !e.isIntersecting); smil(e.target, e.isIntersecting); });
        }, { rootMargin: '120px 0px' });
        bgs.forEach(function (sec) { sec.classList.add('is-idle'); io.observe(sec); });
    } else if (still) {
        bgs.forEach(function (sec) { smil(sec, false); });
    }
    // History map: a trail in the list lights up its line
    document.querySelectorAll('[data-sx-atlas]').forEach(function (at) {
        var set = function (slug) {
            at.classList.toggle('is-hl', !!slug);
            at.querySelectorAll('[data-trail]').forEach(function (el) { el.classList.toggle('is-on', el.getAttribute('data-trail') === slug); });
        };
        at.querySelectorAll('.sx-atlas__legend a').forEach(function (a) {
            var on = function () { set(a.getAttribute('data-trail')); }, off = function () { set(null); };
            a.addEventListener('mouseenter', on); a.addEventListener('focus', on);
            a.addEventListener('mouseleave', off); a.addEventListener('blur', off);
        });
    });
    // Rail arrows: every click moves the row. Quick clicks add up (they count from where the row is going, not
    // from where it is), and at either end the row goes round to the other end.
    document.querySelectorAll('[data-sx-rail-prev],[data-sx-rail-next]').forEach(function (b) {
        var prev = b.hasAttribute('data-sx-rail-prev'), key = b.getAttribute(prev ? 'data-sx-rail-prev' : 'data-sx-rail-next');
        var rail = document.querySelector('[data-sx-rail="' + key + '"]'); if (!rail) return;
        // no arrows when all the cards fit
        var fit = function () { b.style.display = rail.scrollWidth - rail.clientWidth > 4 ? '' : 'none'; };
        fit(); window.addEventListener('resize', fit, { passive: true });
        b.addEventListener('click', function () {
            var card = rail.firstElementChild, step = (card ? card.getBoundingClientRect().width + 16 : 280) * 2;
            var max = rail.scrollWidth - rail.clientWidth, now = Date.now();
            var at = rail.sxAt && now - rail.sxAt < 700 ? rail.sxTo : rail.scrollLeft, to;
            if (prev) to = at <= 4 ? max : Math.max(0, at - step);
            else to = at >= max - 4 ? 0 : Math.min(max, at + step);
            rail.sxTo = to; rail.sxAt = now;
            rail.scrollTo({ left: to, behavior: still ? 'auto' : 'smooth' });
        });
    });
})();
</script>
@endsection
