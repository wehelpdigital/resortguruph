@extends('layouts.dashboard')
@section('title', 'Overview')
@section('heading', 'Overview')

@section('content')
@php
    $first = \Illuminate\Support\Str::of($owner->name)->before(' ');
    // a business account while the free business profiles are open (no paid listing tools): its businesses first
    $biz = !$traveler && empty($listingTools);
    $card = 'd-card p-5';
    $stat = function ($label, $value, $sub, $tone, $icon) {
        $tones = ['coral' => 'bg-coral-50 text-coral-600', 'brand' => 'bg-brand-50 text-brand-700', 'amber' => 'bg-amber-50 text-amber-700', 'emerald' => 'bg-emerald-50 text-emerald-700'];
        return '<div class="d-card p-5"><div class="flex items-center gap-3"><span class="w-10 h-10 rounded-xl grid place-items-center ' . $tones[$tone] . '"><svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' . $icon . '</svg></span>'
            . '<p class="text-xs font-bold uppercase tracking-wider text-slate-500">' . e($label) . '</p></div>'
            . '<p class="mt-3 text-3xl font-extrabold text-ink-900">' . e($value) . '</p>'
            . ($sub !== '' ? '<p class="mt-1 text-xs text-slate-500">' . $sub . '</p>' : '') . '</div>';
    };
    $i = [
        'map' => '<path d="M9 4L3 6v14l6-2 6 2 6-2V4l-6 2-6-2z"/><path d="M9 4v14M15 6v14"/>',
        'pin' => '<path d="M12 21s-7-7.5-7-13a7 7 0 0 1 14 0c0 5.5-7 13-7 13z"/><circle cx="12" cy="8" r="2.5"/>',
        'cal' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/>',
        'share' => '<circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><path d="M8.6 13.5l6.8 4M15.4 6.5l-6.8 4"/>',
        'bed' => '<path d="M3 18V8M21 18v-5a3 3 0 0 0-3-3H10v8"/><path d="M3 14h18"/>',
        'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'coin' => '<circle cx="12" cy="12" r="8"/><path d="M12 8v8"/>',
        'eye' => '<path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
    ];
@endphp

<div class="flex flex-wrap items-end justify-between gap-4">
    <div>
        <h2 class="text-2xl md:text-3xl font-extrabold text-ink-900">Welcome back, {{ $first }}</h2>
        <p class="mt-1 text-sm text-slate-600">{{ $traveler ? 'Your trips and saved places in one place.' : ($biz ? 'Your businesses and trips at a glance.' : 'Your resorts, listings, Gold Points and trips at a glance.') }}</p>
    </div>
    <div class="flex flex-wrap gap-2">
        <a href="{{ route('dashboard.trips.create') }}" class="d-btn d-btn--ghost">Plan a trip</a>
        @if($biz)<a href="{{ route('dashboard.businesses.create') }}" class="d-btn d-btn--coral">Add a business</a>
        @elseif(!$traveler)<a href="{{ route('dashboard.resorts.create') }}" class="d-btn d-btn--coral">Add a resort</a>@endif
    </div>
</div>

{{-- ============ KPI cards ============ --}}
<div class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    @if($traveler)
        {!! $stat('Trips', number_format($tripStats['trips']), '', 'coral', $i['map']) !!}
        {!! $stat('Places saved', number_format($tripStats['saved']), '', 'brand', $i['pin']) !!}
        {!! $stat('Days planned', number_format($tripStats['days']), '', 'amber', $i['cal']) !!}
        {!! $stat('Shared trips', number_format($tripStats['shared']), '', 'emerald', $i['share']) !!}
    @elseif($biz)
        @php $bt = $bizTotals ?? ['impressions' => 0, 'clicks' => 0, 'page_views' => 0, 'contacts' => 0, 'ctr' => 0]; @endphp
        {!! $stat('Times shown', number_format($bt['impressions']), 'Last 30 days, on guides and the trip planner', 'brand', $i['eye']) !!}
        {!! $stat('Clicks', number_format($bt['clicks']), $bt['impressions'] ? $bt['ctr'] . '% of the times shown' : 'Last 30 days', 'coral', $i['pin']) !!}
        {!! $stat('Page views', number_format($bt['page_views']), 'Your business pages', 'amber', $i['share']) !!}
        {!! $stat('Contacts', number_format($bt['contacts']), 'Calls, messages, website, directions', 'emerald', $i['clock']) !!}
    @else
        {!! $stat('Published resorts', $status['published'], $status['draft'] ? $status['draft'] . ' draft' . ($status['draft'] === 1 ? '' : 's') : ($resorts->isEmpty() ? 'Add your first resort' : 'No drafts waiting'), 'emerald', $i['bed']) !!}
        {!! $stat('Waiting for review', $status['pending_review'], 'Our team checks new listings', 'amber', $i['clock']) !!}
        {!! $stat('Gold Points', number_format($balance) . ' GP', $pendingTopups ? $pendingTopups . ' top-up' . ($pendingTopups === 1 ? '' : 's') . ' pending' : '<a class="font-semibold text-coral-600 hover:underline" href="' . route('dashboard.gp.topup') . '">Top up</a>', 'coral', $i['coin']) !!}
        {!! $stat('Guide views, 30 days', number_format($views30), 'On pages where you are listed', 'brand', $i['eye']) !!}
    @endif
</div>

<div class="mt-6 grid gap-6 xl:grid-cols-[minmax(0,1fr)_22rem] items-start">
    <div class="space-y-6">
        @if($biz)
            @include('dashboard.home-businesses')
        @endif
        {{-- ============ trips ============ --}}
        <section class="{{ $card }}">
            <div class="flex items-center justify-between gap-3">
                <h3 class="font-extrabold text-ink-900">Your trips</h3>
                <a href="{{ route('dashboard.trips.index') }}" class="text-sm font-semibold text-brand-700 hover:underline">All trips &rarr;</a>
            </div>
            @if($trips->isEmpty())
                <div class="mt-4 rounded-xl bg-sand-100 border border-sand-200 p-5 text-sm text-ink-900">
                    <p class="font-semibold">Start your first trip</p>
                    <p class="mt-1 text-slate-600">Open a town guide and tap <strong>Save</strong> on the places you like, or let the <a href="{{ route('dashboard.trips.create') }}" class="font-semibold text-coral-600 hover:underline">trip builder</a> suggest places that fit your days.</p>
                </div>
            @else
                <div class="mt-4 grid gap-3 sm:grid-cols-2">
                    @foreach($trips as $t)
                        <a href="{{ route('dashboard.trips.show', $t) }}" class="rounded-xl border border-slate-200 p-4 hover:border-slate-300 hover:shadow-sm transition">
                            <p class="font-bold text-ink-900">{{ $t->title }}</p>
                            <p class="mt-1 text-xs text-slate-500">{{ $t->days }} {{ \Illuminate\Support\Str::plural('day', $t->days) }} · {{ $t->items_count }} {{ \Illuminate\Support\Str::plural('stop', $t->items_count) }}@if($t->start_date) · {{ $t->start_date->format('M j') }}@endif</p>
                            <p class="mt-2 text-xs text-slate-400">Updated {{ $t->updated_at->diffForHumans() }}</p>
                        </a>
                    @endforeach
                </div>
            @endif
        </section>

        @if(!$traveler && !$biz)
            {{-- ============ listings ============ --}}
            <section class="{{ $card }}">
                <div class="flex items-center justify-between gap-3">
                    <h3 class="font-extrabold text-ink-900">Your listings</h3>
                    <a href="{{ route('dashboard.listings.browse') }}" class="text-sm font-semibold text-brand-700 hover:underline">Find a guide to list on &rarr;</a>
                </div>
                @if($listings->isEmpty())
                    <p class="mt-3 text-sm text-slate-600">You are not listed on any guide yet. Once a resort is published, claim a spot on the town guides your guests read.</p>
                @else
                    <div class="mt-4 overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead><tr class="text-left text-xs uppercase tracking-wider text-slate-500"><th class="py-2 pr-4">Guide</th><th class="py-2 pr-4">Resort</th><th class="py-2 pr-4">Bid</th><th class="py-2 pr-4">Views 30d</th><th class="py-2">Status</th></tr></thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach($listings as $l)
                                    <tr>
                                        <td class="py-2.5 pr-4">@if($l->slug)<a href="{{ url($l->slug) }}" target="_blank" class="font-semibold text-ink-900 hover:underline capitalize">{{ $l->phrase }}</a>@else - @endif</td>
                                        <td class="py-2.5 pr-4 text-slate-600">{{ $l->resort ?: '-' }}</td>
                                        <td class="py-2.5 pr-4">{{ number_format((int) $l->bid_gp) }} GP</td>
                                        <td class="py-2.5 pr-4">{{ number_format((int) $l->pageviews_30d) }}</td>
                                        <td class="py-2.5"><span class="rounded-full px-2 py-0.5 text-xs font-bold {{ $l->status === 'active' ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">{{ ucfirst($l->status) }}</span>@if($l->expires_at && $l->status === 'active')<span class="ml-2 text-xs text-slate-500">until {{ \Carbon\Carbon::parse($l->expires_at)->format('M j') }}</span>@endif</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>

            {{-- ============ resorts ============ --}}
            <section class="{{ $card }}">
                <div class="flex items-center justify-between gap-3">
                    <h3 class="font-extrabold text-ink-900">Your resorts</h3>
                    <a href="{{ route('dashboard.resorts.index') }}" class="text-sm font-semibold text-brand-700 hover:underline">Manage &rarr;</a>
                </div>
                @if($resorts->isEmpty())
                    <p class="mt-3 text-sm text-slate-600">Add your resort to get a page of your own and appear on the guides. <a href="{{ route('dashboard.resorts.create') }}" class="font-semibold text-coral-600 hover:underline">Add a resort</a></p>
                @else
                    <ul class="mt-3 divide-y divide-slate-100">
                        @foreach($resorts->take(6) as $r)
                            @php $tone = ['published' => 'bg-emerald-50 text-emerald-700', 'pending_review' => 'bg-amber-50 text-amber-800', 'draft' => 'bg-slate-100 text-slate-600'][$r->status] ?? 'bg-slate-100 text-slate-600'; @endphp
                            <li class="py-3 flex items-center justify-between gap-3">
                                <div class="min-w-0"><p class="font-semibold text-ink-900 truncate">{{ $r->name }}</p><p class="text-xs text-slate-500">{{ implode(', ', array_filter([$r->city, $r->province])) }}</p></div>
                                <div class="flex items-center gap-3 shrink-0">
                                    <span class="rounded-full px-2 py-0.5 text-xs font-bold {{ $tone }}">{{ ucwords(str_replace('_', ' ', $r->status)) }}</span>
                                    <a href="{{ route('dashboard.resorts.edit', $r) }}" class="text-sm font-semibold text-brand-700 hover:underline">Edit</a>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        @endif
    </div>

    {{-- ============ side ============ --}}
    <aside class="space-y-6">
        @if($traveler)
            <section class="d-card p-5 bg-[#0b1b2b] text-white border-0">
                <p class="text-xs font-extrabold uppercase tracking-[.16em] text-amber-300">How it works</p>
                <ol class="mt-3 space-y-3 text-sm text-white/85">
                    <li><strong class="text-white">1. Save places.</strong> Tap Save on any spot in our town guides.</li>
                    <li><strong class="text-white">2. Build your days.</strong> Arrange by town, or let the AI planner order them.</li>
                    <li><strong class="text-white">3. Share and go.</strong> Send the link, open each stop in Google Maps.</li>
                </ol>
                <a href="{{ route('destinations.index') }}" class="d-btn d-btn--coral w-full mt-5">Browse destinations</a>
            </section>
            <section class="d-card p-5 text-sm">
                <h3 class="font-extrabold text-ink-900">Before you fly</h3>
                <ul class="mt-3 space-y-2">
                    <li><a href="{{ route('travel.show', 'philippines-visa-requirements') }}" class="font-semibold text-brand-700 hover:underline">Visa and entry rules</a></li>
                    <li><a href="{{ route('travel.show', 'filipino-phrases-and-etiquette') }}" class="font-semibold text-brand-700 hover:underline">Phrases and etiquette</a></li>
                    <li><a href="{{ route('fiestas.index') }}" class="font-semibold text-brand-700 hover:underline">Festivals by month</a></li>
                </ul>
            </section>
        @elseif($biz)
            <section class="d-card p-5 bg-[#0b1b2b] text-white border-0">
                <p class="text-xs font-extrabold uppercase tracking-[.16em] text-amber-300">How it works</p>
                <ol class="mt-3 space-y-3 text-sm text-white/85">
                    <li><strong class="text-white">1. Fill in your page.</strong> A description, photos, videos and how to reach you.</li>
                    <li><strong class="text-white">2. We check it.</strong> It goes live in a minute or two.</li>
                    <li><strong class="text-white">3. Travelers find you.</strong> On the guides for your area and in the trip planner. It is free.</li>
                </ol>
                <a href="{{ route('dashboard.businesses.index') }}" class="d-btn d-btn--coral w-full mt-5">My businesses</a>
            </section>
            <section class="d-card p-5 text-sm">
                <h3 class="font-extrabold text-ink-900">Tips for a page people trust</h3>
                <ul class="mt-3 space-y-2 text-slate-700 list-disc pl-5">
                    <li>Add 6 or more photos: the front, inside, your best sellers.</li>
                    <li>Add a short YouTube video walking through the place.</li>
                    <li>List what you sell, with a photo for each.</li>
                    <li>Keep your hours and phone number up to date.</li>
                </ul>
            </section>
        @else
            <section class="d-card p-5">
                <div class="flex items-center justify-between"><h3 class="font-extrabold text-ink-900">Gold Points</h3><a href="{{ route('dashboard.gp.index') }}" class="text-sm font-semibold text-brand-700 hover:underline">Ledger &rarr;</a></div>
                <p class="mt-2 text-3xl font-extrabold text-ink-900">{{ number_format($balance) }} <span class="text-base text-amber-600">GP</span></p>
                @if($recentLedger->isNotEmpty())
                    <ul class="mt-3 divide-y divide-slate-100 text-sm">
                        @foreach($recentLedger as $row)
                            <li class="py-2 flex justify-between gap-3"><span class="text-slate-600 truncate">{{ \Illuminate\Support\Str::limit(ucfirst(str_replace('_', ' ', (string) ($row->reason ?: 'Entry'))), 34) }}</span><span class="font-semibold {{ $row->amount >= 0 ? 'text-emerald-700' : 'text-rose-700' }}">{{ $row->amount >= 0 ? '+' : '' }}{{ number_format($row->amount) }}</span></li>
                        @endforeach
                    </ul>
                @endif
                <a href="{{ route('dashboard.gp.topup') }}" class="d-btn d-btn--ink w-full mt-4">Top up</a>
            </section>
            <section class="d-card p-5 text-sm">
                <h3 class="font-extrabold text-ink-900">Getting listed</h3>
                @php
                    $steps = [
                        ['Add your resort', $resorts->isNotEmpty(), route('dashboard.resorts.create')],
                        ['Submit it for review', $status['pending_review'] + $status['published'] > 0, route('dashboard.resorts.index')],
                        ['Get published', $status['published'] > 0, route('dashboard.resorts.index')],
                        ['Claim a spot on a guide', $listings->where('status', 'active')->isNotEmpty(), route('dashboard.listings.browse')],
                    ];
                @endphp
                <ol class="mt-3 space-y-2.5">
                    @foreach($steps as [$label, $done, $href])
                        <li class="flex items-center gap-2.5">
                            <span class="w-5 h-5 rounded-full grid place-items-center text-[.65rem] font-bold {{ $done ? 'bg-emerald-600 text-white' : 'bg-slate-100 text-slate-500' }}">{!! $done ? '&#10003;' : $loop->iteration !!}</span>
                            <a href="{{ $href }}" class="{{ $done ? 'text-slate-500 line-through' : 'font-semibold text-ink-900 hover:underline' }}">{{ $label }}</a>
                        </li>
                    @endforeach
                </ol>
            </section>
        @endif
    </aside>
</div>
@endsection
