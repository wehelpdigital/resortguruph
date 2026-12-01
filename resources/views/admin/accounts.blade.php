@extends('admin.layout')
@section('title', 'Accounts')
@section('heading', 'Accounts')

@section('content')
<form class="a-card p-4 flex flex-wrap gap-3 items-end">
    <label class="text-sm font-semibold text-slate-700 flex-1 min-w-[14rem]">Search<input name="q" value="{{ $q }}" placeholder="Name or email" class="mt-1 w-full rounded-xl border-slate-300"></label>
    <label class="text-sm font-semibold text-slate-700">Type
        <select name="type" class="mt-1 rounded-xl border-slate-300"><option value="">All</option><option value="traveler" @selected($type === 'traveler')>Travelers</option><option value="business" @selected($type === 'business')>Business</option></select>
    </label>
    <label class="text-sm font-semibold text-slate-700">Status
        <select name="status" class="mt-1 rounded-xl border-slate-300"><option value="">All</option>@foreach(['active', 'pending', 'suspended'] as $s)<option value="{{ $s }}" @selected(request('status') === $s)>{{ ucfirst($s) }}</option>@endforeach</select>
    </label>
    <button class="a-btn a-btn--ink">Filter</button>
</form>

<div class="a-card mt-5 overflow-x-auto">
    <table class="a-table">
        <thead><tr><th>Name</th><th>Type</th><th>Status</th><th>Trips</th><th>Resorts</th><th>Last sign-in</th><th>Joined</th></tr></thead>
        <tbody>
            @forelse($accounts as $a)
                <tr>
                    <td><a href="{{ route('admin.accounts.show', $a) }}" class="font-semibold text-ink-900 hover:underline">{{ $a->name }}</a><div class="text-xs text-slate-500">{{ $a->email }}</div></td>
                    <td><span class="a-pill {{ $a->account_type === 'traveler' ? 'bg-brand-50 text-brand-700' : 'bg-amber-50 text-amber-800' }}">{{ $a->account_type === 'traveler' ? 'Traveler' : 'Business' }}</span></td>
                    <td><span class="a-pill {{ $a->status === 'active' ? 'bg-emerald-50 text-emerald-700' : ($a->status === 'suspended' ? 'bg-rose-50 text-rose-700' : 'bg-slate-100 text-slate-600') }}">{{ ucfirst($a->status) }}</span></td>
                    <td>{{ $a->trips_count }}</td>
                    <td>{{ $a->resorts_count }}</td>
                    <td class="text-xs text-slate-500">{{ $a->last_login_at?->diffForHumans() ?? 'Never' }}</td>
                    <td class="text-xs text-slate-500">{{ $a->created_at?->format('M j, Y') }}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-slate-500">No accounts match.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $accounts->links() }}</div>
@endsection
