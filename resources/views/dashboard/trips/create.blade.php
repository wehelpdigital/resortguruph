@extends('layouts.dashboard')
@section('title', 'Plan a new trip')
@section('heading', 'Plan a new trip')

@push('head')
@include('dashboard.trips.builder-styles')
@endpush

@section('content')
@php
    $regions = array_values(array_unique(array_column($destinations, 'region')));
    $order = ['North Luzon', 'Near Manila', 'Bicol', 'Palawan and Mindoro', 'Visayas', 'Mindanao'];
    usort($regions, fn ($a, $b) => array_search($a, $order) <=> array_search($b, $order));
    $interestIcons = [
        'beaches' => '<path d="M2 17c2 0 2-1.5 4-1.5S8 17 10 17s2-1.5 4-1.5 2 1.5 4 1.5 2-1.5 4-1.5"/><path d="M2 21c2 0 2-1.5 4-1.5S8 21 10 21s2-1.5 4-1.5 2 1.5 4 1.5 2-1.5 4-1.5"/><circle cx="16" cy="7" r="3"/>',
        'nature' => '<path d="M3 20h18"/><path d="M5 20l5-9 3 5 2-3 4 7"/><path d="M14 6a2 2 0 1 0 4 0 2 2 0 0 0-4 0"/>',
        'heritage' => '<path d="M3 21h18M5 21V10M19 21V10M9 21v-7M15 21v-7"/><path d="M2 10l10-6 10 6z"/>',
        'food' => '<path d="M3 11h18a9 9 0 0 1-18 0z"/><path d="M8 7c0-1.5 1-1.5 1-3M12 7c0-1.5 1-1.5 1-3M16 7c0-1.5 1-1.5 1-3"/>',
        'culture' => '<path d="M4 4h16v6a8 8 0 0 1-16 0z"/><path d="M9 9h.01M15 9h.01"/><path d="M9 13c1.5 1.5 4.5 1.5 6 0"/>',
        'diving' => '<path d="M2 12c3-3 6-3 9 0s6 3 9 0"/><path d="M16 8l3-3M19 8V5h-3"/><circle cx="7" cy="17" r="1.5"/><circle cx="12" cy="19" r="1"/>',
        'family' => '<circle cx="8" cy="6" r="2.5"/><circle cx="17" cy="9" r="2"/><path d="M4 21v-5a4 4 0 0 1 8 0v5M14 21v-4a3 3 0 0 1 6 0v4"/>',
        'budget' => '<rect x="3" y="6" width="18" height="13" rx="2"/><path d="M3 10h18"/><circle cx="16" cy="14.5" r="1.5"/>',
    ];
    $interestLines = [
        'beaches' => 'Sand, coves and island hops', 'nature' => 'Falls, hikes, caves and lakes', 'heritage' => 'Old churches, houses and museums',
        'food' => 'Local dishes and markets', 'culture' => 'Festivals and living traditions', 'diving' => 'Reefs, snorkeling and dives',
        'family' => 'Easy, safe, fun for kids', 'budget' => 'Free or low-cost sights',
    ];
    // the kinds of trip the first step offers (App\Services\TripThemes): a trail, a hero and markers also pick the province
    $themes = $themes ?? ['trails' => [], 'heroes' => [], 'markers' => [], 'counts' => []];
    $kinds = [
        'trail' => ['Follow a history trail', 'The places of a story, stop by stop', count($themes['trails']) ? count($themes['trails']) . ' trails' : null,
            '<path d="M4 19c3-1 4-4 7-4s4 3 9 2"/><circle cx="5" cy="6" r="2"/><circle cx="18" cy="7" r="2"/><path d="M5 8v4M18 9v5"/>'],
        'hero' => ['In the footsteps of a hero', 'Where Rizal, Bonifacio and other heroes lived and fought', count($themes['heroes']) ? count($themes['heroes']) . ' heroes' : null,
            '<circle cx="12" cy="7" r="3.5"/><path d="M5 21c.6-4.4 3.3-7 7-7s6.4 2.6 7 7"/>'],
        'markers' => ['Historical markers', 'The plaques that mark where history happened', count($themes['markers']) ? count($themes['markers']) . ' provinces' : null,
            '<path d="M5 4h14v11H5zM9 8h6M9 11h4M12 15v6M8 21h8"/>'],
        'food' => ['Food trip', 'Local dishes, markets and food stops', null, $interestIcons['food']],
        'beaches' => ['Beaches and islands', 'Sand, coves and island hops', null, $interestIcons['beaches']],
        'nature' => ['Nature and adventure', 'Falls, hikes, caves and lakes', null, $interestIcons['nature']],
        'custom' => ['Custom trip', 'Pick the place and what you like yourself', null,
            '<path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/>'],
    ];
    // a trail or a hero needs stops in at least one province, markers need a province with enough of them
    if (!$themes['trails']) unset($kinds['trail']);
    if (!$themes['heroes']) unset($kinds['hero']);
    if (!$themes['markers']) unset($kinds['markers']);
    $eras = array_values(array_unique(array_filter(array_column($themes['trails'], 'era'))));
    $placesLine = function (array $provs): string {
        $names = array_column($provs, 0);
        return count($names) <= 2 ? implode(' and ', $names) : $names[0] . ', ' . $names[1] . ' and ' . (count($names) - 2) . ' more';
    };
@endphp

<div class="tw" data-tw @guest data-guest @endguest
     data-recommend="{{ route('dashboard.trips.plan.recommend') }}"
     data-fit="{{ route('dashboard.trips.plan.fit') }}"
     data-store="{{ route('dashboard.trips.plan.store') }}"
     data-gmaps-key="{{ config('services.google_maps.key') }}"
     data-roads="{{ route('dashboard.trips.plan.roads') }}"
     data-places="{{ route('dashboard.trips.plan.places') }}"
     data-hubs="{{ route('dashboard.trips.plan.hubs') }}"
     @if(\App\Support\Phase::businessesOpen()) data-businesses="{{ route('dashboard.trips.plan.businesses') }}" @endif>

    {{-- progress --}}
    <nav class="tw-progress" aria-label="Trip builder steps">
        <ol>
            @foreach(['Trip type', 'Starting point', 'Destination', 'Days and pace', 'Interests', 'Your route', 'Preview'] as $i => $label)
                <li data-step-dot="{{ $i }}" class="{{ $i === 0 ? 'is-on' : '' }}"><span class="tw-progress__n">{{ $i + 1 }}</span><span class="tw-progress__label">{{ $label }}</span></li>
            @endforeach
        </ol>
        <div class="tw-progress__bar"><span data-progress style="width: 6%"></span></div>
    </nav>

    {{-- ============ 0. what kind of trip ============ --}}
    <section class="tw-step is-active" data-step="0">
        <header class="tw-head">
            <p class="tw-eyebrow"><span data-step-of>Step 1 of 7</span></p>
            <h2 class="tw-title">What kind of trip?</h2>
            <p class="tw-lede">Follow a history trail or a hero, find the historical markers, or plan around food, beaches or nature. Or choose everything yourself.</p>
        </header>
        <div class="tw-kinds" role="group" aria-label="Kind of trip">
            @foreach($kinds as $k => [$label, $line, $count, $icon])
                <button type="button" class="tw-kind" data-kind="{{ $k }}" aria-pressed="false" style="--i: {{ $loop->index }}">
                    <span class="tw-kind__icon"><svg viewBox="0 0 24 24" aria-hidden="true">{!! $icon !!}</svg></span>
                    <strong>{{ $label }}</strong>
                    <small>{{ $line }}</small>
                    @if($count)<span class="tw-kind__n">{{ $count }}</span>@endif
                    <span class="tw-tick" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg></span>
                </button>
            @endforeach
        </div>

        @if($themes['trails'])
            <div class="tw-kpanel" data-k-panel="trail" hidden>
                <h3 class="tw-kpanel__h">Which trail?</h3>
                @if(count($eras) > 1)
                    <div class="tw-chips" role="group" aria-label="Filter trails by era">
                        <button type="button" class="tw-chip tw-chip--sm is-on" data-k-era="">All</button>
                        @foreach($eras as $e)<button type="button" class="tw-chip tw-chip--sm" data-k-era="{{ $e }}">{{ $e }}</button>@endforeach
                    </div>
                @endif
                <div class="tw-trails">
                    @foreach($themes['trails'] as $t)
                        <button type="button" class="tw-trail" data-trail="{{ $t['slug'] }}" data-era-of="{{ $t['era'] }}" aria-pressed="false">
                            <span class="tw-trail__img">@if($t['img'])<img src="{{ $t['img'] }}" alt="" loading="lazy">@endif</span>
                            <span class="tw-trail__body">
                                @if($t['period'])<small>{{ $t['period'] }}</small>@endif
                                <strong>{{ $t['t'] }}</strong>
                                <span>{{ $t['n'] }} {{ $t['n'] === 1 ? 'stop' : 'stops' }} in {{ $placesLine($t['provs']) }}</span>
                            </span>
                            <span class="tw-tick" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg></span>
                        </button>
                    @endforeach
                </div>
            </div>
        @endif

        @if($themes['heroes'])
            <div class="tw-kpanel" data-k-panel="hero" hidden>
                <h3 class="tw-kpanel__h">Whose footsteps?</h3>
                <div class="tw-heroes">
                    @foreach($themes['heroes'] as $h)
                        <button type="button" class="tw-hero" data-hero="{{ $h['slug'] }}" aria-pressed="false">
                            <span class="tw-hero__face">@if($h['img'])<img src="{{ $h['img'] }}" alt="" loading="lazy">@else{{ mb_substr($h['short'], 0, 1) }}@endif</span>
                            <span class="tw-hero__body">
                                <strong>{{ $h['t'] }}</strong>
                                <small>{{ $h['years'] }}</small>
                                <span>{{ $h['n'] }} {{ $h['n'] === 1 ? 'place' : 'places' }} in {{ $placesLine($h['provs']) }}</span>
                            </span>
                            <span class="tw-tick" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg></span>
                        </button>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- the province of a trail, a hero or a markers trip --}}
        <div class="tw-kpanel tw-kpanel--where" data-k-panel="where" hidden>
            <h3 class="tw-kpanel__h" data-k-where-h>Where?</h3>
            <p class="tw-hint" data-k-where-sub></p>
            <div class="tw-chips tw-where" data-k-where></div>
        </div>
        <script type="application/json" id="twThemes">@json($themes)</script>
    </section>

    {{-- ============ 1. where the traveler sets off from ============ --}}
    <section class="tw-step" data-step="1" hidden>
        <header class="tw-head">
            <p class="tw-eyebrow"><span data-step-of>Step 2 of 7</span><span data-kind-name></span></p>
            <h2 class="tw-title">Where are you coming from?</h2>
            <p class="tw-lede">We start with Manila: keep it, or change it to your home town or wherever you set off from. We suggest how to get there, step by step, and count the trip in your first day.</p>
        </header>
        <div class="tw-origin">
            <div class="tw-origin__bar">
                <label class="tw-origin__search">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>
                    <input type="search" data-o-q placeholder="Type your town or city, e.g. Quezon City" autocomplete="off" aria-label="Your town or city" aria-controls="twOriginList">
                </label>
                <button type="button" class="tw-soft" data-o-locate><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3"/><circle cx="12" cy="12" r="7"/></svg>Use my location</button>
            </div>
            <p class="tw-hint" data-o-status hidden></p>
            <div class="tw-origin__list" id="twOriginList" data-o-list role="listbox" aria-label="Matching towns"></div>
            <div data-o-popular-box>
                <h3 class="tw-h3">Popular starting points</h3>
                <div class="tw-chips" data-o-popular>
                    @foreach(['Metro Manila|manila', 'Metro Manila|quezon', 'Metro Manila|makati', 'Cebu|cebu', 'Davao del Sur|davao', 'Pampanga|angeles', 'Iloilo|iloilo', 'Benguet|baguio', 'Misamis Oriental|cagayan de oro', 'Negros Occidental|bacolod'] as $k)
                        <button type="button" class="tw-chip" data-o-pick="{{ $k }}">{{ \Illuminate\Support\Str::title(explode('|', $k)[1]) }}</button>
                    @endforeach
                </div>
            </div>
            <div class="tw-origin__picked" data-o-picked hidden></div>
            <p class="tw-origin__skip"><button type="button" class="tw-link" data-o-skip>Skip this, I am already there</button></p>
            <p class="tw-hint">Your location stays on your device: we only use it to find the nearest town.</p>
        </div>
    </section>

    {{-- ============ 2. destination ============ --}}
    <section class="tw-step" data-step="2" hidden>
        <header class="tw-head">
            <p class="tw-eyebrow"><span data-step-of>Step 3 of 7</span><span data-origin-name></span></p>
            <h2 class="tw-title">Where are you headed?</h2>
            <p class="tw-lede">Pick a province. Every place we suggest has a checked photo, and we work out the travel time between stops so your days stay realistic.</p>
        </header>
        @if($destinations)
            <div class="tw-chips" role="group" aria-label="Filter by region">
                <button type="button" class="tw-chip is-on" data-region="">All</button>
                @foreach($regions as $r)<button type="button" class="tw-chip" data-region="{{ $r }}">{{ $r }}</button>@endforeach
            </div>
            <div class="tw-dests">
                @foreach($destinations as $i => $d)
                    <button type="button" class="tw-dest" data-dest="{{ $d['p'] }}" data-region-of="{{ $d['region'] }}" data-ll="{{ isset($d['ll']) ? implode(',', $d['ll']) : '' }}" data-isl="{{ $d['i'] ?? '' }}" data-n="{{ $i }}" style="--i: {{ $i }}" aria-pressed="false">
                        <img src="{{ $d['cover'] }}" alt="" loading="{{ $i < 8 ? 'eager' : 'lazy' }}">
                        <span class="tw-dest__shade"></span>
                        <span class="tw-dest__region">{{ $d['region'] }}</span>
                        <span class="tw-dest__body">
                            <strong>{{ $d['p'] }}</strong>
                            <span>{{ $d['n'] }} places · {{ $d['towns'] }} {{ $d['towns'] === 1 ? 'town' : 'towns' }}</span>
                            <span class="tw-dest__from" data-dest-from hidden></span>
                            <span class="tw-dest__theme" data-dest-theme hidden></span>
                        </span>
                        <span class="tw-tick" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg></span>
                    </button>
                @endforeach
            </div>
        @else
            <p class="d-card p-6 text-slate-600">Destinations are still being prepared. Please check back soon, or go back to <a class="text-brand-700 font-semibold underline" href="{{ route('dashboard.trips.index') }}">My trips</a>.</p>
        @endif
    </section>

    {{-- ============ 3. days and pace ============ --}}
    <section class="tw-step" data-step="3" hidden>
        <header class="tw-head">
            <p class="tw-eyebrow"><span data-step-of>Step 4 of 7</span> · <span data-dest-name></span></p>
            <h2 class="tw-title">How long, and how fast?</h2>
            <p class="tw-lede">The number of days and your pace decide how many places fit. Travel time between towns counts too.</p>
        </header>
        <div class="tw-grid2">
            <div class="tw-panel">
                <h3 class="tw-h3">Days</h3>
                <div class="tw-stepper">
                    <button type="button" class="tw-stepper__btn" data-days-step="-1" aria-label="One day less"><svg viewBox="0 0 24 24"><path d="M5 12h14"/></svg></button>
                    <output class="tw-stepper__n" data-days aria-live="polite">3</output>
                    <button type="button" class="tw-stepper__btn" data-days-step="1" aria-label="One day more"><svg viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg></button>
                </div>
                <div class="tw-quick">
                    @foreach([2, 3, 4, 5, 7] as $n)<button type="button" class="tw-chip tw-chip--sm" data-days-set="{{ $n }}">{{ $n }} days</button>@endforeach
                </div>
                <h3 class="tw-h3 mt-6">When</h3>
                <div class="tw-when">
                    <input type="date" data-date min="{{ now()->toDateString() }}" class="tw-input" aria-label="Start date">
                    <label class="tw-toggle"><input type="checkbox" data-flexible checked><span>Not sure yet</span></label>
                </div>
                <p class="tw-hint">With a date, we also show festivals happening that month.</p>
            </div>
            <div class="tw-panel">
                <h3 class="tw-h3">Who is going</h3>
                <div class="tw-opts tw-opts--4">
                    @foreach([
                        'Solo' => '<circle cx="12" cy="7" r="3"/><path d="M6 21v-3a6 6 0 0 1 12 0v3"/>',
                        'Couple' => '<circle cx="8.5" cy="7" r="2.6"/><circle cx="15.5" cy="7" r="2.6"/><path d="M3.5 20v-2.5a5 5 0 0 1 10 0V20M10.5 20v-2.5a5 5 0 0 1 10 0V20"/>',
                        'Friends' => '<circle cx="6" cy="8" r="2.2"/><circle cx="12" cy="6.5" r="2.4"/><circle cx="18" cy="8" r="2.2"/><path d="M2.5 19v-1.5a3.5 3.5 0 0 1 7 0V19M8 19v-2a4 4 0 0 1 8 0v2M14.5 19v-1.5a3.5 3.5 0 0 1 7 0V19"/>',
                        'Family with kids' => '<circle cx="8" cy="6" r="2.5"/><circle cx="17" cy="10" r="1.8"/><path d="M4 21v-5a4 4 0 0 1 8 0v5M14.5 21v-3.5a2.5 2.5 0 0 1 5 0V21"/>',
                    ] as $label => $icon)
                        <button type="button" class="tw-opt" data-who="{{ $label }}" aria-pressed="false">
                            <svg viewBox="0 0 24 24" aria-hidden="true">{!! $icon !!}</svg><span>{{ $label }}</span>
                        </button>
                    @endforeach
                </div>
                <h3 class="tw-h3 mt-6">Pace</h3>
                <div class="tw-opts tw-opts--3">
                    @foreach([
                        'relaxed' => ['Relaxed', 'Late starts, 2 to 3 stops a day', '<path d="M4 10h13v4a6 6 0 0 1-6 6h-1a6 6 0 0 1-6-6z"/><path d="M17 11h1.5a2.5 2.5 0 0 1 0 5H17"/><path d="M8 3c0 1.5 1 1.5 1 3M12 3c0 1.5 1 1.5 1 3"/>'],
                        'balanced' => ['Balanced', 'A full day, 3 to 4 stops', '<circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/>'],
                        'packed' => ['Packed', 'Early to late, up to 5 stops', '<path d="M13 2L4 14h7l-1 8 9-12h-7z"/>'],
                    ] as $k => [$label, $line, $icon])
                        <button type="button" class="tw-opt tw-opt--pace" data-pace="{{ $k }}" aria-pressed="{{ $k === 'balanced' ? 'true' : 'false' }}">
                            <svg viewBox="0 0 24 24" aria-hidden="true">{!! $icon !!}</svg><span>{{ $label }}</span><small>{{ $line }}</small>
                        </button>
                    @endforeach
                </div>
                <h3 class="tw-h3 mt-6">Getting around</h3>
                <div class="tw-opts tw-opts--3">
                    @foreach([
                        'car' => ['Car or hired van', 'Your own car, a rental, or a van with a driver', '<path d="M5 16l1.5-5h11L19 16"/><rect x="3" y="16" width="18" height="4" rx="1"/><circle cx="7" cy="20" r="1"/><circle cx="17" cy="20" r="1"/>'],
                        'commute' => ['Commute', 'Buses, jeepneys, vans and tricycles. Slower, with waits', '<rect x="4" y="3" width="16" height="15" rx="2"/><path d="M4 11h16M8 21v-3M16 21v-3"/>'],
                        'moto' => ['Motorbike or scooter', 'Popular on the islands. Quick for short hops', '<circle cx="5.5" cy="17" r="3"/><circle cx="18.5" cy="17" r="3"/><path d="M5.5 17l4-7h5l4 7M12 10l-1.5-4H8"/>'],
                    ] as $k => [$label, $line, $icon])
                        <button type="button" class="tw-opt tw-opt--pace" data-transport="{{ $k }}" aria-pressed="{{ $k === 'car' ? 'true' : 'false' }}">
                            <svg viewBox="0 0 24 24" aria-hidden="true">{!! $icon !!}</svg><span>{{ $label }}</span><small>{{ $line }}</small>
                        </button>
                    @endforeach
                </div>
                <p class="tw-hint">This sets the travel time between places. With Commute, you pick the rides step by step: tricycle, jeepney, bus, ferry.</p>
                <h3 class="tw-h3 mt-6">Hours a day</h3>
                <div class="tw-hours">
                    <div class="tw-stepper tw-stepper--sm">
                        <button type="button" class="tw-stepper__btn" data-hours-step="-1" aria-label="One hour less"><svg viewBox="0 0 24 24"><path d="M5 12h14"/></svg></button>
                        <output class="tw-stepper__n" data-hours aria-live="polite">9</output>
                        <button type="button" class="tw-stepper__btn" data-hours-step="1" aria-label="One hour more"><svg viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg></button>
                    </div>
                    <p class="tw-hint">Sightseeing plus travel. We warn you when a day runs longer, and you can still keep it: some places are best at night.</p>
                </div>
            </div>
        </div>
    </section>

    {{-- ============ 4. interests ============ --}}
    <section class="tw-step" data-step="4" hidden>
        <header class="tw-head">
            <p class="tw-eyebrow"><span data-step-of>Step 5 of 7</span> · <span data-dest-name></span></p>
            <h2 class="tw-title">What do you love doing?</h2>
            <p class="tw-lede">Pick as many as you like. We take turns between them so one does not crowd out the rest.</p>
        </header>
        <div class="tw-interests">
            @foreach($interests as $k => $label)
                <button type="button" class="tw-int" data-int="{{ $k }}" aria-pressed="false" style="--i: {{ $loop->index }}">
                    <span class="tw-int__icon"><svg viewBox="0 0 24 24" aria-hidden="true">{!! $interestIcons[$k] ?? '' !!}</svg></span>
                    <strong>{{ $label }}</strong>
                    <small>{{ $interestLines[$k] ?? '' }}</small>
                    <span class="tw-tick" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg></span>
                </button>
            @endforeach
        </div>
    </section>

    {{-- ============ 5. route, stop by stop ============ --}}
    <section class="tw-step" data-step="5" hidden>
        <header class="tw-head">
            <p class="tw-eyebrow"><span data-step-of>Step 6 of 7</span> · <span data-dest-name></span></p>
            <h2 class="tw-title" data-r-title>Where do you start?</h2>
            <p class="tw-lede" data-r-lede>Pick the town you arrive in or stay in. Then add stops one at a time; we only show places that still fit the hours left in your day.</p>
        </header>

        <div class="tw-route">
            <div class="tw-route__main">
                {{-- start --}}
                <div data-r-start>
                    <div class="tw-starts" data-r-starts>
                        @for($i = 0; $i < 4; $i++)<div class="tw-skel__card" style="--i: {{ $i }}"><span></span><i></i><i></i></div>@endfor
                    </div>
                    <details class="tw-other" data-r-other hidden>
                        <summary>Start somewhere else</summary>
                        <div class="tw-other__list" data-r-other-list></div>
                    </details>
                </div>

                {{-- pick the next stop --}}
                <div data-r-pick hidden>
                    <div class="tw-today" data-r-today>
                        <div class="tw-daytabs" data-r-daytabs role="tablist" aria-label="Days"></div>
                        <div class="tw-today__top">
                            <span class="tw-today__where"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21s-7-7.5-7-13a7 7 0 0 1 14 0c0 5.5-7 13-7 13z"/><circle cx="12" cy="8" r="2.5"/></svg>Starting from <b data-r-here>town</b></span>
                            <span class="tw-today__left" data-r-left>9 h left today</span>
                        </div>
                        <div class="tw-today__bar"><i data-r-bar></i></div>
                        <p class="tw-today__trip" data-r-trip hidden></p>
                    </div>
                    <div class="tw-tip" data-r-tip hidden aria-live="polite"></div>
                    <div class="tw-theme" data-r-theme hidden aria-live="polite"></div>
                    <div class="tw-tabs" data-r-tabs role="tablist" aria-label="Show"></div>
                    <div data-r-list aria-live="polite"></div>
                    <details class="tw-notyet" data-r-later hidden>
                        <summary data-r-later-sum>Does not fit today</summary>
                        <div class="tw-cards tw-cards--dim" data-r-later-list></div>
                    </details>
                </div>
            </div>

            {{-- the route so far --}}
            <aside class="tw-route__side" data-r-side hidden>
                <div class="tw-side">
                    <div class="tw-side__head">
                        <h3>Your route</h3>
                        <button type="button" class="tw-link" data-r-undo hidden><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 14L4 9l5-5"/><path d="M4 9h11a5 5 0 0 1 0 10h-3"/></svg>Undo</button>
                    </div>
                    <svg class="tw-mini" data-r-mini viewBox="0 0 400 260" role="img" aria-label="Map of your route so far"></svg>
                    <p class="tw-side__hint">Use &minus; and + beside a stop to set how long you will stay there. The hours left in the day follow.</p>
                    <ol class="tw-legs" data-r-legs></ol>
                    <div class="tw-side__actions">
                        <button type="button" class="tw-soft" data-r-arrange hidden title="Group your stops by location across the days"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h10M4 12h7M4 18h4"/><path d="M17 4v16M17 20l-3-3M17 20l3-3"/></svg>Auto-arrange by location</button>
                        <button type="button" class="tw-soft" data-r-suggest><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3l1.9 5.1L19 10l-5.1 1.9L12 17l-1.9-5.1L5 10l5.1-1.9z"/></svg>Fill this day for me</button>
                        <button type="button" class="tw-soft tw-soft--ink" data-r-end>End this day</button>
                    </div>
                    <div class="tw-endday" data-r-endday hidden></div>
                </div>
            </aside>
        </div>
    </section>

    {{-- ============ 6. preview ============ --}}
    <section class="tw-step" data-step="6" hidden>
        <header class="tw-head tw-head--row">
            <div>
                <p class="tw-eyebrow"><span data-step-of>Step 7 of 7</span> · <span data-dest-name></span></p>
                <h2 class="tw-title">Your route, day by day</h2>
                <p class="tw-lede">Watch the drive play out, check the times, then create your trip. You can still change anything afterwards.</p>
            </div>
            <label class="tw-name">
                <span>Trip name</span>
                <input type="text" maxlength="160" data-title class="tw-input" placeholder="My trip">
            </label>
        </header>
        <div class="tw-preview">
            <div class="tw-map">
                <div class="tw-map__bar">
                    <div class="tw-map__days" data-p-days></div>
                    <div class="tw-map__ctl">
                        <div class="tw-seg-toggle tw-seg-toggle--text" role="group" aria-label="Map" data-p-views>
                            <button type="button" class="is-on" data-p-view="anim" aria-pressed="true">Animated route</button>
                            <button type="button" data-p-view="roads" aria-pressed="false">Road directions</button>
                        </div>
                        <span class="tw-mode" data-p-mode>By car</span>
                        <button type="button" class="tw-soft" data-p-replay><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/></svg>Play again</button>
                    </div>
                </div>
                <div class="tw-map__gm" data-p-gm>
                    <iframe class="tw-gm__base" data-p-base title="Google map under your route" tabindex="-1" aria-hidden="true" referrerpolicy="no-referrer-when-downgrade"></iframe>
                    <svg class="tw-map__svg" data-p-map viewBox="0 0 1000 620" role="img" aria-label="Animated map of your route"></svg>
                    <div class="tw-gm__shield" data-p-shield></div>
                    <iframe class="tw-gm__dir" data-p-dir title="Google directions for the day" allowfullscreen referrerpolicy="no-referrer-when-downgrade" hidden></iframe>
                    <div class="tw-gm__canvas" data-p-canvas hidden></div>
                    <div class="tw-gm__wait" data-p-wait hidden>Loading Google Maps…</div>
                </div>
                <div class="tw-map__foot">
                    <p class="tw-map__note" data-p-note>Your route on Google Maps.</p>
                    <a class="tw-map__open" data-p-open href="#" target="_blank" rel="noopener nofollow">Open in Google Maps<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 17L17 7M9 7h8v8"/></svg></a>
                </div>
            </div>
            <div class="tw-itin" data-p-itin></div>
        </div>
        <div class="tw-foods" data-p-foods hidden>
            <h3 class="tw-h3">Local food on your route</h3>
            <p class="tw-hint">Tap the dishes you want to try. They are added to the day you pass through their town.</p>
            <div class="tw-foods__list" data-p-foods-list></div>
        </div>
    </section>

    {{-- ============ action bar ============ --}}
    <div class="tw-dock" data-dock>
        <div class="tw-dock__in">
            <button type="button" class="tw-back" data-back hidden><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 18l-6-6 6-6"/></svg><span>Back</span></button>
            <p class="tw-dock__hint" data-hint>Choose the kind of trip you want.</p>
            <div class="tw-dock__go">
                <button type="button" class="tw-next" data-next aria-disabled="true"><span data-next-label>Next</span><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg></button>
            </div>
        </div>
    </div>

    {{-- a warning the traveler can override (a long day) --}}
    <div class="tw-ask" data-ask hidden role="dialog" aria-modal="true" aria-labelledby="twAskTitle">
        <div class="tw-ask__card">
            <span class="tw-ask__icon" aria-hidden="true"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg></span>
            <h3 id="twAskTitle" data-ask-title>A long day</h3>
            <div class="tw-ask__msg" data-ask-msg></div>
            <div class="tw-ask__btns">
                <button type="button" class="tw-soft" data-ask-no>Cancel</button>
                <button type="button" class="tw-next is-ready" data-ask-ok>Keep it</button>
            </div>
        </div>
    </div>

    {{-- building overlay --}}
    <div class="tw-build" data-build hidden>
        <div class="tw-build__card">
            <svg class="tw-build__route" viewBox="0 0 240 90" aria-hidden="true">
                <path class="tw-build__path" d="M10 70 C 50 10, 80 10, 110 45 S 170 85, 230 20"/>
                <circle class="tw-build__pin tw-build__pin--a" cx="10" cy="70" r="6"/>
                <circle class="tw-build__pin tw-build__pin--b" cx="110" cy="45" r="6"/>
                <circle class="tw-build__pin tw-build__pin--c" cx="230" cy="20" r="6"/>
            </svg>
            <p class="tw-build__title">Building your days</p>
            <p class="tw-build__step" data-build-step>Placing your stops by town</p>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('vendor/sortable/Sortable.min.js') }}"></script>
@include('dashboard.trips.builder-script')
@if(\App\Support\Phase::businessesOpen())<script src="{{ asset('js/rg-bz.js') }}" defer></script>@endif
@endpush
