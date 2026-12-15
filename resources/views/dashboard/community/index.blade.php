{{-- Community trips (/dashboard/community), App\Http\Controllers\Dashboard\CommunityController: finished trips other
     travelers chose to show (opt-in per trip), filter by destination, open the shared page or copy one to your trips.
     The side column lists your own trips with their community status. --}}
@extends('layouts.dashboard')
@section('title', 'Community trips')
@section('heading', 'Community trips')

@section('content')
@php
    use Illuminate\Support\Str;
    $total = $dests->sum();
@endphp
<div class="grid gap-8 xl:grid-cols-[minmax(0,1fr)_22rem] items-start">
    <div class="min-w-0">
        <div class="cm-head">
            <div>
                <p class="cm-kicker">From other travelers</p>
                <h2 class="text-2xl font-extrabold text-ink-900">Trips the community planned</h2>
                <p class="mt-1 text-slate-600 text-sm max-w-2xl">Finished trips that other travelers chose to share, with their days planned. Open one to see it day by day, or copy it to your trips and change what you like.</p>
            </div>
        </div>

        @if($dests->count() > 1)
            <nav class="cm-chips" aria-label="Filter by destination">
                <a href="{{ route('dashboard.community') }}" class="cm-chip {{ $dest === '' ? 'is-on' : '' }}" @if($dest === '') aria-current="true" @endif>All <span>{{ $total }}</span></a>
                @foreach($dests as $name => $n)
                    <a href="{{ route('dashboard.community', ['dest' => $name]) }}" class="cm-chip {{ $dest === $name ? 'is-on' : '' }}" @if($dest === $name) aria-current="true" @endif>{{ $name }} <span>{{ $n }}</span></a>
                @endforeach
            </nav>
        @endif

        @if(empty($cards))
            <div class="d-card mt-6 p-8 text-center">
                <div class="mx-auto w-14 h-14 rounded-2xl bg-coral-50 text-coral-500 grid place-items-center">
                    <svg class="w-7 h-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0"/><path d="M16 4.6a3.5 3.5 0 0 1 0 6.8M17.5 14.2A6.5 6.5 0 0 1 21.5 20"/></svg>
                </div>
                <h3 class="mt-4 text-lg font-bold text-ink-900">No shared trips yet</h3>
                <p class="mt-1 text-sm text-slate-600 max-w-md mx-auto">When travelers share a finished trip, it shows up here. Yours can be the first: plan a trip, then choose <strong>Share with the community</strong> on the trip page.</p>
                <a href="{{ route('dashboard.trips.create') }}" class="d-btn d-btn--coral mt-5">Plan a new trip</a>
            </div>
        @else
            <div class="cm-grid mt-6">
                @foreach($cards as $c)
                    @php $t = $c['trip']; @endphp
                    <article class="cm-card">
                        <a href="{{ $c['url'] }}" class="cm-card__media" tabindex="-1" aria-hidden="true">
                            @if($c['cover'])
                                <img{!! \App\Support\Img::attrs($c['cover'], ['sizes' => 'card']) !!} alt="" class="cm-card__img">
                            @else
                                <span class="cm-card__ph"></span>
                            @endif
                            <span class="cm-card__days">{{ $t->days }} {{ Str::plural('day', $t->days) }}</span>
                            @if($t->destination)<span class="cm-card__dest"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 21s-7-6.2-7-11.5a7 7 0 0 1 14 0C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/></svg>{{ $t->destination }}</span>@endif
                        </a>
                        <div class="cm-card__body">
                            <h3 class="cm-card__title"><a href="{{ $c['url'] }}">{{ $t->title }}</a></h3>
                            <p class="cm-card__by"><span class="cm-card__avatar" aria-hidden="true">{{ Str::upper(Str::substr($c['by'], 0, 1)) }}</span>{{ $c['by'] }} · shared {{ $t->community_at->diffForHumans() }}</p>
                            <p class="cm-card__meta">{{ $c['stops'] }} {{ Str::plural('stop', $c['stops']) }} · {{ Str::before(\App\Models\RgTrip::PACES[$t->pace] ?? 'Balanced', ' (') }} pace · {{ \App\Services\TravelGeo::MODES[$t->transport ?: 'car']['label'] ?? 'Car' }}</p>
                            @if($c['highlights'])
                                <ul class="cm-card__stops">
                                    @foreach($c['highlights'] as $h)<li>{{ $h }}</li>@endforeach
                                </ul>
                            @endif
                            @if($c['places'])<p class="cm-card__places">{{ implode(', ', $c['places']) }}@if($c['more_places']) and {{ $c['more_places'] }} more @endif</p>@endif
                            @if($c['interests'])
                                <p class="cm-card__tags">@foreach(array_slice($c['interests'], 0, 3) as $tag)<span>{{ $tag }}</span>@endforeach</p>
                            @endif
                            <div class="cm-card__actions">
                                <a href="{{ $c['url'] }}" class="d-btn d-btn--ink text-sm">View trip</a>
                                <form action="{{ route('dashboard.community.copy', $t) }}" method="POST">@csrf
                                    <button class="d-btn d-btn--ghost text-sm" title="Adds a copy to your trips, without dates, that you can change">Copy to my trips</button>
                                </form>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
            <div class="mt-8">{{ $trips->links('pagination.theme') }}</div>
        @endif
    </div>

    {{-- your trips and their community status --}}
    <aside class="space-y-4 xl:sticky xl:top-20">
        <div class="d-card p-5">
            <h3 class="font-extrabold text-ink-900">Your trips</h3>
            <p class="mt-1 text-xs text-slate-500 leading-relaxed">Sharing is your choice, trip by trip. Others see your first name, the stops and your notes, never where you set off from.</p>
            @if($mine->isEmpty())
                <p class="mt-3 text-sm text-slate-600">You have no trips yet.</p>
                <a href="{{ route('dashboard.trips.create') }}" class="d-btn d-btn--coral w-full mt-3 text-sm">Plan a new trip</a>
            @else
                <ul class="mt-3 divide-y divide-slate-100">
                    @foreach($mine->take(8) as $m)
                        <li class="py-2.5 flex items-center justify-between gap-3">
                            <a href="{{ route('dashboard.trips.show', $m) }}" class="min-w-0 text-sm font-semibold text-ink-900 hover:underline truncate">{{ $m->title }}</a>
                            @if($m->community_blocked)
                                <span class="cm-state">Off</span>
                            @elseif($m->isInCommunity())
                                <form action="{{ route('dashboard.trips.community', $m) }}" method="POST" class="shrink-0">@csrf<input type="hidden" name="on" value="0"><input type="hidden" name="back" value="community"><button class="cm-state is-on" title="Take it off the community page">Shared</button></form>
                            @elseif($m->isComplete())
                                <form action="{{ route('dashboard.trips.community', $m) }}" method="POST" class="shrink-0">@csrf<input type="hidden" name="on" value="1"><input type="hidden" name="back" value="community"><button class="cm-state is-go">Share</button></form>
                            @else
                                <span class="cm-state" title="Plan your days first: 3 or more stops and a stop on every day (one free day is fine on longer trips)">Not finished</span>
                            @endif
                        </li>
                    @endforeach
                </ul>
                @if($mine->count() > 8)<a href="{{ route('dashboard.trips.index') }}" class="mt-2 inline-block text-xs font-semibold text-brand-700 hover:underline">All your trips &rarr;</a>@endif
            @endif
        </div>
    </aside>
</div>
@endsection

@push('head')
<style>
    .cm-kicker { font-size: .7rem; font-weight: 800; letter-spacing: .16em; text-transform: uppercase; color: #ef5b3a; margin-bottom: .25rem; }
    .cm-chips { display: flex; flex-wrap: wrap; gap: .45rem; margin-top: 1.1rem; }
    .cm-chip { display: inline-flex; align-items: center; gap: .4rem; border-radius: 999px; border: 1px solid #d5dde6; background: #fff; padding: .38rem .8rem; font-size: .8rem; font-weight: 700; color: #334155; transition: background .15s, border-color .15s; }
    .cm-chip span { font-size: .7rem; font-weight: 800; color: #94a3b8; }
    .cm-chip:hover { border-color: #94a3b8; }
    .cm-chip.is-on { background: #0b1b2b; border-color: #0b1b2b; color: #fff; }
    .cm-chip.is-on span { color: #ffc74a; }
    .cm-grid { display: grid; gap: 1.1rem; grid-template-columns: repeat(auto-fill, minmax(17.5rem, 1fr)); }
    .cm-card { display: flex; flex-direction: column; overflow: hidden; border-radius: 1.1rem; border: 1px solid #e3e9f0; background: #fff; transition: box-shadow .3s, transform .3s cubic-bezier(.22, 1, .36, 1); }
    .cm-card:hover { transform: translateY(-2px); box-shadow: 0 22px 40px -28px rgba(11, 27, 43, .55); }
    .cm-card__media { position: relative; display: block; aspect-ratio: 16 / 9; overflow: hidden; background: linear-gradient(135deg, #dbeafe, #fdf2e9); }
    .cm-card__img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; transition: transform .6s cubic-bezier(.22, 1, .36, 1); }
    .cm-card:hover .cm-card__img { transform: scale(1.05); }
    .cm-card__ph { position: absolute; inset: 0; background: radial-gradient(circle at 25% 30%, rgba(255, 199, 74, .45), transparent 55%), linear-gradient(135deg, #13466a, #217db6); }
    .cm-card__media::after { content: ""; position: absolute; inset: 45% 0 0; background: linear-gradient(transparent, rgba(11, 27, 43, .6)); pointer-events: none; }
    .cm-card__days { position: absolute; z-index: 1; top: .7rem; left: .7rem; border-radius: 999px; background: rgba(255, 255, 255, .92); padding: .2rem .6rem; font-size: .72rem; font-weight: 800; color: #0b1b2b; }
    .cm-card__dest { position: absolute; z-index: 1; left: .8rem; bottom: .65rem; display: inline-flex; align-items: center; gap: .3rem; font-size: .8rem; font-weight: 800; color: #fff; text-shadow: 0 1px 6px rgba(0, 0, 0, .35); }
    .cm-card__dest svg { width: .9rem; height: .9rem; }
    .cm-card__body { display: flex; flex: 1; flex-direction: column; padding: 1rem 1.1rem 1.1rem; }
    .cm-card__title { font-family: "Plus Jakarta Sans", Inter, sans-serif; font-size: 1.08rem; font-weight: 800; line-height: 1.3; color: #0b1b2b; }
    .cm-card__title a:hover { text-decoration: underline; }
    .cm-card__by { display: flex; align-items: center; gap: .45rem; margin-top: .45rem; font-size: .78rem; color: #64748b; }
    .cm-card__avatar { display: grid; place-items: center; width: 1.45rem; height: 1.45rem; border-radius: 999px; background: #fde2d9; color: #c2410c; font-size: .7rem; font-weight: 800; flex: none; }
    .cm-card__meta { margin-top: .35rem; font-size: .78rem; font-weight: 600; color: #475569; }
    .cm-card__stops { margin-top: .7rem; display: grid; gap: .25rem; }
    .cm-card__stops li { position: relative; padding-left: 1rem; font-size: .84rem; color: #1e293b; line-height: 1.35; }
    .cm-card__stops li::before { content: ""; position: absolute; left: .15rem; top: .45rem; width: .4rem; height: .4rem; border-radius: 999px; background: #ef5b3a; }
    .cm-card__places { margin-top: .55rem; font-size: .78rem; color: #64748b; }
    .cm-card__tags { display: flex; flex-wrap: wrap; gap: .3rem; margin-top: .6rem; }
    .cm-card__tags span { border-radius: 999px; background: #f1f5f9; padding: .15rem .55rem; font-size: .7rem; font-weight: 700; color: #475569; }
    .cm-card__actions { display: flex; flex-wrap: wrap; gap: .5rem; margin-top: auto; padding-top: 1rem; }
    .cm-state { flex: none; border-radius: 999px; background: #f1f5f9; padding: .2rem .6rem; font-size: .7rem; font-weight: 800; color: #64748b; white-space: nowrap; }
    button.cm-state { cursor: pointer; }
    .cm-state.is-on { background: #dcfce7; color: #15803d; }
    .cm-state.is-on:hover { background: #fee2e2; color: #b91c1c; }
    .cm-state.is-go { background: #0b1b2b; color: #fff; }
    .cm-state.is-go:hover { background: #1d3047; }
    @media (prefers-reduced-motion: reduce) { .cm-card, .cm-card__img { transition: none; } }
</style>
@endpush
