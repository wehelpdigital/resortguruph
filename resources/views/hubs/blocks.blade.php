{{--
    Shared block-stream wrapper for the 4 hub pages
    (foods, activities, buys, cultures). Used by each hub
    controller via RendersBlockableHub trait.
--}}
@extends('layouts.public')

@section('title', $page->meta_title ?: ($page->title ?? 'Tourist Guide Ph'))
@section('meta_description', $page->meta_description ?? '')
@php
    // the share picture: one of the photos the header menu shows for this hub (landscape, so it fills the card)
    $hubShare = [
        'foods' => 'rg-media/foods/arayat-sisig.jpg',
        'buys' => 'rg-media/buys/guimaras-mangoes-2.jpg',
        'activities' => 'rg-media/adventures/mt-pinatubo-crater-trek.jpg',
        'cultures' => 'rg-media/cultures/ifugao-1.jpg',
    ][$hub ?? ''] ?? null;
@endphp
@if($hubShare)
    @section('og_image', asset('storage/' . $hubShare))
@endif
@section('jsonld')
<script type="application/ld+json">{!! json_encode(["\x40context" => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => [['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => url('/')], ['@type' => 'ListItem', 'position' => 2, 'name' => trim(\Illuminate\Support\Str::before($page->title ?? '', ':')) ?: 'Guide', 'item' => request()->url()]]], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@if(!empty($hubItemList))
@php
    $hubLd = [
        "\x40context" => 'https://schema.org',
        '@type' => 'CollectionPage',
        'name' => trim(\Illuminate\Support\Str::before($page->title ?? '', ':')) ?: ($page->meta_title ?? ''),
        'url' => request()->url(),
        'inLanguage' => 'en-PH',
        'isPartOf' => app(\App\Services\SchemaGenerator::class)->websiteRef(),
        'publisher' => app(\App\Services\SchemaGenerator::class)->publisher(),
        'mainEntity' => [
            '@type' => 'ItemList',
            'numberOfItems' => count($hubItemList),
            'itemListElement' => array_map(fn ($it, $i) => ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $it['name'], 'url' => $it['url']], $hubItemList, array_keys($hubItemList)),
        ],
    ];
    if (trim((string) ($page->meta_description ?? '')) !== '') $hubLd['description'] = trim($page->meta_description);
@endphp
<script type="application/ld+json">{!! json_encode($hubLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@endif
@endsection

@if(!empty($liveEdit))
    @push('head')
        <link rel="stylesheet" href="{{ asset('css/rg-live-edit.css') }}?v=1">
        <script defer src="/vendor/sortable/Sortable.min.js"></script>
        <script>
            window.__rgLiveEdit = {
                pageId: {{ (int) $page->id }},
                slug: {!! json_encode($page->slug) !!},
                ownerType: 'static_page'
            };
        </script>
        <script defer src="{{ asset('js/rg-live-edit.js') }}?v=2"></script>
    @endpush
@endif

@section('content')
@php $pullHero = \App\Support\PageKit::leadsWithDarkHero($renderedBlocks ?? ''); @endphp
@if($pullHero) @section('header_overlay', '1') @endif
<article class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 hub-{{ $page->slug }} {{ $pullHero ? 'pk-pull' : '' }}">
    {{-- ads: a unit after every second category grid (before the divider that follows it) --}}
    {!! \App\Support\Ads::before($renderedBlocks, '~<div class="(?:rg-hubdiv|rg-zz)"~', [2, 4, 6], 'hub-rows', 'leaderboard', 'my-4') !!}
</article>
@endsection
