@extends('layouts.dashboard')

{{-- Add a business: three questions (name, type, town); the editor (form.blade.php) takes it from there. --}}
@php
    use App\Models\RgBusiness;
    $field = 'w-full rounded-xl border-slate-300 focus:border-brand-500 focus:ring-brand-500';
    $type = old('type', '');
    // one small line icon per business type (24 x 24, stroke)
    $icons = [
        'resort' => '<path d="M12 21V11"/><path d="M4 11a8 5 0 0 1 16 0z"/><path d="M3 21h18"/>',
        'hotel' => '<rect x="5" y="3" width="14" height="18" rx="1"/><path d="M9 7h2M13 7h2M9 11h2M13 11h2M10 21v-4h4v4"/>',
        'inn' => '<path d="M3 11l9-7 9 7"/><path d="M5 10v10h14V10"/><path d="M10 20v-5h4v5"/>',
        'restaurant' => '<path d="M7 3v8M5 3v5a2 2 0 0 0 4 0V3M7 11v10"/><path d="M17 21V3c-2 1-3 4-3 7h3"/>',
        'cafe' => '<path d="M4 9h13v5a5 5 0 0 1-5 5H9a5 5 0 0 1-5-5z"/><path d="M17 11h1.5a2.5 2.5 0 0 1 0 5H17"/><path d="M8 3v3M12 3v3"/>',
        'food_stall' => '<path d="M3 11h18a9 9 0 0 1-18 0z"/><path d="M8 7c0-1.5 1-2 1-3.5M12 7c0-1.5 1-2 1-3.5M16 7c0-1.5 1-2 1-3.5"/>',
        'pasalubong' => '<rect x="3" y="8" width="18" height="13" rx="1"/><path d="M12 8v13M3 12h18"/><path d="M12 8c-2-4-6-4-6-1.5S10 8 12 8zM12 8c2-4 6-4 6-1.5S14 8 12 8z"/>',
        'store' => '<path d="M4 10v10h16V10"/><path d="M2.5 10 5 4h14l2.5 6z"/><path d="M9.5 20v-5h5v5"/>',
        'tour' => '<path d="M5 21V4"/><path d="M5 4h11l-2 4 2 4H5"/>',
        'activity' => '<path d="M3 20l6-11 4 7 3-4 5 8z"/><circle cx="17" cy="6" r="2"/>',
        'transport' => '<rect x="3" y="6" width="18" height="10" rx="2"/><path d="M3 11h18"/><circle cx="7.5" cy="18" r="1.5"/><circle cx="16.5" cy="18" r="1.5"/>',
        'spa' => '<path d="M12 20c-4.5 0-8-3-8-7 3 0 6 1.5 8 4 2-2.5 5-4 8-4 0 4-3.5 7-8 7z"/><path d="M12 17c-2-3-2-7 0-11 2 4 2 8 0 11z"/>',
        'other' => '<circle cx="6" cy="12" r="1.5"/><circle cx="12" cy="12" r="1.5"/><circle cx="18" cy="12" r="1.5"/>',
    ];
@endphp

@section('title') Add a business @endsection
@section('heading') Add a business @endsection

@push('head')
<style>
    .bs-type { position: relative; display: flex; align-items: center; gap: .7rem; padding: .8rem .9rem; border-radius: .9rem; border: 1.5px solid #e3e9f0; background: #fff; cursor: pointer; font-weight: 600; font-size: .9rem; color: #1d3047; transition: border-color .15s, background .15s, box-shadow .15s; }
    .bs-type:hover { border-color: #afd5ec; background: #f8fbfd; }
    .bs-type input { position: absolute; opacity: 0; pointer-events: none; }
    .bs-type svg { width: 1.6rem; height: 1.6rem; flex: none; color: #13669c; }
    .bs-type:has(input:checked) { border-color: #13669c; background: #eef6fb; box-shadow: 0 0 0 3px rgba(33,125,182,.15); }
    .bs-type:has(input:focus-visible) { outline: 3px solid #fbbf24; outline-offset: 2px; }
    .bs-q { display: flex; align-items: center; gap: .6rem; font-weight: 800; color: #0b1b2b; font-size: 1.05rem; margin-bottom: .75rem; }
    .bs-q span { width: 1.7rem; height: 1.7rem; border-radius: 999px; display: grid; place-items: center; background: #0b1b2b; color: #fff; font-size: .8rem; }
</style>
@endpush

@section('content')
<div class="max-w-5xl mx-auto grid lg:grid-cols-[minmax(0,1fr)_18rem] gap-6 items-start">
    <form action="{{ route('dashboard.businesses.store') }}" method="POST" class="d-card p-5 md:p-7 space-y-8">
        @csrf
        <div>
            <h2 class="text-2xl font-extrabold text-ink-900">Add your business for free</h2>
            <p class="mt-1 text-slate-600">Three quick questions to start. You add photos, videos and the rest on the next screen.</p>
        </div>

        <div>
            <label for="bs-name" class="bs-q"><span>1</span>What is it called?</label>
            <input id="bs-name" type="text" name="name" maxlength="160" value="{{ old('name') }}" class="{{ $field }} text-lg" placeholder="e.g. Kusina ni Aling Nena" required autofocus>
            @error('name')<p class="text-rose-600 text-sm mt-1">{{ $message }}</p>@enderror
        </div>

        <fieldset>
            <legend class="bs-q"><span>2</span>What kind of business is it?</legend>
            <div class="grid grid-cols-2 md:grid-cols-3 gap-2.5">
                @foreach(RgBusiness::TYPES as $k => [$tl])
                    <label class="bs-type">
                        <input type="radio" name="type" value="{{ $k }}" @checked($type === $k) required>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $icons[$k] ?? $icons['other'] !!}</svg>
                        <span>{{ $tl }}</span>
                    </label>
                @endforeach
            </div>
            @error('type')<p class="text-rose-600 text-sm mt-1">{{ $message }}</p>@enderror
        </fieldset>

        <div>
            <p class="bs-q"><span>3</span>Where is it?</p>
            <div class="grid sm:grid-cols-2 gap-3">
                <div>
                    <label for="bs-prov" class="block text-sm font-semibold text-ink-900 mb-1">Province</label>
                    <select id="bs-prov" name="province" class="{{ $field }}" required>
                        <option value="">Pick the province</option>
                        @foreach($provinces as $p)<option value="{{ $p }}" @selected(old('province') === $p)>{{ $p }}</option>@endforeach
                    </select>
                    @error('province')<p class="text-rose-600 text-sm mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="bs-town" class="block text-sm font-semibold text-ink-900 mb-1">Town or city</label>
                    <select id="bs-town" name="town" class="{{ $field }}" data-value="{{ old('town') }}" required>
                        <option value="">Pick the province first</option>
                    </select>
                    @error('town')<p class="text-rose-600 text-sm mt-1">{{ $message }}</p>@enderror
                </div>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-3 pt-2">
            <button type="submit" class="d-btn d-btn--coral !px-6 !py-3 text-base">Continue</button>
            <a href="{{ route('dashboard.businesses.index') }}" class="text-sm font-semibold text-slate-600 hover:underline">Cancel</a>
        </div>
    </form>

    <aside class="d-card p-5 bg-[#0b1b2b] text-white border-0">
        <p class="text-xs font-extrabold uppercase tracking-[.16em] text-amber-300">What happens next</p>
        <ol class="mt-4 space-y-4 text-sm text-white/85">
            <li><strong class="block text-white">1. Fill in your page</strong>A short description, photos, videos and how to reach you. About ten minutes.</li>
            <li><strong class="block text-white">2. We check it</strong>It goes live on its own page in a minute or two.</li>
            <li><strong class="block text-white">3. Travelers find you</strong>We show it on the guides for your area and in the trip planner. It is free.</li>
        </ol>
    </aside>
</div>
@endsection

@push('scripts')
<script>
(function () {
    var TOWNS = @json($towns), prov = document.getElementById('bs-prov'), town = document.getElementById('bs-town');
    function fill(keep) {
        var list = TOWNS[prov.value] || [], want = keep ? town.dataset.value : '';
        town.innerHTML = '';
        var o = document.createElement('option'); o.value = ''; o.textContent = list.length ? 'Pick the town or city' : 'Pick the province first'; town.appendChild(o);
        list.forEach(function (t) { var x = document.createElement('option'); x.value = t[0]; x.textContent = t[1]; if (t[0] === want) x.selected = true; town.appendChild(x); });
    }
    prov.addEventListener('change', function () { fill(false); });
    fill(true);
})();
</script>
@endpush
