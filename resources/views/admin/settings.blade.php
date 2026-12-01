@extends('admin.layout')
@section('title', 'Settings')
@section('heading', 'Settings')

@section('content')
<form action="{{ route('admin.settings.save') }}" method="POST" class="a-card p-6 max-w-2xl">
    @csrf @method('PUT')
    <h2 class="text-lg font-extrabold text-ink-900">AI trip planner</h2>
    <p class="mt-1 text-sm text-slate-600">The Plan with AI button orders a traveler's saved places into days with Claude ({{ $model }}), writes short day notes and may add nearby spots from our own guides.</p>
    @unless($hasKey)
        <p class="mt-4 rounded-xl bg-amber-50 border border-amber-200 p-3 text-sm text-amber-900">No API key is set, so the button stays hidden. Add <code>ANTHROPIC_API_KEY</code> to the environment (Laravel Cloud: Environment variables) to turn it on.</p>
    @endunless
    <label class="mt-5 flex items-center gap-3 text-sm font-semibold text-slate-700"><input type="checkbox" name="planner_ai_enabled" value="1" @checked($aiEnabled) class="rounded border-slate-300"> Show the Plan with AI button</label>
    <label class="mt-4 block text-sm font-semibold text-slate-700">AI plans per account per day
        <input type="number" name="planner_ai_daily_limit" min="0" max="100" value="{{ $aiLimit }}" class="mt-1 w-32 rounded-xl border-slate-300">
    </label>
    <p class="mt-1 text-xs text-slate-500">Each plan is one request to the Claude API, billed to the API key's account.</p>
    <button class="a-btn a-btn--ink mt-6">Save settings</button>
</form>
@endsection
