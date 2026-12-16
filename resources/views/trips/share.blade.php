@extends('layouts.public')

@php
    // what a shared link shows in chats: the places and the first stop photo (the page hero has none)
    $sharePlaces = $trip->placeList();
    $shareList = array_slice($sharePlaces, 0, 3);
    $shareMore = count($sharePlaces) - count($shareList);
    $sharePlacesText = $shareMore > 0
        ? implode(', ', $shareList) . ' and ' . $shareMore . ' more'
        : (count($shareList) > 1 ? implode(', ', array_slice($shareList, 0, -1)) . ' and ' . end($shareList) : ($shareList[0] ?? ''));
    $sharePhoto = '';
    foreach ($byDay as $d => $its) {
        if ($d === 0) continue;
        foreach ($its as $it) {
            if ($it->image && \App\Support\SocialImage::photo($it->image)) { $sharePhoto = $it->image; break 2; }
        }
    }
@endphp
@section('title'){{ $trip->title }} · Trip plan @endsection
@section('meta_description'){{ $trip->days }}-day Philippine trip plan{{ $sharePlacesText !== '' ? ': ' . $sharePlacesText : '' }}. Made with the Tourist Guide PH trip planner. @endsection
@if($sharePhoto !== '')
    @section('og_image', url($sharePhoto))
@endif
@push('head')<meta name="robots" content="noindex, nofollow">@endpush

@section('content')
@php
    $plan = (array) ($trip->plan_json ?? []);
    $usedImg = [];
    $first = \Illuminate\Support\Str::of($trip->owner->name ?? '')->before(' ');
@endphp
@include('partials.page-hero', [
    'slides' => [],
    'size' => 'sm',
    'crumbs' => [['Home', url('/')], ['Trip plan', null]],
    'kicker' => 'Trip plan',
    'title' => $trip->title,
    'lede' => !empty($plan['overview']) ? $plan['overview'] : ($trip->days . ' days around the Philippines' . ($first ? ', planned by ' . $first : '') . '.'),
    'chips' => [
        ['icon' => 'calendar', 'text' => $trip->start_date ? $trip->start_date->format('M j') . ' to ' . $trip->dayDate($trip->days)->format('M j, Y') : $trip->days . ' days'],
        ['icon' => 'pin', 'text' => implode(', ', array_slice($trip->placeList(), 0, 4))],
        ['icon' => 'users', 'text' => (string) $trip->travelers],
    ],
])

<div class="pk-wrap pt-10 pb-16 max-w-4xl">
    @if(!$trip->is_public)
        <p class="mb-6 rounded-xl bg-amber-50 border border-amber-200 p-3 text-sm text-amber-900">Only you can see this page. Turn on the share link in the planner to share it.</p>
    @endif
    {{-- a signed-in traveler (not the owner) can copy the plan to their own trips (CommunityController::copy) --}}
    @auth
        @if($trip->owner_id !== auth()->id() && $trip->is_public && !$trip->community_blocked)
            <div class="mb-8 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-200 bg-white p-4">
                <p class="text-sm text-slate-600">Like this plan? Copy it to your trips, then set your dates and change what you like.</p>
                <div class="flex flex-wrap gap-2">
                    @if(request('from') === 'community')<a href="{{ route('dashboard.community') }}" class="rg-btn rg-btn--outline">Back to community trips</a>@endif
                    <form action="{{ route('dashboard.community.copy', $trip) }}" method="POST">@csrf<button class="rg-btn rg-btn--coral">Copy to my trips</button></form>
                </div>
            </div>
        @endif
    @endauth
    @foreach($byDay as $d => $items)
        @continue($d === 0 || !$items && empty($plan['days'][$d]))
        @php $dp = $plan['days'][$d] ?? []; $date = $trip->dayDate($d); @endphp
        <section class="mb-10">
            <p class="pk-eyebrow">Day {{ $d }}@if($date) · {{ $date->format('l, M j') }}@endif</p>
            <h2 class="pk-h2">{{ $dp['title'] ?? (collect($items)->pluck('place')->filter()->unique()->implode(' and ') ?: 'Free day') }}</h2>
            @if(!empty($dp['summary']))<p class="mt-3 text-slate-600 leading-relaxed">{{ $dp['summary'] }}</p>@endif
            <ol class="mt-5 space-y-3">
                @foreach($items as $it)
                    @php $img = ($it->image && !isset($usedImg[$it->image])) ? $it->image : null; if ($img) $usedImg[$img] = true; @endphp
                    <li class="flex gap-4 rounded-2xl border border-slate-200 bg-white p-3">
                        @if($img)<img{!! \App\Support\Img::attrs($img, ['sizes' => '128px']) !!} alt="{{ $it->title }}" class="w-24 h-24 md:w-32 md:h-24 rounded-xl object-cover shrink-0">@endif
                        <div class="min-w-0">
                            @if($it->time_label)<p class="text-xs font-bold uppercase tracking-wider text-coral-600">{{ $it->time_label }}</p>@endif
                            <h3 class="font-bold text-ink-900">{{ $it->title }}</h3>
                            @if($it->place || $it->province)<p class="text-sm text-slate-500">{{ implode(', ', array_filter([$it->place, $it->province])) }}</p>@endif
                            @if($it->note)<p class="mt-1 text-sm text-slate-600">{{ $it->note }}</p>@endif
                            <p class="mt-1 flex gap-4 text-sm font-semibold">
                                @if($it->url)<a href="{{ $it->url }}" class="text-brand-700 hover:underline">Read the guide</a>@endif
                                @if($it->kind !== 'note')<a href="https://www.google.com/maps/search/?api=1&query={{ rawurlencode($it->mapQuery()) }}" target="_blank" rel="noopener nofollow" class="text-brand-700 hover:underline">Map</a>@endif
                            </p>
                        </div>
                    </li>
                @endforeach
            </ol>
            @if(!empty($dp['tips']))
                <ul class="mt-4 space-y-1.5 text-sm text-slate-600">@foreach($dp['tips'] as $tip)<li class="flex gap-2"><span class="text-coral-500">&#9679;</span>{{ $tip }}</li>@endforeach</ul>
            @endif
        </section>
    @endforeach

    <div class="mt-12 rounded-3xl bg-[#0b1b2b] text-white p-8 text-center">
        <p class="text-xs font-extrabold tracking-[.18em] uppercase text-amber-300">Free trip planner</p>
        <h2 class="mt-2 text-2xl font-extrabold">Plan your own trip</h2>
        <p class="mt-2 text-white/75 max-w-lg mx-auto">Save places from our town guides and let the planner sort them into days.</p>
        @accounts<a href="{{ route('dashboard.trips.create') }}" class="rg-btn rg-btn--coral mt-5">Start planning</a>@endaccounts
        <button type="button" onclick="window.print()" class="rg-btn rg-btn--glass mt-5 ml-2">Print this plan</button>
    </div>
</div>
@endsection
