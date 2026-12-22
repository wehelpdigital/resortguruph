@extends('layouts.dashboard')

@section('title') Insights @endsection
@section('heading') Insights @endsection

@section('content')
@php
    $t = $report['totals'];
    $daily = $report['daily'];
    $max = max(1, max(array_map(fn ($d) => $d['impressions'], $daily ?: [['impressions' => 0]])), max(array_map(fn ($d) => $d['clicks'] + $d['page_views'], $daily ?: [['clicks' => 0, 'page_views' => 0]])));
    $surfaceLabels = ['keyword' => 'Travel guides', 'trip' => 'Trip builder', 'search' => 'Site search', 'business' => 'Your business page'];
    $contactLabels = ['contact_call' => 'Calls', 'contact_facebook' => 'Facebook and Messenger', 'contact_website' => 'Website', 'contact_directions' => 'Directions', 'contact_email' => 'Email'];
    $names = $businesses->pluck('name', 'id');
    $q = fn (array $over) => route('dashboard.businesses.insights', array_filter(array_merge(['days' => $days, 'business' => $one->id ?? null], $over)));
@endphp

@if($businesses->isEmpty())
    <div class="d-card p-10 text-center">
        <p class="text-ink-900 font-semibold mb-1">No business yet.</p>
        <p class="text-slate-600 mb-5">Add a business and its numbers show here once travelers start seeing it.</p>
        <a href="{{ route('dashboard.businesses.create') }}" class="d-btn d-btn--coral">+ Add a business</a>
    </div>
@else
<div class="flex flex-wrap items-center justify-between gap-3 mb-5">
    <form method="GET" action="{{ route('dashboard.businesses.insights') }}" class="flex items-center gap-2">
        <input type="hidden" name="days" value="{{ $days }}">
        <label for="in-biz" class="text-sm text-slate-600">Business</label>
        <select id="in-biz" name="business" class="rounded-lg border-slate-300 text-sm" onchange="this.form.submit()">
            <option value="">All my businesses</option>
            @foreach($businesses as $bz)<option value="{{ $bz->id }}" @selected(($one->id ?? null) === $bz->id)>{{ $bz->name }}</option>@endforeach
        </select>
        <noscript><button class="d-btn d-btn--ghost !py-1.5 text-sm">Show</button></noscript>
    </form>
    <div class="inline-flex rounded-xl border border-slate-200 bg-white p-1 text-sm">
        @foreach([7, 30, 90] as $d)
            <a href="{{ $q(['days' => $d]) }}" class="px-3 py-1.5 rounded-lg font-semibold {{ $days === $d ? 'bg-ink-900 text-white' : 'text-slate-600 hover:bg-slate-50' }}">{{ $d }} days</a>
        @endforeach
    </div>
</div>

<div class="grid grid-cols-2 lg:grid-cols-5 gap-4 mb-5">
    @foreach([
        ['Times shown', number_format($t['impressions']), 'Cards seen on guides, the trip builder and search'],
        ['Clicks', number_format($t['clicks']), 'Opened from a card'],
        ['Click rate', $t['ctr'] . '%', 'Clicks for every 100 times shown'],
        ['Page views', number_format($t['page_views']), 'Visits to your business page'],
        ['Contacts', number_format($t['contacts']), 'Calls, messages, website, directions, email'],
    ] as [$label, $val, $sub])
        <div class="d-card p-4">
            <p class="text-xs font-bold uppercase tracking-wider text-slate-500">{{ $label }}</p>
            <p class="text-2xl font-extrabold text-ink-900 mt-1">{{ $val }}</p>
            <p class="text-xs text-slate-500 mt-1">{{ $sub }}</p>
        </div>
    @endforeach
</div>

<section class="d-card p-5 mb-5">
    <div class="flex flex-wrap items-baseline justify-between gap-3 mb-4">
        <h3 class="font-extrabold text-ink-900">Day by day</h3>
        <div class="flex items-center gap-4 text-xs text-slate-600">
            <span class="flex items-center gap-1.5"><span class="w-3 h-3 rounded-sm bg-brand-200"></span>Times shown</span>
            <span class="flex items-center gap-1.5"><span class="w-3 h-3 rounded-sm bg-brand-700"></span>Clicks</span>
            <span class="flex items-center gap-1.5"><span class="w-3 h-3 rounded-sm bg-coral-500"></span>Page views</span>
        </div>
    </div>
    <div class="flex items-end gap-[2px] h-48 border-b border-slate-200" role="img" aria-label="Daily times shown, clicks and page views">
        @foreach($daily as $day => $v)
            @php $lbl = \Illuminate\Support\Carbon::parse($day)->format('M j') . ': shown ' . $v['impressions'] . ', clicks ' . $v['clicks'] . ', page views ' . $v['page_views']; @endphp
            <div class="flex-1 h-full flex items-end gap-px group relative" title="{{ $lbl }}">
                <div class="flex-1 bg-brand-200 rounded-t-sm" style="height: {{ $v['impressions'] ? max(2, round($v['impressions'] / $max * 100)) : 0 }}%"></div>
                <div class="flex-1 flex flex-col justify-end h-full">
                    <div class="bg-coral-500" style="height: {{ $v['page_views'] ? max(2, round($v['page_views'] / $max * 100)) : 0 }}%"></div>
                    <div class="bg-brand-700 rounded-t-sm" style="height: {{ $v['clicks'] ? max(2, round($v['clicks'] / $max * 100)) : 0 }}%; order: -1"></div>
                </div>
            </div>
        @endforeach
    </div>
    <div class="flex justify-between text-[11px] text-slate-500 mt-1.5">
        <span>{{ \Illuminate\Support\Carbon::parse(array_key_first($daily))->format('M j') }}</span>
        <span>{{ \Illuminate\Support\Carbon::parse(array_key_last($daily))->format('M j') }}</span>
    </div>
    @if(!$t['impressions'] && !$t['page_views'])
        <p class="text-sm text-slate-600 mt-4">No visits yet in this period. Numbers show up once the business is live and travelers open the guides and trips it is placed on.</p>
    @endif
</section>

<div class="grid lg:grid-cols-2 gap-5 mb-5">
    <section class="d-card overflow-hidden">
        <header class="px-5 py-3 border-b border-slate-200"><h3 class="font-extrabold text-ink-900">Where travelers saw you</h3></header>
        <table class="w-full text-sm">
            <thead class="bg-slate-50 text-left text-xs uppercase tracking-wider text-slate-500"><tr><th class="px-5 py-2">Where</th><th class="px-3 py-2 text-right">Shown</th><th class="px-3 py-2 text-right">Clicks</th><th class="px-3 py-2 text-right">Added to trips</th></tr></thead>
            <tbody class="divide-y divide-slate-100">
                @foreach($surfaceLabels as $k => $l)
                    @php $s = $report['surfaces'][$k] ?? null; @endphp
                    @continue($k === 'business')
                    <tr>
                        <td class="px-5 py-2.5 text-ink-900 font-semibold">{{ $l }}</td>
                        <td class="px-3 py-2.5 text-right text-ink-900">{{ number_format($s['impressions'] ?? 0) }}</td>
                        <td class="px-3 py-2.5 text-right text-ink-900">{{ number_format($s['clicks'] ?? 0) }}</td>
                        <td class="px-3 py-2.5 text-right text-ink-900">{{ number_format($s['trip_adds'] ?? 0) }}</td>
                    </tr>
                @endforeach
                <tr>
                    <td class="px-5 py-2.5 text-ink-900 font-semibold">Your business page</td>
                    <td class="px-3 py-2.5 text-right text-slate-500" colspan="2">{{ number_format($report['surfaces']['business']['page_views'] ?? $t['page_views']) }} page views</td>
                    <td class="px-3 py-2.5 text-right text-ink-900">{{ number_format($report['surfaces']['business']['trip_adds'] ?? 0) }}</td>
                </tr>
            </tbody>
        </table>
    </section>

    <section class="d-card overflow-hidden">
        <header class="px-5 py-3 border-b border-slate-200"><h3 class="font-extrabold text-ink-900">How they reached you</h3></header>
        <div class="p-5 space-y-3">
            @php $cmax = max(1, max(array_map(fn ($c) => $t[$c], array_keys($contactLabels)))); @endphp
            @foreach($contactLabels as $c => $l)
                <div>
                    <div class="flex justify-between text-sm mb-1"><span class="text-ink-900">{{ $l }}</span><strong class="text-ink-900">{{ number_format($t[$c]) }}</strong></div>
                    <div class="h-2 rounded-full bg-slate-100 overflow-hidden"><div class="h-full bg-brand-600" style="width: {{ $t[$c] ? max(3, round($t[$c] / $cmax * 100)) : 0 }}%"></div></div>
                </div>
            @endforeach
            <p class="text-xs text-slate-500">Counted when a traveler taps the button on your business page. Calls and messages themselves happen outside the site.</p>
        </div>
    </section>
</div>

<section class="d-card overflow-hidden">
    <header class="px-5 py-3 border-b border-slate-200"><h3 class="font-extrabold text-ink-900">Top travel guides</h3></header>
    @if(!$report['pages'])
        <p class="p-5 text-sm text-slate-600">No guide has shown your business in this period yet.</p>
    @else
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 text-left text-xs uppercase tracking-wider text-slate-500"><tr><th class="px-5 py-2">Guide</th>@if(!$one && $businesses->count() > 1)<th class="px-3 py-2">Business</th>@endif<th class="px-3 py-2 text-right">Shown</th><th class="px-3 py-2 text-right">Clicks</th><th class="px-3 py-2 text-right">Click rate</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($report['pages'] as $p)
                        @php $pg = $pageTitles[(int) substr($p['page_key'], 5)] ?? null; @endphp
                        <tr>
                            <td class="px-5 py-2.5">@if($pg)<a href="{{ url('/' . $pg->slug) }}" target="_blank" rel="noopener" class="font-semibold text-ink-900 hover:text-brand-700">{{ $pg->h1 ?: $pg->title }}</a>@else<span class="text-slate-500">A guide that was removed</span>@endif</td>
                            @if(!$one && $businesses->count() > 1)<td class="px-3 py-2.5 text-slate-700">{{ $names[$p['business_id']] ?? '' }}</td>@endif
                            <td class="px-3 py-2.5 text-right text-ink-900">{{ number_format($p['impressions']) }}</td>
                            <td class="px-3 py-2.5 text-right text-ink-900">{{ number_format($p['clicks']) }}</td>
                            <td class="px-3 py-2.5 text-right text-ink-900">{{ $p['impressions'] ? round($p['clicks'] / $p['impressions'] * 100, 1) : 0 }}%</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>
<p class="text-xs text-slate-500 mt-4">A card counts as shown when at least half of it is on the screen for a second, once per page visit. Search engine robots are not counted, and neither are your own visits to your business page while signed in.</p>
@endif
@endsection
