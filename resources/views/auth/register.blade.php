@extends('layouts.public')

@section('title') Create account | {{ \App\Models\RgSetting::get('site_name', 'Tourist Guide Ph') }} @endsection

@section('content')
@php
    // travelers arrive here from "Plan my trip" or "Save to trip"; business owners from "Add your business"
    // (free business profiles, App\Support\Phase::businessesOpen) or "Get listed" (self-serve listings).
    // With neither open every new account is a traveler account.
    $bizProfiles = \App\Support\Phase::businessesOpen();
    $listings = $bizProfiles || \App\Support\Phase::listingsOpen();
    $defaultTrips = $bizProfiles || !\App\Support\Phase::listingsOpen();
    $forTrips = !$listings || (old('account_type') ? old('account_type') === 'traveler'
        : (request('for') === 'business' ? false : (request('for') === 'trips' || str_contains((string) session('url.intended', ''), '/dashboard/trips') || $defaultTrips)));
@endphp
@component('partials.auth-shell', $forTrips ? [
    'image' => asset('storage/rg-media/spots/el-nido-small-lagoon-tour-a.jpg'),
    'kicker' => 'Free trip planner',
    'heading' => 'Save the places you like and get a day-by-day plan.',
    'points' => ['Start from home: the trip there, step by step, counts in your first day.', 'Pick places that fit the hours you set for each day, with local food stops along the way.', 'Share a read-only link with the people you travel with.'],
] : ($bizProfiles ? [
    'image' => asset('storage/rg-media/spots/el-nido-small-lagoon-tour-a.jpg'),
    'kicker' => 'Free business profile',
    'heading' => 'Show your business to travelers planning a trip to your area.',
    'points' => ['Free: add your store, products, photos, hours and how to reach you.', 'Our AI recommends it on the travel guides for your town and in the trip builder.', 'See how many travelers saw it, opened it and called or messaged you.'],
] : [
    'image' => asset('storage/rg-media/spots/el-nido-small-lagoon-tour-a.jpg'),
    'kicker' => 'Why list with us',
    'heading' => 'Get featured on the pages your guests are already reading.',
    'points' => ['Free to start, no setup fee. Pay only when you boost your rank.', 'Your listing shows on the town and province guides travelers search.', 'Bot-filtered traffic counters, so the numbers are real.'],
]))
    <p class="pk-eyebrow">{{ $forTrips ? 'Plan your trip' : ($bizProfiles ? 'Add your business' : 'Get listed') }}</p>
    <h1 class="font-display text-3xl md:text-4xl font-extrabold text-ink-900 tracking-tight leading-tight">Create your free account</h1>
    <p class="mt-2 text-slate-600 text-sm leading-relaxed">{{ $forTrips ? ($listings ? 'One account for planning trips. You can switch on business tools later.' : 'Plan trips day by day, from where you set off to the trip home, and keep them in one place.') : ($bizProfiles ? 'It takes a few minutes. Your business goes live on its own page once the details are complete.' : 'It takes about five minutes. Your listing goes live once our team has checked it.') }}</p>

    @if(session()->has('pending_plan'))
        <div class="mt-5 p-3 rounded-xl bg-emerald-50 text-emerald-700 text-sm border border-emerald-100">Your trip plan is ready. Create an account or sign in, and we save it for you.</div>
    @endif

    <div class="mt-7">@include('auth.partials.google-button', ['area' => 'owner', 'for' => $forTrips ? 'trips' : 'business', 'label' => 'Sign up with Google', 'radios' => $listings ? 'input[name=account_type]' : null])</div>

    <form id="register-form" action="{{ route('register.submit') }}" method="POST" class="{{ \App\Services\GoogleOAuth::enabled() ? '' : 'mt-7 ' }}space-y-4">
        @csrf
        @if(!$listings)
            <input type="hidden" name="account_type" value="traveler">
        @else
        <fieldset>
            <legend class="pk-label">I want to</legend>
            <div class="grid grid-cols-2 gap-3">
                <label class="cursor-pointer rounded-xl border border-slate-200 p-3 text-sm has-[:checked]:border-coral-500 has-[:checked]:ring-2 has-[:checked]:ring-coral-100">
                    <input type="radio" name="account_type" value="traveler" class="text-coral-500 me-1.5" @checked($forTrips)> <strong class="text-ink-900">Plan trips</strong>
                    <span class="block mt-1 text-xs text-slate-500">Save places and build itineraries</span>
                </label>
                <label class="cursor-pointer rounded-xl border border-slate-200 p-3 text-sm has-[:checked]:border-coral-500 has-[:checked]:ring-2 has-[:checked]:ring-coral-100">
                    <input type="radio" name="account_type" value="business" class="text-coral-500 me-1.5" @checked(!$forTrips)> <strong class="text-ink-900">{{ $bizProfiles ? 'Add my business' : 'List my business' }}</strong>
                    <span class="block mt-1 text-xs text-slate-500">{{ $bizProfiles ? 'Stores, restaurants, resorts and tours, free' : 'Resorts, restaurants and tours' }}</span>
                </label>
            </div>
        </fieldset>
        @endif
        <div>
            <label class="pk-label" for="reg-name">Full name</label>
            <input id="reg-name" type="text" name="name" value="{{ old('name') }}" class="pk-field" autocomplete="name" required autofocus>
            @error('name')<p data-err role="alert" class="text-rose-600 text-xs mt-1.5">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="pk-label" for="reg-email">Email</label>
            <input id="reg-email" type="email" name="email" value="{{ old('email') }}" class="pk-field" autocomplete="email" required>
            @error('email')<p data-err role="alert" class="text-rose-600 text-xs mt-1.5">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="pk-label" for="reg-phone">Phone <span class="font-normal text-slate-400">(optional)</span></label>
            <input id="reg-phone" type="tel" name="phone" value="{{ old('phone') }}" class="pk-field" autocomplete="tel" maxlength="32">
            @error('phone')<p data-err role="alert" class="text-rose-600 text-xs mt-1.5">{{ $message }}</p>@enderror
        </div>
        <div class="grid sm:grid-cols-2 gap-4">
            <div>
                <label class="pk-label" for="reg-password">Password</label>
                <input id="reg-password" type="password" name="password" class="pk-field" autocomplete="new-password" required minlength="8">
                <p class="text-xs text-slate-500 mt-1.5">At least 8 characters</p>
                @error('password')<p data-err role="alert" class="text-rose-600 text-xs mt-1.5">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="pk-label" for="reg-password2">Confirm</label>
                <input id="reg-password2" type="password" name="password_confirmation" class="pk-field" autocomplete="new-password" required>
            </div>
        </div>
        <button type="submit" class="rg-btn rg-btn--coral rg-btn--lg w-full">Create account</button>
    </form>
    {{-- what is wrong shows in words under its field (not only in the browser's own bubble), and a double tap sends the form once --}}
    <script>
    (function () {
        var f = document.getElementById('register-form'), btn = f.querySelector('button[type=submit]');
        var p1 = document.getElementById('reg-password'), p2 = document.getElementById('reg-password2'), first = null;
        function say(el, text) {
            var box = el.parentNode.querySelector('[data-err]');
            if (!box) {
                if (!text) return;
                box = document.createElement('p');
                box.className = 'text-rose-600 text-xs mt-1.5';
                box.setAttribute('data-err', '');
                box.setAttribute('role', 'alert');
                el.parentNode.appendChild(box);
            }
            box.textContent = text;
            if (text) el.setAttribute('aria-invalid', 'true'); else el.removeAttribute('aria-invalid');
        }
        function same() { p2.setCustomValidity(p2.value && p2.value !== p1.value ? 'The two passwords are not the same.' : ''); }
        f.addEventListener('input', function (e) {
            if (e.target === p1 || e.target === p2) { same(); if (p2.validity.valid) say(p2, ''); }
            if (e.target.classList.contains('pk-field')) say(e.target, '');
        });
        f.addEventListener('invalid', function (e) {
            var el = e.target, v = el.validity;
            e.preventDefault();
            say(el, v.valueMissing ? 'Please fill this in.' : v.typeMismatch ? 'Please type your full email address.' : v.tooShort ? 'Use at least 8 characters.' : el.validationMessage);
            if (!first) { first = el; el.focus(); setTimeout(function () { first = null; }, 0); }
        }, true);
        f.addEventListener('submit', function () { btn.disabled = true; });
        window.addEventListener('pageshow', function () { btn.disabled = false; same(); });
    })();
    </script>

    <p class="mt-7 text-sm text-center text-slate-600">
        Already have an account? <a href="{{ route('login', $forTrips ? ['for' => 'trips'] : ($bizProfiles ? ['for' => 'business'] : [])) }}" class="text-brand-700 font-bold hover:underline">Sign in</a>
    </p>
    @if(!$listings)
        <p class="mt-3 text-xs text-center text-slate-500">Run a resort, restaurant or tour? <a href="{{ route('business.inquiry') }}" class="font-semibold text-brand-700 hover:underline">Tell us about your business</a>.</p>
    @endif
    <p class="mt-3 text-xs text-center text-slate-400 leading-relaxed">
        By signing up, you agree to our <a href="{{ route('terms') }}" class="underline hover:text-slate-600">terms</a> and <a href="{{ route('privacy') }}" class="underline hover:text-slate-600">privacy policy</a>.
    </p>
@endcomponent
@endsection
