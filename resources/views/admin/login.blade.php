<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Admin sign in · Tourist Guide PH</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/brand/favicon.svg') }}">
    <script src="{{ asset('vendor/tailwind/tailwind-3.4.17-forms-typography.js') }}"></script>
    <link href="/vendor/fonts/fonts.css" rel="stylesheet">
    <style>body { font-family: Inter, system-ui, sans-serif; } h1 { font-family: "Plus Jakarta Sans", Inter, sans-serif; letter-spacing: -0.02em; }</style>
</head>
<body class="min-h-screen bg-[#0b1b2b] grid place-items-center p-4">
    <form id="admin-login-form" action="{{ route('admin.login.submit') }}" method="POST" class="w-full max-w-sm rounded-2xl bg-white p-7 shadow-2xl">
        @csrf
        <img src="{{ asset('images/brand/logo-mark.svg') }}" alt="" class="w-10 h-10">
        <p class="mt-4 text-[.7rem] font-extrabold uppercase tracking-[.18em] text-[#d9462a]">Site admin</p>
        <h1 class="mt-1 text-2xl font-extrabold text-[#0b1b2b]">Sign in</h1>
        @if($errors->any())<p class="mt-4 rounded-lg bg-rose-50 border border-rose-200 p-2.5 text-sm text-rose-800">{{ $errors->first() }}</p>@endif
        <div class="mt-5">@include('auth.partials.google-button', ['area' => 'admin', 'label' => 'Sign in with Google'])</div>
        <label class="block mt-5 text-sm font-semibold text-slate-700">Email<input type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username" class="mt-1 w-full rounded-xl border-slate-300"></label>
        <label class="block mt-3 text-sm font-semibold text-slate-700">Password<input type="password" name="password" required autocomplete="current-password" class="mt-1 w-full rounded-xl border-slate-300"></label>
        <label class="mt-3 inline-flex items-center gap-2 text-sm text-slate-600"><input type="checkbox" name="remember" class="rounded border-slate-300"> Keep me signed in</label>
        <button class="mt-5 w-full rounded-xl bg-[#ef5b3a] hover:bg-[#d9462a] text-white font-bold py-2.5">Sign in</button>
        <p class="mt-4 text-xs text-slate-500">Accounts are created by a site owner with <code>php artisan rg:admin</code>. Google sign-in works for an existing admin email only.</p>
        @include('auth.partials.demo-logins', ['form' => 'admin-login-form', 'only' => ['admin']])
    </form>
</body>
</html>
