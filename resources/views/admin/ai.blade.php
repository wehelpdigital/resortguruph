@extends('admin.layout')
@section('title', 'AI planner usage')
@section('heading', 'AI planner usage')

@section('content')
@php $max = max(1, (int) $byDay->max('n')); @endphp
<section class="a-card p-5">
    <h2 class="font-extrabold text-ink-900">Plans per day, last 30 days</h2>
    @if($byDay->isEmpty())
        <p class="mt-3 text-sm text-slate-500">No AI plans yet. The Plan with AI button shows when ANTHROPIC_API_KEY is set and the planner is switched on in Settings.</p>
    @else
        <div class="mt-4 h-36 flex items-end gap-1" role="img" aria-label="AI plans per day">
            @foreach($byDay as $d)
                <div class="flex-1 rounded-t bg-[#ef5b3a]" style="height: {{ max(3, round($d->n / $max * 100)) }}%" title="{{ \Carbon\Carbon::parse($d->d)->format('M j') }}: {{ $d->n }} plans, {{ (int) $d->ok }} ok, {{ number_format((int) $d->i + (int) $d->o) }} tokens"></div>
            @endforeach
        </div>
        <p class="mt-3 text-sm text-slate-600">{{ number_format($byDay->sum('n')) }} plans · {{ number_format($byDay->sum('i')) }} input and {{ number_format($byDay->sum('o')) }} output tokens.</p>
    @endif
</section>
<div class="a-card mt-5 overflow-x-auto">
    <table class="a-table">
        <thead><tr><th>When</th><th>Account</th><th>Trip</th><th>Model</th><th>Status</th><th>Tokens</th><th>Error</th></tr></thead>
        <tbody>
            @forelse($runs as $r)
                @php $o = $owners[$r->owner_id] ?? null; @endphp
                <tr>
                    <td class="text-xs">{{ $r->created_at?->format('M j, H:i') }}</td>
                    <td>@if($o)<a href="{{ route('admin.accounts.show', $o) }}" class="hover:underline">{{ $o->name }}</a>@endif</td>
                    <td>@if($r->trip_id)<a href="{{ route('admin.trips.show', $r->trip_id) }}" class="hover:underline">#{{ $r->trip_id }}</a>@endif</td>
                    <td class="text-xs">{{ $r->model }}</td>
                    <td><span class="a-pill {{ $r->status === 'ok' ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">{{ $r->status }}</span></td>
                    <td class="text-xs">{{ number_format($r->input_tokens) }} / {{ number_format($r->output_tokens) }}</td>
                    <td class="text-xs text-rose-700">{{ \Illuminate\Support\Str::limit((string) $r->error, 80) }}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-slate-500">No runs yet.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $runs->links() }}</div>
@endsection
