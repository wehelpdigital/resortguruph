@extends('admin.layout')
@section('title', 'Businesses')
@section('heading', 'Businesses')

@section('content')
@php
    $pill = ['published' => ['Live', 'bg-emerald-100 text-emerald-800'], 'draft' => ['Draft', 'bg-amber-100 text-amber-800'], 'hidden' => ['Hidden', 'bg-rose-100 text-rose-800']];
    $link = fn (array $over) => route('admin.businesses', array_filter(array_merge(['status' => $status, 'type' => $f['type'] ?? null, 'province' => $f['province'] ?? null, 'q' => $f['q'] ?? null], $over)));
@endphp
<p class="text-sm text-slate-600 mb-4 max-w-3xl">Free business profiles that owners add from their dashboard. A business goes live by itself once its details pass the check; the AI then places it on keyword guides and trip-builder towns. Hide a business to take it off the site, or remove one placement that does not fit.</p>

<div class="flex flex-wrap gap-2">
    @foreach(['all' => 'All', 'published' => 'Live', 'draft' => 'Drafts', 'hidden' => 'Hidden'] as $k => $label)
        <a href="{{ $link(['status' => $k]) }}" class="a-btn {{ $status === $k ? 'a-btn--ink' : 'a-btn--ghost' }}">{{ $label }} <span class="opacity-70">{{ $k === 'all' ? $counts->sum() : ($counts[$k] ?? 0) }}</span></a>
    @endforeach
</div>

<form method="GET" action="{{ route('admin.businesses') }}" class="a-card mt-4 p-4 flex flex-wrap items-end gap-3">
    <input type="hidden" name="status" value="{{ $status }}">
    <label class="text-sm"><span class="block text-xs font-bold text-slate-500 mb-1">Name</span><input type="search" name="q" value="{{ $f['q'] ?? '' }}" class="rounded-lg border-slate-300 text-sm" placeholder="Search"></label>
    <label class="text-sm"><span class="block text-xs font-bold text-slate-500 mb-1">Type</span>
        <select name="type" class="rounded-lg border-slate-300 text-sm"><option value="">Every type</option>@foreach(\App\Models\RgBusiness::TYPES as $k => [$tl])<option value="{{ $k }}" @selected(($f['type'] ?? '') === $k)>{{ $tl }}</option>@endforeach</select></label>
    <label class="text-sm"><span class="block text-xs font-bold text-slate-500 mb-1">Province</span>
        <select name="province" class="rounded-lg border-slate-300 text-sm"><option value="">Every province</option>@foreach($provinces as $p)<option value="{{ $p }}" @selected(($f['province'] ?? '') === $p)>{{ $p }}</option>@endforeach</select></label>
    <button class="a-btn a-btn--ink">Filter</button>
    @if(!empty($f['q']) || !empty($f['type']) || !empty($f['province']))<a href="{{ route('admin.businesses', ['status' => $status]) }}" class="a-btn a-btn--ghost">Clear</a>@endif
</form>

<div class="a-card mt-4 overflow-x-auto">
    <table class="a-table">
        <thead><tr><th>Business</th><th>Owner</th><th>Status</th><th>Placed on</th><th class="text-right">30 days: shown / clicks / views</th><th>Updated</th><th></th></tr></thead>
        <tbody>
            @forelse($businesses as $b)
                @php $o = $owners[$b->owner_id] ?? null; $s = $stats[$b->id] ?? null; [$pl, $pc] = $pill[$b->status] ?? $pill['draft']; @endphp
                <tr>
                    <td><a href="{{ route('admin.businesses.show', $b) }}" class="font-semibold text-ink-900 hover:underline">{{ $b->name }}</a><div class="text-xs text-slate-500">{{ $b->typeLabel() }}@if($b->placeLabel()) · {{ $b->placeLabel() }}@endif</div></td>
                    <td>@if($o)<a href="{{ route('admin.accounts.show', $o->id) }}" class="hover:underline">{{ $o->name }}</a><div class="text-xs text-slate-500">{{ $o->email }}</div>@endif</td>
                    <td><span class="a-pill {{ $pc }}">{{ $pl }}</span>@if($b->check_status === 'failed' && $b->status !== 'published')<div class="text-xs text-slate-500 mt-1">checklist not done</div>@endif</td>
                    <td class="text-sm">{{ $b->page_placements }} {{ \Illuminate\Support\Str::plural('guide', $b->page_placements) }}@if($b->trip_placements)<div class="text-xs text-slate-500">{{ $b->trip_placements }} trip {{ \Illuminate\Support\Str::plural('town', $b->trip_placements) }}</div>@endif</td>
                    <td class="text-right text-sm whitespace-nowrap">{{ number_format((int) ($s->impressions ?? 0)) }} / {{ number_format((int) ($s->clicks ?? 0)) }} / {{ number_format((int) ($s->page_views ?? 0)) }}</td>
                    <td class="text-xs text-slate-500">{{ $b->updated_at?->diffForHumans() }}</td>
                    <td class="text-right"><a href="{{ route('admin.businesses.show', $b) }}" class="a-btn a-btn--ghost">Open</a></td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-slate-600">No business matches.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $businesses->links() }}</div>
@endsection
