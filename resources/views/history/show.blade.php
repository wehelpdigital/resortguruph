{{-- One Trace History trail (/trace-philippine-history/{slug}), App\Http\Controllers\HistoryTrailsController.
     Content: database/data/history/{slug}.json (App\Services\HistoryTrails). The map follows the
     stops as the reader scrolls (sticky beside them on desktop, above them on phones). --}}
@extends('layouts.public')

@php
    use App\Services\HistoryTrails;
    use App\Support\GuideHtml;
    use App\Support\Img;

    $p = $page;
    $journey = $p['kind'] === 'journey';
    $h1 = (string) ($p['h1'] ?? $p['card_title']);
    $crumb = (string) ($p['card_title'] ?? $h1);
    $metaTitle = (string) ($p['meta_title'] ?? $h1);
    if (stripos($metaTitle, 'Tourist Guide Ph') === false && mb_strlen($metaTitle) <= 41) $metaTitle .= ' | Tourist Guide Ph';
    $metaDesc = (string) ($p['meta_description'] ?? '');
    $sources = array_values($p['sources'] ?? []);
    $words = HistoryTrails::words($p);
    $minutes = max(1, (int) round($words / 220));
    $count = count($p['stops']);

    // the planner card: trail stops are planner cards ("On our history trails"), so it opens the planner on the
    // province with the most stops (2 or more, and one the planner covers) with the Heritage interest on
    $plan = ['title' => 'Plan a trip along this trail', 'url' => route('dashboard.trips.create', ['interest' => 'heritage'])];
    try {
        $dests = array_column(app(\App\Services\TripRecommender::class)->destinations(), 'p');
        $loc = app(\App\Services\PlaceLocator::class);
        $tally = [];
        foreach ($p['stops'] as $s) {
            $pv = $loc->province((string) ($s['province'] ?? ''));
            if ($pv && in_array($pv, $dests, true)) $tally[$pv] = ($tally[$pv] ?? 0) + 1;
        }
        arsort($tally);
        $pv = array_key_first($tally);
        if ($pv !== null && $tally[$pv] >= 2) {
            $plan['url'] = route('dashboard.trips.create', ['prov' => $pv, 'interest' => 'heritage']);
            $plan['text'] = 'Places on this trail show up in the free trip planner, marked with the trail. Start a ' . $pv . ' trip with Heritage already picked.';
        } else {
            $plan['text'] = 'Places on this trail show up in the free trip planner, marked with the trail. Pick a province and Heritage is already on.';
        }
    } catch (\Throwable $e) {
        report($e);
        $plan = null;
    }

    // one use per photo on the page: the hero first, then the stops in order
    GuideHtml::startPage();
    $hero = HistoryTrails::photo($p['hero_photo'] ?? null);

    $stops = HistoryTrails::mapStops($p);
    $pos = [];
    foreach ($stops as $k => $s) $pos[$s['i']] = $k;
    $edges = [];
    foreach ($stops as $k => $s) foreach ($s['from'] as $f) if (isset($pos[$f])) $edges[] = [$pos[$f], $k];

    $cards = [];
    $seenGuides = [];
    foreach (array_values($p['stops']) as $i => $s) {
        $img = HistoryTrails::photo($s['photo'] ?? null);
        $guide = HistoryTrails::guide($s);
        if ($guide && isset($seenGuides[$guide['url']])) $guide = null;
        if ($guide) $seenGuides[$guide['url']] = true;
        $cards[] = [
            's' => $s,
            'n' => $i + 1,
            'step' => $pos[$i] ?? null,
            'img' => $img,
            // the hero shows this stop's photo: say so instead of showing it twice
            'pictured' => !$img && $hero && trim((string) ($s['photo'] ?? '')) === $hero['src'],
            'guide' => $guide,
            'src' => (function (array $ns) { sort($ns); return $ns; })(array_values(array_unique(array_filter(array_map('intval', (array) ($s['source'] ?? [])), fn ($n) => $n >= 1 && isset($sources[$n - 1]))))),
        ];
    }

    $bbox = HistoryTrails::bbox($stops);
    $world = HistoryTrails::grow($bbox, .7, 170);
    $land = HistoryTrails::land($world);
    $mapData = [
        'kind' => $p['kind'],
        'title' => $crumb,
        'bbox' => $bbox,
        'stops' => array_map(fn ($s) => ['x' => $s['x'], 'y' => $s['y'], 'n' => $s['n'], 'title' => $s['title'], 'name' => $s['name'], 'place' => $s['place'], 'date' => $s['date'], 'from' => array_values(array_filter(array_map(fn ($f) => $pos[$f] ?? null, $s['from']), fn ($v) => $v !== null))], $stops),
        'edges' => $edges,
        'labels' => $land['labels'],
    ];

    $usedIds = ['the-map' => true, 'faq' => true, 'sources' => true, 'visiting' => true];
    $sid = function (string $heading) use (&$usedIds): string {
        $id = \Illuminate\Support\Str::slug($heading) ?: 'section';
        $base = $id; $n = 2;
        while (isset($usedIds[$id])) $id = $base . '-' . $n++;
        $usedIds[$id] = true;
        return $id;
    };
    $svg = fn ($d, $sw = '2.2') => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="' . $sw . '" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $d . '</svg>';
    $pin = $svg('<path d="M12 21s-7-5.6-7-11.5A7 7 0 0 1 19 9.5C19 15.4 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.6"/>');
    $arrow = $svg('<path d="M5 12h14M13 5l7 7-7 7"/>', '2.5');
    $legIcon = $svg('<path d="M3 17h18M5 17l1.5-5h11L19 17M8 12V8h8v4"/><path d="M12 8V4"/>');
    $cite = fn (array $ns) => implode(' ', array_map(fn ($n) => '<a class="ht-cite" href="#source-' . $n . '" aria-label="Source ' . $n . '">[' . $n . ']</a>', $ns));
@endphp

@section('title', $metaTitle)
@section('meta_description', $metaDesc)
@section('canonical', $url)
@section('og_type', 'article')
@if($hero)
    @section('og_image', url($hero['src']))
@endif

@section('content')
@include('partials.page-hero', [
    'slides' => $hero ? [['src' => $hero['src'], 'alt' => $hero['caption'] ?: $h1, 'caption' => $hero['credit'], 'credit_url' => $hero['source_url']]] : [],
    'size' => 'md',
    'crumbs' => [['Home', url('/')], ['Trace Philippine History', $hubUrl], [$crumb, null]],
    'kicker' => (string) ($p['era'] ?? 'Philippine history'),
    'title' => $h1,
    'lede' => $metaDesc,
    'chips' => [
        ['icon' => 'calendar', 'text' => (string) ($p['period'] ?? '')],
        ['icon' => 'pin', 'sun' => true, 'text' => $count . ($journey ? ' stops' : ' places')],
        ['icon' => 'clock', 'text' => $minutes . ' min read'],
    ],
    'actions' => [
        ['label' => $journey ? 'Follow the route' : 'See them on the map', 'url' => '#the-map'],
        ['label' => 'All history trails', 'url' => $hubUrl, 'style' => 'glass'],
    ],
])

<div class="ht" style="--ht-c: {{ $p['color'] }}" data-pk-main>
    <section class="ht-ex" id="the-map" aria-labelledby="the-map-h">
        <div class="pk-wrap">
            <div class="ht-ex__head">
                <p class="pk-eyebrow">{{ $journey ? 'The route' : 'The places' }} · {{ $p['period'] ?? '' }}</p>
                <h2 id="the-map-h" data-toc="{{ $journey ? 'The route on the map' : 'The places on the map' }}">{{ $journey ? 'Follow the route, stop by stop' : 'See the places on the map' }}</h2>
                <p>
                    @if($journey)
                        Scroll through the stops and the map follows the route. Press Play to go through it on its own, or tap a pin to jump to its stop. The lines join the stops in the order of events; they are not the exact paths.
                    @else
                        Scroll through the places and the map follows. Tap a pin to jump to its place; the numbers match the list.
                    @endif
                </p>
            </div>

            <div class="ht-ex__grid">
                <div class="ht-ex__mapcol" data-ht-mapcol>
                    @include('history.map', [
                        'land' => $land,
                        'view' => HistoryTrails::grow($bbox, .12, 60),
                        'label' => 'Map of ' . $crumb . ', with ' . count($stops) . ' numbered pins',
                        'bar' => true,
                    ])
                    <p class="ht-credit">Positions from OpenStreetMap. {{ HistoryTrails::map()['credit'] ?? '' }}.</p>
                </div>

                <div class="ht-list">
                    @if(!empty($p['highlights']))
                        <div class="ht-stats">
                            @foreach(array_slice($p['highlights'], 0, 4) as $hl)
                                <div class="ht-stat"><b>{{ $hl['big'] }}</b><span>{{ $hl['label'] }}</span></div>
                            @endforeach
                        </div>
                    @endif
                    <div class="ht-intro">{!! HistoryTrails::paras((string) ($p['intro'] ?? '')) !!}</div>

                    <ol class="ht-stops">
                        @foreach($cards as $c)
                            @php
                                $s = $c['s'];
                                // "Name, Town, Province" without repeating a part the name already has
                                $where = [(string) $s['name']];
                                foreach ([(string) ($s['town'] ?? ''), (string) ($s['province'] ?? '')] as $part) {
                                    if ($part !== '' && stripos(implode(' ', $where), $part) === false) $where[] = $part;
                                }
                            @endphp
                            <li class="ht-stop" id="stop-{{ $c['n'] }}" @if($c['step'] !== null) data-ht-step="{{ $c['step'] }}" @endif>
                                <button type="button" class="ht-stop__n" @if($c['step'] !== null) data-ht-go="{{ $c['step'] }}" @endif aria-label="Show stop {{ $c['n'] }} on the map">{{ $c['n'] }}</button>
                                <article class="ht-stop__card">
                                    @if($c['img'])
                                        <figure class="ht-stop__img">
                                            {!! Img::tag($c['img']['src'], GuideHtml::placeAlt($c['img']['caption'] ?: (string) $s['name'], (string) ($s['town'] ?? '')), ['sizes' => '(min-width: 1024px) 520px, 100vw']) !!}
                                            <figcaption>@if($c['img']['caption'] !== '')<b>{{ $c['img']['caption'] }}</b>@endif{{ $c['img']['credit'] }}</figcaption>
                                        </figure>
                                    @endif
                                    <div class="ht-stop__body">
                                        @if(!empty($s['date']))<p class="ht-stop__when">{{ $s['date'] }}</p>@endif
                                        <h3 class="ht-stop__title">{{ $s['title'] ?? $s['name'] }}</h3>
                                        <p class="ht-stop__where">{!! $pin !!}<span>{{ implode(', ', $where) }}</span></p>
                                        @if($c['pictured'])<p class="ht-pictured">Pictured at the top of this page.</p>@endif
                                        @if($journey && !empty($s['leg']))
                                            <p class="ht-stop__leg">{!! $legIcon !!}<span><b>On the way here.</b> {{ $s['leg'] }}</span></p>
                                        @endif
                                        <div class="ht-stop__story">{!! HistoryTrails::paras((string) ($s['story'] ?? '')) !!}</div>
                                        @if(!empty($s['today']))
                                            <div class="ht-stop__today"><b>The site today</b>{{ $s['today'] }}</div>
                                        @endif
                                        @if(!empty($s['people']))
                                            <ul class="ht-people" aria-label="People">
                                                @foreach($s['people'] as $person)<li>{{ $person }}</li>@endforeach
                                            </ul>
                                        @endif
                                        @if($c['src'] || !empty($s['approx']) || $c['guide'])
                                            <div class="ht-stop__foot">
                                                @if($c['src'])<span class="ht-cites">Sources {!! $cite($c['src']) !!}</span>@endif
                                                @if(!empty($s['approx']))<span class="ht-approx" title="The pin marks the town or the nearest place we could find, not the exact site.">{!! $pin !!}Map pin is approximate</span>@endif
                                                @if($c['guide'])<a class="ht-guide" href="{{ $c['guide']['url'] }}">{{ $c['guide']['label'] }} {!! $arrow !!}</a>@endif
                                            </div>
                                        @endif
                                    </div>
                                </article>
                            </li>
                        @endforeach
                    </ol>
                    <p class="ht-ex__credit">Positions from OpenStreetMap. {{ HistoryTrails::map()['credit'] ?? '' }}.</p>
                </div>
            </div>
        </div>
    </section>

    <div class="pk-wrap pt-10 pb-16 lg:pt-14">
        <div class="pk-grid pk-grid--narrow">
            <article class="pk-main pk-guide ht-art">
                @foreach($p['sections'] ?? [] as $si => $sec)
                    <section class="mb-8" id="{{ $sid((string) $sec['heading']) }}">
                        <h2>{{ $sec['heading'] }}</h2>
                        <div class="ht-sec__body">{!! HistoryTrails::paras((string) ($sec['body'] ?? '')) !!}</div>
                    </section>
                    @if($si === 0 && count($p['sections']) > 2)
                        @include('partials.ad-slot', ['format' => 'inarticle', 'slot' => 'history-' . $si])
                    @endif
                @endforeach

                @if(!empty($p['visit_tips']))
                    <section class="mb-8" id="visiting">
                        <h2>Visiting the sites</h2>
                        <ul class="ht-tips not-prose">
                            @foreach($p['visit_tips'] as $tip)<li>{{ $tip }}</li>@endforeach
                        </ul>
                    </section>
                @endif

                @if(!empty($p['faq']))
                    <section class="my-8" id="faq">
                        <h2>Questions people ask</h2>
                        <div class="tv-faq not-prose">
                            @foreach($p['faq'] as $fi => $f)
                                <details class="tv-faq__item" @if($fi === 0) open @endif>
                                    <summary><h3>{{ $f['q'] }}</h3><span class="tv-faq__icon" aria-hidden="true"></span></summary>
                                    <div class="tv-faq__a">{{ $f['a'] }}</div>
                                </details>
                            @endforeach
                        </div>
                    </section>
                @endif

                @if($sources)
                    <section class="tv-sources" id="sources">
                        <h2 class="rg-keep">Sources</h2>
                        <p class="tv-sources__note">We checked every stop against these pages{{ !empty($p['checked']) ? ' in ' . $p['checked'] : '' }}. Where they disagree, the text says so. Map positions come from OpenStreetMap; province borders from NAMRIA and PSA.</p>
                        <ol>
                            @foreach($sources as $n => $src)
                                <li id="source-{{ $n + 1 }}"><a href="{{ $src['url'] }}" target="_blank" rel="nofollow noopener">{{ $src['title'] ?? $src['url'] }}</a>@if(!empty($src['publisher']))<span>, {{ $src['publisher'] }}</span>@endif</li>
                            @endforeach
                        </ol>
                    </section>
                @endif

                <div class="xl:hidden mt-10">
                    @include('partials.social-share', ['url' => $url, 'title' => $h1])
                </div>
            </article>
            @include('partials.page-aside', ['shareTitle' => $h1, 'shareUrl' => $url, 'plan' => $plan])
        </div>
    </div>
</div>

@if($others)
<section class="ht-more">
    <div class="pk-wrap">
        <div class="ht-more__head">
            <div>
                <p class="pk-eyebrow">Trace Philippine History</p>
                <h2 class="pk-h2">More history trails</h2>
            </div>
            <a href="{{ $hubUrl }}" class="rg-btn rg-btn--outline">All history trails</a>
        </div>
        <div class="ht-cards">
            @foreach(array_slice($others, 0, 6) as $o)
                @php $oimg = HistoryTrails::photo($o['hero_photo'] ?? null); @endphp
                <a class="ht-card" href="{{ url(HistoryTrails::url($o['slug'])) }}" style="--ht-c: {{ $o['color'] }}">
                    <span class="ht-card__img">
                        @if($oimg){!! Img::tag($oimg['src'], (string) ($oimg['caption'] ?: $o['card_title']), ['sizes' => '(min-width: 1024px) 400px, (min-width: 640px) 50vw, 100vw']) !!}@endif
                        <span class="ht-card__period">{{ $o['period'] ?? '' }}</span>
                    </span>
                    <span class="ht-card__body">
                        <span class="ht-card__era">{{ $o['kind'] === 'journey' ? 'Journey · ' . count($o['stops']) . ' stops' : count($o['stops']) . ' places' }}</span>
                        <span class="ht-card__name">{{ $o['card_title'] ?? $o['h1'] }}</span>
                        <span class="ht-card__blurb">{{ $o['card_blurb'] ?? '' }}</span>
                        <span class="ht-card__go">Open the map {!! $arrow !!}</span>
                    </span>
                </a>
            @endforeach
        </div>
    </div>
</section>
@endif

@php
    $home = url('/');
    $sg = app(\App\Services\SchemaGenerator::class);
    $org = $sg->publisher();
    $article = [
        '@type' => 'Article',
        'headline' => \Illuminate\Support\Str::limit($h1, 110, ''),
        'description' => $metaDesc,
        'url' => $url,
        'mainEntityOfPage' => ['@type' => 'WebPage', '@id' => $url],
        'inLanguage' => 'en-PH',
        'author' => $org,
        'publisher' => $org,
        'isPartOf' => $sg->websiteRef(),
        'articleSection' => 'Philippine history',
        'wordCount' => $words,
    ];
    if (!empty($p['era'])) $article['about'] = ['@type' => 'Thing', 'name' => (string) $p['era']];
    // the years the trail covers, as an ISO 8601 interval ("1898 to 1946" -> 1898/1946, "April 1942" -> 1942-04,
    // "1899 to the present" -> 1899/..); periods without a year ("Prehistory to 1521") are left out
    $period = trim((string) ($p['period'] ?? ''));
    $isoYear = function (string $t): ?string {
        $t = trim($t);
        if (preg_match('~^(\d{4})$~', $t, $m)) return $m[1];
        if (preg_match('~^(January|February|March|April|May|June|July|August|September|October|November|December) (\d{4})$~', $t, $m)) return $m[2] . '-' . sprintf('%02d', (int) date('n', strtotime($m[1] . ' 1 2000')));
        if (preg_match('~^the present$~i', $t)) return '..';
        return null;
    };
    $ends = array_map($isoYear, explode(' to ', $period, 2));
    if ($period !== '' && !in_array(null, $ends, true) && $ends[0] !== '..') $article['temporalCoverage'] = implode('/', $ends);
    if (!empty($p['published'])) $article['datePublished'] = date(DATE_ATOM, $p['published']);
    if (!empty($p['modified'])) $article['dateModified'] = date(DATE_ATOM, $p['modified']);
    if ($hero) $article['image'] = Img::object($hero['src']) ?: url($hero['src']);
    $ldStops = [];
    foreach ($cards as $c) {
        $s = $c['s'];
        $place = ['@type' => 'Place', 'name' => (string) $s['name'], 'url' => $url . '#stop-' . $c['n']];
        if (isset($s['lat'], $s['lng']) && empty($s['approx'])) $place['geo'] = ['@type' => 'GeoCoordinates', 'latitude' => (float) $s['lat'], 'longitude' => (float) $s['lng']];
        $addr = array_filter(['addressLocality' => (string) ($s['town'] ?? ''), 'addressRegion' => (string) ($s['province'] ?? '')]);
        if ($addr) $place['address'] = ['@type' => 'PostalAddress', 'addressCountry' => 'PH'] + $addr;
        if (!empty($s['story'])) $place['description'] = \Illuminate\Support\Str::limit((string) $s['story'], 300);
        $ldStops[] = ['@type' => 'ListItem', 'position' => $c['n'], 'item' => $place];
    }
    $graph = [$article, [
        '@type' => 'BreadcrumbList',
        'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => $home],
            ['@type' => 'ListItem', 'position' => 2, 'name' => 'Trace Philippine History', 'item' => $hubUrl],
            ['@type' => 'ListItem', 'position' => 3, 'name' => $crumb, 'item' => $url],
        ],
    ], ['@type' => 'ItemList', 'name' => $h1, 'itemListOrder' => $journey ? 'https://schema.org/ItemListOrderAscending' : 'https://schema.org/ItemListUnordered', 'numberOfItems' => count($ldStops), 'itemListElement' => $ldStops]];
    if (!empty($p['faq'])) {
        $graph[] = ['@type' => 'FAQPage', 'mainEntity' => array_map(fn ($f) => ['@type' => 'Question', 'name' => $f['q'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['a']]], $p['faq'])];
    }
    $ld = ["\x40context" => 'https://schema.org', '@graph' => $graph];
@endphp
<script type="application/ld+json">{!! json_encode($ld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>

@include('history.engine')
<script>
(function () {
    var D = @json($mapData);
    var box = document.querySelector('[data-ht-map]'), mapcol = document.querySelector('[data-ht-mapcol]');
    if (!box || !window.HtMap || !D.stops.length) return;
    var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var journey = D.kind === 'journey', N = D.stops.length;
    var cards = [].slice.call(document.querySelectorAll('[data-ht-step]'));
    var list = document.querySelector('.ht-list');
    var bar = box.querySelector('.ht-bar'), kEl = box.querySelector('[data-ht-k]'), tEl = box.querySelector('[data-ht-t]');
    var playBtn = box.querySelector('[data-ht-play]'), playLabel = box.querySelector('[data-ht-playlabel]');
    var prevBtn = box.querySelector('[data-ht-prev]'), nextBtn = box.querySelector('[data-ht-next]');
    var active = -2, auto = false, autoT = 0, playing = false, playT = 0;

    var m = HtMap(box, D, {
        pinR: 12, numbers: true,
        insets: function () { return [34, 60, (bar ? bar.offsetHeight : 0) + 34, 26]; },
        onPin: function (i) { stopPlay(); go(i); },
        onUser: stopPlay,
        onFit: function () { stopPlay(); go(-1); }
    });

    function camera(i, ms) {
        if (i < 0) { m.fitTo(D.bbox, .1, journey ? 30 : 80, ms); return; }
        var s = D.stops[i], pts = [s];
        if (journey) s.from.forEach(function (f) { pts.push(D.stops[f]); });
        var b = [Infinity, Infinity, -Infinity, -Infinity];
        pts.forEach(function (q) { b = [Math.min(b[0], q.x), Math.min(b[1], q.y), Math.max(b[2], q.x), Math.max(b[3], q.y)]; });
        m.fitTo(b, journey ? .32 : .25, journey ? (pts.length > 1 ? 10 : 26) : 90, ms);
    }
    function activate(i, ms) {
        if (i === active) return;
        var back = i < active;
        active = i;
        m.pins.forEach(function (p, k) {
            p.g.classList.toggle('is-active', k === i);
            p.g.classList.toggle('is-future', journey && i >= 0 && k > i);
            p.scale = k === i ? 1.3 : 1;
        });
        if (i >= 0) m.pins[i].g.parentNode.appendChild(m.pins[i].g);
        m.edges.forEach(function (e, k) {
            var on = journey && (i < 0 || e.b <= i);
            e.on.style.transitionDelay = i < 0 && on && !back ? (k * 0.09).toFixed(2) + 's' : '0s';
            e.on.classList.toggle('is-on', on);
            e.arrow.classList.toggle('is-on', on);
        });
        m.tag(i, i >= 0 ? D.stops[i].name : '');
        cards.forEach(function (c, k) { c.classList.toggle('is-active', k === i); });
        if (kEl) kEl.textContent = i < 0 ? (journey ? 'The whole route' : 'All the places') + ' · ' + N + ' stops' : 'Stop ' + (i + 1) + ' of ' + N + (D.stops[i].date ? ' · ' + D.stops[i].date : '');
        if (tEl) tEl.textContent = i < 0 ? D.title : D.stops[i].title;
        if (prevBtn) prevBtn.disabled = i < 0;
        if (nextBtn) nextBtn.disabled = i >= N - 1;
        camera(i, ms);
    }

    // the stop whose card has crossed the focus line is the active one (above all cards: the whole trail)
    function phone() { return window.innerWidth < 1024; }
    function focusLine() {
        if (phone()) { var r = mapcol.getBoundingClientRect(); return Math.max(r.bottom, 0) + (window.innerHeight - Math.max(r.bottom, 0)) * .3; }
        return window.innerHeight * .42;
    }
    function sync() {
        var fl = focusLine(), cur = -1;
        for (var k = 0; k < cards.length; k++) { if (cards[k].getBoundingClientRect().top <= fl) cur = k; else break; }
        activate(cur);
    }
    var ticking = false;
    window.addEventListener('scroll', function () {
        if (auto) { clearTimeout(autoT); autoT = setTimeout(function () { auto = false; }, 200); return; }
        if (!ticking) { ticking = true; requestAnimationFrame(function () { ticking = false; sync(); }); }
    }, { passive: true });

    function topOffset() {
        var top = parseFloat(getComputedStyle(mapcol).top) || 70;
        return phone() ? top + mapcol.offsetHeight + 14 : top + 8;
    }
    function go(i) {
        i = Math.max(-1, Math.min(N - 1, i));
        activate(i);
        var target = i < 0 ? list : cards[i];
        var y = target.getBoundingClientRect().top + window.pageYOffset - topOffset();
        if (Math.abs(y - window.pageYOffset) < 4) return;
        auto = true; clearTimeout(autoT);
        autoT = setTimeout(function () { auto = false; }, 700);
        window.scrollTo({ top: y, behavior: reduce ? 'auto' : 'smooth' });
    }

    function stopPlay() {
        if (!playing) return;
        playing = false; clearTimeout(playT);
        if (playBtn) { playBtn.classList.remove('is-playing'); playBtn.setAttribute('aria-label', 'Play the trail'); }
        if (playLabel) playLabel.textContent = 'Play';
    }
    function schedule() {
        clearTimeout(playT);
        playT = setTimeout(function () {
            if (!playing) return;
            if (active >= N - 1) { stopPlay(); return; }
            go(active + 1); schedule();
        }, 5200);
    }
    if (playBtn) playBtn.addEventListener('click', function () {
        if (playing) { stopPlay(); return; }
        playing = true;
        playBtn.classList.add('is-playing'); playBtn.setAttribute('aria-label', 'Pause');
        if (playLabel) playLabel.textContent = 'Pause';
        go(active >= N - 1 ? 0 : active + 1);
        schedule();
    });
    if (prevBtn) prevBtn.addEventListener('click', function () { stopPlay(); go(active - 1); });
    if (nextBtn) nextBtn.addEventListener('click', function () { stopPlay(); go(active + 1); });
    document.querySelectorAll('[data-ht-go]').forEach(function (b) { b.addEventListener('click', function () { stopPlay(); go(+b.getAttribute('data-ht-go')); }); });
    ['wheel', 'touchstart', 'keydown'].forEach(function (ev) {
        window.addEventListener(ev, function (e) { if (playing && !(e.target && e.target.closest && e.target.closest('[data-ht-ctl]'))) stopPlay(); }, { passive: true });
    });

    // first view: the whole trail, the route drawing itself in
    m.setVB(m.fit(D.bbox, .1, journey ? 30 : 80));
    requestAnimationFrame(function () { sync(); if (active === -2) activate(-1, 0); });
})();
</script>

@push('head')
@include('trivia.style')
@include('history.style')
@endpush
@endsection
