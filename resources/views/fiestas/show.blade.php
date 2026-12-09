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
    'slides' => $fiesta->coverUrl() !== '' ? [['src' => $fiesta->coverUrl(), 'alt' => $fiesta->name . ($place ? ', ' . $place : '')]] : [],
    'crumbs' => [['Home', url('/')], ['Festivals', route('fiestas.index')], [$fiesta->name, null]],
    'kicker' => $fiesta->regionLabel() . ($place ? ' · ' . $place : ''),
    'title' => $fiesta->h1 ?: $fiesta->name,
    'lede' => $fiesta->summary,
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
            <div class="prose prose-slate prose-lg max-w-none text-slate-700 leading-relaxed rg-fiesta-prose">
                @php $fiestaHtml = ''; foreach ($blocks as $block) { $fiestaHtml .= $renderer->renderBlock($block, ['fiesta' => $fiesta]); } @endphp
                {{-- ads: in-article units between the blocks of longer fiesta pages --}}
                {!! \App\Support\Ads::weave(\App\Support\PageKit::balance($fiestaHtml), 'fiesta-inarticle', ['first' => 900, 'gap' => 2200, 'tail' => 800, 'tailShare' => 0.3]) !!}
            </div>
            {{-- the town and province guides of the festival's place (App\Support\GuideLinks) --}}
            @include('partials.guide-links', [
                'guides' => \App\Support\GuideLinks::forPlace($fiesta->city_or_town, $fiesta->province),
                'heading' => 'Make a trip of it',
                'intro' => 'Our guides to the town and province: tourist spots, local food and how to get there.',
            ])
            <div class="xl:hidden">
                @include('partials.social-share', ['url' => route('fiestas.show', $fiesta->slug), 'title' => $fiesta->name])
            </div>
        </article>
        @include('partials.page-aside', ['shareTitle' => $fiesta->name, 'shareUrl' => route('fiestas.show', $fiesta->slug)])
    </div>
</div>

@if(!empty($more) && $more->isNotEmpty())
<section class="relative overflow-hidden bg-ink-900 text-white py-16 md:py-20 isolate">
    <div class="absolute -right-40 -top-40 w-[34rem] h-[34rem] rounded-full -z-10" style="background: radial-gradient(circle, rgba(239,91,58,.32), transparent 65%)"></div>
    <div class="pk-wrap">
        <div class="flex items-end justify-between gap-4 mb-8 flex-wrap">
            <div>
                <p class="pk-eyebrow !text-sun-300">Keep celebrating</p>
                <h2 class="pk-h2 !text-white">More festivals to plan around</h2>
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
    $ld = [
        "\x40context" => 'https://schema.org',
        '@type' => 'Event',
        'name' => $fiesta->name,
        'description' => $fiesta->summary,
        'url' => route('fiestas.show', $fiesta->slug),
        'location' => [
            '@type' => 'Place',
            'name' => trim(($fiesta->city_or_town ?? '') . ($fiesta->province ? (', ' . $fiesta->province) : '')) . ', Philippines',
            'address' => [
                '@type' => 'PostalAddress',
                'addressLocality' => $fiesta->city_or_town,
                'addressRegion' => $fiesta->province,
                'addressCountry' => 'PH',
            ],
        ],
    ];
    // the fiesta month is known, not the exact days: the next run as a year-month date (ISO 8601, e.g. 2027-02)
    if ($fiesta->month) {
        $fy = (int) now()->format('Y') + ((int) $fiesta->month < (int) now()->format('n') ? 1 : 0);
        $ld['startDate'] = sprintf('%04d-%02d', $fy, (int) $fiesta->month);
        $ld['endDate'] = $ld['startDate'];
        $ld['eventAttendanceMode'] = 'https://schema.org/OfflineEventAttendanceMode';
    }
    // the cover with its photo credit (creator, licence, Commons page) when the media library knows it
    if ($fiesta->coverUrl() !== '') $ld['image'] = \App\Support\Img::object($fiesta->coverUrl(), $fiesta->name . ($place ? ', ' . $place : ''));
    $crumbLd = ["\x40context" => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => [
        ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => url('/')],
        ['@type' => 'ListItem', 'position' => 2, 'name' => 'Festivals', 'item' => route('fiestas.index')],
        ['@type' => 'ListItem', 'position' => 3, 'name' => $fiesta->name, 'item' => route('fiestas.show', $fiesta->slug)],
    ]];
@endphp
<script type="application/ld+json">{!! json_encode($ld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
<script type="application/ld+json">{!! json_encode($crumbLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>

@push('head')
<style>
    .rg-fiesta-prose > *:first-child { margin-top: 0; }
    .rg-fiesta-prose h2 { font-weight: 800; letter-spacing: -0.02em; color: #0b1b2b; }
    .rg-fiesta-prose p { line-height: 1.8; }
</style>
@endpush
@endsection
