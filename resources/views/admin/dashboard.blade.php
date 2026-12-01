@extends('admin.layout')
@section('title', 'Dashboard')
@section('heading', 'Dashboard')

@section('content')
@php
    $tile = fn ($label, $value, $sub = '', $href = null) => '<' . ($href ? 'a href="' . e($href) . '"' : 'div') . ' class="a-card p-5 block ' . ($href ? 'hover:shadow-md transition' : '') . '"><p class="text-xs font-bold uppercase tracking-wider text-slate-500">' . e($label) . '</p><p class="mt-2 text-3xl font-extrabold text-ink-900">' . e($value) . '</p>' . ($sub !== '' ? '<p class="mt-1 text-xs text-slate-500">' . $sub . '</p>' : '') . '</' . ($href ? 'a' : 'div') . '>';
    $max = max(1, max(array_map(fn ($r) => max($r['signups'], $r['trips']), $series)));
@endphp

<div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    {!! $tile('Accounts', number_format($kpi['accounts']), number_format($kpi['travelers']) . ' travelers · ' . number_format($kpi['business']) . ' business · ' . $kpi['new7'] . ' new this week', route('admin.accounts')) !!}
    {!! $tile('Trips', number_format($kpi['trips']), $kpi['trips7'] . ' this week · ' . number_format($kpi['saved']) . ' places saved · ' . $kpi['shared'] . ' shared', route('admin.trips')) !!}
    {!! $tile('AI plans, 30 days', number_format($kpi['ai30']), number_format($kpi['aiTokens30']) . ' tokens', route('admin.ai')) !!}
    {!! $tile('Waiting on you', $kpi['pendingResorts'] + $kpi['pendingTopups'] + $kpi['pendingReviews'] + $kpi['pendingComments'],
        $kpi['pendingResorts'] . ' resorts · ' . $kpi['pendingTopups'] . ' GCash top-ups · ' . $kpi['pendingReviews'] . ' reviews · ' . $kpi['pendingComments'] . ' comments', route('admin.resorts')) !!}
</div>

<div class="mt-6 grid gap-6 xl:grid-cols-[minmax(0,1.4fr)_minmax(0,1fr)] items-start">
    <section class="a-card p-5">
        <div class="flex items-center justify-between"><h2 class="font-extrabold text-ink-900">Sign-ups and trips, last 14 days</h2>
            <p class="text-xs text-slate-500 flex gap-3"><span><span class="inline-block w-2.5 h-2.5 rounded-sm bg-[#217db6] align-middle"></span> Sign-ups</span><span><span class="inline-block w-2.5 h-2.5 rounded-sm bg-[#ef5b3a] align-middle"></span> Trips</span></p></div>
        <div class="mt-5 h-44 flex items-end gap-1.5" role="img" aria-label="Daily sign-ups and new trips for the last 14 days">
            @foreach($series as $d => $r)
                <div class="flex-1 flex flex-col items-center gap-1 min-w-0" title="{{ \Carbon\Carbon::parse($d)->format('M j') }}: {{ $r['signups'] }} sign-ups, {{ $r['trips'] }} trips">
                    <div class="w-full flex items-end gap-0.5 h-36">
                        <div class="flex-1 rounded-t bg-[#217db6]" style="height: {{ max(2, round($r['signups'] / $max * 100)) }}%"></div>
                        <div class="flex-1 rounded-t bg-[#ef5b3a]" style="height: {{ max(2, round($r['trips'] / $max * 100)) }}%"></div>
                    </div>
                    <span class="text-[.62rem] text-slate-400">{{ \Carbon\Carbon::parse($d)->format('j') }}</span>
                </div>
            @endforeach
        </div>
    </section>
    <section class="a-card p-5">
        <h2 class="font-extrabold text-ink-900">Content</h2>
        <dl class="mt-3 grid grid-cols-2 gap-3 text-sm">
            @foreach([['Town guides', $content['townGuides']], ['Province pages', $content['provincePages']], ['All guide pages', $content['guides']], ['Blog posts', $content['blog']], ['Tourist spots', $content['spots']], ['Photos in the library', $content['photos']]] as [$l, $v])
                <div class="rounded-xl bg-slate-50 p-3"><dt class="text-xs text-slate-500">{{ $l }}</dt><dd class="text-xl font-extrabold text-ink-900">{{ number_format($v) }}</dd></div>
            @endforeach
        </dl>
        <a href="{{ route('admin.content') }}" class="mt-3 inline-block text-sm font-semibold text-brand-700 hover:underline">Coverage by province &rarr;</a>
    </section>
</div>

<div class="mt-6 grid gap-6 xl:grid-cols-2 items-start">
    <section class="a-card">
        <div class="p-5 pb-2 flex items-center justify-between"><h2 class="font-extrabold text-ink-900">Newest accounts</h2><a href="{{ route('admin.accounts') }}" class="text-sm font-semibold text-brand-700 hover:underline">All &rarr;</a></div>
        <table class="a-table"><tbody>
            @forelse($recentAccounts as $a)
                <tr><td><a href="{{ route('admin.accounts.show', $a) }}" class="font-semibold text-ink-900 hover:underline">{{ $a->name }}</a><div class="text-xs text-slate-500">{{ $a->email }}</div></td>
                    <td><span class="a-pill {{ $a->account_type === 'traveler' ? 'bg-brand-50 text-brand-700' : 'bg-amber-50 text-amber-800' }}">{{ $a->account_type === 'traveler' ? 'Traveler' : 'Business' }}</span></td>
                    <td class="text-xs text-slate-500 text-right">{{ $a->created_at?->diffForHumans() }}</td></tr>
            @empty <tr><td class="text-slate-500">No accounts yet.</td></tr> @endforelse
        </tbody></table>
    </section>
    <section class="a-card">
        <div class="p-5 pb-2 flex items-center justify-between"><h2 class="font-extrabold text-ink-900">Recent trips</h2><a href="{{ route('admin.trips') }}" class="text-sm font-semibold text-brand-700 hover:underline">All &rarr;</a></div>
        <table class="a-table"><tbody>
            @forelse($recentTrips as $t)
                <tr><td><a href="{{ route('admin.trips.show', $t) }}" class="font-semibold text-ink-900 hover:underline">{{ $t->title }}</a><div class="text-xs text-slate-500">{{ $t->owner?->name }}</div></td>
                    <td class="text-xs text-slate-600">{{ $t->days }} days · {{ $t->items_count }} stops</td>
                    <td class="text-xs text-slate-500 text-right">{{ $t->updated_at->diffForHumans() }}</td></tr>
            @empty <tr><td class="text-slate-500">No trips yet.</td></tr> @endforelse
        </tbody></table>
    </section>
    <section class="a-card">
        <div class="p-5 pb-2"><h2 class="font-extrabold text-ink-900">Most-read guides, 30 days</h2></div>
        <table class="a-table"><tbody>
            @foreach($topPages as $p)
                <tr><td><a href="{{ url($p->slug) }}" target="_blank" class="text-ink-900 hover:underline">{{ \Illuminate\Support\Str::limit($p->h1, 60) }}</a></td><td class="text-right font-semibold">{{ number_format((int) $p->pageviews_30d) }}</td></tr>
            @endforeach
        </tbody></table>
    </section>
    <section class="a-card">
        <div class="p-5 pb-2"><h2 class="font-extrabold text-ink-900">Most-saved places</h2></div>
        <table class="a-table"><tbody>
            @forelse($topSaved as $s)
                <tr><td>{{ $s->title }}<div class="text-xs text-slate-500">{{ $s->place }}</div></td><td class="text-right font-semibold">{{ $s->n }}</td></tr>
            @empty <tr><td class="text-slate-500">Nothing saved yet.</td></tr> @endforelse
        </tbody></table>
    </section>
</div>
@endsection
