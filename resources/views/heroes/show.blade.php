{{-- One Philippine hero (/philippine-heroes/{slug}), App\Http\Controllers\HeroesController.
     Content: database/data/heroes/{slug}.json (App\Services\Heroes). The path of the person's life is a
     Trace History journey map (history/journey-script), the places to visit a numbered map with cards,
     then the historical markers about them and the history trails they appear on. --}}
@extends('layouts.public')

@php
    use App\Services\Heroes;
    use App\Services\HistoryTrails;
    use App\Services\HistoricalMarkers;
    use App\Support\GuideHtml;
    use App\Support\Img;

    $p = $page;
    $name = (string) $p['name'];
    $short = (string) ($p['short_name'] ?? $name);
    $h1 = (string) ($p['h1'] ?? $name . ': Life, Places and Markers');
    $metaTitle = (string) ($p['meta_title'] ?? $h1);
    if (stripos($metaTitle, 'Tourist Guide Ph') === false && mb_strlen($metaTitle) <= 41) $metaTitle .= ' | Tourist Guide Ph';
    $metaDesc = (string) ($p['meta_description'] ?? '');
    $sources = array_values($p['sources'] ?? []);
    $words = Heroes::words($p);
    $minutes = max(1, (int) round($words / 220));
    $years = Heroes::years($p);
    $color = (string) ($p['color'] ?? '#0f5788');

    // one use per photo on the page: the hero first, then the life stops, the places, the markers
    GuideHtml::startPage();
    $hero = Heroes::heroPhoto($p);
    $portrait = Heroes::portrait($p, true);

    // the path of the life: stops in the Philippines on the map, stops abroad in the list only
    $stops = Heroes::lifeStops($p);
    $pos = [];
    foreach ($stops as $k => $s) $pos[$s['i']] = $k;
    $edges = [];
    foreach ($stops as $k => $s) foreach ($s['from'] as $f) $edges[] = [$f, $k];
    $srcList = fn ($s) => (function (array $ns) { sort($ns); return $ns; })(array_values(array_unique(array_filter(array_map('intval', (array) ($s['source'] ?? [])), fn ($n) => $n >= 1 && isset($sources[$n - 1])))));
    $seenGuides = [];
    $guideFor = function (array $s) use (&$seenGuides) {
        $g = HistoryTrails::guide($s);
        if (!$g || isset($seenGuides[$g['url']])) return null;
        $seenGuides[$g['url']] = true;
        return $g;
    };
    $markerUrl = function (?string $q) {
        $q = trim((string) $q);
        if ($q === '' || !($m = Heroes::marker($q))) return null;
        return url(HistoricalMarkers::url($m['province'], $m['slug']));
    };
    $life = [];
    foreach ($p['life'] as $i => $s) {
        $img = Heroes::photo($s);
        $life[] = [
            's' => $s,
            'n' => $i + 1,
            'step' => $pos[$i] ?? null,
            'abroad' => Heroes::abroad($s),
            'img' => $img,
            'pictured' => !$img && Heroes::pictured($s, $hero),
            'guide' => Heroes::abroad($s) ? null : $guideFor($s),
            'marker' => $markerUrl($s['marker'] ?? null),
            'src' => $srcList($s),
        ];
    }
    $bbox = HistoryTrails::bbox($stops);
    $land = HistoryTrails::land(HistoryTrails::grow($bbox, .7, 170));
    $mapData = [
        'kind' => 'journey',
        'title' => $name . "'s life",
        'allLabel' => 'The whole life',
        'total' => count($p['life']),
        'bbox' => $bbox,
        'stops' => array_map(fn ($s) => ['x' => $s['x'], 'y' => $s['y'], 'n' => $s['n'], 'title' => $s['title'], 'name' => $s['name'], 'place' => $s['place'], 'date' => $s['date'], 'from' => $s['from']], $stops),
        'edges' => $edges,
        'labels' => $land['labels'],
    ];

    // the places to visit, numbered on their own map
    $pts = Heroes::placePoints($p);
    $places = [];
    foreach ($p['places'] as $i => $s) {
        $pimg = Heroes::photo($s);
        $places[] = [
            's' => $s,
            'i' => $i,
            'img' => $pimg,
            'pictured' => !$pimg && Heroes::pictured($s, $hero),
            'guide' => $guideFor($s),
            'marker' => $markerUrl($s['marker'] ?? null),
            'src' => $srcList($s),
        ];
    }
    // photo cards first, then the places without a photo as text cards; the map numbers follow the cards
    usort($places, fn ($a, $b) => [$a['img'] ? 0 : 1, $a['i']] <=> [$b['img'] ? 0 : 1, $b['i']]);
    $placeStops = [];
    foreach ($places as &$c) {
        $pt = $pts[$c['i']] ?? null;
        $c['no'] = $pt ? count($placeStops) : null;
        if ($pt) $placeStops[] = ['x' => $pt['x'], 'y' => $pt['y'], 'n' => count($placeStops) + 1, 'title' => $pt['name'], 'name' => $pt['name'], 'place' => ''];
    }
    unset($c);

    $markers = Heroes::markers($p);
    $trails = Heroes::trails($p);

    // the planner card opens on the province with the most places (one the planner covers)
    $plan = ['title' => 'Plan a heritage trip', 'url' => route('dashboard.trips.create', ['interest' => 'heritage'])];
    try {
        $dests = array_column(app(\App\Services\TripRecommender::class)->destinations(), 'p');
        // the planner's "In the footsteps of a hero" trip, in the province with the most of the places
        $themeProv = \App\Services\TripThemes::bestProvince('hero', $p['slug'], $dests);
        $loc = app(\App\Services\PlaceLocator::class);
        $tally = [];
        foreach (array_merge($p['places'], $p['life']) as $s) {
            if (Heroes::abroad($s)) continue;
            $pv = $loc->province((string) ($s['province'] ?? ''));
            if ($pv && in_array($pv, $dests, true)) $tally[$pv] = ($tally[$pv] ?? 0) + 1;
        }
        arsort($tally);
        $pv = array_key_first($tally);
        if ($themeProv !== null) {
            $plan['title'] = 'Plan a trip in ' . $short . "'s footsteps";
            $plan['url'] = route('dashboard.trips.create', ['hero' => $p['slug'], 'prov' => $themeProv]);
            $plan['text'] = 'Start a trip to the places of ' . $short . ' in ' . $themeProv . '. The free trip planner fits them into your days.';
        } elseif ($pv !== null) {
            $plan['url'] = route('dashboard.trips.create', ['prov' => $pv, 'interest' => 'heritage']);
            $plan['text'] = 'Visit the places of ' . $short . "'s life with the free trip planner. Start a " . $pv . ' trip with Heritage already picked.';
        } else {
            $plan['text'] = 'Pick a province and the free trip planner suggests its heritage sites, with Heritage already picked.';
        }
    } catch (\Throwable $e) {
        report($e);
        $plan = null;
    }

    $usedIds = ['life' => true, 'visit' => true, 'markers' => true, 'trails' => true, 'faq' => true, 'sources' => true, 'visiting' => true];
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
    $globe = $svg('<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18"/>');
    $flag = $svg('<path d="M5 21V4M5 4h11l-2 4 2 4H5"/>');
    $cite = fn (array $ns) => implode(' ', array_map(fn ($n) => '<a class="ht-cite" href="#source-' . $n . '" aria-label="Source ' . $n . '">[' . $n . ']</a>', $ns));
    $where = function (array $s): string {
        $parts = [(string) $s['name']];
        foreach ([(string) ($s['town'] ?? ''), (string) ($s['province'] ?? ''), Heroes::abroad($s) ? (string) $s['country'] : ''] as $part) {
            if ($part !== '' && stripos(implode(' ', $parts), $part) === false) $parts[] = $part;
        }
        return implode(', ', $parts);
    };
    $kindLabel = fn (string $k) => ucfirst(trim($k)) ?: 'Place';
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
    'slides' => $hero ? [['src' => $hero['src'], 'alt' => $hero['caption'] ?: $name, 'caption' => $hero['credit'], 'credit_url' => $hero['source_url']]] : [],
    'size' => 'md',
    'crumbs' => [['Home', url('/')], ['Philippine Heroes', $hubUrl], [$name, null]],
    'kicker' => (string) ($p['role'] ?? ($p['era'] ?? 'Philippine hero')),
    'title' => $h1,
    'lede' => $metaDesc,
    'chips' => array_values(array_filter([
        $years !== '' ? ['icon' => 'calendar', 'text' => $years] : null,
        ['icon' => 'pin', 'sun' => true, 'text' => count($p['life']) . ' stops in a life'],
        $places ? ['icon' => 'tag', 'text' => count($places) . ' places to visit'] : null,
        $markers ? ['icon' => 'book', 'text' => count($markers) . ' historical markers'] : null,
    ])),
    'actions' => array_values(array_filter([
        ['label' => 'Follow the life on the map', 'url' => '#life'],
        $places ? ['label' => 'Places to visit', 'url' => '#visit', 'style' => 'glass'] : null,
    ])),
])

<div class="ht hr" style="--ht-c: {{ $color }}" data-pk-main>
    <section class="ht-ex" id="life" aria-labelledby="life-h">
        <div class="pk-wrap">
            <div class="ht-ex__head">
                <p class="pk-eyebrow">The life · {{ $years }}</p>
                <h2 id="life-h" data-toc="The path of a life">{{ $name }}, stop by stop</h2>
                <p>Scroll through the stops and the map follows {{ $short }}'s life in the Philippines. Press Play to go through it on its own, or tap a pin to jump to its stop. @if(collect($life)->contains('abroad', true))Years abroad are in the list with a globe and stay off the map.@endif The lines join the stops in the order of events; they are not the exact routes.</p>
            </div>

            <div class="ht-ex__grid">
                <div class="ht-ex__mapcol" data-ht-mapcol>
                    @include('history.map', [
                        'land' => $land,
                        'view' => HistoryTrails::grow($bbox, .12, 60),
                        'label' => 'Map of ' . $name . "'s life, with " . count($stops) . ' numbered pins',
                        'bar' => true,
                        'fitLabel' => 'Show the whole life',
                        'fitTitle' => 'Whole life',
                    ])
                    <p class="ht-credit">Positions from OpenStreetMap. {{ HistoryTrails::map()['credit'] ?? '' }}.</p>
                </div>

                <div class="ht-list">
                    <div class="hr-profile {{ $portrait ? '' : 'hr-profile--plain' }}">
                    @if($portrait)
                        <figure class="hr-portrait">
                            {!! Img::tag($portrait['src'], $portrait['caption'], ['sizes' => '(min-width: 640px) 168px, 128px']) !!}
                            <figcaption>{{ $portrait['caption'] }}<span>@if($portrait['source_url'])<a href="{{ $portrait['source_url'] }}" target="_blank" rel="nofollow noopener">{{ $portrait['credit'] }}</a>@else{{ $portrait['credit'] }}@endif</span></figcaption>
                        </figure>
                    @endif
                    <dl class="hr-facts">
                        @if(!empty($p['born']['date']))
                            <div><dt>Born</dt><dd>{{ $p['born']['date'] }}@if(!empty($p['born']['place']))<span>{{ $p['born']['place'] }}</span>@endif</dd></div>
                        @endif
                        @if(!empty($p['died']['date']))
                            <div><dt>Died</dt><dd>{{ $p['died']['date'] }}@if(!empty($p['died']['place']))<span>{{ $p['died']['place'] }}@if(!empty($p['died']['how'])), {{ $p['died']['how'] }}@endif</span>@endif</dd></div>
                        @endif
                        @if(!empty($p['full_name']) && $p['full_name'] !== $name)
                            <div class="hr-facts__wide"><dt>Full name</dt><dd>{{ $p['full_name'] }}</dd></div>
                        @endif
                    </dl>
                    </div>
                    @if(!empty($p['highlights']))
                        <div class="ht-stats">
                            @foreach(array_slice($p['highlights'], 0, 4) as $hl)
                                <div class="ht-stat"><b>{{ $hl['big'] }}</b><span>{{ $hl['label'] }}</span></div>
                            @endforeach
                        </div>
                    @endif
                    <div class="ht-intro">{!! HistoryTrails::paras((string) ($p['intro'] ?? '')) !!}</div>

                    <ol class="ht-stops">
                        @foreach($life as $c)
                            @php $s = $c['s']; @endphp
                            <li class="ht-stop {{ $c['abroad'] ? 'hr-abroad' : '' }}" id="stop-{{ $c['n'] }}" @if($c['step'] !== null) data-ht-step="{{ $c['step'] }}" @endif>
                                @if($c['step'] !== null)
                                    <button type="button" class="ht-stop__n" data-ht-go="{{ $c['step'] }}" aria-label="Show stop {{ $c['n'] }} on the map">{{ $c['n'] }}</button>
                                @else
                                    <span class="ht-stop__n hr-stop__n--off" @if($c['abroad']) title="Abroad: not on the map" @endif>{!! $c['abroad'] ? $globe : $c['n'] !!}</span>
                                @endif
                                <article class="ht-stop__card">
                                    @if($c['img'])
                                        <figure class="ht-stop__img">
                                            {!! Img::tag($c['img']['src'], GuideHtml::placeAlt($c['img']['caption'] ?: (string) $s['name'], (string) ($s['town'] ?? '')), ['sizes' => '(min-width: 1024px) 520px, 100vw']) !!}
                                            <figcaption>@if($c['img']['caption'] !== '')<b>{{ $c['img']['caption'] }}</b>@endif{{ $c['img']['credit'] }}</figcaption>
                                        </figure>
                                    @endif
                                    <div class="ht-stop__body">
                                        @if(!empty($s['date']))<p class="ht-stop__when">{{ $s['date'] }}@if($c['abroad'])<span class="hr-abroad__tag">Abroad</span>@endif</p>@endif
                                        <h3 class="ht-stop__title">{{ $s['title'] ?? $s['name'] }}</h3>
                                        <p class="ht-stop__where">{!! $c['abroad'] ? $globe : $pin !!}<span>{{ $where($s) }}</span></p>
                                        @if($c['pictured'])<p class="ht-pictured">Pictured at the top of this page.</p>@endif
                                        <div class="ht-stop__story">{!! HistoryTrails::paras((string) ($s['story'] ?? '')) !!}</div>
                                        @if(!empty($s['today']))
                                            <div class="ht-stop__today"><b>The site today</b>{{ $s['today'] }}</div>
                                        @endif
                                        @if($c['src'] || !empty($s['approx']) || $c['guide'] || $c['marker'])
                                            <div class="ht-stop__foot">
                                                @if($c['src'])<span class="ht-cites">Sources {!! $cite($c['src']) !!}</span>@endif
                                                @if(!empty($s['approx']))<span class="ht-approx" title="The pin marks the town or the nearest place we could find, not the exact site.">{!! $pin !!}Map pin is approximate</span>@endif
                                                @if($c['marker'])<a class="ht-guide" href="{{ $c['marker'] }}">The historical marker {!! $arrow !!}</a>@endif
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

    @if($places)
        <section class="hr-visit" id="visit" aria-labelledby="visit-h">
            <div class="pk-wrap">
                <div class="hr-head">
                    <p class="pk-eyebrow">Places to visit</p>
                    <h2 class="pk-h2" id="visit-h" data-toc="Places to visit">Where to see {{ $short }}'s story today</h2>
                    <p>{{ count($places) }} places in the Philippines tied to {{ $name }}: shrines, houses, museums, monuments and the sites of the events. The numbers on the map match the cards.</p>
                </div>
                @if(count($placeStops) >= 2)
                    <div class="hi-map hr-map" data-hi-map data-land="{{ route('things-map.land', [], false) }}">
                        @include('history.map', ['land' => ['d' => '', 'labels' => []], 'view' => HistoryTrails::grow(HistoryTrails::bbox($placeStops), .3, 140), 'label' => 'Map of the places to visit', 'bar' => false, 'fitLabel' => 'Show every place', 'fitTitle' => 'Every place'])
                        <p class="ht-credit">Positions from OpenStreetMap. {{ HistoryTrails::map()['credit'] ?? '' }}.</p>
                        <script type="application/json" data-hi-stops>{!! json_encode($placeStops, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
                    </div>
                @endif
                <div class="hr-places">
                    @foreach($places as $c)
                        @php $s = $c['s']; @endphp
                        <article class="hr-place rg-card-fill {{ $c['img'] ? '' : 'hr-place--text' }}" id="place-{{ $c['i'] + 1 }}" @if($c['no'] !== null) data-hi-row="{{ $c['no'] }}" @endif>
                            @if($c['img'])
                                <div class="hr-place__img">
                                    {!! Img::tag($c['img']['src'], GuideHtml::placeAlt($c['img']['caption'] ?: (string) $s['name'], (string) ($s['town'] ?? '')), ['sizes' => '(min-width: 1024px) 380px, (min-width: 640px) 50vw, 100vw']) !!}
                                    <span class="hr-place__kind">{{ $kindLabel((string) ($s['kind'] ?? '')) }}</span>
                                    @if($c['no'] !== null)
                                        <button type="button" class="hr-place__no" data-hi-go="{{ $c['no'] }}" aria-label="Show {{ $s['name'] }} on the map">{{ $c['no'] + 1 }}</button>
                                    @endif
                                </div>
                            @endif
                            <div class="hr-place__body">
                                @if(!$c['img'])
                                    <div class="hr-place__top">
                                        @if($c['no'] !== null)<button type="button" class="hr-place__no" data-hi-go="{{ $c['no'] }}" aria-label="Show {{ $s['name'] }} on the map">{{ $c['no'] + 1 }}</button>@endif
                                        <span class="hr-place__kind">{{ $kindLabel((string) ($s['kind'] ?? '')) }}</span>
                                    </div>
                                @endif
                                <h3>{{ $s['name'] }}</h3>
                                <p class="hr-place__where">{!! $pin !!}<span>{{ implode(', ', array_filter([(string) ($s['town'] ?? ''), (string) ($s['province'] ?? '')])) }}</span></p>
                                @if(!empty($s['what']))<p>{{ $s['what'] }}</p>@endif
                                @if(!empty($s['today']))<p class="hr-place__today">{{ $s['today'] }}</p>@endif
                                @if($c['pictured'])<p class="ht-pictured">Pictured at the top of this page.</p>@endif
                                @if($c['img'])<p class="hr-place__credit">{{ $c['img']['credit'] }}</p>@endif
                                @if($c['src'] || $c['marker'] || $c['guide'])
                                    <div class="hr-place__foot">
                                        @if($c['src'])<span class="ht-cites">{!! $cite($c['src']) !!}</span>@endif
                                        @if($c['marker'])<a href="{{ $c['marker'] }}">Marker {!! $arrow !!}</a>@endif
                                        @if($c['guide'])<a href="{{ $c['guide']['url'] }}">{{ $c['guide']['label'] }} {!! $arrow !!}</a>@endif
                                    </div>
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    @if($markers)
        @php $shown = 12; @endphp
        <section class="hr-markers" id="markers" aria-labelledby="markers-h">
            <div class="pk-wrap">
                <div class="hr-head">
                    <p class="pk-eyebrow">Historical markers</p>
                    <h2 class="pk-h2" id="markers-h" data-toc="Historical markers">{{ count($markers) }} {{ count($markers) === 1 ? 'marker remembers' : 'markers remember' }} {{ $name }}</h2>
                    <p>The plaques of the National Historical Commission of the Philippines about {{ $short }} and the events of {{ $short }}'s life, oldest first. Each opens its own page with the inscription, where to find it and a map.</p>
                </div>
                <ul class="hr-mk">
                    @foreach($markers as $mi => $m)
                        @php
                            $src = is_string($m['photo'] ?? null) ? $m['photo'] : '';
                            $thumb = $src !== '' && !GuideHtml::seen($src) ? str_replace('/rg-media/markers/', '/rg-media/markers/thumbs/', $src) : '';
                            if ($thumb !== '' && !GuideHtml::usable($thumb)) $thumb = '';
                            if ($thumb !== '') GuideHtml::claim($src);
                        @endphp
                        @if($mi === $shown)
                            </ul>
                            <details class="hr-mk__more">
                                <summary>Show the other {{ count($markers) - $shown }} markers</summary>
                                <ul class="hr-mk">
                        @endif
                        <li>
                            <a class="hr-mk__card" href="{{ url(HistoricalMarkers::url($m['province'], $m['slug'])) }}">
                                @php $yr = !empty($m['date']) ? HistoricalMarkers::year($m['date']) : ''; @endphp
                                @if($thumb !== '')
                                    <span class="hr-mk__img"><img src="{{ $thumb }}" alt="" width="200" height="150" loading="lazy" decoding="async"></span>
                                @else
                                    {{-- the photo is already on the page (or there is none): the year it was installed instead --}}
                                    <span class="hr-mk__img hr-mk__img--year">{!! $flag !!}@if($yr !== '')<b>{{ $yr }}</b>@endif</span>
                                @endif
                                <span class="hr-mk__txt">
                                    <b>{{ $m['title'] ?? $m['name'] }}</b>
                                    <span>{{ HistoricalMarkers::place($m) }}@if($thumb !== '' && $yr !== '') · {{ $yr }}@endif</span>
                                </span>
                            </a>
                        </li>
                    @endforeach
                </ul>
                @if(count($markers) > $shown)
                    </details>
                @endif
                <p class="hr-mk__all"><a href="{{ url(HistoricalMarkers::url()) }}">All {{ number_format(HistoricalMarkers::count()) }} historical markers on one map {!! $arrow !!}</a></p>
            </div>
        </section>
    @endif

    <div class="pk-wrap pt-10 pb-16 lg:pt-14">
        <div class="pk-grid pk-grid--narrow">
            <article class="pk-main pk-guide ht-art">
                @foreach($p['sections'] ?? [] as $si => $sec)
                    <section class="mb-8" id="{{ $sid((string) $sec['heading']) }}">
                        <h2>{{ $sec['heading'] }}</h2>
                        <div class="ht-sec__body">{!! HistoryTrails::paras((string) ($sec['body'] ?? '')) !!}</div>
                    </section>
                    @if($si === 0 && count($p['sections']) > 2)
                        @include('partials.ad-slot', ['format' => 'inarticle', 'slot' => 'heroes-' . $si])
                    @endif
                @endforeach

                @if($trails)
                    <section class="mb-8" id="trails">
                        <h2>On our history trails</h2>
                        <div class="hr-trails not-prose">
                            @foreach($trails as $t)
                                @php $tp = $t['page']; @endphp
                                <a class="hr-trail" href="{{ url(HistoryTrails::url($tp['slug'])) }}" style="--ht-c: {{ $tp['color'] }}">
                                    <span class="hr-trail__k">{{ $tp['kind'] === 'journey' ? 'Journey' : 'Places' }} · {{ $tp['period'] ?? '' }}</span>
                                    <b>{{ $tp['card_title'] ?? $tp['h1'] }}</b>
                                    @if($t['stops'])
                                        <span class="hr-trail__stops">{{ $short }} at {{ implode(', ', array_map(fn ($st) => $st[1], array_slice($t['stops'], 0, 3))) }}@if(count($t['stops']) > 3) and {{ count($t['stops']) - 3 }} more @endif</span>
                                    @else
                                        <span class="hr-trail__stops">{{ $tp['card_blurb'] ?? '' }}</span>
                                    @endif
                                    <span class="hr-trail__go">Open the trail {!! $arrow !!}</span>
                                </a>
                            @endforeach
                        </div>
                    </section>
                @endif

                @if(!empty($p['visit_tips']))
                    <section class="mb-8" id="visiting">
                        <h2>Visiting the places</h2>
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
                        <p class="tv-sources__note">We checked every stop and place against these pages{{ !empty($p['checked']) ? ' in ' . $p['checked'] : '' }}. Where they disagree, the text says so. Map positions come from OpenStreetMap and the markers' Wikidata records; province borders from NAMRIA and PSA.</p>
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
                <p class="pk-eyebrow">Philippine heroes</p>
                <h2 class="pk-h2">More heroes and their places</h2>
            </div>
            <a href="{{ $hubUrl }}" class="rg-btn rg-btn--outline">All heroes</a>
        </div>
        <div class="ht-cards">
            @foreach(array_slice($others, 0, 6) as $o)
                @php $oimg = Heroes::heroPhoto($o); @endphp
                <a class="ht-card" href="{{ url(Heroes::url($o['slug'])) }}" style="--ht-c: {{ $o['color'] ?? '#0f5788' }}">
                    <span class="ht-card__img">
                        @if($oimg){!! Img::tag($oimg['src'], (string) ($oimg['caption'] ?: $o['name']), ['sizes' => '(min-width: 1024px) 400px, (min-width: 640px) 50vw, 100vw']) !!}@endif
                        <span class="ht-card__period">{{ Heroes::years($o) }}</span>
                    </span>
                    <span class="ht-card__body">
                        <span class="ht-card__era">{{ $o['role'] ?? ($o['era'] ?? '') }}</span>
                        <span class="ht-card__name">{{ $o['name'] }}</span>
                        <span class="ht-card__blurb">{{ $o['card_blurb'] ?? '' }}</span>
                        <span class="ht-card__go">Follow the life {!! $arrow !!}</span>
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
    $person = array_filter([
        '@type' => 'Person',
        'name' => $name,
        'alternateName' => !empty($p['full_name']) && $p['full_name'] !== $name ? (string) $p['full_name'] : null,
        'description' => (string) ($p['role'] ?? ''),
        'birthDate' => Heroes::iso($p['born']['date'] ?? null),
        'deathDate' => Heroes::iso($p['died']['date'] ?? null),
        'birthPlace' => !empty($p['born']['place']) ? ['@type' => 'Place', 'name' => (string) $p['born']['place']] : null,
        'deathPlace' => !empty($p['died']['place']) ? ['@type' => 'Place', 'name' => (string) $p['died']['place']] : null,
        'sameAs' => array_values(array_filter([
            !empty($p['wikipedia']) ? (string) $p['wikipedia'] : null,
            !empty($p['wikidata']) ? 'https://www.wikidata.org/wiki/' . $p['wikidata'] : null,
        ])) ?: null,
    ]);
    if ($portrait) {
        $person['image'] = array_filter(Img::object($portrait['src'], $portrait['caption']) + ['creditText' => $portrait['credit'], 'license' => (string) ($p['portrait']['license_url'] ?? '') ?: null]);
    }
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
        'about' => $person,
        'wordCount' => $words,
    ];
    if (!empty($p['published'])) $article['datePublished'] = date(DATE_ATOM, $p['published']);
    if (!empty($p['modified'])) $article['dateModified'] = date(DATE_ATOM, $p['modified']);
    if ($hero) $article['image'] = Img::object($hero['src']) ?: url($hero['src']);
    $ldPlaces = [];
    foreach ($places as $k => $c) {
        $s = $c['s'];
        $place = ['@type' => 'TouristAttraction', 'name' => (string) $s['name'], 'url' => $url . '#visit'];
        if (isset($s['lat'], $s['lng']) && is_numeric($s['lat']) && empty($s['approx'])) $place['geo'] = ['@type' => 'GeoCoordinates', 'latitude' => (float) $s['lat'], 'longitude' => (float) $s['lng']];
        $addr = array_filter(['addressLocality' => (string) ($s['town'] ?? ''), 'addressRegion' => (string) ($s['province'] ?? '')]);
        if ($addr) $place['address'] = ['@type' => 'PostalAddress', 'addressCountry' => 'PH'] + $addr;
        if (!empty($s['what'])) $place['description'] = \Illuminate\Support\Str::limit((string) $s['what'], 300);
        $ldPlaces[] = ['@type' => 'ListItem', 'position' => $k + 1, 'item' => $place];
    }
    $graph = [$article, [
        '@type' => 'BreadcrumbList',
        'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => $home],
            ['@type' => 'ListItem', 'position' => 2, 'name' => 'Philippine Heroes', 'item' => $hubUrl],
            ['@type' => 'ListItem', 'position' => 3, 'name' => $name, 'item' => $url],
        ],
    ]];
    if ($ldPlaces) $graph[] = ['@type' => 'ItemList', 'name' => 'Places tied to ' . $name, 'itemListOrder' => 'https://schema.org/ItemListUnordered', 'numberOfItems' => count($ldPlaces), 'itemListElement' => $ldPlaces];
    if (!empty($p['faq'])) {
        $graph[] = ['@type' => 'FAQPage', 'mainEntity' => array_map(fn ($f) => ['@type' => 'Question', 'name' => $f['q'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['a']]], $p['faq'])];
    }
    $ld = ["\x40context" => 'https://schema.org', '@graph' => $graph];
@endphp
<script type="application/ld+json">{!! json_encode($ld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>

@if($stops)
    @include('history.journey-script', ['mapData' => $mapData])
@else
    @include('history.engine')
@endif
@if(count($placeStops) >= 2)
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
        var rows = document.querySelectorAll('[data-hi-row]'), cur = -1;
        var m = HtMap(box, { stops: stops, labels: labels }, {
            pinR: 11, numbers: true, labelMin: 60,
            insets: function () { return [20, 56, 20, 20]; },
            onPin: function (i) { pick(i, false); var r = document.querySelector('[data-hi-row="' + i + '"]'); if (r) r.scrollIntoView({ block: 'nearest', behavior: 'smooth' }); },
            onFit: function () { pick(-1); m.fitTo(bb, .18, 120); }
        });
        function pick(i, fly) {
            cur = i;
            m.pins.forEach(function (p, k) { p.g.classList.toggle('is-active', k === i); p.scale = k === i ? 1.25 : 1; });
            rows.forEach(function (r) { r.classList.toggle('is-on', +r.getAttribute('data-hi-row') === i); });
            if (i < 0) { m.tag(-1, ''); m.place(); return; }
            m.pins[i].g.parentNode.appendChild(m.pins[i].g);
            m.tag(i, stops[i].name);
            if (fly) { var s = stops[i]; m.fitTo([s.x - 1, s.y - 1, s.x + 1, s.y + 1], .1, 70); }
        }
        document.querySelectorAll('[data-hi-go]').forEach(function (b) {
            b.addEventListener('click', function () {
                var i = +b.getAttribute('data-hi-go');
                pick(cur === i ? -1 : i, cur !== i);
                if (cur < 0) m.fitTo(bb, .18, 120);
                var r = box.getBoundingClientRect();
                if (r.top < 0 || r.bottom > window.innerHeight) box.scrollIntoView({ block: 'center', behavior: 'smooth' });
            });
        });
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
@include('trivia.style')
@include('history.style')
@include('heroes.style')
@endpush
@endsection
