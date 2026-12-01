@extends('admin.layout')
@section('title', $owner->name)
@section('heading', 'Account')

@section('content')
<a href="{{ route('admin.accounts') }}" class="text-sm font-semibold text-slate-500 hover:text-ink-900">&larr; Accounts</a>
<div class="mt-3 grid gap-6 xl:grid-cols-[minmax(0,1fr)_20rem] items-start">
    <div class="space-y-6">
        <section class="a-card p-5">
            <h2 class="text-2xl font-extrabold text-ink-900">{{ $owner->name }}</h2>
            <p class="text-sm text-slate-600">{{ $owner->email }}@if($owner->phone) · {{ $owner->phone }}@endif</p>
            <p class="mt-2 text-xs text-slate-500">Joined {{ $owner->created_at?->format('M j, Y') }} · last sign-in {{ $owner->last_login_at?->diffForHumans() ?? 'never' }} · {{ $owner->trips_count }} trips · {{ $owner->resorts_count }} resorts</p>
        </section>

        <section class="a-card">
            <h3 class="p-5 pb-2 font-extrabold text-ink-900">Trips</h3>
            <table class="a-table"><tbody>
                @forelse($trips as $t)
                    <tr><td><a href="{{ route('admin.trips.show', $t) }}" class="font-semibold text-ink-900 hover:underline">{{ $t->title }}</a></td><td class="text-xs text-slate-600">{{ $t->days }} days · {{ $t->items_count }} stops</td><td class="text-xs">{!! $t->is_public ? '<span class="a-pill bg-emerald-50 text-emerald-700">Shared</span>' : '' !!}</td><td class="text-xs text-slate-500 text-right">{{ $t->updated_at->diffForHumans() }}</td></tr>
                @empty <tr><td class="text-slate-500">No trips.</td></tr> @endforelse
            </tbody></table>
        </section>

        <section class="a-card">
            <h3 class="p-5 pb-2 font-extrabold text-ink-900">Resorts</h3>
            <table class="a-table"><tbody>
                @forelse($resorts as $r)
                    <tr><td class="font-semibold text-ink-900">{{ $r->name }}<div class="text-xs font-normal text-slate-500">{{ implode(', ', array_filter([$r->city, $r->province])) }}</div></td><td><span class="a-pill bg-slate-100 text-slate-700">{{ str_replace('_', ' ', $r->status) }}</span></td><td class="text-right">@if($r->status === 'published')<a href="{{ route('resort.show', $r->slug) }}" target="_blank" class="text-sm font-semibold text-brand-700 hover:underline">View</a>@endif</td></tr>
                @empty <tr><td class="text-slate-500">No resorts.</td></tr> @endforelse
            </tbody></table>
        </section>

        <section class="a-card">
            <h3 class="p-5 pb-2 font-extrabold text-ink-900">Recent activity</h3>
            <table class="a-table"><tbody>
                @forelse($log as $l)
                    <tr><td>{{ str_replace('_', ' ', $l->action) }}</td><td class="text-xs text-slate-500">{{ $l->ip }}</td><td class="text-xs text-slate-500 text-right">{{ \Carbon\Carbon::parse($l->created_at)->diffForHumans() }}</td></tr>
                @empty <tr><td class="text-slate-500">No activity recorded.</td></tr> @endforelse
            </tbody></table>
        </section>
    </div>

    <aside class="space-y-6">
        <form action="{{ route('admin.accounts.update', $owner) }}" method="POST" class="a-card p-5">
            @csrf @method('PUT')
            <h3 class="font-extrabold text-ink-900">Manage</h3>
            <label class="block mt-3 text-sm font-semibold text-slate-700">Account type
                <select name="account_type" class="mt-1 w-full rounded-xl border-slate-300"><option value="traveler" @selected($owner->account_type === 'traveler')>Traveler</option><option value="business" @selected($owner->account_type !== 'traveler')>Business</option></select>
            </label>
            <label class="block mt-3 text-sm font-semibold text-slate-700">Status
                <select name="status" class="mt-1 w-full rounded-xl border-slate-300"><option value="active" @selected($owner->status === 'active')>Active</option><option value="suspended" @selected($owner->status === 'suspended')>Suspended (cannot sign in)</option></select>
            </label>
            <button class="a-btn a-btn--ink w-full mt-4">Save</button>
        </form>
        <section class="a-card p-5 text-sm">
            <h3 class="font-extrabold text-ink-900">AI plans</h3>
            <ul class="mt-2 space-y-1.5">
                @forelse($ai as $run)
                    <li class="flex justify-between gap-2"><span>{{ $run->created_at?->format('M j, H:i') }}</span><span class="a-pill {{ $run->status === 'ok' ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">{{ $run->status }}</span></li>
                @empty <li class="text-slate-500">None yet.</li> @endforelse
            </ul>
        </section>
    </aside>
</div>
@endsection
