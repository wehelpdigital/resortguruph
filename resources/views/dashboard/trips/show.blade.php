@extends('layouts.dashboard')
@section('title', $trip->title)
@section('heading', 'Trip planner')

@section('content')
@php
    $plan = (array) ($trip->plan_json ?? []);
    $kinds = \App\Models\RgTripItem::KINDS;
    $shareUrl = route('trips.share.show', $trip->share_token);
    $total = $trip->items->count();
    // the kind of trip picked in the builder: a trail, a hero or markers link to their pages
    $theme = is_array($plan['theme'] ?? null) ? $plan['theme'] : [];
    $themeLink = null;
    if (($theme['kind'] ?? '') === 'trail' && ($tp = \App\Services\HistoryTrails::page((string) ($theme['slug'] ?? '')))) $themeLink = ['Following the trail', $tp['card_title'] ?? $tp['h1'], \App\Services\HistoryTrails::url($tp['slug'])];
    elseif (($theme['kind'] ?? '') === 'hero' && ($hp = \App\Services\Heroes::page((string) ($theme['slug'] ?? '')))) $themeLink = ['In the footsteps of', $hp['name'], \App\Services\Heroes::url($hp['slug'])];
    elseif (($theme['kind'] ?? '') === 'markers' && isset(\App\Services\HistoricalMarkers::provinces()[$ms = \Illuminate\Support\Str::slug((string) $trip->destination)])) $themeLink = ['A trip of', 'historical markers', \App\Services\HistoricalMarkers::url($ms)];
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
                <span>{{ \App\Services\TravelGeo::MODES[$trip->transport ?: 'car']['label'] ?? 'Car or hired van' }}</span>
                @if($trip->travelers)<span>{{ $trip->travelers }}</span>@endif
                <span data-te-count>{{ $total }} {{ \Illuminate\Support\Str::plural('stop', $total) }}</span>
            </p>
            @if($themeLink)
                <p class="mt-2.5"><a href="{{ $themeLink[2] }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 rounded-full border border-amber-200 bg-amber-50 px-3 py-1 text-xs font-semibold text-amber-900 hover:bg-amber-100"><svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 21h18M5 18h14M12 3l8 5H4zM6 8v10M10 8v10M14 8v10M18 8v10"/></svg>{{ $themeLink[0] }} <b class="font-extrabold">{{ $themeLink[1] }}</b></a></p>
            @endif
        </div>
        <div class="flex flex-wrap gap-2">
            <button type="button" class="d-btn d-btn--ghost" onclick="document.getElementById('tripSettings').classList.toggle('hidden')">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.8-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1.1-1.5 1.7 1.7 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.8 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.5-1.1 1.7 1.7 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.8.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.8V9a1.7 1.7 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1z"/></svg>
                Trip details
            </button>
            <form action="{{ route('dashboard.trips.arrange', $trip) }}" method="POST">@csrf
                <button class="d-btn d-btn--ink" title="Sorts your places into days by travel time from where you stay" data-arrange-btn>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18M3 12h12M3 18h6"/></svg>Arrange by travel time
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
        <label class="md:col-span-2 text-sm font-semibold text-slate-700">Getting around
            <select name="transport" class="mt-1 w-full rounded-xl border-slate-300">@foreach(\App\Services\TravelGeo::MODES as $k => $m)<option value="{{ $k }}" @selected(($trip->transport ?: 'car') === $k)>{{ $m['label'] }}</option>@endforeach</select>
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
            @if($d === 1 && !empty($plan['arrive']['steps']))@include('dashboard.trips.trip-leg', ['which' => 'arrive', 'leg' => $plan['arrive']])@endif
            <section class="d-card {{ $d === 0 ? 'border-dashed bg-slate-50/60' : '' }}" data-day-card="{{ $d }}">
                <header class="px-5 pt-4 pb-3 flex flex-wrap items-baseline justify-between gap-2 border-b border-slate-100">
                    <div class="min-w-0">
                        @if($d === 0)
                            <h3 class="font-extrabold text-ink-900">Ideas</h3>
                            <p class="text-xs text-slate-500">Places you saved that are not on a day yet. Drag them into a day.</p>
                        @else
                            <h3 class="font-extrabold text-ink-900">Day {{ $d }}@if($date) <span class="font-semibold text-slate-500 text-sm">· {{ $date->format('D, M j') }}</span>@endif @if(!empty($dp['title']))<span class="text-coral-600"> · {{ $dp['title'] }}</span>@endif</h3>
                            @if(!empty($dp['summary']) && empty($dp['drive']))<p class="mt-1 text-sm text-slate-600 leading-relaxed">{{ $dp['summary'] }}</p>@endif
                            <div class="tp-meter" data-meter hidden><div class="tp-meter__bar"><i data-meter-fill></i></div><span data-meter-text></span></div>
                            @if(!empty($dp['moved']) && !empty($dp['night']))<span class="tp-night"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/></svg>Stay overnight in {{ $dp['night'] }}</span>@endif
                        @endif
                    </div>
                    @if($d > 0)<a href="#" class="text-xs font-semibold text-brand-700 hover:underline" data-route-link target="_blank" rel="noopener">Route in Google Maps &rarr;</a>@endif
                </header>
                <ol class="p-3 space-y-2 min-h-[3.5rem]" data-day-list="{{ $d }}">
                    @foreach($items as $it)
                        @include('dashboard.trips.item', ['it' => $it, 'trip' => $trip, 'points' => $points])
                    @endforeach
                </ol>
                @if($d > 0 && !empty($dp['tips']))
                    <ul class="mx-5 mb-4 -mt-1 space-y-1 text-xs text-slate-600">
                        @foreach($dp['tips'] as $tip)<li class="flex gap-2"><span class="text-coral-500">&#9679;</span><span>{{ $tip }}</span></li>@endforeach
                    </ul>
                @endif
            </section>
            @if($d === max(1, (int) $trip->days) && !empty($plan['home']['steps']))@include('dashboard.trips.trip-leg', ['which' => 'home', 'leg' => $plan['home']])@endif
        @endforeach
    </div>

    {{-- ============ sidebar ============ --}}
    <aside class="space-y-5 xl:sticky xl:top-20">
        @if($province)
            <div class="d-card p-5 tp-recs" data-recs
                 data-url="{{ route('dashboard.trips.plan.recommend', array_filter(['prov' => $province, 'base' => $trip->base_place ? \App\Services\TravelGeo::townKey($trip->base_place) : null, 'days' => $trip->days, 'pace' => $trip->pace, 'trip' => $trip->id, 'month' => $trip->start_date?->month])) . collect((array) $trip->interests)->map(fn ($i) => '&interests[]=' . urlencode($i))->implode('') }}"
                 data-prov="{{ $province }}">
                <div class="flex items-baseline justify-between gap-2">
                    <h3 class="font-extrabold text-ink-900">Recommended for this trip</h3>
                    <span class="text-[.7rem] font-bold text-slate-400 uppercase tracking-wider">{{ $province }}</span>
                </div>
                <p class="text-xs text-slate-500 mt-0.5">Checked places, with the travel time from {{ $live['base']['n'] ?? 'where you stay' }}. Added places go to Ideas.</p>
                <div class="tp-recs__tabs" data-rec-tabs></div>
                <div class="tp-recs__list" data-rec-list>
                    @for($i = 0; $i < 4; $i++)<div class="tp-rec tp-rec--skel"><span></span><div><i></i><i></i></div></div>@endfor
                </div>
            </div>
        @endif

        <details class="d-card p-5 group" @unless($province) open @endunless>
            <summary class="flex items-center justify-between cursor-pointer list-none">
                <span><span class="font-extrabold text-ink-900">Search all our guides</span><span class="block text-xs text-slate-500 mt-0.5">Towns, spots, resorts and festivals anywhere</span></span>
                <svg class="w-4 h-4 text-slate-400 transition group-open:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><path d="M6 9l6 6 6-6"/></svg>
            </summary>
            <input type="search" class="mt-3 w-full rounded-xl border-slate-300" placeholder="e.g. Panglao, waterfalls, Sinulog" data-search="{{ route('dashboard.trips.search') }}" autocomplete="off">
            <div class="mt-3 space-y-2 max-h-[26rem] overflow-y-auto" data-results></div>
        </details>

        <form class="d-card p-5" data-custom>
            <h3 class="font-extrabold text-ink-900">Add your own</h3>
            <select name="kind" class="mt-3 w-full rounded-xl border-slate-300 text-sm">
                <option value="note">Note (flight, ferry, rest)</option>
                <option value="place">Place</option><option value="eat">Food stop</option><option value="food">Food to try</option><option value="stay">Stay</option>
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

        {{-- community: opt-in per trip, only for a finished trip (a stop on every day) --}}
        <div class="d-card p-5">
            <div class="flex items-baseline justify-between gap-2">
                <h3 class="font-extrabold text-ink-900">Community</h3>
                <a href="{{ route('dashboard.community') }}" class="text-xs font-semibold text-brand-700 hover:underline">See shared trips &rarr;</a>
            </div>
            @if($trip->community_blocked)
                <p class="mt-2 text-sm text-slate-600">Our team took this trip off the community page.</p>
            @elseif($trip->isInCommunity())
                <p class="mt-2 text-sm text-slate-600">Other travelers can see this trip on the community page and copy it to their trips. They see your first name, the stops and your notes, not where you set off from.</p>
                @unless($trip->isComplete())<p class="mt-2 text-xs font-semibold text-amber-700">Hidden for now: it shows again once your days are planned (3 or more stops and a stop on every day, one free day is fine on longer trips).</p>@endunless
                <form action="{{ route('dashboard.trips.community', $trip) }}" method="POST" class="mt-3">@csrf
                    <input type="hidden" name="on" value="0">
                    <button class="d-btn d-btn--ghost text-sm">Take it off</button>
                </form>
            @elseif(!$trip->isComplete())
                <p class="mt-2 text-sm text-slate-600">Once your days are planned, you can show this trip on the community page for other travelers: 3 or more stops and a stop on every day (one free day is fine on a trip of 3 days or more).</p>
            @else
                <p class="mt-2 text-sm text-slate-600">Show this trip on the community page so other travelers can see it and copy it. They see your first name, the stops and your notes, not where you set off from. This also turns on the share link.</p>
                <form action="{{ route('dashboard.trips.community', $trip) }}" method="POST" class="mt-3">@csrf
                    <input type="hidden" name="on" value="1">
                    <button class="d-btn d-btn--ink text-sm">Share with the community</button>
                </form>
            @endif
        </div>
    </aside>
</div>

<template id="tplDays">@for($i = 0; $i <= $trip->days; $i++)<option value="{{ $i }}">{{ $i ? 'Day ' . $i : 'Ideas' }}</option>@endfor</template>
<script type="application/json" id="tripGeo">{!! json_encode($live, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
@endsection

@push('head')
<style>
    .tp-dur { display: inline-flex; align-items: center; gap: .2rem; border-radius: 999px; background: #f1f5f9; padding: 0 .15rem 0 .45rem; font-size: .7rem; font-weight: 700; color: #334155; }
    .tp-dur svg { width: .8rem; height: .8rem; fill: none; stroke: currentColor; stroke-width: 2.2; stroke-linecap: round; }
    .tp-dur select { border: 0; background: transparent; padding: .1rem 1.4rem .1rem .1rem; font-size: .7rem; font-weight: 700; color: inherit; cursor: pointer; background-position: right .1rem center; }
    .tp-dur select:focus { box-shadow: none; outline: 2px solid #7dd3fc; border-radius: 999px; }
    .tp-leg { display: flex; align-items: center; gap: .35rem; margin-bottom: .15rem; font-size: .72rem; font-weight: 700; color: #64748b; }
    .tp-leg svg { width: .85rem; height: .85rem; }
    .tp-leg.is-boat { color: #0369a1; }
    .tp-leg.is-far { color: #c2410c; }
    .tp-meter { display: flex; align-items: center; gap: .6rem; margin-top: .45rem; font-size: .74rem; font-weight: 700; color: #475569; }
    .tp-meter__bar { width: 7.5rem; height: .4rem; border-radius: 99px; background: #eef2f6; overflow: hidden; flex: none; }
    .tp-meter__bar i { display: block; height: 100%; width: 0; border-radius: inherit; background: linear-gradient(90deg, #34d399, #a3e635); transition: width .6s cubic-bezier(.22, 1, .36, 1); }
    .tp-meter.is-long .tp-meter__bar i { background: linear-gradient(90deg, #fbbf24, #fb923c); }
    .tp-meter.is-over { color: #b91c1c; }
    .tp-meter.is-over .tp-meter__bar i { background: linear-gradient(90deg, #f87171, #ef4444); }
    .tp-meter.is-kept .tp-meter__bar i { background: linear-gradient(90deg, #fbbf24, #f59e0b); }
    .tp-meter.is-kept { color: #92400e; }
    .tp-go { border-radius: 1rem; border: 1px solid #dbeafe; background: linear-gradient(180deg, #f5faff, #fff); padding: .9rem 1rem .8rem; }
    .tp-go.is-off { border-style: dashed; }
    .tp-go svg { fill: none; stroke: currentColor; stroke-width: 2; stroke-linecap: round; stroke-linejoin: round; }
    .tp-go__h { display: flex; align-items: center; gap: .7rem; }
    .tp-go__h > svg { flex: none; width: 2.3rem; height: 2.3rem; padding: .5rem; border-radius: .75rem; background: #e0f2fe; color: #0369a1; }
    .tp-go__h > div { flex: 1; }
    .tp-go__h small { display: block; font-size: .64rem; font-weight: 800; letter-spacing: .12em; text-transform: uppercase; color: #0369a1; }
    .tp-go__h b { display: block; font-weight: 800; color: #0b1b2b; font-size: .92rem; }
    .tp-go__h em { flex: none; font-style: normal; font-size: .76rem; font-weight: 800; color: #0b1b2b; border: 1px solid #dbeafe; background: #fff; border-radius: 99px; padding: .15rem .6rem; }
    .tp-go__steps, .tp-cm__steps { list-style: none; margin: .6rem 0 0; padding: 0; display: grid; gap: .3rem; counter-reset: cm; }
    .tp-go__steps li, .tp-cm__steps li { position: relative; display: flex; align-items: center; gap: .5rem; padding-left: 1.45rem; font-size: .8rem; color: #334155; counter-increment: cm; }
    .tp-go__steps li::before, .tp-cm__steps li::before { content: counter(cm); position: absolute; left: 0; width: 1.05rem; height: 1.05rem; border-radius: 99px; display: grid; place-items: center; background: #e2e8f0; color: #475569; font-size: .6rem; font-weight: 800; }
    .tp-go__steps svg, .tp-cm__steps svg { flex: none; width: 1.05rem; height: 1.05rem; color: #0369a1; }
    .tp-go__steps span, .tp-cm__steps span { flex: 1; min-width: 0; }
    .tp-go__steps em, .tp-cm__steps em { flex: none; font-style: normal; font-weight: 800; font-size: .72rem; color: #0b1b2b; }
    .tp-go__note { margin-top: .55rem; font-size: .7rem; color: #64748b; }
    .tp-leg.is-cm { display: block; }
    .tp-cm summary { display: flex; align-items: center; gap: .35rem; cursor: pointer; list-style: none; color: #0369a1; }
    .tp-cm summary::-webkit-details-marker { display: none; }
    .tp-cm summary svg { width: .85rem; height: .85rem; fill: none; stroke: currentColor; stroke-width: 2; stroke-linecap: round; stroke-linejoin: round; }
    .tp-cm summary i { font-style: normal; color: #cbd5e1; }
    .tp-cm summary b { margin-left: .2rem; border-radius: 99px; background: #e0f2fe; padding: 0 .45rem; font-size: .64rem; }
    .tp-cm__steps { margin: .35rem 0 .3rem; font-weight: 600; }
    .tp-cm__steps li { font-size: .74rem; }
    .tp-night { display: inline-flex; align-items: center; gap: .3rem; margin-top: .45rem; border-radius: 99px; background: #ede9fe; color: #5b21b6; font-size: .72rem; font-weight: 800; padding: .2rem .6rem; }
    .tp-night svg { width: .85rem; height: .85rem; }
    .tp-recs__tabs { display: flex; gap: .3rem; margin: .8rem 0 .6rem; overflow-x: auto; scrollbar-width: none; }
    .tp-recs__tabs button { white-space: nowrap; border-radius: 99px; padding: .3rem .7rem; font-size: .74rem; font-weight: 700; background: #f1f5f9; color: #475569; transition: all .2s; }
    .tp-recs__tabs button.is-on { background: #0b1b2b; color: #fff; }
    .tp-recs__list { display: grid; gap: .5rem; max-height: 34rem; overflow-y: auto; padding-right: .15rem; }
    .tp-rec { display: flex; gap: .7rem; align-items: center; border: 1px solid #e3e9f0; border-radius: .9rem; padding: .45rem; background: #fff; animation: tpIn .45s cubic-bezier(.22, 1, .36, 1) both; animation-delay: calc(var(--i, 0) * 35ms); transition: border-color .2s, transform .25s; }
    .tp-rec:hover { border-color: #cbd5e1; transform: translateX(2px); }
    .tp-rec img, .tp-rec > span { width: 3.6rem; height: 3.6rem; border-radius: .65rem; object-fit: cover; flex: none; background: linear-gradient(135deg, #e0f0fa, #fdf3e3); }
    .tp-rec div { min-width: 0; flex: 1; }
    .tp-rec strong { display: block; font-size: .84rem; color: #0b1b2b; line-height: 1.25; }
    .tp-rec small { display: block; font-size: .72rem; color: #64748b; margin-top: .1rem; }
    .tp-rec small.tp-rec__where { color: #9a3412; }
    .tp-rec button { flex: none; width: 2rem; height: 2rem; border-radius: 99px; display: grid; place-items: center; background: #0b1b2b; color: #fff; transition: all .3s cubic-bezier(.34, 1.56, .64, 1); }
    .tp-rec button:hover { background: #ef5b3a; transform: scale(1.08); }
    .tp-rec button svg { width: .95rem; height: .95rem; }
    .tp-rec.is-added { border-color: #86efac; background: #f0fdf4; }
    .tp-rec.is-added button { background: #16a34a; transform: rotate(360deg); }
    .tp-rec--skel span, .tp-rec--skel i { background: linear-gradient(90deg, #eef2f6 25%, #f8fafc 50%, #eef2f6 75%); background-size: 200% 100%; animation: tpShimmer 1.2s linear infinite; }
    .tp-rec--skel i { display: block; height: .6rem; border-radius: 99px; margin: .3rem 0; }
    .tp-rec--skel i + i { width: 60%; }
    @keyframes tpShimmer { to { background-position: -200% 0; } }
    @keyframes tpIn { from { opacity: 0; transform: translateY(8px); } }
    [data-item].tp-new { animation: tpIn .5s cubic-bezier(.22, 1, .36, 1) both; }
    @media (prefers-reduced-motion: reduce) { .tp-rec, [data-item].tp-new { animation: none; } }
</style>
@endpush

@push('scripts')
<script src="{{ asset('vendor/sortable/Sortable.min.js') }}"></script>
@include('dashboard.trips.script')
@endpush
