{{-- One Philippines trivia page (/philippines-trivia/{slug}), App\Http\Controllers\TriviaController.
     Content: database/data/trivia/{slug}.json (App\Services\Trivia). --}}
@extends('layouts.public')

@php
    use App\Services\Trivia;
    use App\Support\GuideHtml;

    $p = $page;
    $h1 = (string) ($p['h1'] ?? $p['card_title']);
    $metaTitle = (string) ($p['meta_title'] ?? $h1);
    if (stripos($metaTitle, 'Tourist Guide Ph') === false && mb_strlen($metaTitle) <= 41) $metaTitle .= ' | Tourist Guide Ph';
    $metaDesc = (string) ($p['meta_description'] ?? '');
    $sources = array_values($p['sources'] ?? []);
    $words = Trivia::words($p);
    $minutes = max(1, (int) round($words / 220));
    $count = array_sum(array_map(fn ($s) => count($s['items'] ?? []), $p['sections']));

    // one use per photo on the page: the hero photo first, then the cards in order
    GuideHtml::startPage();
    $hero = null;
    $heroSrc = trim((string) ($p['hero_photo'] ?? ''));
    if ($heroSrc !== '') $hero = Trivia::photo(['photo' => $heroSrc]);
    $sections = [];
    $usedAnchors = [];
    $seenLinks = [];
    $ldItems = [];
    foreach ($p['sections'] as $si => $s) {
        $items = [];
        $s['style'] = in_array($s['style'] ?? '', ['ranked', 'cards', 'list'], true) ? $s['style'] : 'cards';
        // 'list' sections are long reference lists: compact rows, no photos and no guide links
        $compact = $s['style'] === 'list';
        foreach ($s['items'] ?? [] as $it) {
            $it['anchor'] = Trivia::anchor((string) $it['name'], $usedAnchors);
            // every card keeps its own photo; the hero only uses the page's hero_photo
            $it['img'] = $compact ? null : Trivia::photo($it);
            $it['own'] = $compact ? null : Trivia::link($it);
            // each guide is linked once per page (six Makati restaurants need one Makati link)
            if ($it['own'] && isset($seenLinks[$it['own']['url']])) $it['own'] = null;
            if ($it['own']) $seenLinks[$it['own']['url']] = true;
            // one source number or a list of them (1-based, into the page's sources)
            $it['src'] = array_values(array_unique(array_filter(array_map('intval', (array) ($it['source'] ?? [])), fn ($n) => $n >= 1 && isset($sources[$n - 1]))));
            $items[] = $it;
            $ldItems[] = ['@type' => 'ListItem', 'position' => count($ldItems) + 1, 'name' => (string) $it['name'], 'url' => $url . '#' . $it['anchor']];
        }
        $s['items'] = $items;
        $sections[] = $s;
    }
    $usedIds = [];
    $sid = function (string $heading) use (&$usedIds): string {
        $id = \Illuminate\Support\Str::slug($heading) ?: 'section';
        $base = $id; $n = 2;
        while (isset($usedIds[$id])) $id = $base . '-' . $n++;
        $usedIds[$id] = true;
        return $id;
    };
    $paras = fn (string $t) => implode('', array_map(fn ($x) => '<p>' . e(trim($x)) . '</p>', array_filter(preg_split('~\n\s*\n~', trim($t)), fn ($x) => trim($x) !== '')));
    $arrow = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 5l7 7-7 7"/></svg>';
    $pin = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 21s-7-5.6-7-11.5A7 7 0 0 1 19 9.5C19 15.4 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.6"/></svg>';
    $cite = fn (array $ns) => implode('', array_map(fn ($n) => '<a class="tv-cite" href="#source-' . $n . '" aria-label="Source ' . $n . '">[' . $n . ']</a>', $ns));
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
    'slides' => $hero ? [['src' => $hero['src'], 'alt' => $h1, 'caption' => $hero['credit'], 'credit_url' => $hero['source_url']]] : [],
    'size' => 'md',
    'crumbs' => [['Home', url('/')], ['Philippines Trivia', $hubUrl], [(string) ($p['card_title'] ?? $h1), null]],
    'kicker' => 'Philippines trivia',
    'title' => $h1,
    'lede' => $metaDesc,
    'chips' => [
        ['icon' => 'calendar', 'text' => !empty($p['checked']) ? 'Checked ' . $p['checked'] : ''],
        ['icon' => 'clock', 'text' => $minutes . ' min read'],
        ['icon' => 'tag', 'sun' => true, 'text' => $count . ' entries'],
    ],
    'actions' => [['label' => 'All Philippines trivia', 'url' => $hubUrl, 'style' => 'glass']],
])

<nav class="pk-jump pk-jump--auto" data-pk-toc-box aria-label="Jump to a section"><div class="pk-jump__row max-w-7xl mx-auto" data-pk-toc></div></nav>

<div class="pk-wrap pt-10 pb-16 lg:pt-14">
    <div class="pk-grid pk-grid--narrow">
        <article class="pk-main pk-guide tv" data-pk-main>
            @if(!empty($p['highlights']))
                <div class="tv-stats not-prose">
                    @foreach(array_slice($p['highlights'], 0, 4) as $h)
                        <div class="tv-stat"><span class="tv-stat__big">{{ $h['big'] }}</span><span class="tv-stat__label">{{ $h['label'] }}</span></div>
                    @endforeach
                </div>
            @endif

            <div class="tv-intro">{!! $paras((string) ($p['intro'] ?? '')) !!}</div>

            @foreach($sections as $i => $s)
                <section class="tv-sec" id="{{ $sid((string) $s['heading']) }}">
                    <h2>{{ $s['heading'] }}</h2>
                    @if(!empty($s['intro']))<div class="tv-sec__intro">{!! $paras((string) $s['intro']) !!}</div>@endif
                    @php $clip = $s['style'] === 'list' && count($s['items']) > 20 ? 12 : 0; @endphp
                    <ol class="tv-items tv-items--{{ $s['style'] }}{{ $s['style'] === 'cards' && count($s['items']) === 1 ? ' tv-items--one' : '' }} not-prose" @if($clip) data-tv-clip @endif @if($s['style'] !== 'ranked') data-rg-masonry @endif>
                        @foreach($s['items'] as $k => $it)
                            <li class="tv-item {{ $it['img'] ? 'tv-item--photo' : '' }} {{ $clip && $k >= $clip ? 'tv-item--more' : '' }}" id="{{ $it['anchor'] }}">
                                @if($it['img'])
                                    <figure class="tv-item__img">
                                        {{-- photo_caption: what the photo shows when it is not the item itself (the town of a record, a dish named in a ranking) --}}
                                        @php $pcap = trim((string) ($it['photo_caption'] ?? '')); @endphp
                                        {!! \App\Support\Img::tag($it['img']['src'], $pcap !== '' ? $pcap : GuideHtml::placeAlt((string) $it['name'], (string) ($it['where'] ?? '')), ['sizes' => '(min-width: 1024px) 260px, (min-width: 640px) 40vw, 100vw']) !!}
                                        @if($pcap !== '' || $it['img']['credit'] !== '')<figcaption>@if($pcap !== '')<span class="tv-item__pcap">{{ $pcap }}</span>@endif{{ $it['img']['credit'] }}</figcaption>@endif
                                    </figure>
                                @endif
                                <div class="tv-item__body">
                                    <div class="tv-item__head">
                                        @if($s['style'] === 'ranked')<span class="tv-item__rank">{{ !empty($it['rank']) ? $it['rank'] : $k + 1 }}</span>@endif
                                        <h3 class="tv-item__name">{{ $it['name'] }}</h3>
                                    </div>
                                    @php $meta = array_values(array_filter([(string) ($it['where'] ?? ''), $s['style'] !== 'ranked' ? (string) ($it['rank'] ?? '') : '', (string) ($it['year'] ?? '')])); @endphp
                                    @if($meta)
                                        <p class="tv-item__meta">@if(!empty($it['where'])){!! $pin !!}@endif{{ implode(' · ', $meta) }}</p>
                                    @endif
                                    @if(!empty($it['detail']))<p class="tv-item__text">{{ $it['detail'] }} {!! $cite($it['src']) !!}</p>@elseif($it['src'])<p class="tv-item__text">{!! $cite($it['src']) !!}</p>@endif
                                    @if($it['own'])<a class="tv-item__link" href="{{ $it['own']['url'] }}">{{ $it['own']['label'] }} {!! $arrow !!}</a>@endif
                                </div>
                            </li>
                        @endforeach
                    </ol>
                    {{-- cards keep their own height (no empty space under a short card), before the first paint --}}
                    @if($s['style'] !== 'ranked')<script>rgMasonry(document.currentScript.previousElementSibling)</script>@endif
                    @if($clip)
                        <button type="button" class="tv-showall" data-tv-showall>Show all {{ count($s['items']) }} {!! $arrow !!}</button>
                    @endif
                </section>
                @if(($i === 0 && count($sections) > 1) || ($i > 0 && $i % 2 === 0 && $i < count($sections) - 1))
                    @include('partials.ad-slot', ['format' => 'inarticle', 'slot' => 'trivia-' . $i])
                @endif
            @endforeach

            @if(!empty($p['did_you_know']))
                <section class="tv-dyk not-prose" id="did-you-know">
                    <h2 class="tv-dyk__title">Did you know?</h2>
                    <ul>
                        @foreach($p['did_you_know'] as $f)
                            <li>{{ $f }}</li>
                        @endforeach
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
                    <p class="tv-sources__note">Rankings and lists change every year. We checked every entry against these pages{{ !empty($p['checked']) ? ' in ' . $p['checked'] : '' }}.</p>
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
        @include('partials.page-aside', ['shareTitle' => $h1, 'shareUrl' => $url])
    </div>
</div>

@if($others)
<section class="tv-more">
    <div class="pk-wrap">
        <div class="tv-more__head">
            <div>
                <p class="pk-eyebrow">Philippines trivia</p>
                <h2 class="pk-h2">More lists</h2>
            </div>
            <a href="{{ $hubUrl }}" class="rg-btn rg-btn--outline">All Philippines trivia</a>
        </div>
        <div class="tv-more__grid">
            @foreach($others as $o)
                <a class="tv-card" href="{{ url(Trivia::url($o['slug'])) }}">
                    @if(!empty($o['highlights'][0]))<span class="tv-card__big">{{ $o['highlights'][0]['big'] }}</span><span class="tv-card__small">{{ $o['highlights'][0]['label'] }}</span>@endif
                    <span class="tv-card__name">{{ $o['card_title'] ?? $o['h1'] }}</span>
                    <span class="tv-card__blurb">{{ $o['card_blurb'] ?? '' }}</span>
                    <span class="tv-card__go">Read the list {!! $arrow !!}</span>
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
        'articleSection' => 'Philippines trivia',
        'wordCount' => $words,
    ];
    // dates from database/data/content_dates.json (App\Support\ContentDates)
    if (!empty($p['published'])) $article['datePublished'] = date(DATE_ATOM, $p['published']);
    if (!empty($p['modified'])) $article['dateModified'] = date(DATE_ATOM, $p['modified']);
    if ($hero) $article['image'] = \App\Support\Img::object($hero['src']) ?: url($hero['src']);
    $graph = [$article, [
        '@type' => 'BreadcrumbList',
        'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => $home],
            ['@type' => 'ListItem', 'position' => 2, 'name' => 'Philippines Trivia', 'item' => $hubUrl],
            ['@type' => 'ListItem', 'position' => 3, 'name' => (string) ($p['card_title'] ?? $h1), 'item' => $url],
        ],
    ]];
    if ($ldItems) $graph[] = ['@type' => 'ItemList', 'name' => $h1, 'numberOfItems' => count($ldItems), 'itemListElement' => $ldItems];
    if (!empty($p['faq'])) {
        $graph[] = ['@type' => 'FAQPage', 'mainEntity' => array_map(fn ($f) => ['@type' => 'Question', 'name' => $f['q'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['a']]], $p['faq'])];
    }
    $ld = ["\x40context" => 'https://schema.org', '@graph' => $graph];
@endphp
<script type="application/ld+json">{!! json_encode($ld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
<script>
(function () {
    // long lists show 12 rows first; "Show all" (or a link to a later row) opens the rest
    function open(list) {
        if (!list || !list.hasAttribute('data-tv-clip')) return;
        list.removeAttribute('data-tv-clip');
        var b = list.parentNode.querySelector('[data-tv-showall]');
        if (b) b.remove();
    }
    document.querySelectorAll('[data-tv-showall]').forEach(function (b) {
        b.addEventListener('click', function () { open(b.parentNode.querySelector('[data-tv-clip]')); });
    });
    function reveal() {
        if (!location.hash || location.hash.length < 2) return;
        var el = document.getElementById(decodeURIComponent(location.hash.slice(1)));
        if (el && el.classList.contains('tv-item--more')) { open(el.closest('[data-tv-clip]')); el.scrollIntoView(); }
    }
    reveal();
    window.addEventListener('hashchange', reveal);
})();
</script>

@push('head')
@include('trivia.style')
@endpush
@endsection
