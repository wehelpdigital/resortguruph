@extends('admin.layout')
@section('title', 'Trips')
@section('heading', 'Trips')

@section('content')
<form class="a-card p-4 flex flex-wrap gap-3 items-end">
    <label class="text-sm font-semibold text-slate-700 flex-1 min-w-[14rem]">Search<input name="q" value="{{ $q }}" placeholder="Trip name" class="mt-1 w-full rounded-xl border-slate-300"></label>
    <label class="inline-flex items-center gap-2 text-sm font-semibold text-slate-700 pb-2"><input type="checkbox" name="shared" value="1" @checked(request('shared') === '1') class="rounded border-slate-300"> Shared only</label>
    <button class="a-btn a-btn--ink">Filter</button>
</form>
<div class="a-card mt-5 overflow-x-auto">
    <table class="a-table">
        <thead><tr><th>Trip</th><th>Owner</th><th>Days</th><th>Stops</th><th>Plan</th><th>Updated</th></tr></thead>
        <tbody>
            @forelse($trips as $t)
                <tr>
                    <td><a href="{{ route('admin.trips.show', $t) }}" class="font-semibold text-ink-900 hover:underline">{{ $t->title }}</a>@if($t->is_public) <span class="a-pill bg-emerald-50 text-emerald-700">Shared</span>@endif @if($t->isInCommunity()) <span class="a-pill bg-sky-50 text-sky-700">Community</span>@endif</td>
                    <td>@if($t->owner)<a href="{{ route('admin.accounts.show', $t->owner) }}" class="hover:underline">{{ $t->owner->name }}</a>@endif</td>
                    <td>{{ $t->days }}</td>
                    <td>{{ $t->items_count }}</td>
                    <td class="text-xs">{{ $t->plan_source === 'ai' ? 'AI' : ($t->plan_source === 'arranged' ? 'Arranged' : ($t->plan_source === 'community' ? 'Copied' : 'Manual')) }}</td>
                    <td class="text-xs text-slate-500">{{ $t->updated_at->diffForHumans() }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-slate-500">No trips yet.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $trips->links() }}</div>
@endsection
