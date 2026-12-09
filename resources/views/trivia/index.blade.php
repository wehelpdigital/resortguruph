{{-- Philippines trivia hub (/philippines-trivia), App\Http\Controllers\TriviaController.
     Hub text: database/data/trivia/_hub.json; one card per page in database/data/trivia/. --}}
@extends('layouts.public')

@php
    use App\Services\Trivia;

    $h1 = (string) ($hub['h1'] ?? 'Philippines Trivia: World Records, Rankings and Wonders');
    $metaTitle = (string) ($hub['meta_title'] ?? $h1);
    $metaDesc = (string) ($hub['meta_description'] ?? '');
    $paras = fn (string $t) => implode('', array_map(fn ($x) => '<p>' . e(trim($x)) . '</p>', array_filter(preg_split('~\n\s*\n~', trim($t)), fn ($x) => trim($x) !== '')));
    $arrow = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 5l7 7-7 7"/></svg>';

    // a photo per card (its page's hero photo, else the first credited item photo), each once
    \App\Support\GuideHtml::startPage();
    $heroImg = !empty($hub['hero_photo']) ? Trivia::photo(['photo' => $hub['hero_photo']]) : null;
    $cards = [];
    foreach ($pages as $p) {
        $img = !empty($p['hero_photo']) ? Trivia::photo(['photo' => $p['hero_photo']]) : null;
        if (!$img) foreach ($p['sections'] as $s) { foreach ($s['items'] ?? [] as $it) { if (!empty($it['photo']) && ($img = Trivia::photo($it))) break 2; } }
        $cards[] = ['p' => $p, 'img' => $img, 'count' => array_sum(array_map(fn ($s) => count($s['items'] ?? []), $p['sections']))];
    }
    $facts = [];
    foreach ($pages as $p) foreach (array_slice((array) ($p['did_you_know'] ?? []), 0, 2) as $f) $facts[] = ['text' => $f, 'url' => url(Trivia::url($p['slug'])), 'label' => $p['card_title'] ?? $p['h1']];
@endphp

@section('title', $metaTitle)
@section('meta_description', $metaDesc)
@section('canonical', $url)
@if($heroImg)
    @section('og_image', url($heroImg['src']))
@endif

@section('content')
@include('partials.page-hero', [
    'slides' => $heroImg ? [['src' => $heroImg['src'], 'alt' => $h1, 'caption' => $heroImg['credit'], 'credit_url' => $heroImg['source_url']]] : [],
    'size' => 'md',
    'crumbs' => [['Home', url('/')], ['Philippines Trivia', null]],
    'kicker' => 'Philippines trivia',
    'title' => $h1,
    'lede' => (string) ($hub['lede'] ?? $metaDesc),
    'chips' => [
        ['icon' => 'book', 'text' => count($pages) . ' lists'],
        ['icon' => 'calendar', 'sun' => true, 'text' => !empty($hub['checked']) ? 'Checked ' . $hub['checked'] : ''],
    ],
])

<div class="pk-wrap pt-10 pb-6 lg:pt-14">
    <div class="max-w-3xl tv-intro">{!! $paras((string) ($hub['intro'] ?? '')) !!}</div>

    <h2 class="pk-h2 mt-10 mb-6">The lists</h2>
    <div class="tv-hub__grid">
        @foreach($cards as $c)
            <a class="tv-card" href="{{ url(Trivia::url($c['p']['slug'])) }}">
                @if($c['img'])<span class="tv-card__img">{!! \App\Support\Img::tag($c['img']['src'], (string) ($c['p']['card_title'] ?? ''), ['sizes' => '(min-width: 1024px) 400px, (min-width: 640px) 50vw, 100vw']) !!}</span>@endif
                @if(!empty($c['p']['highlights'][0]))<span class="tv-card__big">{{ $c['p']['highlights'][0]['big'] }}</span><span class="tv-card__small">{{ $c['p']['highlights'][0]['label'] }}</span>@endif
                <span class="tv-card__name">{{ $c['p']['card_title'] ?? $c['p']['h1'] }}</span>
                <span class="tv-card__blurb">{{ $c['p']['card_blurb'] ?? '' }}</span>
                <span class="tv-card__go">{{ $c['count'] }} entries {!! $arrow !!}</span>
            </a>
        @endforeach
    </div>
</div>

@include('partials.ad-slot', ['format' => 'leaderboard', 'slot' => 'trivia-hub'])

@if($facts)
<div class="pk-wrap py-8">
    <h2 class="pk-h2">Quick facts</h2>
    <ul class="tv-facts" data-rg-masonry>
        @foreach($facts as $f)
            <li class="tv-fact">{{ $f['text'] }}<br><a href="{{ $f['url'] }}">From {{ $f['label'] }} &rarr;</a></li>
        @endforeach
    </ul>
    <script>rgMasonry(document.currentScript.previousElementSibling)</script>
</div>
@endif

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
            'itemListElement' => array_values(array_map(fn ($c, $i) => ['@type' => 'ListItem', 'position' => $i + 1, 'name' => (string) ($c['p']['card_title'] ?? $c['p']['h1']), 'url' => url(Trivia::url($c['p']['slug']))], $cards, array_keys($cards))),
        ],
        [
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => $home],
                ['@type' => 'ListItem', 'position' => 2, 'name' => 'Philippines Trivia', 'item' => $url],
            ],
        ],
    ];
    if (!empty($hub['faq'])) $graph[] = ['@type' => 'FAQPage', 'mainEntity' => array_map(fn ($f) => ['@type' => 'Question', 'name' => $f['q'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['a']]], $hub['faq'])];
    $ld = ["\x40context" => 'https://schema.org', '@graph' => $graph];
@endphp
<script type="application/ld+json">{!! json_encode($ld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>

@push('head')
@include('trivia.style')
@endpush
@endsection
