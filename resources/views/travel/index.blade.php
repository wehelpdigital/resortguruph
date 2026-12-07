@extends('layouts.public')

@section('title'){{ $d['hub']['meta_title'] }}@endsection
@section('meta_description'){{ $d['hub']['meta_description'] }}@endsection
@section('canonical'){{ route('travel.index') }}@endsection
@section('og_image'){{ url($d['hub']['hero']) }}@endsection
@section('jsonld'){!! $jsonld !!}@endsection

@section('content')
@include('partials.page-hero', [
    'slides' => [\App\Http\Controllers\TravelEssentialsController::slide($d['hub']['hero'], 'A boat over clear water in El Nido, Palawan')],
    'size' => 'md',
    'crumbs' => $crumbs,
    'kicker' => $d['hub']['kicker'],
    'title' => $d['hub']['title'],
    'lede' => $d['hub']['lede'],
])

<div class="pk-wrap pt-12 pb-20 lg:pt-16">
    <div class="max-w-2xl">
        <p class="pk-eyebrow">The guides</p>
        <h2 class="pk-h2">Sort these out before your flight</h2>
        <p class="mt-4 text-slate-600 text-lg leading-relaxed">Each guide is written for this site from the Bureau of Immigration, the Department of Foreign Affairs, DOLE and other official pages, with the date we last checked them. Rules change, so confirm with the office that issues your visa or permit before you book.</p>
    </div>
    <div class="te-cards mt-10">
        @foreach($guides as $slug => $o)
            @include('travel.parts.card', ['slug' => $slug, 'o' => $o])
        @endforeach
    </div>

    {{-- ad: between the guides and the related reads --}}
    @include('partials.ad-slot', ['format' => 'leaderboard', 'slot' => 'travel-index', 'ad_class' => 'mt-16'])

    @include("travel.parts.reads")

    <div class="mt-16 grid gap-6 md:grid-cols-3">
        <a href="{{ route('destinations.index') }}" class="pk-card hover:shadow-lg transition">
            <p class="text-[.7rem] font-extrabold tracking-[.18em] uppercase text-coral-600">Where to go</p>
            <p class="pk-card__title mt-2">Destinations by region</p>
            <p class="mt-2 text-sm text-slate-600">Province and town guides with the spots, food and festivals worth planning around.</p>
        </a>
        <a href="{{ route('fiestas.index') }}" class="pk-card hover:shadow-lg transition">
            <p class="text-[.7rem] font-extrabold tracking-[.18em] uppercase text-coral-600">When to go</p>
            <p class="pk-card__title mt-2">Fiestas and festivals</p>
            <p class="mt-2 text-sm text-slate-600">A festival happens somewhere every month. Time your trip around one.</p>
        </a>
        @accounts
        <a href="{{ route('create-your-adventure') }}" class="pk-card pk-card--ink hover:shadow-lg transition">
            <p class="text-[.7rem] font-extrabold tracking-[.18em] uppercase text-sun-300">Free trip planner</p>
            <p class="pk-card__title mt-2">Plan the days</p>
            <p class="mt-2 text-sm text-white/75">Pick spots, food stops and stays and get a day-by-day plan you can share.</p>
        </a>
        @endaccounts
    </div>
</div>
@endsection

@push('head')
@include('travel.parts.styles')
@endpush
