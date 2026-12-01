@extends('layouts.dashboard')
@section('title', 'My trips')
@section('heading', 'My trips')

@section('content')
@php
    $paces = \App\Models\RgTrip::PACES;
    $interests = \App\Models\RgTrip::INTERESTS;
@endphp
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
                <p class="mt-1 text-sm text-slate-600 max-w-md mx-auto">Start one with the form, or open any town guide and tap <strong>Save to trip</strong> on the places you like.</p>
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

    <form action="{{ route('dashboard.trips.store') }}" method="POST" class="d-card p-6 xl:sticky xl:top-20">
        @csrf
        <h2 class="text-lg font-extrabold text-ink-900">Start a new trip</h2>
        <label class="block mt-4 text-sm font-semibold text-slate-700" for="t-title">Trip name</label>
        <input id="t-title" name="title" value="{{ old('title') }}" required maxlength="160" placeholder="e.g. Bohol and Siquijor in May" class="mt-1 w-full rounded-xl border-slate-300 focus:border-brand-500 focus:ring-brand-500">
        <div class="grid grid-cols-2 gap-3 mt-4">
            <div>
                <label class="block text-sm font-semibold text-slate-700" for="t-start">Start date</label>
                <input id="t-start" type="date" name="start_date" value="{{ old('start_date') }}" class="mt-1 w-full rounded-xl border-slate-300">
            </div>
            <div>
                <label class="block text-sm font-semibold text-slate-700" for="t-days">Days</label>
                <input id="t-days" type="number" name="days" value="{{ old('days', 4) }}" min="1" max="30" required class="mt-1 w-full rounded-xl border-slate-300">
            </div>
        </div>
        <label class="block mt-4 text-sm font-semibold text-slate-700" for="t-trav">Who is going</label>
        <input id="t-trav" name="travelers" value="{{ old('travelers') }}" maxlength="60" placeholder="e.g. 2 adults, 1 child" class="mt-1 w-full rounded-xl border-slate-300">
        <label class="block mt-4 text-sm font-semibold text-slate-700" for="t-pace">Pace</label>
        <select id="t-pace" name="pace" class="mt-1 w-full rounded-xl border-slate-300">
            @foreach($paces as $k => $label)<option value="{{ $k }}" @selected(old('pace', 'balanced') === $k)>{{ $label }}</option>@endforeach
        </select>
        <fieldset class="mt-4">
            <legend class="text-sm font-semibold text-slate-700">Interests</legend>
            <div class="mt-2 flex flex-wrap gap-2">
                @foreach($interests as $k => $label)
                    <label class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-700 cursor-pointer has-[:checked]:bg-ink-900 has-[:checked]:text-white has-[:checked]:border-ink-900">
                        <input type="checkbox" name="interests[]" value="{{ $k }}" class="sr-only" @checked(in_array($k, old('interests', []), true))>{{ $label }}
                    </label>
                @endforeach
            </div>
        </fieldset>
        <button class="d-btn d-btn--coral w-full mt-6">Create trip</button>
    </form>
</div>
@endsection
