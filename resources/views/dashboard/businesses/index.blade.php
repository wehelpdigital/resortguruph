@extends('layouts.dashboard')

@section('title') My businesses @endsection
@section('heading') My businesses @endsection

@section('header_actions')
    <a href="{{ route('dashboard.businesses.create') }}" class="d-btn d-btn--coral !py-1.5 !px-3 text-sm">+ Add a business</a>
@endsection

@section('content')
@php
    $pill = ['published' => ['Live', 'bg-emerald-100 text-emerald-800'], 'draft' => ['Not live yet', 'bg-amber-100 text-amber-800'], 'hidden' => ['Hidden', 'bg-rose-100 text-rose-800']];
    $t = $report['totals'] ?? null;
@endphp

<div class="d-card p-5 mb-6">
    <p class="text-slate-700 leading-relaxed max-w-3xl">Add your store, resort, restaurant, shop or tour for free. Fill in the details, products and photos; once they are complete it goes live on its own page, and our AI places it on the guides for your area and in the trip builder, where travelers planning a trip can add it as a stop.</p>
</div>

@if($businesses->isEmpty())
    <div class="d-card border-2 border-dashed !border-slate-300 p-10 text-center">
        <p class="text-ink-900 font-semibold mb-1">No business yet.</p>
        <p class="text-slate-600 mb-5">It takes about ten minutes: the basics, how to reach you, a few photos and what you sell.</p>
        <a href="{{ route('dashboard.businesses.create') }}" class="d-btn d-btn--coral">+ Add your first business</a>
    </div>
@else
    @if($t)
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
            @foreach([['Times shown', $t['impressions'], 'On guides, the trip builder and search'], ['Clicks', $t['clicks'], $t['ctr'] . '% of the times shown'], ['Page views', $t['page_views'], 'Your business pages'], ['Contacts', $t['contacts'], 'Calls, messages, website, directions']] as [$label, $n, $sub])
                <div class="d-card p-4">
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-500">{{ $label }}</p>
                    <p class="text-2xl font-extrabold text-ink-900 mt-1">{{ number_format($n) }}</p>
                    <p class="text-xs text-slate-500 mt-1">{{ $sub }}</p>
                </div>
            @endforeach
        </div>
        <p class="text-xs text-slate-500 -mt-3 mb-6">Last 30 days, all your businesses. <a href="{{ route('dashboard.businesses.insights') }}" class="text-brand-700 font-semibold hover:underline">Open Insights</a></p>
    @endif

    <div class="grid sm:grid-cols-2 xl:grid-cols-3 gap-5">
        @foreach($businesses as $b)
            @php [$plabel, $pcls] = $pill[$b->status] ?? $pill['draft']; $s = $per[$b->id] ?? null; $img = $b->coverUrl() ?: $b->logoUrl(); @endphp
            <div class="d-card overflow-hidden flex flex-col">
                <div class="aspect-[16/9] bg-slate-100 relative">
                    @if($img)<img src="{{ $img }}" alt="{{ $b->name }}" class="w-full h-full object-cover">@endif
                    <span class="absolute top-3 left-3 text-xs font-bold px-2.5 py-1 rounded-full {{ $pcls }}">{{ $plabel }}</span>
                </div>
                <div class="p-4 flex-1 flex flex-col">
                    <h3 class="font-bold text-ink-900">{{ $b->name }}</h3>
                    <p class="text-xs text-slate-500 mb-3">{{ $b->typeLabel() }}@if($b->placeLabel()) · {{ $b->placeLabel() }}@endif</p>
                    <div class="grid grid-cols-3 gap-2 text-center text-xs mb-3">
                        <div class="rounded-lg bg-slate-50 py-2"><strong class="block text-base text-ink-900">{{ number_format((int) ($s->impressions ?? 0)) }}</strong>shown</div>
                        <div class="rounded-lg bg-slate-50 py-2"><strong class="block text-base text-ink-900">{{ number_format((int) ($s->clicks ?? 0)) }}</strong>clicks</div>
                        <div class="rounded-lg bg-slate-50 py-2"><strong class="block text-base text-ink-900">{{ number_format((int) ($s->page_views ?? 0)) }}</strong>page views</div>
                    </div>
                    <p class="text-xs text-slate-600 mb-4">
                        {{ $b->products_count }} {{ \Illuminate\Support\Str::plural('product', $b->products_count) }} · {{ $b->photos_count }} {{ \Illuminate\Support\Str::plural('photo', $b->photos_count) }} ·
                        @if($b->status === 'published')
                            on {{ $b->page_placements }} {{ \Illuminate\Support\Str::plural('guide', $b->page_placements) }}@if($b->trip_placements) and the trip builder @endif
                        @elseif($b->status === 'hidden')
                            hidden by our team
                        @else
                            finish the checklist to go live
                        @endif
                    </p>
                    <div class="mt-auto flex flex-wrap gap-2 text-sm">
                        <a href="{{ route('dashboard.businesses.edit', $b) }}" class="d-btn d-btn--ink !py-1.5 !px-3 flex-1">Edit</a>
                        <a href="{{ route('dashboard.businesses.placements', $b) }}" class="d-btn d-btn--ghost !py-1.5 !px-3 flex-1">Placements</a>
                        <a href="{{ route('dashboard.businesses.insights', ['business' => $b->id]) }}" class="d-btn d-btn--ghost !py-1.5 !px-3 flex-1">Insights</a>
                        @if($b->status === 'published')
                            <a href="{{ $b->url() }}" target="_blank" rel="noopener" class="d-btn d-btn--ghost !py-1.5 !px-3 flex-1">View page</a>
                        @endif
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@endif
@endsection
