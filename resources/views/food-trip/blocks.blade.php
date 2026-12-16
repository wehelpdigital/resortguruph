{{--
    Block-stream wrapper for /food-trip. Used by
    FoodTripController@index when the `food-trip` static_page row
    has blocks attached. Includes Live Editor asset injection
    when the request carried a valid HMAC _lt token.
--}}
@extends('layouts.public')

@section('title', $page->meta_title ?: ($page->title ?? 'Food Trip'))
@section('meta_description', $page->meta_description ?? '')
@section('canonical', url('/food-trip'))
@section('og_image', asset('storage/rg-media/foods/cebu-city-lechon.jpg'))

@section('jsonld')
<script type="application/ld+json">
{!! json_encode([
    "\x40context" => 'https://schema.org',
    '@type' => 'BreadcrumbList',
    'itemListElement' => [
        ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => url('/')],
        ['@type' => 'ListItem', 'position' => 2, 'name' => 'Food Trip', 'item' => url('/food-trip')],
    ]
]) !!}
</script>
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
<article class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 page-food-trip {{ $pullHero ? 'pk-pull' : '' }}">
    {{-- ads: between the region lists (after the 1st and the 5th) and before the FAQ --}}
    {!! \App\Support\Ads::before(\App\Support\Ads::before($renderedBlocks, '~<section id="cluster-[^"]*" class="rg-region~', [2, 6], 'food-trip-regions', 'leaderboard', 'mb-14'), '~<section class="py-16 md:py-20 bg-slate-50"~', [1], 'food-trip-faq', 'leaderboard', 'pt-4 pb-14 md:pb-16') !!}
</article>
@endsection
