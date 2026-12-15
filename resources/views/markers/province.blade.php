{{-- Historical markers of one province (/philippine-historical-markers/{province}), or of the markers
     abroad (outside-the-philippines). App\Http\Controllers\HistoricalMarkersController, data from
     App\Services\HistoricalMarkers. The map shows the province's markers; the list groups them by town
     (by country abroad), the ones with a write-up first. Indexed with 3+ markers or a write-up. --}}
@extends('layouts.public')

@php
    use App\Services\HistoricalMarkers as HM;
    use App\Services\HistoryTrails;
    use App\Support\GuideHtml;
    use App\Support\Img;

    $abroad = $slug === HM::ABROAD;
    $name = (string) $prov['name'];
    $n = count($markers);
    $fmt = fn (int $v) => number_format($v);
    $where = $abroad ? 'outside the Philippines' : 'in ' . $name;

    // groups: towns (countries abroad), alphabetical; in each the write-ups first, then by name
    $groups = [];
    foreach ($markers as $m) {
        $g = $abroad ? (string) ($m['country'] ?? 'Other') : ((string) ($m['town'] ?? '') ?: 'Other places');
        $groups[$g][] = $m + ['_w' => HM::written($m['qid'])];
    }
    uksort($groups, fn ($a, $b) => ($a === 'Other places') <=> ($b === 'Other places') ?: strcoll($a, $b));
    foreach ($groups as &$list) usort($list, fn ($a, $b) => ($b['_w'] !== null) <=> ($a['_w'] !== null) ?: strcoll(HM::title($a, $a['_w']), HM::title($b, $b['_w'])));
    unset($list);
    $written = array_sum(array_map(fn ($l) => count(array_filter($l, fn ($m) => $m['_w'] !== null)), $groups));

    // facts from the data
    $dated = array_values(array_filter($markers, fn ($m) => !empty($m['date'])));
    usort($dated, fn ($a, $b) => strcmp($a['date'], $b['date']));
    $oldest = $dated[0] ?? null;
    $newest = $dated ? $dated[count($dated) - 1] : null;
    $langs = array_count_values(array_map(fn ($m) => $m['inscriptions'][0]['language'] ?? '', $markers));
    unset($langs['']);
    arsort($langs);
    $langText = [];
    foreach ($langs as $l => $c) $langText[] = $fmt($c) . ' in ' . $l;
    $langLine = count($langText) > 1 ? implode(', ', array_slice($langText, 0, -1)) . ' and ' . end($langText) : ($langText[0] ?? '');
    $rizal = $abroad ? count(array_filter($markers, fn ($m) => stripos($m['name'], 'Rizal') !== false)) : 0;

    // one use per photo: the hero (a write-up's photo first), then the list thumbnails
    GuideHtml::startPage();
    $hero = null;
    $pick = array_merge(...array_values($groups));
    usort($pick, fn ($a, $b) => ($b['_w'] !== null) <=> ($a['_w'] !== null));
    foreach ($pick as $m) {
        $p = HM::photo($m, HM::title($m, $m['_w']));
        if ($p && ($p['kind'] ?? '') === 'marker' && GuideHtml::claim($p['src'])) { $hero = $p; break; }
    }

    // titles: the first of 50 to 60 characters, else the longest up to 60
    $cands = $abroad
        ? ['Philippine Historical Markers Abroad: All ' . $n . ' on One Page', 'Philippine Historical Markers Outside the Philippines', 'Philippine Historical Markers Abroad']
        : array_merge($n >= 3 ? ['Historical Markers in ' . $name . ': All ' . $n . ' on a Map', $n . ' Historical Markers in ' . $name . ', Philippines'] : [], [($n === 1 ? 'Historical Marker in ' : 'Historical Markers in ') . $name . ', Philippines', ($n === 1 ? 'Historical Marker in ' : 'Historical Markers in ') . $name]);
    $metaTitle = null;
    foreach ($cands as $c) if (mb_strlen($c) >= 50 && mb_strlen($c) <= 60) { $metaTitle = $c; break; }
    if (!$metaTitle) { $fit = array_filter($cands, fn ($c) => mb_strlen($c) <= 60); usort($fit, fn ($a, $b) => mb_strlen($b) <=> mb_strlen($a)); $metaTitle = $fit[0] ?? end($cands); }
    $h1 = $abroad ? 'Philippine Historical Markers Abroad' : ($n === 1 ? 'Historical Marker in ' : 'Historical Markers in ') . $name;
    $metaDesc = $abroad
        ? 'The ' . $n . ' Philippine historical markers that stand in other countries, ' . ($rizal ? $rizal . ' of them for José Rizal, ' : '') . 'with the inscription of each' . ($written ? ' and the stories behind them' : '') . '.'
        : ($n === 1 ? 'The historical marker in ' . $name . ', with its inscription in full' . ($written ? ', its story' : '') . ' and a map of where it stands.' : 'All ' . $n . ' historical markers in ' . $name . ' by town, with the inscription of each' . ($written ? ', the stories behind them' : '') . ' and a map of where they stand.');

    // the map (provinces at home only)
    $pins = $abroad ? [] : HM::pins($slug);
    $map = null;
    if ($pins) {
        $b = HistoryTrails::bbox(array_map(fn ($p) => ['x' => $p[0], 'y' => $p[1]], $pins));
        $view = HistoryTrails::grow($b, .2, 40);
        $map = ['view' => $view, 'land' => HistoryTrails::land(HistoryTrails::grow($b, 1, 160))];
    }

    // the other provinces of the region
    $region = (string) ($prov['region'] ?? '');
    $others = [];
    if (!$abroad) foreach (HM::byRegion()[$region] ?? [] as $s => $p) if ($s !== $slug) $others[$s] = $p;

    $pinIcon = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="3" width="14" height="13" rx="1.5"/><path d="M12 16v5M8 21h8M8.5 7.5h7M8.5 10.5h7"/></svg>';
    $hubUrl = url(HM::url());
@endphp

@section('title', $metaTitle)
@section('meta_description', $metaDesc)
@section('canonical', $url)
@unless(HM::provinceIndexable($slug))
    @section('robots', 'noindex, follow')
@endunless
@if($hero)
    @section('og_image', url($hero['src']))
@endif

@section('content')
@include('partials.page-hero', [
    'slides' => $hero ? [['src' => $hero['src'], 'alt' => $hero['alt'], 'caption' => $hero['credit'], 'credit_url' => $hero['source'] ?? '']] : [],
    'size' => 'sm',
    'crumbs' => [['Home', url('/')], ['Historical Markers', $hubUrl], [$abroad ? 'Abroad' : $name, null]],
    'kicker' => $abroad ? 'Historical markers abroad' : ($region !== '' ? $region : 'Historical markers'),
    'title' => $h1,
    'lede' => $metaDesc,
    'chips' => [
        ['icon' => 'pin', 'sun' => true, 'text' => $n . ' ' . ($n === 1 ? 'marker' : 'markers')],
        ['icon' => 'book', 'text' => $written ? $written . ' with the full story' : ''],
        ['icon' => 'calendar', 'text' => $oldest ? 'Since ' . HM::year($oldest['date']) : ''],
    ],
    'actions' => $map ? [['label' => 'See them on the map', 'url' => '#the-map'], ['label' => 'All markers', 'url' => $hubUrl, 'style' => 'glass']] : [['label' => 'All markers', 'url' => $hubUrl, 'style' => 'glass']],
])

<div class="mk">
    <div class="pk-wrap pt-10 lg:pt-12">
        <div class="max-w-3xl ht-intro">
            @if($abroad)
                <p>{{ $n }} markers of the Philippines' national historical commission stand in {{ count($groups) }} other countries{{ $rizal ? ', ' . $rizal . ' of them for José Rizal' : '' }}. The others honour other Filipinos and events tied to the Philippines, from a fifteenth-century king of Sulu who sailed to China to the arrival of Filipino plantation workers in Hawaii, and the embassy buildings in Tokyo and Washington.</p>
            @else
                <p>{{ $n === 1 ? 'One historical marker stands' : $fmt($n) . ' historical markers stand' }} in {{ $name }}{{ count($groups) > 1 ? ', in ' . count($groups) . ' towns and cities' : '' }}.@if($oldest && $newest && $oldest['qid'] !== $newest['qid']) The oldest dated marker, “{{ HM::title($oldest, HM::written($oldest['qid'])) }}”, went up in {{ HM::year($oldest['date']) }}; the newest, “{{ HM::title($newest, HM::written($newest['qid'])) }}”, in {{ HM::year($newest['date']) }}.@elseif($oldest) It went up in {{ HM::year($oldest['date']) }}.@endif</p>
            @endif
            @if($langLine !== '' && $n > 1)<p>By language, {{ $langLine }}. Each page below gives the inscription as it was cast{{ $written ? ', and the ones marked "Full story" add an English translation, the history behind the plaque and how to find it' : ', with a photo where one is free to use' }}.</p>@endif
        </div>
    </div>

    @if($map)
        @include('markers.map', [
            'id' => 'the-map',
            'land' => $map['land'],
            'pins' => $pins,
            'view' => $map['view'],
            'label' => 'Map of ' . $name . ' with ' . count($pins) . ' historical ' . (count($pins) === 1 ? 'marker' : 'markers'),
            'eyebrow' => 'The map',
            'heading' => 'Where the markers of ' . $name . ' stand',
            'lede' => 'Tap a pin for its photo and a link to its page; numbered circles hold several markers close together.',
        ])
    @endif

    <section class="pk-wrap pt-8 pb-10" aria-labelledby="list-h">
        <h2 class="pk-h2 mb-6" id="list-h">{{ $abroad ? 'The markers, by country' : ($n === 1 ? 'The marker' : 'The markers, by town') }}</h2>
        @foreach($groups as $g => $list)
            <div class="mk-town">
                <h3>{{ $g }} <span>{{ count($list) }}</span></h3>
                @php $names = array_count_values(array_map(fn ($x) => mb_strtolower(HM::title($x, $x['_w'])), $list)); @endphp
                <ul class="mk-rows">
                    @foreach($list as $m)
                        @php
                            $t = HM::title($m, $m['_w']);
                            $ph = HM::photo($m, $t);
                            if ($ph && !GuideHtml::claim($ph['src'])) $ph = null;
                            $sub = array_filter([$abroad ? ($m['town'] ?? null) : ($m['district'] ?: ($m['place'] ?? null)), HM::year($m['date']), ($names[mb_strtolower($t)] ?? 0) > 1 ? ($m['inscriptions'][0]['language'] ?? null) : null]);
                        @endphp
                        <li>
                            <a class="mk-item" href="{{ url(HM::url($slug, $m['slug'])) }}">
                                <span class="mk-item__img">@if($ph){!! Img::tag($ph['thumb'], '', ['sizes' => 'small']) !!}@else{!! $pinIcon !!}@endif</span>
                                <span class="mk-item__txt">
                                    <b>{{ $t }}</b>
                                    @if($sub)<small>{{ implode(' · ', $sub) }}</small>@endif
                                    @if($m['_w'])<span class="mk-item__w">Full story</span>@endif
                                </span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endforeach
    </section>

    @include('partials.ad-slot', ['format' => 'leaderboard', 'slot' => 'markers-province'])

    @if($others)
        <section class="pk-wrap pt-4 pb-16" aria-labelledby="more-h">
            <h2 class="pk-h2 mb-4" id="more-h">More markers in {{ $region }}</h2>
            <div class="mk-regions">
                <div class="mk-region">
                    <ul>
                        @foreach($others as $s => $p)
                            <li><a href="{{ url(HM::url($s)) }}">{{ $p['name'] }} <span>{{ $p['count'] }}</span></a></li>
                        @endforeach
                    </ul>
                </div>
            </div>
            <p class="mt-4"><a class="text-sm font-bold text-coral-600 hover:text-coral-700" href="{{ $hubUrl }}#provinces">Every province and the map of all {{ number_format(HM::count()) }} markers &rarr;</a></p>
        </section>
    @else
        <div class="pk-wrap pb-16"><a class="text-sm font-bold text-coral-600 hover:text-coral-700" href="{{ $hubUrl }}#provinces">Every province and the map of all {{ number_format(HM::count()) }} markers &rarr;</a></div>
    @endif
</div>

@php
    $sg = app(\App\Services\SchemaGenerator::class);
    $listed = [];
    foreach ($groups as $list) foreach ($list as $m) if ($m['_w']) $listed[] = ['name' => HM::title($m, $m['_w']), 'url' => url(HM::url($slug, $m['slug']))];
    $graph = [
        [
            '@type' => 'CollectionPage',
            'name' => $h1,
            'description' => $metaDesc,
            'url' => $url,
            'inLanguage' => 'en-PH',
            'isPartOf' => $sg->websiteRef(),
        ],
        [
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => url('/')],
                ['@type' => 'ListItem', 'position' => 2, 'name' => 'Historical Markers', 'item' => $hubUrl],
                ['@type' => 'ListItem', 'position' => 3, 'name' => $abroad ? 'Abroad' : $name, 'item' => $url],
            ],
        ],
    ];
    if (!$abroad) $graph[0]['about'] = ['@type' => 'AdministrativeArea', 'name' => $name === 'Metro Manila' ? 'Metro Manila' : $name . ', Philippines'];
    if ($hero) $graph[0]['image'] = HM::imageObject($hero);
    if ($listed) $graph[] = ['@type' => 'ItemList', 'name' => 'Historical markers ' . $where . ' with a write-up', 'numberOfItems' => count($listed), 'itemListElement' => array_values(array_map(fn ($it, $i) => ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $it['name'], 'url' => $it['url']], $listed, array_keys($listed)))];
    $ld = ["\x40context" => 'https://schema.org', '@graph' => $graph];
@endphp
<script type="application/ld+json">{!! json_encode($ld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@endsection
