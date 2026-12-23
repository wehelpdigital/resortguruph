@extends('layouts.public')

@section('title', 'Philippine Fiestas and Festivals Guide: Calendar by Region')
@section('meta_description')The complete guide to Philippine fiestas and festivals. Sinulog, MassKara, Panagbenga, Kadayawan, Ati-Atihan, Pahiyas, and {{ $totalCount }} more, organized by region and month.@endsection
@section('canonical'){{ route('fiestas.index') }}@endsection

@section('content')
@php
    // each photo once per page: festival cards that share a place photo show a panel after the first
    \App\Support\GuideHtml::startPage();
    $all = collect($grouped)->flatten(1);
    $nowMonth = (int) now()->format('n');
    $thisMonth = $all->where('month', $nowMonth)->filter(fn ($f) => $f->cover_image_path)->sortByDesc('pageviews_30d')->take(4)->values();
    if ($thisMonth->count() < 2) {
        $nowMonth = $nowMonth === 12 ? 1 : $nowMonth + 1;
        $thisMonth = $all->where('month', $nowMonth)->filter(fn ($f) => $f->cover_image_path)->sortByDesc('pageviews_30d')->take(4)->values();
    }
    $monthName = \App\Models\RgFiesta::MONTH_LABELS[$nowMonth] ?? '';
    $byMonth = $all->groupBy('month')->map->count();
    // hero photos that no festival card below shows (each photo once per page): other festival
    // pictures from the media library, newest first
    $coverIds = [];
    foreach ($all as $f) if ($f->cover_image_path) $coverIds[\App\Support\GuideHtml::photoId('/storage/' . ltrim($f->cover_image_path, '/'))] = true;
    $heroSlides = \Illuminate\Support\Facades\DB::table('rg_media')->where('path', 'like', 'rg-media/fiestas/%')->orderByDesc('id')->limit(60)->get(['path', 'caption', 'alt'])
        ->filter(fn ($m) => \App\Support\GuideHtml::usable('/storage/' . $m->path) && !isset($coverIds[\App\Support\GuideHtml::photoId('/storage/' . $m->path)]))
        ->unique(fn ($m) => \App\Support\GuideHtml::photoId('/storage/' . $m->path))
        ->take(4)
        ->map(function ($m) {
            $meta = \App\Support\GuideHtml::mediaMeta('/storage/' . $m->path);
            return ['src' => '/storage/' . $m->path, 'caption' => (string) ($meta['credit'] ?? ''), 'credit_url' => (string) ($meta['source_url'] ?? '')];
        })->values()->all();
    $regionCount = collect($grouped)->filter(fn ($c) => $c->isNotEmpty())->count();
    $cleanName = fn ($n) => preg_replace('/\s*\(.*\)$/', '', $n);
@endphp

@include('partials.page-hero', [
    'slides' => $heroSlides,
    'crumbs' => [['Home', url('/')], ['Things to Do', route('activities.index')], ['Fiestas and Festivals', null]],
    'kicker' => 'Festival calendar',
    'title' => 'Philippine Fiestas and Festivals',
    'lede' => $totalCount . ' fiestas across the islands, sorted by region and month. Pick one and plan the trip around it.',
    'chips' => [
        ['icon' => 'calendar', 'sun' => true, 'text' => $totalCount . ' festivals'],
        ['icon' => 'pin', 'text' => $regionCount . ' regions'],
        ['icon' => 'sun', 'text' => 'Something on every month'],
    ],
    'actions' => [
        ['label' => 'What is on in ' . $monthName, 'url' => '#this-month', 'style' => 'coral'],
        ['label' => 'Browse the calendar', 'url' => '#calendar', 'style' => 'glass'],
    ],
])

@if($thisMonth->isNotEmpty())
<section id="this-month" class="relative overflow-hidden bg-ink-900 text-white py-16 md:py-20 isolate" style="scroll-margin-top:var(--rg-header-h,76px)">
    <div class="absolute -left-40 -bottom-40 w-[34rem] h-[34rem] rounded-full -z-10" style="background: radial-gradient(circle, rgba(239,91,58,.3), transparent 65%)"></div>
    <div class="pk-wrap">
        <p class="pk-eyebrow !text-sun-300">Happening in {{ $monthName }}</p>
        <h2 class="pk-h2 !text-white max-w-2xl">Time your trip with a fiesta</h2>
        {{-- a compact list: the same fiestas have their photo cards in the calendar below --}}
        <div class="mt-8 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
            @foreach($thisMonth as $f)
                <a href="{{ route('fiestas.show', $f->slug) }}" class="group flex items-center gap-4 rounded-2xl bg-white/5 border border-white/10 px-4 py-3.5 hover:bg-white/10 transition">
                    <span class="shrink-0 w-14 h-14 rounded-xl bg-white/10 flex flex-col items-center justify-center leading-none">
                        <span class="text-[.62rem] font-extrabold uppercase tracking-wider text-sun-300">{{ substr(\App\Models\RgFiesta::MONTH_LABELS[(int) $f->month] ?? $monthName, 0, 3) }}</span>
                        {{-- the day when the date has one; otherwise ("Saturday before Christmas Eve") a calendar mark, not a made-up "All" --}}
                        @if(preg_match('~\b(\d{1,2})\b~', (string) $f->date_label, $dm))
                            <span class="mt-1 font-display font-extrabold text-lg">{{ $dm[1] }}</span>
                        @else
                            <span class="mt-1.5 w-5 h-5 inline-flex text-white/80"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4.5" width="18" height="16" rx="2.5"/><path d="M3 9.5h18M8 2.5v4M16 2.5v4"/></svg></span>
                        @endif
                    </span>
                    <span class="min-w-0 flex-1">
                        <span class="block font-display font-extrabold leading-snug group-hover:text-sun-200">{{ $cleanName($f->name) }}</span>
                        <span class="block mt-0.5 text-xs text-white/65 truncate">{{ trim(($f->city_or_town ?: '') . ($f->province ? ', ' . $f->province : ''), ', ') }}@if($f->date_label) · {{ \Illuminate\Support\Str::limit($f->date_label, 34) }}@endif</span>
                    </span>
                    <span class="w-4 h-4 inline-flex text-white/50 group-hover:text-white shrink-0"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 5l7 7-7 7"/></svg></span>
                </a>
            @endforeach
        </div>
    </div>
</section>
@endif

@include('partials.things-map', ['map' => app(\App\Services\ThingsMap::class)->fiestas(), 'kind' => 'fiestas', 'wrap' => true, 'id' => 'fiesta-map'])

<div id="calendar" style="scroll-margin-top:var(--rg-header-h,76px)"></div>
<div class="pk-jump" data-fz-bar>
    <div class="pk-jump__row max-w-7xl mx-auto" role="toolbar" aria-label="Filter by month">
        <a href="#calendar" class="is-on" data-fz-month="0">All months</a>
        @foreach(\App\Models\RgFiesta::MONTH_LABELS as $m => $label)
            @if(($byMonth[$m] ?? 0) > 0)
                <a href="#calendar" data-fz-month="{{ $m }}">{{ substr($label, 0, 3) }} <span class="opacity-60">{{ $byMonth[$m] }}</span></a>
            @endif
        @endforeach
    </div>
</div>

<div class="pk-wrap py-12 md:py-16">
    <div class="flex flex-wrap gap-2 mb-12">
        @foreach(\App\Models\RgFiesta::REGION_LABELS as $key => $label)
            @if(($grouped[$key] ?? collect())->isNotEmpty())
                <a href="#region-{{ $key }}" class="inline-flex items-center gap-2 rounded-full border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:border-ink-900 hover:text-ink-900 transition">
                    {{ $label }} <span class="text-xs text-slate-400">{{ $grouped[$key]->count() }}</span>
                </a>
            @endif
        @endforeach
    </div>

    @foreach(\App\Models\RgFiesta::REGION_LABELS as $key => $label)
        @php $regionRows = $grouped[$key] ?? collect(); @endphp
        @if($regionRows->isEmpty()) @continue @endif

        <section id="region-{{ $key }}" class="mb-16 last:mb-0" data-fz-region style="scroll-margin-top:calc(var(--rg-header-h,76px) + 4rem)">
            <div class="flex items-end justify-between gap-3 mb-6 flex-wrap">
                <div>
                    <p class="pk-eyebrow">Region</p>
                    <h2 class="pk-h2 !text-2xl md:!text-3xl">{{ $label }}</h2>
                </div>
                <p class="text-sm text-slate-500"><span data-fz-count>{{ $regionRows->count() }}</span> fiesta{{ $regionRows->count() === 1 ? '' : 's' }}</p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5{{ $regionRows->count() === 1 ? ' fz-one' : '' }}">
{{-- over 500 cards: short class names (styles at the end of this file), icons from CSS and no indentation keep the page under 1 MB --}}
@foreach($regionRows as $fiesta)
@php $cov = $fiesta->coverUrl(); $cov = $cov !== '' && \App\Support\GuideHtml::claim($cov) ? $cov : ''; $fzTone = ($fzTone ?? -1) + ($cov === '' ? 1 : 0); @endphp
<a href="{{ route('fiestas.show', $fiesta->slug) }}" class="group fz-card" data-month="{{ (int) $fiesta->month }}"><span class="fz-img{{ $cov !== '' ? '' : ' gh-ph gh-ph--' . ($fzTone % 4) }}">
@if($cov === '')
<span class="gh-ph__icon fz-star" aria-hidden="true"></span>
@else
<img{!! \App\Support\Img::attrs($cov, ['sizes' => 'third']) !!} alt="{{ $fiesta->name }}{{ ($fiesta->city_or_town ?: $fiesta->province) ? ', ' . ($fiesta->city_or_town ?: $fiesta->province) : '' }}">
@endif
<span class="fz-mon">{{ \App\Models\RgFiesta::MONTH_LABELS[(int) $fiesta->month] ?? 'Movable' }}</span></span><span class="fz-body"><span class="fz-place">{{ ($fiesta->city_or_town ?? 'Philippines') . ($fiesta->province ? ', ' . $fiesta->province : '') }}</span><span class="fz-name">{{ $fiesta->name }}</span>
@if($fiesta->summary)
<span class="fz-sum">{{ $fiesta->summary }}</span>
@endif
@if($fiesta->date_label)
<span class="fz-date">{{ \Illuminate\Support\Str::limit($fiesta->date_label, 60) }}</span>
@endif
</span></a>
@endforeach
            </div>
        </section>
        {{-- ad: after every second region (hidden while a month filter is on, see the script below) --}}
        @php
            $fzAdN = ($fzAdN ?? 0) + 1;
            $fzRegions ??= collect(\App\Models\RgFiesta::REGION_LABELS)->keys()->filter(fn ($k) => ($grouped[$k] ?? collect())->isNotEmpty())->count();
        @endphp
        @if($fzAdN % 2 === 0 && $fzAdN <= 6 && $fzAdN < $fzRegions)
            <div data-fz-ad>@include('partials.ad-slot', ['format' => 'leaderboard', 'slot' => 'fiestas-regions-' . $fzAdN, 'ad_class' => 'mb-16'])</div>
        @endif
    @endforeach

    <p class="hidden mt-4 rounded-2xl border border-dashed border-slate-300 p-8 text-center text-slate-500" data-fz-empty>No fiestas listed for that month yet.</p>

    <div class="mt-16 rounded-[1.75rem] bg-sand-100 border border-sand-200 p-7 sm:p-10 flex flex-col md:flex-row md:items-center gap-6">
        <div class="flex-1">
            <p class="pk-eyebrow">Know one we missed?</p>
            <h2 class="pk-h2 !text-2xl sm:!text-3xl">A fiesta in every town</h2>
            <p class="mt-2 text-slate-600">The list grows as we add more. Big provincial festivals, small barangay feasts and movable Holy Week celebrations are all welcome.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('contact') }}" class="rg-btn rg-btn--coral rg-btn--lg">Suggest a fiesta</a>
            @accounts<a href="{{ url('/create-your-adventure') }}" class="rg-btn rg-btn--outline rg-btn--lg">Plan your trip for free</a>@endaccounts
        </div>
    </div>
</div>

<script>
(function () {
    var bar = document.querySelector('[data-fz-bar]');
    if (!bar) return;
    var pills = bar.querySelectorAll('[data-fz-month]');
    var empty = document.querySelector('[data-fz-empty]');
    pills.forEach(function (p) {
        p.addEventListener('click', function (e) {
            e.preventDefault();
            var m = p.getAttribute('data-fz-month'), shown = 0;
            pills.forEach(function (q) { q.classList.toggle('is-on', q === p); });
            document.querySelectorAll('[data-fz-region]').forEach(function (sec) {
                var n = 0;
                sec.querySelectorAll('.fz-card').forEach(function (c) { var on = m === '0' || c.getAttribute('data-month') === m; c.style.display = on ? '' : 'none'; if (on) n++; });
                sec.style.display = n ? '' : 'none';
                var cnt = sec.querySelector('[data-fz-count]'); if (cnt) cnt.textContent = n;
                shown += n;
            });
            if (empty) empty.classList.toggle('hidden', shown > 0);
            document.querySelectorAll('[data-fz-ad]').forEach(function (a) { a.style.display = m === '0' ? '' : 'none'; });
            var top = document.getElementById('calendar').getBoundingClientRect().top + window.scrollY - (parseInt(getComputedStyle(document.documentElement).getPropertyValue('--rg-header-h')) || 70);
            if (window.scrollY > top) window.scrollTo({ top: top, behavior: 'smooth' });
        });
    });
})();
</script>
@php
    // structured data: the calendar as a collection of festival pages, and the breadcrumb trail
    $fzLd = [
        "\x40context" => 'https://schema.org',
        '@type' => 'CollectionPage',
        'name' => 'Philippine Fiestas and Festivals Guide',
        'url' => route('fiestas.index'),
        'inLanguage' => 'en-PH',
        'isPartOf' => app(\App\Services\SchemaGenerator::class)->websiteRef(),
        'mainEntity' => [
            '@type' => 'ItemList',
            'numberOfItems' => $all->count(),
            'itemListElement' => $all->values()->map(fn ($f, $i) => ['@type' => 'ListItem', 'position' => $i + 1, 'url' => route('fiestas.show', $f->slug), 'name' => $f->name])->all(),
        ],
    ];
    $fzCrumbs = ["\x40context" => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => [
        ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => url('/')],
        ['@type' => 'ListItem', 'position' => 2, 'name' => 'Things to Do', 'item' => route('activities.index')],
        ['@type' => 'ListItem', 'position' => 3, 'name' => 'Fiestas and Festivals', 'item' => route('fiestas.index')],
    ]];
@endphp
<script type="application/ld+json">{!! json_encode($fzLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
<script type="application/ld+json">{!! json_encode($fzCrumbs, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@endsection

@push('head')
<style>
    /* the festival cards */
    .fz-card { display: flex; flex-direction: column; border: 1px solid #e2e8f0; border-radius: 1.25rem; background: #fff; overflow: hidden; transition: transform .3s, box-shadow .3s, border-color .3s; }
    .fz-card:hover { transform: translateY(-.25rem); border-color: #cbd5e1; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, .1), 0 8px 10px -6px rgba(0, 0, 0, .1); }
    .fz-img { position: relative; display: block; aspect-ratio: 16 / 10; overflow: hidden; background: linear-gradient(to bottom right, #fffbeb, #f9ebea, #f0f9ff); }
    .fz-img img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; }
    .fz-star::before { content: ""; width: 1.3rem; height: 1.3rem; background: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%23fff' stroke-width='1.8' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M12 2.8l2.8 5.9 6.4.8-4.7 4.4 1.2 6.4L12 17.2l-5.7 3.1 1.2-6.4L2.8 9.5l6.4-.8z'/%3E%3C/svg%3E") center / contain no-repeat; }
    .fz-mon { position: absolute; top: .75rem; left: .75rem; display: inline-flex; align-items: center; gap: .375rem; padding: .25rem .625rem; border-radius: 999px; background: rgba(255, 255, 255, .95); font-size: 11px; font-weight: 700; color: #0b1b2b; box-shadow: 0 1px 2px rgba(0, 0, 0, .05); }
    .fz-mon::before { content: ""; width: .875rem; height: .875rem; background: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%23ef5b3a' stroke-width='2.4' stroke-linecap='round' stroke-linejoin='round'%3E%3Crect x='3' y='5' width='18' height='16' rx='2'/%3E%3Cpath d='M16 3v4M8 3v4M3 10h18'/%3E%3C/svg%3E") center / contain no-repeat; }
    .fz-body { flex: 1 1 0%; display: flex; flex-direction: column; padding: 1.25rem; }
    .fz-place { font-size: .75rem; line-height: 1rem; font-weight: 600; color: #64748b; }
    .fz-name { margin-top: .25rem; font-family: "Plus Jakarta Sans", Inter, ui-sans-serif, system-ui; font-size: 1.125rem; line-height: 1.375; font-weight: 800; color: #0b1b2b; transition: color .15s; }
    .fz-card:hover .fz-name { color: #11527f; }
    .fz-sum { margin-top: .5rem; font-size: .875rem; line-height: 1.625; color: #475569; display: -webkit-box; -webkit-box-orient: vertical; -webkit-line-clamp: 3; overflow: hidden; }
    .fz-date { margin-top: auto; padding-top: 1rem; font-size: .75rem; line-height: 1rem; font-weight: 600; color: #d9432a; }
    /* a region with one fiesta: one wide card, photo beside the text, instead of two empty columns */
    @media (min-width: 640px) {
        .fz-one { grid-template-columns: minmax(0, 1fr) !important; }
        .fz-one > a { flex-direction: row; }
        .fz-one > a > span:first-child { flex: 0 0 44%; aspect-ratio: auto; min-height: 16rem; }
        .fz-one > a > span:last-child { justify-content: center; padding: 1.75rem 2rem; }
    }
</style>
@endpush
