<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Dashboard') · {{ \App\Models\RgSetting::get('site_name', 'Tourist Guide Ph') }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/brand/favicon.svg') }}">
    <script src="{{ asset('vendor/tailwind/tailwind-3.4.17-forms-typography.js') }}"></script>
    <script>
        tailwind.config = { theme: { extend: {
            colors: {
                brand: { 50: '#eef6fb', 100: '#d6eaf5', 200: '#afd5ec', 300: '#7bb9de', 400: '#4499cc', 500: '#217db6', 600: '#13669c', 700: '#11527f', 800: '#13466a', 900: '#153b59' },
                coral: { 50: '#fdf1ee', 100: '#fbded7', 400: '#f27a5e', 500: '#ef5b3a', 600: '#d9462a', 700: '#b4361f' },
                ink: { 700: '#1d3047', 800: '#13263a', 900: '#0b1b2b' },
                sand: { 50: '#fdfaf5', 100: '#fbf6ee', 200: '#f0e4cf' },
            },
            fontFamily: { sans: ['Inter', 'system-ui'], display: ['"Plus Jakarta Sans"', 'Inter', 'system-ui'] } } } }
    </script>
    <link href="/vendor/fonts/fonts.css" rel="stylesheet">
    <style>
        h1, h2, h3 { font-family: "Plus Jakarta Sans", Inter, system-ui, sans-serif; letter-spacing: -0.015em; }
        .dn-link { display: flex; align-items: center; gap: .7rem; padding: .55rem .75rem; border-radius: .75rem; color: #b9c6d4; font-weight: 500; }
        .dn-link:hover { background: rgba(255,255,255,.06); color: #fff; }
        .dn-link.is-on { background: rgba(255,255,255,.1); color: #fff; box-shadow: inset 3px 0 0 #ef5b3a; }
        .dn-link svg { width: 1.15rem; height: 1.15rem; flex: none; opacity: .85; }
        .dn-sec { padding: 1rem .75rem .35rem; font-size: .66rem; font-weight: 800; letter-spacing: .16em; text-transform: uppercase; color: #6f8399; }
        .dn-badge { margin-left: auto; border-radius: 999px; padding: 0 .5rem; font-size: .72rem; font-weight: 700; background: rgba(255,199,74,.16); color: #ffd477; }
        .d-card { border-radius: 1.1rem; border: 1px solid #e3e9f0; background: #fff; }
        .d-btn { display: inline-flex; align-items: center; justify-content: center; gap: .45rem; border-radius: .8rem; padding: .6rem 1rem; font-weight: 700; font-size: .9rem; transition: background .15s, box-shadow .15s; }
        .d-btn--coral { background: #ef5b3a; color: #fff; } .d-btn--coral:hover { background: #d9462a; }
        .d-btn--ink { background: #0b1b2b; color: #fff; } .d-btn--ink:hover { background: #1d3047; }
        .d-btn--ghost { background: #fff; color: #0b1b2b; border: 1px solid #d5dde6; } .d-btn--ghost:hover { background: #f4f7fa; }
        .d-btn svg { width: 1rem; height: 1rem; }
        @media (max-width: 767px) {
            #dashSidebar { display: flex; transform: translateX(-100%); transition: transform .25s ease; z-index: 50; }
            #dashSidebar.is-open { transform: translateX(0); box-shadow: 20px 0 40px -20px rgba(0,0,0,.5); }
        }
        #dashBackdrop { transition: opacity .25s ease; }
    </style>
    {{-- Google Analytics page view (App\Support\SiteTags): before anything that sends an event --}}
    {!! \App\Support\SiteTags::headScripts() !!}
    @include('layouts.partials.sign-up-event')
    @stack('head')
    {{-- visitor behavior (first-party, App\Support\Behavior): the trip planner funnel; member pages keep no clicked text --}}
    {!! \App\Support\Behavior::tags() !!}
    {{-- a trip planned before signing up, just saved (TripsController::finishPlan): counted here, the builder counts the others --}}
    @if(session('trip_created'))
        <script>if (window.rgTrack) rgTrack('trip_created', @json(session('trip_created.prov')), @json(session('trip_created.days'))); if (window.rgGtag) rgGtag('trip_created'); else if (window.gtag) gtag('event', 'trip_created');</script>
    @endif
</head>
<body class="bg-slate-100 text-slate-800 antialiased">
@php
    $owner = auth()->user();
    $traveler = $owner && $owner->isTraveler();
    $bizOpen = \App\Support\Phase::businessesOpen();
    // the paid listing tools (resorts, bids, Gold Points) while those are open, or for accounts that already use them
    $listingTools = $owner && !$traveler && (\App\Support\Phase::listingsOpen() || !$bizOpen || $owner->resorts()->exists());
    $bal = $listingTools ? $owner->gold_points_balance : 0;
    $bizCount = ($owner && !$traveler && $bizOpen) ? \App\Models\RgBusiness::where('owner_id', $owner->id)->count() : 0;
    $tripCount = $owner ? \App\Models\RgTrip::where('owner_id', $owner->id)->count() : 0;
    $ico = [
        'home' => '<path d="M3 11l9-8 9 8"/><path d="M5 10v10h14V10"/>',
        'map' => '<path d="M9 4L3 6v14l6-2 6 2 6-2V4l-6 2-6-2z"/><path d="M9 4v14M15 6v14"/>',
        'bed' => '<path d="M3 18V8M21 18v-5a3 3 0 0 0-3-3H10v8"/><path d="M3 14h18"/><circle cx="6.5" cy="11" r="1.5"/>',
        'chart' => '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>',
        'coin' => '<circle cx="12" cy="12" r="8"/><path d="M12 8v8M9.5 10.5h4a1.5 1.5 0 0 1 0 3h-3a1.5 1.5 0 0 0 0 3h4"/>',
        'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
        'out' => '<path d="M15 4h4v16h-4"/><path d="M10 8l-4 4 4 4M6 12h10"/>',
        'globe' => '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18"/>',
        'plus' => '<path d="M12 5v14M5 12h14"/>',
        'store' => '<path d="M4 10v10h16V10"/><path d="M2.5 10 5 4h14l2.5 6z"/><path d="M9.5 20v-5h5v5"/>',
        'spark' => '<path d="M3 17l5-5 4 4 8-8"/><path d="M15 8h5v5"/>',
        'users' => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0"/><path d="M16 4.6a3.5 3.5 0 0 1 0 6.8M17.5 14.2A6.5 6.5 0 0 1 21.5 20"/>',
    ];
    $svg = fn ($k) => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $ico[$k] . '</svg>';
    $link = function ($route, $label, $icon, $active, $badge = null) use ($svg) {
        return '<a href="' . e($route) . '" class="dn-link ' . ($active ? 'is-on' : '') . '">' . $svg($icon) . '<span>' . e($label) . '</span>' . ($badge !== null ? '<span class="dn-badge">' . e($badge) . '</span>' : '') . '</a>';
    };
@endphp
<div class="min-h-screen flex">
    <div id="dashBackdrop" class="fixed inset-0 bg-slate-900/50 z-40 opacity-0 pointer-events-none md:hidden" onclick="rgDashNav(false)"></div>
    <aside id="dashSidebar" class="w-64 bg-[#0b1b2b] text-slate-300 hidden md:flex flex-col fixed inset-y-0 overflow-y-auto">
        <div class="p-5 border-b border-white/5">
            <a href="{{ route('home') }}" class="text-white font-bold flex items-center gap-2.5"><img src="{{ asset('images/brand/logo-mark.svg') }}" alt="" class="w-8 h-8"><span style="font-family:'Plus Jakarta Sans',Inter,sans-serif;font-weight:800;letter-spacing:-.03em">Tourist<span style="color:#7bb9de">Guide</span><span style="color:#ef5b3a">.ph</span></span></a>
        </div>
        @if(!$owner)
        {{-- signed out: only the trip builder is open --}}
        <nav class="flex-1 p-3 text-sm">
            {!! $link(route('dashboard.trips.create'), 'Plan a new trip', 'map', request()->routeIs('dashboard.trips.create')) !!}
            <p class="dn-sec">Account</p>
            {!! $link(\App\Support\Phase::signUpUrl(), 'Create a free account', 'plus', false) !!}
            {!! $link(route('login', ['for' => 'trips']), 'Sign in', 'user', false) !!}
            {!! $link(route('home'), 'Back to the site', 'globe', false) !!}
        </nav>
        @else
        <nav class="flex-1 p-3 text-sm">
            {!! $link(route('dashboard.index'), 'Overview', 'home', request()->routeIs('dashboard.index')) !!}
            <p class="dn-sec">Plan</p>
            {!! $link(route('dashboard.trips.index'), 'My trips', 'map', request()->routeIs('dashboard.trips.*'), $tripCount ?: null) !!}
            {!! $link(route('dashboard.community'), 'Community trips', 'users', request()->routeIs('dashboard.community*')) !!}
            @unless($traveler)
                <p class="dn-sec">Business</p>
                @if($bizOpen)
                    {!! $link(route('dashboard.businesses.index'), 'My businesses', 'store', request()->routeIs('dashboard.businesses.index', 'dashboard.businesses.create', 'dashboard.businesses.edit', 'dashboard.businesses.placements'), $bizCount ?: null) !!}
                    {!! $link(route('dashboard.businesses.insights'), 'Insights', 'spark', request()->routeIs('dashboard.businesses.insights')) !!}
                @endif
                @if($listingTools)
                    {!! $link(route('dashboard.resorts.index'), 'My resorts', 'bed', request()->routeIs('dashboard.resorts.*')) !!}
                    {!! $link(route('dashboard.listings'), 'Listings and bids', 'chart', request()->routeIs('dashboard.listings*')) !!}
                    {!! $link(route('dashboard.gp.index'), 'Gold Points', 'coin', request()->routeIs('dashboard.gp.*'), number_format($bal)) !!}
                @endif
                {!! $link(route('dashboard.history'), 'Activity log', 'clock', request()->routeIs('dashboard.history')) !!}
            @endunless
            <p class="dn-sec">Account</p>
            {!! $link(route('dashboard.profile.edit'), 'Profile', 'user', request()->routeIs('dashboard.profile.*')) !!}
            {!! $link(route('home'), 'Back to the site', 'globe', false) !!}
        </nav>
        @if($traveler && ($bizOpen || \App\Support\Phase::listingsOpen()))
            <div class="m-3 rounded-2xl bg-white/5 p-4 text-xs text-slate-300 leading-relaxed">
                {{ $bizOpen ? 'Own a resort, restaurant, shop or tour? Add it for free.' : 'Run a resort, restaurant or tour?' }}
                <form action="{{ route('dashboard.profile.business') }}" method="POST" class="mt-2">@csrf<button class="font-semibold text-coral-400 hover:text-white">Switch on business tools &rarr;</button></form>
            </div>
        @endif
        <div class="p-3 border-t border-white/5">
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button class="dn-link w-full">{!! $svg('out') !!}<span>Log out</span></button>
            </form>
        </div>
        @endif
    </aside>

    <div class="flex-1 md:ml-64 min-w-0">
        <header class="bg-white/90 backdrop-blur border-b border-slate-200 sticky top-0 z-20">
            <div class="px-4 md:px-8 h-14 flex items-center justify-between gap-3">
                <div class="flex items-center gap-2 min-w-0">
                    <button type="button" class="md:hidden -ml-1.5 inline-flex items-center justify-center w-10 h-10 rounded-lg hover:bg-slate-100" onclick="rgDashNav(true)" aria-label="Open menu" aria-controls="dashSidebar">
                        <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h10"/></svg>
                    </button>
                    <h1 class="font-bold text-ink-900 truncate">@yield('heading', 'Dashboard')</h1>
                </div>
                <div class="flex items-center gap-3 text-sm text-slate-600">
                    @yield('header_actions')
                    @if($owner)
                    <span class="hidden sm:inline">Hi, <strong class="text-ink-900">{{ \Illuminate\Support\Str::of($owner->name)->before(' ') }}</strong></span>
                    @else
                    <a href="{{ route('login', ['for' => 'trips']) }}" class="font-semibold text-brand-700 hover:underline">Sign in</a>
                    @endif
                </div>
            </div>
        </header>

        <main class="p-4 md:p-8">
            @if(session('flash'))
                <div class="mb-5 p-3 rounded-xl bg-emerald-50 text-emerald-800 border border-emerald-200 text-sm">{{ session('flash') }}</div>
            @endif
            @if($errors->any())
                <div class="mb-5 p-3 rounded-xl bg-rose-50 text-rose-800 border border-rose-200 text-sm">{{ $errors->first() }}</div>
            @endif
            @yield('content')
        </main>
    </div>
</div>

<script>
function rgDashNav(open) {
    var sb = document.getElementById('dashSidebar'), bd = document.getElementById('dashBackdrop');
    if (!sb || !bd) return;
    sb.classList.toggle('is-open', open);
    bd.style.opacity = open ? '1' : '0';
    bd.style.pointerEvents = open ? 'auto' : 'none';
}
document.addEventListener('keydown', function (e) { if (e.key === 'Escape') rgDashNav(false); });
</script>
@stack('scripts')
</body>
</html>
