@extends('layouts.public')

@section('title') Choose a new password | {{ \App\Models\RgSetting::get('site_name', 'Tourist Guide Ph') }} @endsection
@section('robots', 'noindex, nofollow')

@section('content')
@component('partials.auth-shell', [
    'image' => asset('storage/rg-media/destinations/boracay-2.jpg'),
    'kicker' => 'Account recovery',
    'heading' => 'Pick a new password and you are back in.',
    'points' => ['Use at least 8 characters', 'Your trips stay in your account', 'The link works once and expires after an hour'],
])
    <p class="pk-eyebrow">Account recovery</p>
    <h1 class="font-display text-3xl md:text-4xl font-extrabold text-ink-900 tracking-tight leading-tight">Choose a new password</h1>
    <p class="mt-2 text-slate-600 text-sm leading-relaxed">Enter the email you signed up with and your new password.</p>

    <form action="{{ route('password.update') }}" method="POST" class="mt-7 space-y-4">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <div>
            <label class="pk-label" for="rp-email">Email</label>
            <input id="rp-email" type="email" name="email" value="{{ old('email', $email) }}" class="pk-field" autocomplete="email" required @if(!old('email', $email)) autofocus @endif>
            @error('email')<p class="text-rose-600 text-xs mt-1.5">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="pk-label" for="rp-password">New password</label>
            <input id="rp-password" type="password" name="password" class="pk-field" autocomplete="new-password" minlength="8" required @if(old('email', $email)) autofocus @endif>
            @error('password')<p class="text-rose-600 text-xs mt-1.5">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="pk-label" for="rp-password2">Type it again</label>
            <input id="rp-password2" type="password" name="password_confirmation" class="pk-field" autocomplete="new-password" minlength="8" required>
        </div>
        <button type="submit" class="rg-btn rg-btn--coral rg-btn--lg w-full">Save new password</button>
    </form>

    <p class="mt-7 text-sm text-center">
        <a href="{{ route('password.request') }}" class="text-brand-700 hover:underline font-semibold">Send a new link</a>
        <span class="text-slate-300 mx-2">|</span>
        <a href="{{ route('login') }}" class="text-brand-700 hover:underline font-semibold">Back to sign in</a>
    </p>
@endcomponent
@endsection
