{{-- Philippine heroes hub (/philippine-heroes), App\Http\Controllers\HeroesController.
     Hub text: database/data/heroes/_hub.json; one person per file in database/data/heroes/. The map
     pins each person's birthplace; the cards are grouped by era in the hub's order. --}}
@extends('layouts.public')

@php
    use App\Services\Heroes;
    use App\Services\HistoryTrails;
    use App\Support\Img;

    $h1 = (string) ($hub['h1'] ?? 'Philippine Heroes');
    $metaTitle = (string) ($hub['meta_title'] ?? $h1);
    $metaDesc = (string) ($hub['meta_description'] ?? '');
    $arrow = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 5l7 7-7 7"/></svg>';

    // a photo per card (the person's hero photo), each once on the page; the hub hero first
    \App\Support\GuideHtml::startPage();
    $heroImg = HistoryTrails::photo($hub['hero_photo'] ?? null);
    $list = array_values($pages);
    $cards = [];
    $pins = [];
    $places = 0;
    $markerIds = [];
    foreach ($list as $i => $p) {
        // the birthplace: the first life stop on the map
        $first = Heroes::lifeStops($p)[0] ?? null;
        $no = null;
        if ($first) {
            $no = count($pins);
            $pins[] = ['x' => $first['x'], 'y' => $first['y'], 'n' => count($pins) + 1, 'title' => $p['name'], 'name' => $p['name'], 'place' => $first['place']];
        }
        $cards[] = ['p' => $p, 'img' => Heroes::heroPhoto($p), 'face' => Heroes::portrait($p, true), 'no' => $no, 'markers' => count(Heroes::markers($p))];
        $places += count($p['places']);
        foreach ($p['markers'] as $q) $markerIds[$q] = true;
    }
    // cards under the hub's `groups` headings ([{label, heroes: [slug]}]); people no group names go last
    $bySlug = [];
    foreach ($cards as $c) $bySlug[$c['p']['slug']] = $c;
    $groups = [];
    foreach ((array) ($hub['groups'] ?? []) as $g) {
        foreach ((array) ($g['heroes'] ?? []) as $slug) {
            if (isset($bySlug[$slug])) { $groups[(string) $g['label']][] = $bySlug[$slug]; unset($bySlug[$slug]); }
        }
    }
    if ($bySlug) $groups[$groups ? 'More heroes' : ''] = array_values($bySlug);
@endphp

@section('title', $metaTitle)
@section('meta_description', $metaDesc)
@section('canonical', $url)
@if($heroImg)
    @section('og_image', url($heroImg['src']))
@endif

@section('content')
@include('partials.page-hero', [
    'slides' => $heroImg ? [['src' => $heroImg['src'], 'alt' => $heroImg['caption'] ?: $h1, 'caption' => $heroImg['credit'], 'credit_url' => $heroImg['source_url']]] : [],
    'size' => 'md',
    'crumbs' => [['Home', url('/')], ['Philippine Heroes', null]],
    'kicker' => 'History on the map',
    'title' => $h1,
    'lede' => (string) ($hub['lede'] ?? $metaDesc),
    'chips' => [
        ['icon' => 'users', 'text' => count($pages) . ' heroes'],
        ['icon' => 'pin', 'sun' => true, 'text' => $places . ' places to visit'],
        ['icon' => 'book', 'text' => count($markerIds) . ' historical markers'],
    ],
    'actions' => [
        ['label' => 'Meet the heroes', 'url' => '#heroes'],
        ['label' => 'History trails', 'url' => url(HistoryTrails::url()), 'style' => 'glass'],
    ],
])

<div class="ht hr" data-pk-main>
    <section class="hr-visit">
        <div class="pk-wrap">
            <div class="hr-hub-intro">{!! HistoryTrails::paras((string) ($hub['intro'] ?? '')) !!}</div>
            @if(count($pins) >= 2)
                <div class="hi-map hr-map" data-hi-map data-land="{{ route('things-map.land', [], false) }}">
                    @include('history.map', ['land' => ['d' => '', 'labels' => []], 'view' => HistoryTrails::grow(HistoryTrails::bbox($pins), .3, 140), 'label' => 'Map of where the heroes were born', 'bar' => false, 'fitLabel' => 'Show every birthplace', 'fitTitle' => 'Every birthplace'])
                    <p class="ht-credit">Where each was born; the numbers match the cards. Positions from OpenStreetMap. {{ HistoryTrails::map()['credit'] ?? '' }}.</p>
                    <script type="application/json" data-hi-stops>{!! json_encode($pins, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
                </div>
            @endif

            <div id="heroes">
                @foreach($groups as $label => $items)
                    <section class="hr-group" aria-labelledby="g-{{ \Illuminate\Support\Str::slug($label) }}">
                        <h2 class="hr-group__h" id="g-{{ \Illuminate\Support\Str::slug($label) }}">{{ $label }}</h2>
                        <div class="ht-cards">
                            @foreach($items as $c)
                                @php $p = $c['p']; @endphp
                                <a class="ht-card" href="{{ url(Heroes::url($p['slug'])) }}" style="--ht-c: {{ $p['color'] ?? '#0f5788' }}" @if($c['no'] !== null) data-hi-row="{{ $c['no'] }}" @endif>
                                    <span class="ht-card__img">
                                        @if($c['img']){!! Img::tag($c['img']['src'], (string) ($c['img']['caption'] ?: $p['name']), ['sizes' => '(min-width: 1024px) 400px, (min-width: 640px) 50vw, 100vw']) !!}@endif
                                        <span class="ht-card__period">{{ Heroes::years($p) }}</span>
                                        @if($c['face'])<span class="hr-face">{!! Img::tag($c['face']['src'], $c['face']['caption'], ['sizes' => '80px']) !!}</span>@endif
                                    </span>
                                    <span class="ht-card__body">
                                        <span class="ht-card__era">{{ $c['no'] !== null ? ($c['no'] + 1) . ' · ' : '' }}{{ $p['role'] ?? '' }}</span>
                                        <span class="ht-card__name">{{ $p['name'] }}</span>
                                        <span class="ht-card__blurb">{{ $p['card_blurb'] ?? '' }}</span>
                                        <span class="hr-card__counts">{{ count($p['life']) }} stops in a life · {{ count($p['places']) }} places to visit @if($c['markers']) · {{ $c['markers'] }} {{ $c['markers'] === 1 ? 'marker' : 'markers' }}@endif</span>
                                        <span class="ht-card__go">Follow the life {!! $arrow !!}</span>
                                    </span>
                                </a>
                            @endforeach
                        </div>
                    </section>
                @endforeach
            </div>
            @if(!empty($hub['note']))
                <p class="ht-credit mt-8">{{ $hub['note'] }}</p>
            @endif
        </div>
    </section>
</div>

@php
    $sg = app(\App\Services\SchemaGenerator::class);
    $items = [];
    foreach ($list as $i => $p) $items[] = ['@type' => 'ListItem', 'position' => $i + 1, 'url' => url(Heroes::url($p['slug'])), 'name' => $p['name']];
    $page = array_filter([
        '@type' => 'CollectionPage',
        'name' => $h1,
        'description' => $metaDesc,
        'url' => $url,
        'inLanguage' => 'en-PH',
        'isPartOf' => $sg->websiteRef(),
        'publisher' => $sg->publisher(),
        'datePublished' => !empty($hub['published']) ? date(DATE_ATOM, $hub['published']) : null,
        'dateModified' => Heroes::modified() ? date(DATE_ATOM, Heroes::modified()) : null,
        'image' => $heroImg ? (Img::object($heroImg['src']) ?: url($heroImg['src'])) : null,
        'mainEntity' => ['@type' => 'ItemList', 'numberOfItems' => count($items), 'itemListElement' => $items],
    ]);
    $ld = ["\x40context" => 'https://schema.org', '@graph' => [$page, [
        '@type' => 'BreadcrumbList',
        'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => url('/')],
            ['@type' => 'ListItem', 'position' => 2, 'name' => 'Philippine Heroes', 'item' => $url],
        ],
    ]]];
@endphp
<script type="application/ld+json">{!! json_encode($ld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>

@if(count($pins) >= 2)
@include('history.engine')
<script>
(function () {
    var wrap = document.querySelector('[data-hi-map]');
    var box = wrap && wrap.querySelector('[data-ht-map]');
    if (!box || !window.HtMap || !window.fetch) return;
    var stops = JSON.parse(wrap.querySelector('[data-hi-stops]').textContent);
    var started = false;
    function start() {
        if (started) return;
        started = true;
        fetch(wrap.getAttribute('data-land')).then(function (r) { return r.json(); }).then(function (land) {
            box.querySelector('.ht-land').setAttribute('d', land.d);
            init(land.labels);
        }).catch(function () { started = false; });
    }
    function init(labels) {
        var xs = stops.map(function (s) { return s.x; }), ys = stops.map(function (s) { return s.y; });
        var bb = [Math.min.apply(0, xs), Math.min.apply(0, ys), Math.max.apply(0, xs), Math.max.apply(0, ys)];
        var cards = document.querySelectorAll('[data-hi-row]');
        var m = HtMap(box, { stops: stops, labels: labels }, {
            pinR: 11, numbers: true, labelMin: 60,
            insets: function () { return [20, 56, 20, 20]; },
            onPin: function (i) { pick(i); },
            onFit: function () { pick(-1); m.fitTo(bb, .18, 120); }
        });
        function pick(i) {
            m.pins.forEach(function (p, k) { p.g.classList.toggle('is-active', k === i); p.scale = k === i ? 1.25 : 1; });
            cards.forEach(function (c) { c.classList.toggle('is-on', +c.getAttribute('data-hi-row') === i); });
            if (i < 0) { m.tag(-1, ''); m.place(); return; }
            m.pins[i].g.parentNode.appendChild(m.pins[i].g);
            m.tag(i, stops[i].name + ', ' + stops[i].place);
        }
        m.setVB(m.fit(bb, .18, 120));
    }
    if ('IntersectionObserver' in window) {
        var io = new IntersectionObserver(function (es) { if (es.some(function (e) { return e.isIntersecting; })) { io.disconnect(); start(); } }, { rootMargin: '600px 0px' });
        io.observe(wrap);
    } else start();
})();
</script>
@endif

@push('head')
@include('history.style')
@include('heroes.style')
<style>.ht-card.is-on { outline: 3px solid var(--ht-c); outline-offset: 3px; }</style>
@endpush
@endsection
