@extends('layouts.dashboard')
@section('title', 'My trips')
@section('heading', 'My trips')

@section('content')
<div class="grid gap-8 xl:grid-cols-[minmax(0,1fr)_24rem] items-start">
    <div>
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h2 class="text-2xl font-extrabold text-ink-900">Your trips</h2>
                <p class="mt-1 text-slate-600 text-sm">Save places from any guide on the site, then let the planner sort them into days.</p>
            </div>
            <a href="{{ route('destinations.index') }}" class="d-btn d-btn--ghost">Browse destinations</a>
        </div>

        @if($trips->isEmpty())
            <div class="d-card mt-6 p-8 text-center">
                <div class="mx-auto w-14 h-14 rounded-2xl bg-coral-50 text-coral-500 grid place-items-center">
                    <svg class="w-7 h-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 4L3 6v14l6-2 6 2 6-2V4l-6 2-6-2z"/><path d="M9 4v14M15 6v14"/></svg>
                </div>
                <h3 class="mt-4 text-lg font-bold text-ink-900">No trips yet</h3>
                <p class="mt-1 text-sm text-slate-600 max-w-md mx-auto">Let the trip builder suggest places that fit your days, or open any town guide and tap <strong>Save to trip</strong> on the places you like.</p>
                <a href="{{ route('dashboard.trips.create') }}" class="d-btn d-btn--coral mt-5">Plan a new trip</a>
            </div>
        @else
            <div class="mt-6 grid gap-4 md:grid-cols-2">
                @foreach($trips as $t)
                    @php $cover = $t->items()->whereNotNull('image')->value('image'); @endphp
                    <a href="{{ route('dashboard.trips.show', $t) }}" class="d-card overflow-hidden hover:shadow-lg transition group flex flex-col">
                        <div class="aspect-[16/7] bg-gradient-to-br from-brand-100 to-sand-100 overflow-hidden">
                            @if($cover)<img src="{{ $cover }}" alt="" class="w-full h-full object-cover group-hover:scale-105 transition duration-500" loading="lazy">@endif
                        </div>
                        <div class="p-5 flex-1 flex flex-col">
                            <h3 class="font-bold text-lg text-ink-900">{{ $t->title }}</h3>
                            <p class="mt-1 text-sm text-slate-600">
                                {{ $t->days }} {{ \Illuminate\Support\Str::plural('day', $t->days) }}
                                @if($t->start_date) · from {{ $t->start_date->format('M j, Y') }} @endif
                                · {{ $t->items_count }} {{ \Illuminate\Support\Str::plural('stop', $t->items_count) }}
                            </p>
                            <p class="mt-auto pt-3 text-xs text-slate-500">Updated {{ $t->updated_at->diffForHumans() }} @if($t->is_public)<span class="ml-2 rounded-full bg-emerald-50 text-emerald-700 px-2 py-0.5 font-semibold">Shared</span>@endif</p>
                        </div>
                    </a>
                @endforeach
            </div>
        @endif
    </div>

    <div class="space-y-4 xl:sticky xl:top-20">
    <a href="{{ route('dashboard.trips.create') }}" class="tp-cta group">
        <span class="tp-cta__glow" aria-hidden="true"></span>
        <span class="tp-cta__icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 4L3 6v14l6-2 6 2 6-2V4l-6 2-6-2z"/><path d="M9 4v14M15 6v14"/></svg></span>
        <span class="tp-cta__kicker">Trip builder</span>
        <span class="tp-cta__title">Plan a new trip</span>
        <span class="tp-cta__text">Pick a province, your days and what you love. We suggest places that fit, with real travel times between them, and lay out your days.</span>
        <span class="tp-cta__go">Start planning <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M13 6l6 6-6 6"/></svg></span>
    </a>
    </div>
</div>
@endsection

@push('head')
<style>
    .tp-cta { position: relative; display: flex; flex-direction: column; gap: .35rem; overflow: hidden; border-radius: 1.25rem; padding: 1.5rem; color: #fff; background: linear-gradient(140deg, #0b1b2b 0%, #13466a 70%, #217db6 100%); box-shadow: 0 24px 48px -28px rgba(11, 27, 43, .8); transition: transform .35s cubic-bezier(.22, 1, .36, 1), box-shadow .35s; isolation: isolate; }
    .tp-cta:hover { transform: translateY(-3px); box-shadow: 0 30px 60px -28px rgba(11, 27, 43, .9); }
    .tp-cta__glow { position: absolute; z-index: -1; width: 16rem; height: 16rem; right: -5rem; top: -6rem; border-radius: 999px; background: radial-gradient(circle, rgba(239, 91, 58, .55), transparent 65%); animation: tpFloat 6s ease-in-out infinite; }
    @keyframes tpFloat { 50% { transform: translate(-1.5rem, 1rem) scale(1.1); } }
    .tp-cta__icon { width: 2.8rem; height: 2.8rem; border-radius: .9rem; display: grid; place-items: center; background: rgba(255, 255, 255, .12); margin-bottom: .4rem; }
    .tp-cta__icon svg { width: 1.5rem; height: 1.5rem; color: #ffc74a; }
    .tp-cta__kicker { font-size: .68rem; font-weight: 800; letter-spacing: .16em; text-transform: uppercase; color: #ffc74a; }
    .tp-cta__title { font-family: "Plus Jakarta Sans", Inter, sans-serif; font-size: 1.5rem; font-weight: 800; letter-spacing: -.02em; }
    .tp-cta__text { font-size: .86rem; color: rgba(255, 255, 255, .8); line-height: 1.55; }
    .tp-cta__go { margin-top: .8rem; align-self: flex-start; display: inline-flex; align-items: center; gap: .4rem; border-radius: .8rem; padding: .6rem 1rem; background: #ef5b3a; font-weight: 800; font-size: .9rem; transition: gap .25s; }
    .tp-cta:hover .tp-cta__go { gap: .7rem; }
    .tp-cta__go svg { width: 1rem; height: 1rem; }
    @media (prefers-reduced-motion: reduce) { .tp-cta__glow { animation: none; } }
</style>
@endpush
