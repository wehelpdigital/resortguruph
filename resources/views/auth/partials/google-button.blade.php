{{-- "Continue with Google" (App\Http\Controllers\Auth\GoogleController). Shown only when the Google sign-in
     is set up (GOOGLE_CLIENT_ID / GOOGLE_CLIENT_SECRET) and, for members, while accounts are open.
     Params: area (owner | admin), for (trips | business | null), label, radios (CSS selector of the
     account type radios whose choice is sent along, on the sign-up page) --}}
@php
    $gArea = ($area ?? 'owner') === 'admin' ? 'admin' : 'owner';
    $gShow = \App\Services\GoogleOAuth::enabled() && ($gArea === 'admin' || \App\Support\Phase::accountsOpen());
@endphp
@if($gShow)
    @once
    <style>
        .gg-or { display: flex; align-items: center; gap: .75rem; margin: 1.25rem 0; font: 600 .75rem/1 Inter, sans-serif; color: #94a3b8; text-transform: uppercase; letter-spacing: .12em; }
        .gg-or::before, .gg-or::after { content: ""; flex: 1; height: 1px; background: #e2e8f0; }
        .gg-btn { display: flex; align-items: center; justify-content: center; gap: .65rem; width: 100%; border-radius: .9rem; border: 1px solid #d5dde6; background: #fff; padding: .75rem 1rem; font: 700 .95rem/1 Inter, sans-serif; color: #0b1b2b; transition: background .15s, box-shadow .15s; }
        .gg-btn:hover { background: #f8fafc; box-shadow: 0 6px 18px -12px rgba(11,27,43,.45); }
        .gg-btn svg { width: 1.15rem; height: 1.15rem; }
    </style>
    @endonce
    @php $gHref = route('auth.google', array_filter(['area' => $gArea === 'admin' ? 'admin' : null, 'for' => $for ?? null])); @endphp
    <a href="{{ $gHref }}" class="gg-btn" data-gg-btn @if(!empty($radios)) data-gg-radios="{{ $radios }}" @endif>
        <svg viewBox="0 0 48 48" aria-hidden="true"><path fill="#EA4335" d="M24 9.5c3.5 0 6.6 1.2 9.1 3.6l6.8-6.8C35.8 2.4 30.3 0 24 0 14.6 0 6.6 5.4 2.7 13.3l7.9 6.1C12.5 13.6 17.8 9.5 24 9.5z"/><path fill="#4285F4" d="M46.1 24.5c0-1.6-.1-3.1-.4-4.5H24v9h12.4c-.5 2.9-2.2 5.3-4.6 6.9l7.4 5.7c4.3-4 6.9-9.9 6.9-17.1z"/><path fill="#FBBC05" d="M10.6 28.6c-.5-1.4-.8-3-.8-4.6s.3-3.2.8-4.6l-7.9-6.1C1 16.6 0 20.2 0 24s1 7.4 2.7 10.7l7.9-6.1z"/><path fill="#34A853" d="M24 48c6.5 0 11.9-2.1 15.9-5.8l-7.4-5.7c-2.1 1.4-4.8 2.3-8.5 2.3-6.2 0-11.5-4.1-13.4-9.8l-7.9 6.1C6.6 42.6 14.6 48 24 48z"/></svg>
        {{ $label ?? 'Continue with Google' }}
    </a>
    @if(!empty($radios))
        <script>
        (function () {
            var a = document.querySelector('[data-gg-btn][data-gg-radios]'); if (!a) return;
            var base = new URL(a.href, location.href);
            function sync() {
                var on = document.querySelector(a.getAttribute('data-gg-radios') + ':checked');
                var u = new URL(base.toString());
                if (on) u.searchParams.set('for', on.value === 'business' ? 'business' : 'trips');
                a.href = u.toString();
            }
            document.querySelectorAll(a.getAttribute('data-gg-radios')).forEach(function (r) { r.addEventListener('change', sync); });
            sync();
        })();
        </script>
    @endif
    <div class="gg-or" aria-hidden="true">or</div>
@endif
