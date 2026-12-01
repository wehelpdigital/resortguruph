@extends('layouts.dashboard')
@section('title', $trip->title)
@section('heading', 'Trip planner')

@section('content')
@php
    $plan = (array) ($trip->plan_json ?? []);
    $kinds = \App\Models\RgTripItem::KINDS;
    $shareUrl = route('trips.share.show', $trip->share_token);
    $total = $trip->items->count();
@endphp

{{-- ============ header ============ --}}
<div class="d-card p-5 md:p-6">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div class="min-w-0">
            <a href="{{ route('dashboard.trips.index') }}" class="text-xs font-semibold text-slate-500 hover:text-ink-900">&larr; All trips</a>
            <h2 class="mt-1 text-2xl md:text-3xl font-extrabold text-ink-900">{{ $trip->title }}</h2>
            <p class="mt-1.5 text-sm text-slate-600 flex flex-wrap gap-x-4 gap-y-1">
                <span>{{ $trip->days }} {{ \Illuminate\Support\Str::plural('day', $trip->days) }}@if($trip->start_date), {{ $trip->start_date->format('M j') }} to {{ $trip->dayDate($trip->days)->format('M j, Y') }}@endif</span>
                <span>{{ \Illuminate\Support\Str::before(\App\Models\RgTrip::PACES[$trip->pace] ?? 'Balanced', ' (') }} pace</span>
                @if($trip->travelers)<span>{{ $trip->travelers }}</span>@endif
                <span data-te-count>{{ $total }} {{ \Illuminate\Support\Str::plural('stop', $total) }}</span>
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
            <button type="button" class="d-btn d-btn--ghost" onclick="document.getElementById('tripSettings').classList.toggle('hidden')">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.8-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1.1-1.5 1.7 1.7 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.8 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.5-1.1 1.7 1.7 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.8.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.8V9a1.7 1.7 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1z"/></svg>
                Trip details
            </button>
            <form action="{{ route('dashboard.trips.arrange', $trip) }}" method="POST">@csrf
                <button class="d-btn d-btn--ink" title="Groups your places by town and spreads them over the days">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18M3 12h12M3 18h6"/></svg>Arrange into days
                </button>
            </form>
            @if($aiEnabled)
                <form action="{{ route('dashboard.trips.ai', $trip) }}" method="POST" data-ai-form>@csrf
                    <button class="d-btn d-btn--coral" @disabled($aiLeft < 1) title="{{ $aiLeft < 1 ? 'Daily limit reached' : 'Orders your places, writes day notes and suggests nearby spots' }}">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3l1.9 5.1L19 10l-5.1 1.9L12 17l-1.9-5.1L5 10l5.1-1.9z"/><path d="M19 15l.9 2.1L22 18l-2.1.9L19 21l-.9-2.1L16 18l2.1-.9z"/></svg>
                        <span data-ai-label>Plan with AI</span>
                    </button>
                </form>
            @endif
        </div>
    </div>
    @if($aiEnabled)
        <p class="mt-3 text-xs text-slate-500">AI planning uses our own guides and your saved places. {{ $aiLeft }} of {{ app(\App\Services\TripAi::class)->dailyLimit() }} AI plans left today.</p>
    @endif

    {{-- settings --}}
    <form id="tripSettings" action="{{ route('dashboard.trips.update', $trip) }}" method="POST" class="hidden mt-5 pt-5 border-t border-slate-100 grid gap-4 md:grid-cols-4">
        @csrf @method('PUT')
        <label class="md:col-span-2 text-sm font-semibold text-slate-700">Trip name<input name="title" value="{{ $trip->title }}" maxlength="160" class="mt-1 w-full rounded-xl border-slate-300"></label>
        <label class="text-sm font-semibold text-slate-700">Start date<input type="date" name="start_date" value="{{ $trip->start_date?->toDateString() }}" class="mt-1 w-full rounded-xl border-slate-300"></label>
        <label class="text-sm font-semibold text-slate-700">Days<input type="number" name="days" min="1" max="30" value="{{ $trip->days }}" class="mt-1 w-full rounded-xl border-slate-300"></label>
        <label class="md:col-span-2 text-sm font-semibold text-slate-700">Who is going<input name="travelers" value="{{ $trip->travelers }}" maxlength="60" class="mt-1 w-full rounded-xl border-slate-300"></label>
        <label class="md:col-span-2 text-sm font-semibold text-slate-700">Pace
            <select name="pace" class="mt-1 w-full rounded-xl border-slate-300">@foreach(\App\Models\RgTrip::PACES as $k => $l)<option value="{{ $k }}" @selected($trip->pace === $k)>{{ $l }}</option>@endforeach</select>
        </label>
        <fieldset class="md:col-span-4"><legend class="text-sm font-semibold text-slate-700">Interests</legend>
            <div class="mt-2 flex flex-wrap gap-2">
                @foreach(\App\Models\RgTrip::INTERESTS as $k => $l)
                    <label class="inline-flex items-center rounded-full border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-700 cursor-pointer has-[:checked]:bg-ink-900 has-[:checked]:text-white has-[:checked]:border-ink-900"><input type="checkbox" name="interests[]" value="{{ $k }}" class="sr-only" @checked(in_array($k, (array) $trip->interests, true))>{{ $l }}</label>
                @endforeach
            </div>
        </fieldset>
        <label class="md:col-span-4 text-sm font-semibold text-slate-700">Notes for the planner<textarea name="notes" rows="2" maxlength="2000" class="mt-1 w-full rounded-xl border-slate-300" placeholder="e.g. arriving by ferry from Cebu, no long hikes">{{ $trip->notes }}</textarea></label>
        <div class="md:col-span-4 flex flex-wrap justify-between gap-3">
            <button class="d-btn d-btn--ink">Save details</button>
            <button type="submit" form="tripDelete" class="d-btn text-rose-700 hover:bg-rose-50">Delete trip</button>
        </div>
    </form>
    <form id="tripDelete" action="{{ route('dashboard.trips.destroy', $trip) }}" method="POST" onsubmit="return confirm('Delete this trip and everything on it?')">@csrf @method('DELETE')</form>
</div>

@if(!empty($plan['overview']))
    <div class="mt-5 rounded-2xl border border-sand-200 bg-sand-100 p-5 text-sm text-ink-900 leading-relaxed"><strong class="block text-xs uppercase tracking-[.16em] text-coral-600 mb-1">The plan</strong>{{ $plan['overview'] }}</div>
@endif

<div class="mt-6 grid gap-6 xl:grid-cols-[minmax(0,1fr)_22rem] items-start">
    {{-- ============ days ============ --}}
    <div class="space-y-5" data-trip data-reorder="{{ route('dashboard.trips.reorder', $trip) }}" data-items="{{ route('dashboard.trips.items.store', $trip) }}">
        @foreach($byDay as $d => $items)
            @php $dp = $plan['days'][$d] ?? null; $date = $d ? $trip->dayDate($d) : null; @endphp
            <section class="d-card {{ $d === 0 ? 'border-dashed bg-slate-50/60' : '' }}" data-day-card="{{ $d }}">
                <header class="px-5 pt-4 pb-3 flex flex-wrap items-baseline justify-between gap-2 border-b border-slate-100">
                    <div class="min-w-0">
                        @if($d === 0)
                            <h3 class="font-extrabold text-ink-900">Ideas</h3>
                            <p class="text-xs text-slate-500">Places you saved that are not on a day yet. Drag them into a day.</p>
                        @else
                            <h3 class="font-extrabold text-ink-900">Day {{ $d }}@if($date) <span class="font-semibold text-slate-500 text-sm">· {{ $date->format('D, M j') }}</span>@endif @if(!empty($dp['title']))<span class="text-coral-600"> · {{ $dp['title'] }}</span>@endif</h3>
                            @if(!empty($dp['summary']))<p class="mt-1 text-sm text-slate-600 leading-relaxed">{{ $dp['summary'] }}</p>@endif
                        @endif
                    </div>
                    @if($d > 0)<a href="#" class="text-xs font-semibold text-brand-700 hover:underline" data-route-link target="_blank" rel="noopener">Route in Google Maps &rarr;</a>@endif
                </header>
                <ol class="p-3 space-y-2 min-h-[3.5rem]" data-day-list="{{ $d }}">
                    @foreach($items as $it)
                        @include('dashboard.trips.item', ['it' => $it, 'trip' => $trip])
                    @endforeach
                </ol>
                @if($d > 0 && !empty($dp['tips']))
                    <ul class="mx-5 mb-4 -mt-1 space-y-1 text-xs text-slate-600">
                        @foreach($dp['tips'] as $tip)<li class="flex gap-2"><span class="text-coral-500">&#9679;</span><span>{{ $tip }}</span></li>@endforeach
                    </ul>
                @endif
            </section>
        @endforeach
    </div>

    {{-- ============ sidebar ============ --}}
    <aside class="space-y-5 xl:sticky xl:top-20">
        <div class="d-card p-5">
            <h3 class="font-extrabold text-ink-900">Add places</h3>
            <p class="text-xs text-slate-500 mt-0.5">Search towns, spots, resorts and festivals from our guides.</p>
            <input type="search" class="mt-3 w-full rounded-xl border-slate-300" placeholder="e.g. Panglao, waterfalls, Sinulog" data-search="{{ route('dashboard.trips.search') }}" autocomplete="off">
            <div class="mt-3 space-y-2 max-h-[26rem] overflow-y-auto" data-results></div>
        </div>

        @if($suggestions)
            <div class="d-card p-5">
                <h3 class="font-extrabold text-ink-900">More near your stops</h3>
                <div class="mt-3 space-y-2">
                    @foreach($suggestions as $s)
                        @include('dashboard.trips.result', ['r' => $s])
                    @endforeach
                </div>
            </div>
        @endif

        <form class="d-card p-5" data-custom>
            <h3 class="font-extrabold text-ink-900">Add your own</h3>
            <select name="kind" class="mt-3 w-full rounded-xl border-slate-300 text-sm">
                <option value="note">Note (flight, ferry, rest)</option>
                <option value="place">Place</option><option value="food">Food stop</option><option value="stay">Stay</option>
            </select>
            <input name="title" required maxlength="200" placeholder="e.g. Ferry to Siquijor, 10 AM" class="mt-2 w-full rounded-xl border-slate-300 text-sm">
            <input name="place" maxlength="120" placeholder="Town (optional)" class="mt-2 w-full rounded-xl border-slate-300 text-sm">
            <select name="day" class="mt-2 w-full rounded-xl border-slate-300 text-sm">
                <option value="0">Ideas</option>
                @for($i = 1; $i <= $trip->days; $i++)<option value="{{ $i }}">Day {{ $i }}</option>@endfor
            </select>
            <button class="d-btn d-btn--ink w-full mt-3">Add</button>
        </form>

        <div class="d-card p-5">
            <h3 class="font-extrabold text-ink-900">Share</h3>
            <form action="{{ route('dashboard.trips.share', $trip) }}" method="POST" class="mt-2">@csrf
                <input type="hidden" name="public" value="{{ $trip->is_public ? 0 : 1 }}">
                <p class="text-sm text-slate-600">{{ $trip->is_public ? 'Anyone with the link can view this trip.' : 'Only you can see this trip.' }}</p>
                @if($trip->is_public)
                    <div class="mt-2 flex gap-2"><input readonly value="{{ $shareUrl }}" data-share-url class="flex-1 min-w-0 rounded-xl border-slate-300 text-xs" onclick="this.select()"><button type="button" class="d-btn d-btn--ghost text-xs" onclick="var i=document.querySelector('[data-share-url]');navigator.clipboard.writeText(i.value);this.textContent='Copied'">Copy</button></div>
                @endif
                <div class="mt-3 flex gap-2">
                    <button class="d-btn {{ $trip->is_public ? 'd-btn--ghost' : 'd-btn--ink' }} text-sm">{{ $trip->is_public ? 'Turn off link' : 'Create share link' }}</button>
                    <a href="{{ $shareUrl }}" target="_blank" class="d-btn d-btn--ghost text-sm">Preview</a>
                </div>
            </form>
        </div>
    </aside>
</div>

<template id="tplDays">@for($i = 0; $i <= $trip->days; $i++)<option value="{{ $i }}">{{ $i ? 'Day ' . $i : 'Ideas' }}</option>@endfor</template>
@endsection

@push('scripts')
<script src="{{ asset('vendor/sortable/Sortable.min.js') }}"></script>
@include('dashboard.trips.script')
@endpush
