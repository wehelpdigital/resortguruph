<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Admin') · Tourist Guide PH admin</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/brand/favicon.svg') }}">
    <script src="{{ asset('vendor/tailwind/tailwind-3.4.17-forms-typography.js') }}"></script>
    <script>
        tailwind.config = { theme: { extend: {
            colors: { brand: { 50: '#eef6fb', 100: '#d6eaf5', 300: '#7bb9de', 500: '#217db6', 600: '#13669c', 700: '#11527f' }, coral: { 50: '#fdf1ee', 400: '#f27a5e', 500: '#ef5b3a', 600: '#d9462a' }, ink: { 700: '#1d3047', 800: '#13263a', 900: '#0b1b2b' }, sand: { 100: '#fbf6ee', 200: '#f0e4cf' } },
            fontFamily: { sans: ['Inter', 'system-ui'], display: ['"Plus Jakarta Sans"', 'Inter', 'system-ui'] } } } }
    </script>
    <link href="/vendor/fonts/fonts.css" rel="stylesheet">
    <style>
        h1, h2, h3 { font-family: "Plus Jakarta Sans", Inter, system-ui, sans-serif; letter-spacing: -0.015em; }
        .an-link { display: flex; align-items: center; gap: .7rem; padding: .55rem .75rem; border-radius: .75rem; color: #c3cfdb; font-weight: 500; }
        .an-link:hover { background: rgba(255,255,255,.06); color: #fff; }
        .an-link.is-on { background: rgba(255,255,255,.1); color: #fff; box-shadow: inset 3px 0 0 #ffc74a; }
        .an-link svg { width: 1.1rem; height: 1.1rem; flex: none; opacity: .85; }
        .an-badge { margin-left: auto; border-radius: 999px; padding: 0 .5rem; font-size: .72rem; font-weight: 700; background: #ef5b3a; color: #fff; }
        .a-card { border-radius: 1.1rem; border: 1px solid #e3e9f0; background: #fff; }
        .a-btn { display: inline-flex; align-items: center; justify-content: center; gap: .4rem; border-radius: .7rem; padding: .5rem .9rem; font-weight: 700; font-size: .85rem; }
        .a-btn--ink { background: #0b1b2b; color: #fff; } .a-btn--ink:hover { background: #1d3047; }
        .a-btn--ghost { background: #fff; border: 1px solid #d5dde6; color: #0b1b2b; } .a-btn--ghost:hover { background: #f4f7fa; }
        .a-btn--ok { background: #047857; color: #fff; } .a-btn--warn { background: #fff; border: 1px solid #fecaca; color: #b91c1c; }
        .a-table { width: 100%; font-size: .875rem; }
        .a-table th { text-align: left; font-size: .7rem; text-transform: uppercase; letter-spacing: .1em; color: #64748b; padding: .6rem .75rem; border-bottom: 1px solid #e3e9f0; font-weight: 700; }
        .a-table td { padding: .65rem .75rem; border-bottom: 1px solid #f1f5f9; vertical-align: top; }
        .a-pill { display: inline-block; border-radius: 999px; padding: .1rem .55rem; font-size: .72rem; font-weight: 700; }
        @media (max-width: 1023px) { #adminSidebar { transform: translateX(-100%); transition: transform .25s ease; z-index: 50; } #adminSidebar.is-open { transform: none; } }
    </style>
</head>
<body class="bg-slate-100 text-slate-800 antialiased">
@php
    $me = auth('admin')->user();
    $pendingResorts = \App\Models\RgResort::where('status', 'pending_review')->count();
    $nav = [
        ['admin.dashboard', 'Dashboard', '<path d="M3 11l9-8 9 8"/><path d="M5 10v10h14V10"/>', null, 'admin.dashboard'],
        ['admin.accounts', 'Accounts', '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0M16 4.5a3.5 3.5 0 0 1 0 7M21.5 20a6.5 6.5 0 0 0-4-6"/>', null, 'admin.accounts*'],
        ['admin.trips', 'Trips', '<path d="M9 4L3 6v14l6-2 6 2 6-2V4l-6 2-6-2z"/><path d="M9 4v14M15 6v14"/>', null, 'admin.trips*'],
        ['admin.resorts', 'Resort reviews', '<path d="M3 18V8M21 18v-5a3 3 0 0 0-3-3H10v8"/><path d="M3 14h18"/>', $pendingResorts ?: null, 'admin.resorts*'],
        ['admin.businesses', 'Businesses', '<path d="M4 10h16v10H4zM3 10l1.5-5h15L21 10M9 20v-5h6v5"/>', null, 'admin.businesses*'],
        ['admin.ai', 'AI planner usage', '<path d="M12 3l1.9 5.1L19 10l-5.1 1.9L12 17l-1.9-5.1L5 10l5.1-1.9z"/>', null, 'admin.ai'],
        ['admin.content', 'Content coverage', '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>', null, 'admin.content'],
    ];
    if ($me && $me->role === 'admin') $nav[] = ['admin.settings', 'Settings', '<circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3M4.9 4.9l2.1 2.1M17 17l2.1 2.1M4.9 19.1L7 17M17 7l2.1-2.1"/>', null, 'admin.settings*'];
@endphp
<div class="min-h-screen lg:flex">
    <aside id="adminSidebar" class="fixed inset-y-0 left-0 w-64 bg-[#13263a] text-slate-300 flex flex-col overflow-y-auto">
        <div class="p-5 border-b border-white/5">
            <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2.5 text-white"><img src="{{ asset('images/brand/logo-mark.svg') }}" alt="" class="w-8 h-8"><span><span class="block font-extrabold leading-tight" style="font-family:'Plus Jakarta Sans'">Tourist Guide PH</span><span class="block text-[.68rem] font-bold uppercase tracking-[.18em] text-amber-300">Site admin</span></span></a>
        </div>
        <nav class="flex-1 p-3 space-y-0.5 text-sm">
            @foreach($nav as [$route, $label, $icon, $badge, $pattern])
                <a href="{{ route($route) }}" class="an-link {{ request()->routeIs($pattern) ? 'is-on' : '' }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $icon !!}</svg><span>{{ $label }}</span>@if($badge)<span class="an-badge">{{ $badge }}</span>@endif</a>
            @endforeach
            <a href="{{ url('/') }}" target="_blank" class="an-link"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18"/></svg><span>View the site</span></a>
        </nav>
        <div class="m-3 rounded-xl bg-white/5 p-3 text-xs leading-relaxed text-slate-400">Content, keywords, payments and the media library are managed in the btc-check Resort Guru admin.</div>
        <div class="p-3 border-t border-white/5 text-sm">
            <p class="px-3 text-xs text-slate-400 truncate">{{ $me?->email }} · {{ $me?->role }}</p>
            <form action="{{ route('admin.logout') }}" method="POST" class="mt-1">@csrf<button class="an-link w-full"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 4h4v16h-4"/><path d="M10 8l-4 4 4 4M6 12h10"/></svg><span>Sign out</span></button></form>
        </div>
    </aside>
    <div class="flex-1 lg:ml-64 min-w-0">
        <header class="bg-white/90 backdrop-blur border-b border-slate-200 sticky top-0 z-20 h-14 px-4 lg:px-8 flex items-center gap-3">
            <button type="button" class="lg:hidden w-10 h-10 -ml-1.5 rounded-lg hover:bg-slate-100 grid place-items-center" onclick="document.getElementById('adminSidebar').classList.toggle('is-open')" aria-label="Menu"><svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 7h16M4 12h16M4 17h10"/></svg></button>
            <h1 class="font-bold text-ink-900 truncate">@yield('heading', 'Admin')</h1>
        </header>
        <main class="p-4 lg:p-8">
            @if(session('flash'))<div class="mb-5 p-3 rounded-xl bg-emerald-50 text-emerald-800 border border-emerald-200 text-sm">{{ session('flash') }}</div>@endif
            @if($errors->any())<div class="mb-5 p-3 rounded-xl bg-rose-50 text-rose-800 border border-rose-200 text-sm">{{ $errors->first() }}</div>@endif
            @yield('content')
        </main>
    </div>
</div>
</body>
</html>
