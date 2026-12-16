{{-- Historical markers hub (/philippine-historical-markers), App\Http\Controllers\HistoricalMarkersController.
     Data: database/data/markers (App\Services\HistoricalMarkers, tools/markers). Every marker is on one
     map (pins fetched when the map nears the screen); the researched ones are cards; the provinces
     are listed by region. --}}
@extends('layouts.public')

@php
    use App\Services\HistoricalMarkers as HM;
    use App\Support\GuideHtml;
    use App\Support\Img;

    $all = HM::all();
    $provs = HM::provinces();
    $count = HM::count();
    $abroad = (int) ($provs[HM::ABROAD]['count'] ?? 0);
    $home = $count - $abroad;
    $provCount = count(array_filter(array_keys($provs), fn ($k) => $k !== HM::ABROAD));
    $years = array_filter(array_map(fn ($m) => (int) HM::year($m['date']), $all));
    $first = $years ? min($years) : null;
    $last = $years ? max($years) : null;
    $langs = array_count_values(array_filter(array_column($all, 'lang')));
    $fil = (int) ($langs['tl'] ?? 0);
    $eng = (int) ($langs['en'] ?? 0);
    $other = array_sum($langs) - $fil - $eng;
    $fmt = fn (int $n) => number_format($n);

    $h1 = 'Philippine Historical Markers';
    $metaTitle = 'Philippine Historical Markers: Map of All ' . $fmt($count) . ' Markers';
    $metaDesc = 'Every historical marker of the Philippines on one map: ' . $fmt($count) . ' plaques with their inscriptions, photos and stories, by region, province and town.';
    $arrow = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 5l7 7-7 7"/></svg>';

    // one use per photo on the page: the hero (a marker that has no write-up yet), then the cards
    GuideHtml::startPage();
    $writtenIds = HM::writtenIds();
    $hero = null;
    foreach ($all as $m) if ($m['qid'] === HM::HUB_HERO && ($full = HM::find($m['province'], $m['slug'])) && ($p = HM::photo($full)) && GuideHtml::claim($p['src'])) $hero = $p + ['m' => $full];
    if (!$hero) foreach ($all as $m) {
        if (isset($writtenIds[$m['qid']]) || empty($m['photo'])) continue;
        $full = HM::find($m['province'], $m['slug']);
        if ($full && ($p = HM::photo($full)) && ($p['kind'] ?? '') === 'marker' && GuideHtml::claim($p['src'])) { $hero = $p + ['m' => $full]; break; }
    }

    // the researched markers, newest write-up first; a card needs its own photo (claimed only for
    // the cards shown, so the header menus can still use the photos of the others)
    $cards = [];
    foreach ($all as $m) {
        if (!isset($writtenIds[$m['qid']])) continue;
        $w = HM::written($m['qid']);
        $full = $w ? HM::find($m['province'], $m['slug']) : null;
        if (!$full) continue;
        $p = HM::photo($full, HM::title($full, $w));
        if (!$p || !GuideHtml::usable($p['src']) || GuideHtml::seen($p['src'])) continue;
        $cards[] = ['m' => $full, 'w' => $w, 'img' => $p, 'url' => url(HM::url($m['province'], $m['slug']))];
    }
    usort($cards, fn ($a, $b) => ($b['w']['modified'] ?? 0) <=> ($a['w']['modified'] ?? 0) ?: strcmp($a['m']['name'], $b['m']['name']));
    $writtenCount = count($writtenIds);
    $shownCards = [];
    foreach ($cards as $c) {
        if (count($shownCards) >= 12) break;
        if (GuideHtml::claim($c['img']['src'])) $shownCards[] = $c;
    }
    $groups = HM::byRegion();
@endphp

@section('title', $metaTitle)
@section('meta_description', $metaDesc)
@section('canonical', $url)
@if($hero)
    @section('og_image', url($hero['src']))
@endif

@section('content')
@include('partials.page-hero', [
    'slides' => $hero ? [['src' => $hero['src'], 'alt' => $hero['alt'], 'caption' => $hero['credit'], 'credit_url' => $hero['source'] ?? '']] : [],
    'size' => 'md',
    'crumbs' => [['Home', url('/')], ['Historical Markers', null]],
    'kicker' => 'History on the map',
    'title' => $h1,
    'lede' => 'Every marker of the Philippines\' national historical commission that Wikidata maps, ' . $fmt($count) . ' in all, with the words cast on each plaque and the story behind it.',
    'chips' => [
        ['icon' => 'pin', 'sun' => true, 'text' => $fmt($count) . ' markers'],
        ['icon' => 'book', 'text' => $provCount . ' provinces and cities'],
        ['icon' => 'calendar', 'text' => $first ? 'Since ' . $first : ''],
    ],
    'actions' => [['label' => 'Explore the map', 'url' => '#the-map'], ['label' => 'Browse by province', 'url' => '#provinces', 'style' => 'glass']],
])

<div class="mk">
    <div class="pk-wrap pt-10 lg:pt-14">
        <div class="max-w-3xl ht-intro">
            <p>Historical markers are the metal plaques that the National Historical Commission of the Philippines (the National Historical Institute until 2010, and the committees before it) puts up where something worth remembering happened, or where someone worth remembering was born, worked or is buried. Most carry a short text: a date, a few names, and why the place matters.</p>
            <p>This map has {{ $fmt($home) }} of them in the Philippines and {{ $abroad }} in other countries, most of those for José Rizal. The oldest dated marker here went up in {{ $first }}, the newest in {{ $last }}. {{ $fmt($fil) }} are written in Filipino, {{ $fmt($eng) }} in English and {{ $other }} in Spanish, French, German or another language.</p>
            <p>Every marker has its own page with the inscription as it was cast and a photo where one is free to use. @if($writtenCount) {{ $writtenCount === 1 ? 'One marker so far has' : $fmt($writtenCount) . ' markers so far have' }} a full write-up as well: an English translation, the story behind the plaque and how to find it, checked against at least two sources. @else We are writing up the story behind each plaque, checked against at least two sources, and adding them as they are done. @endif</p>
        </div>
    </div>

    @include('markers.map', [
        'id' => 'the-map',
        'land' => null,
        'pins' => null,
        'pinsUrl' => route('markers.pins', [], false),
        'view' => [80, 60, 1000, 1700],
        'label' => 'Map of the Philippines with ' . $fmt($home) . ' historical markers',
        'eyebrow' => $fmt($home) . ' markers in the Philippines',
        'heading' => 'Every marker on one map',
        'lede' => 'Zoom in to split the numbered circles into single markers, or search for a hero, a church or a town. Coral pins have a full write-up; tap any pin for its photo and a link to its page.',
    ])

    @if($shownCards)
        <section class="pk-wrap pt-8 pb-4" aria-labelledby="written-h">
            <p class="pk-eyebrow">{{ $writtenCount === 1 ? 'One write-up' : $fmt($writtenCount) . ' write-ups' }}, and more on the way</p>
            <h2 class="pk-h2 mt-1 mb-6" id="written-h">Markers with the full story</h2>
            <div class="mk-cards">
                @foreach($shownCards as $c)
                    <a class="mk-card" href="{{ $c['url'] }}">
                        <span class="mk-card__img">{!! Img::tag($c['img']['src'], $c['img']['alt'], ['sizes' => 'card']) !!}</span>
                        <span class="mk-card__body">
                            <span class="mk-card__kicker">{{ HM::place($c['m']) }}@if(HM::year($c['m']['date'])) · {{ HM::year($c['m']['date']) }}@endif</span>
                            <span class="mk-card__name">{{ HM::title($c['m'], $c['w']) }}</span>
                            @if($c['w']['summary'] !== '')<span class="mk-card__blurb">{{ $c['w']['summary'] }}</span>@endif
                        </span>
                    </a>
                @endforeach
            </div>
            @if(count($cards) > count($shownCards))
                <p class="mt-5 text-sm text-slate-600">The rest are on the map above (the coral pins) and on their province pages below.</p>
            @endif
        </section>
    @endif

    @include('partials.ad-slot', ['format' => 'leaderboard', 'slot' => 'markers-hub'])

    <section class="pk-wrap pt-8 pb-10" id="provinces" aria-labelledby="provinces-h" style="scroll-margin-top: var(--rg-header-h, 76px)">
        <p class="pk-eyebrow">By region, north to south</p>
        <h2 class="pk-h2 mt-1 mb-6" id="provinces-h">Browse the markers by province</h2>
        <div class="mk-regions">
            @foreach($groups as $region => $list)
                <div class="mk-region">
                    <h3>{{ $region }}</h3>
                    <ul>
                        @foreach($list as $slug => $p)
                            <li><a href="{{ url(HM::url($slug)) }}">{{ $slug === HM::ABROAD ? 'Markers abroad' : $p['name'] }} <span>{{ $p['count'] }}</span></a></li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </div>
    </section>

    <section class="pk-wrap pb-16" aria-labelledby="about-h">
        <div class="max-w-3xl">
            <h2 class="pk-h2 mb-3" id="about-h">About this list</h2>
            <div class="ht-intro mk-note">
                <p>The markers, their positions, dates and inscriptions come from Wikidata (free to reuse under CC0), where volunteers keep the list that the Encyclopedia of Philippine Heritage, a program of the Wiki Society of the Philippines, maps. Markers recorded as removed or lost are left out.</p>
                <p>Inscriptions are given as they were cast, spelling included. Photos come from Wikimedia Commons under free licences and are credited on each marker's page. The write-ups are our own, checked against the sources listed on each page. If a marker is missing, has moved or reads differently on the ground, the place to fix it is its Wikidata entry, linked from its page.</p>
            </div>
        </div>
    </section>
</div>

@php
    $sg = app(\App\Services\SchemaGenerator::class);
    $items = [];
    foreach ($groups as $list) foreach ($list as $slug => $p) {
        if (HM::provinceIndexable($slug)) $items[] = ['name' => $slug === HM::ABROAD ? 'Philippine historical markers abroad' : 'Historical markers in ' . $p['name'], 'url' => url(HM::url($slug))];
    }
    $graph = [
        [
            '@type' => 'CollectionPage',
            'name' => $h1,
            'description' => $metaDesc,
            'url' => $url,
            'inLanguage' => 'en-PH',
            'isPartOf' => $sg->websiteRef(),
            'publisher' => $sg->publisher(),
        ],
        [
            '@type' => 'ItemList',
            'name' => 'Historical markers by province',
            'numberOfItems' => count($items),
            'itemListElement' => array_values(array_map(fn ($it, $i) => ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $it['name'], 'url' => $it['url']], $items, array_keys($items))),
        ],
        [
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => url('/')],
                ['@type' => 'ListItem', 'position' => 2, 'name' => 'Historical Markers', 'item' => $url],
            ],
        ],
    ];
    if ($hero) $graph[0]['image'] = HM::imageObject($hero);
    $ld = ["\x40context" => 'https://schema.org', '@graph' => $graph];
@endphp
<script type="application/ld+json">{!! json_encode($ld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@endsection
