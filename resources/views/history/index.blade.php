{{-- Trace Philippine History hub (/trace-philippine-history), App\Http\Controllers\HistoryTrailsController.
     Hub text: database/data/history/_hub.json; one trail per file in database/data/history/. Every
     trail's stops are on one map here; picking a trail highlights it. --}}
@extends('layouts.public')

@php
    use App\Services\HistoryTrails;
    use App\Support\Img;

    $h1 = (string) ($hub['h1'] ?? 'Trace Philippine History');
    $metaTitle = (string) ($hub['meta_title'] ?? $h1);
    $metaDesc = (string) ($hub['meta_description'] ?? '');
    $arrow = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 5l7 7-7 7"/></svg>';

    // a photo per card (the trail's hero), each once on the page; the hub hero first
    \App\Support\GuideHtml::startPage();
    $heroImg = HistoryTrails::photo($hub['hero_photo'] ?? null);
    $list = array_values($pages);
    $groups = HistoryTrails::groups();
    $index = array_flip(array_column($list, 'slug'));
    $cards = [];
    $stops = [];
    $edges = [];
    $trails = [];
    $totalStops = 0;
    foreach ($list as $pi => $p) {
        $cards[] = ['p' => $p, 'img' => HistoryTrails::photo($p['hero_photo'] ?? null)];
        $ms = HistoryTrails::mapStops($p);
        $base = count($stops);
        $pageUrl = url(HistoryTrails::url($p['slug']));
        foreach ($ms as $k => $s) {
            $stops[] = ['x' => $s['x'], 'y' => $s['y'], 'n' => $s['n'], 'title' => $s['title'], 'name' => $s['name'], 'place' => $s['place'], 'date' => $s['date'], 'c' => $p['color'], 'p' => $pi, 'url' => $pageUrl . '#' . $s['id']];
            foreach ($s['from'] as $f) $edges[] = [$base + $f, $base + $k, $p['color'], $pi];
        }
        $totalStops += count($ms);
        $trails[] = ['title' => (string) ($p['card_title'] ?? $p['h1']), 'url' => $pageUrl, 'color' => $p['color'], 'bbox' => HistoryTrails::bbox($ms), 'kind' => $p['kind']];
    }
    $all = HistoryTrails::bbox($stops);
    $land = HistoryTrails::land([-100, -100, 1200, 1900]);
    $mapData = ['stops' => $stops, 'edges' => array_map(fn ($e) => [$e[0], $e[1], $e[2]], $edges), 'edgePage' => array_column($edges, 3), 'labels' => $land['labels'], 'bbox' => $all, 'trails' => $trails];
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
    'crumbs' => [['Home', url('/')], ['Trace Philippine History', null]],
    'kicker' => 'History on the map',
    'title' => $h1,
    'lede' => (string) ($hub['lede'] ?? $metaDesc),
    'chips' => [
        ['icon' => 'book', 'text' => count($pages) . ' trails'],
        ['icon' => 'pin', 'sun' => true, 'text' => $totalStops . ' places on the map'],
        ['icon' => 'calendar', 'text' => !empty($hub['checked']) ? 'Checked ' . $hub['checked'] : ''],
    ],
    'actions' => [['label' => 'Explore the map', 'url' => '#the-map']],
])

<div class="ht">
    <div class="pk-wrap pt-10 lg:pt-14">
        <div class="max-w-3xl ht-intro">{!! HistoryTrails::paras((string) ($hub['intro'] ?? '')) !!}</div>
    </div>

    <section class="pk-wrap py-8" id="the-map" aria-labelledby="the-map-h">
        <p class="pk-eyebrow">{{ $totalStops }} places, {{ count($pages) }} trails</p>
        <h2 class="pk-h2 mt-1" id="the-map-h">Every trail on one map</h2>
        <p class="mt-2 mb-5 max-w-3xl text-slate-600 leading-relaxed">Pick a trail to light it up, or tap any pin to see what happened there. Journeys are drawn as lines in the order of events.</p>
        <div class="ht-hub">
            <div>
                @include('history.map', ['land' => $land, 'view' => HistoryTrails::grow($all, .05, 100), 'label' => 'Map of the Philippines with the places of ' . count($pages) . ' history trails', 'bar' => false])
                <p class="ht-credit">Positions from OpenStreetMap. {{ HistoryTrails::map()['credit'] ?? '' }}.</p>
            </div>
            <div class="ht-trails" aria-label="Trails" role="group">
                @foreach($groups as $g)
                    @if($g['label'] !== '')<p class="ht-trails__h">{{ $g['label'] }}</p>@endif
                    <ul class="ht-trails__ul">
                        @foreach($g['pages'] as $p)
                            @php $pi = $index[$p['slug']]; @endphp
                            <li class="ht-trail" style="--ht-c: {{ $p['color'] }}" data-ht-row="{{ $pi }}">
                                <button type="button" class="ht-trail__pick" data-ht-trail="{{ $pi }}" aria-pressed="false">
                                    <span class="ht-trail__dot" aria-hidden="true"></span>
                                    <span class="ht-trail__txt"><b>{{ $p['card_title'] ?? $p['h1'] }}</b><small>{{ $p['period'] ?? '' }} · {{ count($p['stops']) }} {{ $p['kind'] === 'journey' ? 'stops' : 'places' }}</small></span>
                                </button>
                                <a class="ht-trail__go" href="{{ url(HistoryTrails::url($p['slug'])) }}" aria-label="Open {{ $p['card_title'] ?? $p['h1'] }}">Open {!! $arrow !!}</a>
                            </li>
                        @endforeach
                    </ul>
                @endforeach
            </div>
        </div>
    </section>

    <section class="pk-wrap pt-8 pb-10" aria-labelledby="trails-h">
        <h2 class="pk-h2 mb-2" id="trails-h">The trails, oldest first</h2>
        @if(!empty($hub['cards_lede']))<p class="mb-6 max-w-3xl text-slate-600 leading-relaxed">{{ $hub['cards_lede'] }}</p>@else<div class="mb-4"></div>@endif
        @foreach($groups as $g)
            @if($g['label'] !== '')<h3 class="ht-group">{{ $g['label'] }}</h3>@endif
            <div class="ht-cards">
                @foreach($g['pages'] as $p)
                    @php $c = $cards[$index[$p['slug']]]; @endphp
                    <a class="ht-card" href="{{ url(HistoryTrails::url($p['slug'])) }}" style="--ht-c: {{ $p['color'] }}">
                        <span class="ht-card__img">
                            @if($c['img']){!! Img::tag($c['img']['src'], (string) ($c['img']['caption'] ?: $p['card_title']), ['sizes' => '(min-width: 1024px) 400px, (min-width: 640px) 50vw, 100vw']) !!}@endif
                            <span class="ht-card__period">{{ $p['period'] ?? '' }}</span>
                        </span>
                        <span class="ht-card__body">
                            <span class="ht-card__era">{{ $p['kind'] === 'journey' ? 'Journey · ' . count($p['stops']) . ' stops' : count($p['stops']) . ' places' }}</span>
                            <span class="ht-card__name">{{ $p['card_title'] ?? $p['h1'] }}</span>
                            <span class="ht-card__blurb">{{ $p['card_blurb'] ?? '' }}</span>
                            <span class="ht-card__go">Open the map {!! $arrow !!}</span>
                        </span>
                    </a>
                @endforeach
            </div>
        @endforeach
    </section>

    @include('partials.ad-slot', ['format' => 'leaderboard', 'slot' => 'history-hub'])

    @if(!empty($hub['faq']))
        <div class="pk-wrap pt-6 pb-16">
            <div class="max-w-3xl">
                <h2 class="pk-h2 mb-5">Questions people ask</h2>
                <div class="tv-faq">
                    @foreach($hub['faq'] as $fi => $f)
                        <details class="tv-faq__item" @if($fi === 0) open @endif>
                            <summary><h3>{{ $f['q'] }}</h3><span class="tv-faq__icon" aria-hidden="true"></span></summary>
                            <div class="tv-faq__a">{{ $f['a'] }}</div>
                        </details>
                    @endforeach
                </div>
            </div>
        </div>
    @endif
</div>

@php
    $home = url('/');
    $graph = [
        [
            '@type' => 'CollectionPage',
            'name' => $h1,
            'description' => $metaDesc,
            'url' => $url,
            'inLanguage' => 'en',
            'isPartOf' => ['@type' => 'WebSite', 'name' => 'Tourist Guide Ph', 'url' => $home],
        ],
        [
            '@type' => 'ItemList',
            'itemListElement' => array_values(array_map(fn ($c, $i) => ['@type' => 'ListItem', 'position' => $i + 1, 'name' => (string) ($c['p']['card_title'] ?? $c['p']['h1']), 'url' => url(HistoryTrails::url($c['p']['slug']))], $cards, array_keys($cards))),
        ],
        [
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => $home],
                ['@type' => 'ListItem', 'position' => 2, 'name' => 'Trace Philippine History', 'item' => $url],
            ],
        ],
    ];
    if ($heroImg) $graph[0]['image'] = Img::object($heroImg['src']) ?: url($heroImg['src']);
    if (!empty($hub['faq'])) $graph[] = ['@type' => 'FAQPage', 'mainEntity' => array_map(fn ($f) => ['@type' => 'Question', 'name' => $f['q'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['a']]], $hub['faq'])];
    $ld = ["\x40context" => 'https://schema.org', '@graph' => $graph];
@endphp
<script type="application/ld+json">{!! json_encode($ld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>

@include('history.engine')
<script>
(function () {
    var D = @json($mapData);
    var box = document.querySelector('[data-ht-map]');
    if (!box || !window.HtMap || !D.stops.length) return;
    var arrow = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 5l7 7-7 7"/></svg>';
    function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
    var sel = -1, popI = -1;
    var pop = document.createElement('div');
    pop.className = 'ht-pop'; pop.hidden = true; pop.setAttribute('role', 'dialog');
    box.appendChild(pop);

    var m = HtMap(box, D, {
        pinR: 6.5, numbers: false, segClass: 'ht-hubseg', labelMin: 70,
        insets: function () { return [24, 56, 24, 20]; },
        onPin: function (i) { openPop(i); },
        onFit: function () { select(-1); },
        onView: function () { placePop(); }
    });
    m.edges.forEach(function (e, k) { e.page = D.edgePage[k]; e.on.style.transitionDelay = Math.min(k * 0.025, 2.4).toFixed(3) + 's'; });

    function placePop() {
        if (popI < 0) return;
        var s = D.stops[popI], xy = m.toScreen(s.x, s.y), w = box.clientWidth, h = box.clientHeight;
        if (xy[0] < 0 || xy[0] > w || xy[1] < 0 || xy[1] > h) { pop.hidden = true; return; }
        pop.hidden = false;
        var half = Math.min(pop.offsetWidth / 2, w / 2 - 8);
        pop.style.left = Math.max(half + 8, Math.min(w - half - 8, xy[0])) + 'px';
        // below the pin when there is no room above it
        var above = xy[1] - pop.offsetHeight - 22 > 0;
        pop.style.top = xy[1] + 'px';
        pop.style.transform = above ? 'translate(-50%, calc(-100% - 14px))' : 'translate(-50%, 14px)';
    }
    function openPop(i) {
        var s = D.stops[i], t = D.trails[s.p];
        popI = i;
        pop.style.setProperty('--ht-c', s.c);
        pop.innerHTML = '<button type="button" class="ht-pop__x" aria-label="Close"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round"><path d="M18 6 6 18M6 6l12 12"/></svg></button>'
            + '<p class="ht-pop__trail">' + esc(t.title) + '</p>'
            + '<p class="ht-pop__t">' + esc(s.title) + '</p>'
            + '<p class="ht-pop__m">' + esc([s.date, s.name].filter(Boolean).join(' · ')) + '</p>'
            + '<a href="' + esc(s.url) + '">Read stop ' + s.n + ' of the trail ' + arrow + '</a>';
        pop.querySelector('.ht-pop__x').addEventListener('click', closePop);
        m.pins.forEach(function (p, k) { p.g.classList.toggle('is-active', k === i); p.scale = k === i ? 1.5 : 1; });
        m.pins[i].g.parentNode.appendChild(m.pins[i].g);
        m.place();
        placePop();
    }
    function closePop() {
        popI = -1; pop.hidden = true;
        m.pins.forEach(function (p) { p.g.classList.remove('is-active'); p.scale = 1; });
        m.place();
    }
    function select(pi) {
        sel = pi;
        box.classList.toggle('has-sel', pi >= 0);
        m.pins.forEach(function (p) { p.g.classList.toggle('is-sel', p.s.p === pi); });
        m.edges.forEach(function (e) { e.g.classList.toggle('is-sel', e.page === pi); });
        document.querySelectorAll('[data-ht-row]').forEach(function (r) {
            var on = +r.getAttribute('data-ht-row') === pi;
            r.classList.toggle('is-on', on);
            r.querySelector('[data-ht-trail]').setAttribute('aria-pressed', on ? 'true' : 'false');
        });
        if (popI >= 0 && pi >= 0 && D.stops[popI].p !== pi) closePop();
        if (pi < 0) m.fitTo(D.bbox, .04, 100);
        else m.fitTo(D.trails[pi].bbox, .14, D.trails[pi].kind === 'journey' ? 40 : 90);
    }
    document.querySelectorAll('[data-ht-trail]').forEach(function (b) {
        b.addEventListener('click', function () {
            var pi = +b.getAttribute('data-ht-trail');
            select(sel === pi ? -1 : pi);
            // on phones the list sits under the map: bring the map back into view
            var r = box.getBoundingClientRect();
            if (window.innerWidth < 1024 && (r.bottom < 80 || r.top > window.innerHeight - 80)) box.scrollIntoView({ block: 'center', behavior: 'smooth' });
        });
    });
    m.svg.addEventListener('click', function (e) { if (popI >= 0 && !(e.target.closest && e.target.closest('.ht-pin'))) closePop(); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && popI >= 0) closePop(); });

    m.setVB(m.fit(D.bbox, .04, 100));
    requestAnimationFrame(function () { m.edges.forEach(function (e) { e.on.classList.add('is-on'); e.arrow.classList.add('is-on'); }); });
})();
</script>

@push('head')
@include('trivia.style')
@include('history.style')
@endpush
@endsection
