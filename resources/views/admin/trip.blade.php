@extends('admin.layout')
@section('title', $trip->title)
@section('heading', 'Trip')

@section('content')
@php $plan = (array) ($trip->plan_json ?? []); @endphp
<a href="{{ route('admin.trips') }}" class="text-sm font-semibold text-slate-500 hover:text-ink-900">&larr; Trips</a>
<section class="a-card p-5 mt-3">
    <h2 class="text-2xl font-extrabold text-ink-900">{{ $trip->title }}</h2>
    <p class="mt-1 text-sm text-slate-600">By @if($trip->owner)<a href="{{ route('admin.accounts.show', $trip->owner) }}" class="font-semibold hover:underline">{{ $trip->owner->name }}</a>@endif · {{ $trip->days }} days · {{ $trip->pace }} pace @if($trip->start_date)· from {{ $trip->start_date->format('M j, Y') }}@endif · {{ $trip->items->count() }} stops @if($trip->is_public)· <a href="{{ route('trips.share.show', $trip->share_token) }}" target="_blank" class="text-brand-700 hover:underline">shared page</a>@endif</p>
    @if(!empty($plan['overview']))<p class="mt-3 text-sm text-slate-700">{{ $plan['overview'] }}</p>@endif
</section>
<div class="mt-5 grid gap-4 md:grid-cols-2 xl:grid-cols-3">
    @foreach($byDay as $d => $items)
        @continue($d === 0 && !$items)
        <section class="a-card p-4">
            <h3 class="font-extrabold text-ink-900">{{ $d ? 'Day ' . $d : 'Ideas' }}@if(!empty($plan['days'][$d]['title'])) <span class="text-coral-600">· {{ $plan['days'][$d]['title'] }}</span>@endif</h3>
            <ol class="mt-2 space-y-1.5 text-sm">
                @forelse($items as $it)
                    <li><span class="text-xs font-semibold text-coral-600">{{ $it->time_label }}</span> {{ $it->title }} <span class="text-xs text-slate-500">{{ $it->place }}</span></li>
                @empty <li class="text-slate-400">Nothing planned</li> @endforelse
            </ol>
        </section>
    @endforeach
</div>
@if($runs->isNotEmpty())
    <section class="a-card mt-5">
        <h3 class="p-5 pb-2 font-extrabold text-ink-900">AI runs</h3>
        <table class="a-table"><tbody>
            @foreach($runs as $r)<tr><td>{{ $r->created_at?->format('M j, H:i') }}</td><td>{{ $r->model }}</td><td>{{ $r->status }}</td><td>{{ number_format($r->input_tokens) }} in / {{ number_format($r->output_tokens) }} out</td><td class="text-xs text-rose-700">{{ $r->error }}</td></tr>@endforeach
        </tbody></table>
    </section>
@endif
@endsection
