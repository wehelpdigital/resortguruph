@extends('layouts.dashboard')

@section('title') Placements · {{ $b->name }} @endsection
@section('heading') Where {{ $b->name }} is recommended @endsection

@section('header_actions')
    <a href="{{ route('dashboard.businesses.edit', $b) }}" class="d-btn d-btn--ghost !py-1.5 !px-3 text-sm">Edit the business</a>
@endsection

@section('content')
@php
    $pages = $placements->where('target_type', 'page');
    $towns = $placements->where('target_type', 'trip');
    $tripShown = (int) $trip->sum('impressions'); $tripClicks = (int) $trip->sum('clicks'); $tripAdds = (int) $trip->sum('trip_adds');
    $src = ['ai' => 'Picked by our AI', 'rules' => 'Picked by distance and type'];
    $bar = fn ($s) => $s >= 80 ? 'bg-emerald-500' : ($s >= 65 ? 'bg-brand-500' : 'bg-amber-400');
@endphp

<div class="d-card p-5 mb-5">
    <p class="text-slate-700 leading-relaxed max-w-3xl">Our AI reads your business details and decides which travel guides and trip-builder towns fit it, with a score from 0 to 100 and the reason. Guides show the best matches first and take turns, so similar businesses get a fair share. Placements update when you change your details, and every night.</p>
    @if($b->placed_at)
        <p class="text-xs text-slate-500 mt-2">Last placed {{ $b->placed_at->timezone('Asia/Manila')->format('M j, Y g:i A') }} · {{ $src[$b->placement_source] ?? 'Not placed yet' }}</p>
    @endif
</div>

@if(!$b->isPublished())
    <div class="d-card p-6 mb-5 bg-amber-50 !border-amber-200">
        <p class="font-semibold text-amber-900">{{ $b->status === 'hidden' ? 'This business is hidden by our team, so it is not recommended anywhere.' : 'This business is not live yet, so it is not recommended anywhere.' }}</p>
        @if($b->status !== 'hidden')<p class="text-sm text-amber-900 mt-1">Finish the checklist on the <a class="font-semibold underline" href="{{ route('dashboard.businesses.edit', $b) }}">edit page</a>. Placements are made as soon as it goes live.</p>@endif
    </div>
@endif

<section class="d-card mb-5 overflow-hidden">
    <header class="px-5 py-3 border-b border-slate-200 flex items-baseline justify-between gap-3">
        <h3 class="font-extrabold text-ink-900">Travel guides</h3>
        <p class="text-xs text-slate-500">{{ $pages->where('status', 'active')->count() }} active · last 30 days</p>
    </header>
    @if($pages->isEmpty())
        <p class="p-5 text-sm text-slate-600">No guide placements yet. They come from the town and province you set, your type of business and your description. Make sure the town is picked and the description says what you offer.</p>
    @else
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 text-left text-xs uppercase tracking-wider text-slate-500">
                    <tr><th class="px-5 py-2">Guide</th><th class="px-3 py-2 w-40">Score</th><th class="px-3 py-2">Why</th><th class="px-3 py-2 text-right">Shown</th><th class="px-3 py-2 text-right">Clicks</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($pages as $p)
                        @php $s = $byPage['page:' . $p->page_id] ?? null; $off = $p->status !== 'active'; @endphp
                        <tr class="{{ $off ? 'opacity-50' : '' }}">
                            <td class="px-5 py-3 align-top">
                                @if($p->page_slug && !$off)
                                    <a href="{{ url('/' . $p->page_slug) }}" target="_blank" rel="noopener" class="font-semibold text-ink-900 hover:text-brand-700">{{ $p->label }}</a>
                                @else
                                    <span class="font-semibold text-ink-900">{{ $p->label }}</span>
                                @endif
                                @if($off)<span class="block text-xs text-rose-700 mt-0.5">Removed by our team</span>@endif
                                @if($p->distance_km !== null)<span class="block text-xs text-slate-500 mt-0.5">{{ $p->distance_km < 1 ? 'Under 1 km' : number_format($p->distance_km, 1) . ' km' }} from the place the guide covers</span>@endif
                            </td>
                            <td class="px-3 py-3 align-top">
                                <div class="flex items-center gap-2"><div class="h-2 flex-1 rounded-full bg-slate-100 overflow-hidden"><div class="h-full {{ $bar($p->score) }}" style="width: {{ max(4, min(100, $p->score)) }}%"></div></div><span class="font-bold text-ink-900 w-7 text-right">{{ $p->score }}</span></div>
                            </td>
                            <td class="px-3 py-3 align-top text-slate-700">{{ $p->reason }}</td>
                            <td class="px-3 py-3 align-top text-right font-semibold text-ink-900">{{ number_format((int) ($s->impressions ?? 0)) }}</td>
                            <td class="px-3 py-3 align-top text-right font-semibold text-ink-900">{{ number_format((int) ($s->clicks ?? 0)) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>

<section class="d-card overflow-hidden">
    <header class="px-5 py-3 border-b border-slate-200 flex items-baseline justify-between gap-3">
        <h3 class="font-extrabold text-ink-900">Trip builder</h3>
        <p class="text-xs text-slate-500">Last 30 days: shown {{ number_format($tripShown) }} · clicks {{ number_format($tripClicks) }} · added to trips {{ number_format($tripAdds) }}</p>
    </header>
    <div class="p-5">
        @if($b->trip_reason)<p class="text-sm text-slate-700 mb-4">{{ $b->trip_reason }}</p>@endif
        @if($towns->isEmpty())
            <p class="text-sm text-slate-600">{{ $b->isPublished() && !$b->trip_fit ? 'The AI did not offer this business as a trip stop. Trip stops are places a traveler visits on the way, like resorts, restaurants, shops and tours.' : 'Not offered in the trip builder yet.' }}</p>
        @else
            <p class="text-sm text-slate-600 mb-3">Travelers planning a trip through these towns see your business as a stop they can add:</p>
            <div class="flex flex-wrap gap-2">
                @foreach($towns as $t)
                    <span class="inline-flex items-center gap-2 rounded-full border px-3 py-1.5 text-sm {{ $t->status === 'active' ? 'border-slate-200 text-ink-900' : 'border-rose-200 text-rose-700 line-through' }}" title="{{ $t->reason }}">
                        {{ \Illuminate\Support\Str::after($t->label, 'Trip builder: ') }} <strong class="text-xs text-slate-500">{{ $t->score }}</strong>
                    </span>
                @endforeach
            </div>
        @endif
    </div>
</section>
@endsection
