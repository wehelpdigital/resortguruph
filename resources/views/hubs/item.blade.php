{{-- One hub item page (/{hub path}/{item slug}), App\Http\Controllers\HubItemController.
     Written items (database/data/hub_items/{hub}.json) are indexable; the others get the
     short description and photos, marked noindex,follow. --}}
@extends('layouts.public')

@php
    $name = (string) $item['name'];
    $c = $content ?? [];
    $catLabel = (string) ($category['label'] ?? '');
    $where = trim((string) ($item['where'] ?? ''));
    $short = trim((string) ($item['description'] ?? '')) ?: trim((string) ($item['note'] ?? ''));
    $note = trim((string) ($item['note'] ?? ''));
    $h1 = $written && !empty($c['title']) ? $c['title'] : $name;
    $suffix = ['foods' => 'Filipino dish guide', 'buys' => 'Philippine pasalubong guide', 'activities' => 'things to do in the Philippines', 'cultures' => 'peoples of the Philippines'][$hub] ?? 'Philippines guide';
    $metaTitle = $written && !empty($c['meta_title']) ? $c['meta_title'] : $name . ', ' . $suffix;
    // the brand only when the title still fits in 60 characters
    if (stripos($metaTitle, 'Tourist Guide Ph') === false && mb_strlen($metaTitle) <= 41) $metaTitle .= ' | Tourist Guide Ph';
    $metaDesc = $written && !empty($c['meta_description']) ? $c['meta_description'] : \Illuminate\Support\Str::limit($short !== '' ? $short : $name . ' in the ' . $cfg['label'] . ' guide.', 155, '');
    $credited = array_values(array_filter($photos, fn ($p) => $p['licensed']));
    $ogImage = $credited[0]['src'] ?? '';

    // body text: paragraphs split by blank lines, "- " lines become a list ("Term: text" gets a bold term)
    $fmt = function (string $text): string {
        $html = '';
        foreach (preg_split('~\n\s*\n~', trim($text)) as $block) {
            $lines = array_values(array_filter(array_map('trim', explode("\n", $block)), fn ($l) => $l !== ''));
            $para = []; $items = [];
            foreach ($lines as $l) {
                if (preg_match('~^[-*]\s+(.+)$~u', $l, $m)) $items[] = $m[1];
                elseif ($items) $items[count($items) - 1] .= ' ' . $l;
                else $para[] = $l;
            }
            if ($para) $html .= '<p>' . e(implode(' ', $para)) . '</p>';
            if ($items) {
                $html .= '<ul class="hi-list">';
                foreach ($items as $li) {
                    $html .= preg_match('~^([^:]{2,48}):\s+(.+)$~u', $li, $m)
                        ? '<li><strong>' . e($m[1]) . ':</strong> ' . e($m[2]) . '</li>'
                        : '<li>' . e($li) . '</li>';
                }
                $html .= '</ul>';
            }
        }
        return $html;
    };

    $words = 0;
    if ($written) {
        $words = str_word_count(strip_tags($c['intro'] . ' ' . implode(' ', array_column($c['sections'], 'body')) . ' ' . implode(' ', array_column($c['where'], 'note')) . ' ' . implode(' ', $c['tips']) . ' ' . implode(' ', array_map(fn ($f) => $f['q'] . ' ' . $f['a'], $c['faq']))));
    }
    $minutes = max(1, (int) round($words / 220));
    $usedIds = [];
    $sid = function (string $heading) use (&$usedIds): string {
        $id = \Illuminate\Support\Str::slug($heading) ?: 'section';
        $base = $id; $n = 2;
        while (isset($usedIds[$id])) $id = $base . '-' . $n++;
        $usedIds[$id] = true;
        return $id;
    };
    $pin = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 21s-7-5.6-7-11.5A7 7 0 0 1 19 9.5C19 15.4 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.6"/></svg>';
    $arrow = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 5l7 7-7 7"/></svg>';
    $catIcon = trim((string) ($category['icon'] ?? ''));
    // one hand-picked YouTube video, listed under the page path in database/data/location_videos
    $video = \App\Support\LocationVideos::forPage(\App\Services\HubItems::url($hub, (string) $item['slug']));
    $videoLede = [
        'foods' => 'See the dish up close before you go looking for it.',
        'buys' => 'See it up close before you shop for it.',
        'activities' => 'See what it looks like before you plan it.',
        'cultures' => 'Learn a little more before you visit.',
    ][$hub] ?? 'Take a closer look.';
    $videoArgs = ['video' => $video, 'place' => $name, 'compact' => true, 'heading' => $name . ' on video', 'lede' => $videoLede . ' The video plays right here, and nothing loads from YouTube until you press play.'];
@endphp

@section('title', $metaTitle)
@section('meta_description', $metaDesc)
@section('canonical', $url)
@if($ogImage !== '')
    @section('og_image', url($ogImage))
@else
    {{-- no credited photo of this item: the site card, not another item's photo from further down --}}
    @section('og_image', asset(\App\Support\SocialImage::DEFAULT))
@endif
@if($written)
    @section('og_type', 'article')
@else
    {{-- no written guide yet: the page stays out of the index (and the sitemap) --}}
    @section('robots', 'noindex, follow')
@endif

@section('content')
@include('partials.page-hero', [
    'slides' => array_map(fn ($p) => ['src' => $p['src'], 'alt' => $name, 'caption' => $p['credit'], 'credit_url' => $p['source_url']], array_slice($photos, 0, 4)),
    'size' => 'md',
    'crumbs' => [['Home', url('/')], [$cfg['label'], $hubUrl], [$name, null]],
    'kicker' => $catLabel,
    'title' => $h1,
    // written pages use their checked summary; the hub's one-line note is not researched
    'lede' => $written && !empty($c['meta_description']) ? $c['meta_description'] : ($note !== '' ? $note : \Illuminate\Support\Str::limit($short, 170)),
    'chips' => [
        ['icon' => 'pin', 'text' => $where],
        ['icon' => 'clock', 'text' => $written ? $minutes . ' min read' : ''],
        ['icon' => 'book', 'sun' => true, 'text' => count($towns) ? count($towns) . ' town ' . (count($towns) === 1 ? 'guide' : 'guides') : ''],
    ],
    'actions' => array_values(array_filter([
        $written && !empty($c['where']) ? ['label' => $cfg['where_heading'], 'url' => '#where', 'style' => 'coral'] : null,
        ['label' => 'All of ' . $cfg['label'], 'url' => $hubUrl, 'style' => 'glass'],
    ])),
])

<nav class="pk-jump pk-jump--auto" data-pk-toc-box aria-label="Jump to a section"><div class="pk-jump__row max-w-7xl mx-auto" data-pk-toc></div></nav>

<div class="pk-wrap pt-10 pb-16 lg:pt-14">
    <div class="pk-grid pk-grid--narrow">
        <article class="pk-main pk-guide hi hi--{{ $hub }}" data-pk-main>
            @if($written)
                <div class="hi-intro">{!! $fmt($c['intro']) !!}</div>

                @foreach($c['sections'] as $i => $s)
                    <section class="my-6" id="{{ $sid($s['heading'] !== '' ? $s['heading'] : $name) }}">
                        @if($s['heading'] !== '')<h2>{{ $s['heading'] }}</h2>@endif
                        <div class="prose prose-slate max-w-none">{!! $fmt($s['body']) !!}</div>
                    </section>
                    @if($i === 1 && count($c['sections']) > 2)
                        @includeIf('partials.ad-slot', ['format' => 'inarticle'])
                    @endif
                @endforeach

                @include('partials.location-video', $videoArgs)

                @if(!empty($c['where']))
                    @php
                        // the places on a small map, numbered like the list (App\Services\ThingsMap)
                        $wherePts = app(\App\Services\ThingsMap::class)->wherePoints($c['where']);
                        $mapStops = [];
                        $whereNo = [];
                        foreach ($wherePts as $wi => $pt) {
                            if (!$pt) continue;
                            $whereNo[$wi] = count($mapStops) + 1;
                            $mapStops[] = ['x' => $pt['x'], 'y' => $pt['y'], 'n' => count($mapStops) + 1, 'title' => $pt['name'], 'name' => $pt['name'], 'place' => '', 'row' => $wi];
                        }
                    @endphp
                    <section class="my-6" id="where">
                        <h2>{{ $cfg['where_heading'] }}</h2>
                        @if($mapStops)
                            <div class="hi-map" data-hi-map data-land="{{ route('things-map.land', [], false) }}">
                                @include('history.map', ['land' => ['d' => '', 'labels' => []], 'view' => \App\Services\HistoryTrails::grow(\App\Services\HistoryTrails::bbox($mapStops), .3, 140), 'label' => 'Map of the places named below', 'bar' => false, 'fitLabel' => 'Show every place', 'fitTitle' => 'Every place'])
                                <p class="ht-credit">The numbers match the list. A pin stands for the town or site named; a province alone is pinned at its centre. Positions from OpenStreetMap. {{ \App\Services\HistoryTrails::map()['credit'] ?? '' }}.</p>
                                <script type="application/json" data-hi-stops>{!! json_encode($mapStops, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
                            </div>
                        @endif
                        <ul class="hi-where" data-rg-masonry>
                            @foreach($c['where'] as $wi => $w)
                                <li class="hi-where__item" id="where-{{ $wi + 1 }}" @isset($whereNo[$wi]) data-hi-row="{{ $whereNo[$wi] - 1 }}" @endisset>
                                    @isset($whereNo[$wi])
                                        <button type="button" class="hi-where__pin hi-where__no" data-hi-go="{{ $whereNo[$wi] - 1 }}" aria-label="Show {{ $w['place'] }} on the map">{{ $whereNo[$wi] }}</button>
                                    @else
                                        <span class="hi-where__pin">{!! $pin !!}</span>
                                    @endisset
                                    <span><strong class="hi-where__place">{{ $w['place'] }}</strong>@if($w['note'] !== '')<span class="hi-where__note">{{ $w['note'] }}</span>@endif</span>
                                </li>
                            @endforeach
                        </ul>
                        <script>rgMasonry(document.currentScript.previousElementSibling)</script>
                    </section>
                    @includeIf('partials.ad-slot', ['format' => 'inarticle'])
                @endif

                @if(!empty($c['tips']))
                    <section class="my-6" id="tips">
                        <h2>Tips before you go</h2>
                        <ol class="hi-tips">
                            @foreach($c['tips'] as $t)
                                <li>{{ $t }}</li>
                            @endforeach
                        </ol>
                    </section>
                @endif

                @if(!empty($c['faq']))
                    <section class="my-6" id="faq">
                        <h2>Questions people ask</h2>
                        <div class="hi-faq">
                            @foreach($c['faq'] as $i => $f)
                                <details class="hi-faq__item" @if($i === 0) open @endif>
                                    <summary><h3>{{ $f['q'] }}</h3><span class="hi-faq__icon" aria-hidden="true"></span></summary>
                                    <div class="hi-faq__a">{{ $f['a'] }}</div>
                                </details>
                            @endforeach
                        </div>
                    </section>
                @endif
            @else
                <section class="my-6" id="about">
                    <h2>About {{ $name }}</h2>
                    <div class="prose prose-slate max-w-none">
                        @if($short !== '')<p>{{ $short }}</p>@endif
                        @if($where !== '')<p><strong>Where it comes from:</strong> {{ $where }}</p>@endif
                    </div>
                    <p class="hi-more">More on {{ $name }}, and the rest of the {{ \Illuminate\Support\Str::lower($catLabel) }}, on the <a href="{{ $hubUrl }}">{{ $cfg['label'] }}</a> page.</p>
                </section>
                @include('partials.location-video', $videoArgs)
            @endif

            @if(!empty($towns))
                <section class="my-6" id="town-guides">
                    <h2>{{ $cfg['towns_heading'] }}</h2>
                    <p class="hi-towns__lede">Our town guides that mention {{ $name }}, with the dish, spot or festival where it comes up.</p>
                    <div class="hi-towns">
                        @foreach($towns as $t)
                            <a class="hi-town" href="{{ $t['url'] }}">
                                <span class="hi-town__name">Tourist spots in {{ $t['town'] }}</span>
                                <span class="hi-town__prov">{!! $pin !!}{{ $t['province'] }}</span>
                                @if(!empty($t['what']))<span class="hi-town__what">{{ implode(' · ', $t['what']) }}</span>@endif
                            </a>
                        @endforeach
                    </div>
                </section>
            @endif

            @if($written && !empty($c['sources']))
                <section class="hi-sources" id="sources">
                    <h2 class="rg-keep">Sources</h2>
                    <ol>
                        @foreach($c['sources'] as $src)
                            <li><a href="{{ $src }}" target="_blank" rel="nofollow noopener">{{ preg_replace('~^www\.~', '', (string) parse_url($src, PHP_URL_HOST)) }}{{ \Illuminate\Support\Str::limit(strtr(rawurldecode((string) parse_url($src, PHP_URL_PATH)), ["\u{2013}" => '%E2%80%93', "\u{2014}" => '%E2%80%94']), 70) }}</a></li>
                        @endforeach
                    </ol>
                    @if(collect($photos)->contains(fn ($p) => $p['credit'] !== ''))
                        <p class="hi-sources__photos">Photos: {{ collect($photos)->pluck('credit')->filter()->unique()->map(fn ($cr) => preg_replace('~^Photo:\s*~i', '', $cr))->implode('; ') }}.</p>
                    @endif
                </section>
            @endif

            <div class="xl:hidden mt-10">
                @include('partials.social-share', ['url' => $url, 'title' => $name])
            </div>
        </article>
        @php
            // the planner card opens on the province where the guide names the most places, with the item's interest picked
            try {
                $plan = $written ? app(\App\Services\TripRecommender::class)->hubPlan($hub, (string) $item['slug'], (string) ($category['key'] ?? ''), $name) : null;
            } catch (\Throwable $e) {
                report($e);
                $plan = null;
            }
        @endphp
        @include('partials.page-aside', ['shareTitle' => $name, 'shareUrl' => $url, 'plan' => $plan])
    </div>
</div>

@if(!empty($related))
<section class="hi-rel">
    <div class="pk-wrap">
        <div class="hi-rel__head">
            <div>
                <p class="pk-eyebrow">{{ $catLabel }}</p>
                <h2 class="pk-h2">{{ $cfg['related_heading'] }}</h2>
            </div>
            <a href="{{ $hubUrl }}" class="rg-btn rg-btn--outline">All of {{ $cfg['label'] }}</a>
        </div>
        <div class="hi-rel__grid">
            @foreach($related as $r)
                <a class="hi-card" href="{{ $r['url'] }}">
                    @if($r['photo'] !== '')
                        <span class="hi-card__img"><img{!! \App\Support\Img::attrs($r['photo'], ['sizes' => 'quarter', 'w' => 400, 'h' => 300]) !!} alt="{{ $r['name'] }}"></span>
                    @else
                        <span class="hi-card__img gh-ph gh-ph--{{ crc32($r['slug']) % 4 }}"><span class="hi-card__emoji" aria-hidden="true">{{ $catIcon }}</span></span>
                    @endif
                    <span class="hi-card__body">
                        <span class="hi-card__name">{{ $r['name'] }}</span>
                        @if($r['where'] !== '')<span class="hi-card__where">{{ $r['where'] }}</span>@endif
                        @if($r['note'] !== '')<span class="hi-card__note">{{ $r['note'] }}</span>@endif
                        <span class="hi-card__go">{{ $r['written'] ? 'Read the guide' : 'Take a look' }} {!! $arrow !!}</span>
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
    // each credited photo as an ImageObject with its size, creator, licence and Commons / Flickr page
    $images = array_values(array_filter(array_map(fn ($p) => \App\Support\Img::object($p['src'], $p['caption'] !== '' ? $p['caption'] : $name)
        // a photo the content file credits itself has no rg_media row: its credit comes along with it
        + (!empty($p['author']) ? array_filter([
            'creditText' => preg_replace('~^Photo:\s*~i', '', $p['credit']),
            'creator' => ["\x40type" => 'Person', 'name' => $p['author']],
            'license' => $p['license_url'] ?? '',
            'acquireLicensePage' => \App\Support\Img::licensePage($p['source_url']),
        ]) : []), $credited)));
    $graph = [];
    $article = [
        '@type' => 'Article',
        'headline' => \Illuminate\Support\Str::limit($h1, 110, ''),
        'name' => $name,
        'description' => $metaDesc,
        'url' => $url,
        'mainEntityOfPage' => ['@type' => 'WebPage', '@id' => $url],
        'inLanguage' => 'en-PH',
        'author' => $org,
        'publisher' => $org,
        'isPartOf' => $sg->websiteRef(),
        'about' => ['@type' => 'Thing', 'name' => $name],
        'articleSection' => $cfg['label'],
    ];
    if (!empty($published)) $article['datePublished'] = date(DATE_ATOM, $published);
    if ($modified) $article['dateModified'] = date(DATE_ATOM, $modified);
    if ($images) $article['image'] = $images;
    if ($written) $article['wordCount'] = $words;
    $graph[] = $article;
    $graph[] = [
        '@type' => 'BreadcrumbList',
        'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => $home],
            ['@type' => 'ListItem', 'position' => 2, 'name' => $cfg['label'], 'item' => $hubUrl],
            ['@type' => 'ListItem', 'position' => 3, 'name' => $name, 'item' => $url],
        ],
    ];
    if ($written && !empty($c['faq'])) {
        $graph[] = [
            '@type' => 'FAQPage',
            'mainEntity' => array_map(fn ($f) => ['@type' => 'Question', 'name' => $f['q'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['a']]], $c['faq']),
        ];
    }
    $ld = ["\x40context" => 'https://schema.org', '@graph' => $graph];
@endphp
<script type="application/ld+json">{!! json_encode($ld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>

@push('head')
@include('history.style')
<style>
    /* the "Where to do it" map */
    .hi-map { margin: 0 0 1rem; }
    .hi-map .ht-map { --ht-c: #0f5788; height: clamp(260px, 46vh, 420px); }
    .hi-where__no { border: 0; cursor: pointer; font: 800 .85rem/1 "Plus Jakarta Sans", Inter, sans-serif; color: #fff !important; background: #0f5788 !important; }
    .hi-where__item.is-on { border-color: #ef5b3a; box-shadow: 0 0 0 3px rgba(239, 91, 58, .15); }
    .hi-where__item.is-on .hi-where__no { background: #ef5b3a !important; }
</style>
<style>
    /* hub item pages (resources/views/hubs/item.blade.php) */
    .hi-intro p { font-size: 1.14rem; line-height: 1.8; color: #2b3a4e; margin: 0 0 1rem; }
    .hi-intro p:first-child::first-letter { font: 800 3.1rem/0.9 "Plus Jakarta Sans", Inter, sans-serif; float: left; margin: .35rem .55rem 0 0; color: #ef5b3a; }
    .hi .prose p { margin: 0 0 1rem; }
    .hi-list { margin: .25rem 0 1.1rem; padding-left: 1.15rem; list-style: disc; }
    .hi-list li { margin: .4rem 0; line-height: 1.7; }
    .hi-list li::marker { color: #ef5b3a; }
    .hi-where { list-style: none; margin: 0; padding: 0; display: grid; gap: .75rem; }
    @media (min-width: 640px) { .hi-where { grid-template-columns: 1fr 1fr; } }
    .hi-where__item { scroll-margin-top: calc(var(--rg-header-h, 76px) + 4.5rem); }
    .hi-where__item:target { border-color: #ef5b3a; box-shadow: 0 0 0 3px rgba(239, 91, 58, .15); }
    .hi-where__item { display: flex; gap: .8rem; align-items: flex-start; padding: 1rem 1.1rem; border: 1px solid #e3e9f0; border-radius: 1.1rem; background: #fff; }
    .hi-where__pin { flex: 0 0 auto; width: 2.1rem; height: 2.1rem; border-radius: 999px; display: grid; place-items: center; background: #fff1ec; color: #e2542f; }
    .hi-where__pin svg { width: 1.05rem; height: 1.05rem; }
    .hi-where__place { display: block; font-family: "Plus Jakarta Sans", Inter, sans-serif; font-weight: 800; color: #0b1b2b; }
    .hi-where__note { display: block; margin-top: .2rem; font-size: .93rem; line-height: 1.6; color: #475569; }
    .hi-tips { list-style: none; counter-reset: hit; margin: 0; padding: 0; display: grid; gap: .6rem; }
    .hi-tips li { counter-increment: hit; position: relative; padding: .85rem 1rem .85rem 3.1rem; border-radius: 1rem; background: #f6f9fc; line-height: 1.65; color: #334155; }
    .hi-tips li::before { content: counter(hit); position: absolute; left: .9rem; top: .8rem; width: 1.6rem; height: 1.6rem; border-radius: 999px; display: grid; place-items: center; font: 800 .8rem/1 "Plus Jakarta Sans", Inter, sans-serif; color: #fff; background: #0f5788; }
    .hi-faq { display: grid; gap: .6rem; }
    .hi-faq__item { border: 1px solid #e3e9f0; border-radius: 1rem; background: #fff; }
    .hi-faq__item summary { list-style: none; cursor: pointer; display: flex; align-items: center; justify-content: space-between; gap: 1rem; padding: 1rem 1.15rem; }
    .hi-faq__item summary::-webkit-details-marker { display: none; }
    .hi-faq__item summary h3 { margin: 0; font-size: 1.02rem; font-weight: 800; line-height: 1.4; }
    .hi-faq__icon { flex: 0 0 auto; width: 1.6rem; height: 1.6rem; border-radius: 999px; background: #f1f5f9; position: relative; }
    .hi-faq__icon::before, .hi-faq__icon::after { content: ""; position: absolute; left: 50%; top: 50%; width: .7rem; height: 2px; background: #0f5788; transform: translate(-50%, -50%); }
    .hi-faq__icon::after { transform: translate(-50%, -50%) rotate(90deg); transition: transform .2s; }
    .hi-faq__item[open] .hi-faq__icon::after { transform: translate(-50%, -50%) rotate(0deg); }
    .hi-faq__a { padding: 0 1.15rem 1.1rem; line-height: 1.7; color: #475569; }
    .hi-towns__lede { color: #64748b; margin: 0 0 1rem; }
    .hi-towns { display: grid; gap: .6rem; }
    @media (min-width: 640px) { .hi-towns { grid-template-columns: 1fr 1fr; } }
    .hi-town { display: flex; flex-direction: column; gap: .2rem; padding: .9rem 1rem; border: 1px solid #e3e9f0; border-radius: 1rem; background: #fff; text-decoration: none; transition: border-color .15s, box-shadow .15s; }
    .hi-town:hover { border-color: #9cc3df; box-shadow: 0 8px 22px -14px rgba(15, 87, 136, .45); }
    .hi-town__name { font-weight: 800; color: #0b1b2b; font-family: "Plus Jakarta Sans", Inter, sans-serif; }
    .hi-town__prov { display: inline-flex; align-items: center; gap: .3rem; font-size: .82rem; color: #64748b; }
    .hi-town__prov svg { width: .85rem; height: .85rem; color: #e2542f; }
    .hi-town__what { font-size: .82rem; color: #0f5788; }
    .hi-more { color: #64748b; }
    .hi-more a { color: #0f5788; font-weight: 700; }
    .hi-sources { margin-top: 3rem; padding-top: 1.5rem; border-top: 1px solid #e3e9f0; }
    .hi-sources h2 { font: 800 1rem/1.3 "Plus Jakarta Sans", Inter, sans-serif; color: #0b1b2b; margin: 0 0 .6rem; }
    .hi-sources ol { margin: 0; padding-left: 1.2rem; list-style: decimal; font-size: .85rem; color: #64748b; }
    .hi-sources li { margin: .25rem 0; word-break: break-word; }
    .hi-sources a { color: #0f5788; }
    .hi-sources__photos { margin-top: .8rem; font-size: .8rem; color: #64748b; }
    .hi-rel { background: #f6f9fc; border-top: 1px solid #e3e9f0; padding: 3.5rem 0 4rem; }
    .hi-rel__head { display: flex; align-items: flex-end; justify-content: space-between; gap: 1rem; flex-wrap: wrap; margin-bottom: 1.6rem; }
    .hi-rel__grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: .8rem; }
    @media (min-width: 768px) { .hi-rel__grid { grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 1.1rem; } }
    @media (min-width: 1100px) { .hi-rel__grid { grid-template-columns: repeat(4, minmax(0, 1fr)); } }
    .hi-card { display: flex; flex-direction: column; border-radius: 1.2rem; overflow: hidden; background: #fff; border: 1px solid #e3e9f0; text-decoration: none; transition: transform .2s, box-shadow .2s; }
    .hi-card:hover { transform: translateY(-3px); box-shadow: 0 18px 36px -22px rgba(11, 27, 43, .45); }
    .hi-card__img { display: block; aspect-ratio: 4 / 3; overflow: hidden; position: relative; }
    .hi-card__img img { width: 100%; height: 100%; object-fit: cover; }
    .hi-card__img.gh-ph { align-items: center !important; justify-content: center !important; }
    .hi-card__emoji { font-size: 2.2rem; }
    .hi-card__body { display: flex; flex-direction: column; gap: .25rem; padding: .85rem .95rem 1rem; flex: 1; }
    .hi-card__name { font: 800 1rem/1.3 "Plus Jakarta Sans", Inter, sans-serif; color: #0b1b2b; }
    .hi-card__where { font-size: .75rem; font-weight: 700; color: #e2542f; }
    .hi-card__note { font-size: .84rem; line-height: 1.5; color: #64748b; display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden; }
    .hi-card__go { margin-top: auto; padding-top: .5rem; display: inline-flex; align-items: center; gap: .35rem; font-size: .8rem; font-weight: 800; color: #0f5788; }
    .hi-card__go svg { width: .9rem; height: .9rem; }
</style>
@endpush

@if(!empty($mapStops))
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
        var rows = document.querySelectorAll('[data-hi-row]'), cur = -1;
        var m = HtMap(box, { stops: stops, labels: labels }, {
            pinR: 11, numbers: true, labelMin: 60,
            insets: function () { return [20, 56, 20, 20]; },
            onPin: function (i) { pick(i, false); },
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
@endsection
