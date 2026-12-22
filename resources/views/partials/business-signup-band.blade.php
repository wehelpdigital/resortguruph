{{-- "Create a free business account": shown on List your business and Become a partner while the free
     business profiles are open (App\Support\Phase::businessesOpen). The inquiry form stays below it. --}}
@if(\App\Support\Phase::businessesOpen())
<section class="bz-band" aria-labelledby="bz-band-h">
    <style>
        .bz-band { padding: 2rem 1rem 0; }
        .bz-band__in { max-width: 72rem; margin: 0 auto; border-radius: 1.5rem; background: #0b1b2b; color: #fff; padding: 1.75rem; display: grid; gap: 1.25rem; align-items: center; position: relative; overflow: hidden; isolation: isolate; }
        .bz-band__in::after { content: ""; position: absolute; right: -6rem; top: -6rem; width: 22rem; height: 22rem; border-radius: 50%; background: radial-gradient(circle, rgba(239,91,58,.42), transparent 65%); z-index: -1; }
        @media (min-width: 768px) { .bz-band__in { grid-template-columns: 1fr auto; padding: 2.25rem 2.5rem; } }
        .bz-band__kicker { font: 800 .72rem/1 Inter, sans-serif; letter-spacing: .16em; text-transform: uppercase; color: #ffc74a; }
        .bz-band h2 { font: 800 1.5rem/1.25 "Plus Jakarta Sans", Inter, sans-serif; margin-top: .55rem; letter-spacing: -.015em; }
        .bz-band p { color: #c7d3df; margin-top: .5rem; line-height: 1.55; max-width: 40rem; font-size: .95rem; }
        .bz-band ul { display: flex; flex-wrap: wrap; gap: .5rem 1.25rem; margin-top: .9rem; font-size: .86rem; color: #e2e8f0; }
        .bz-band li::before { content: ""; display: inline-block; width: .45rem; height: .45rem; border-radius: 50%; background: #ef5b3a; margin-right: .45rem; vertical-align: middle; }
        .bz-band__cta { display: flex; flex-direction: column; gap: .5rem; align-items: stretch; }
        .bz-band__cta small { color: #94a3b8; font-size: .78rem; text-align: center; }
    </style>
    <div class="bz-band__in">
        <div>
            <p class="bz-band__kicker">Free business profile</p>
            <h2 id="bz-band-h">Add your business yourself, for free</h2>
            <p>Create a business account, then add your store, products, photos and hours. Once the details are complete it goes live, and our AI recommends it on the travel guides for your town and in the trip builder.</p>
            <ul><li>Stores, restaurants, resorts, tours and more</li><li>Your own page on Tourist Guide PH</li><li>See how many travelers saw it and contacted you</li></ul>
        </div>
        <div class="bz-band__cta">
            <a href="{{ \App\Support\Phase::businessSignUpUrl() }}" class="rg-btn rg-btn--coral rg-btn--lg">Create a free business account</a>
            @auth('web')<a href="{{ route('dashboard.businesses.create') }}" class="rg-btn rg-btn--glass">I have an account: add a business</a>@endauth
            <small>{{ $note ?? 'Prefer to talk to our team first? The form below still works.' }}</small>
        </div>
    </div>
</section>
@endif
