@extends('layouts.public')

@php $siteName = \App\Models\RgSetting::get('site_name', 'Tourist Guide Ph'); @endphp
@section('title') List Your Business | {{ $siteName }} @endsection
@section('meta_description') Run a resort, hotel, restaurant or tour in the Philippines? Tell us about your business and our team will get in touch about listing it on our town guides. @endsection
@section('canonical', route('business.inquiry'))
@section('jsonld')
@php
    $biSg = app(\App\Services\SchemaGenerator::class);
    $biPage = [
        "\x40context" => 'https://schema.org',
        '@type' => 'WebPage',
        'name' => 'List your business',
        'description' => 'Run a resort, hotel, restaurant or tour in the Philippines? Tell us about your business and our team will get in touch about listing it on our town guides.',
        'url' => route('business.inquiry'),
        'inLanguage' => 'en-PH',
        'isPartOf' => $biSg->websiteRef(),
        'publisher' => $biSg->publisher(),
    ];
    // the same questions and answers as the text under the form: change both together
    $biFaq = [
        ['question' => 'Which businesses can be listed?', 'answer' => 'Any business in the Philippines that travelers can stay at, eat at, book, ride with or buy from: resorts, hotels, inns, homestays and vacation rentals, restaurants and cafes, tour and activity operators, transport and travel services, and pasalubong and souvenir shops.'],
        ['question' => 'How much does it cost to list a business?', 'answer' => 'Nothing. Sending the form is free and getting listed is free. The form does not ask for a card or a payment.'],
        ['question' => 'Where will travelers see your business?', 'answer' => 'On the guides for your town and nearby places, next to the tourist spots, food and festivals people are already reading about.'],
    ];
@endphp
{!! $biSg->emit($biPage) !!}
{!! $biSg->emit($biSg->breadcrumb([['name' => 'Home', 'url' => url('/')], ['name' => 'List your business', 'url' => route('business.inquiry')]])) !!}
{!! $biSg->emit($biSg->faqPage($biFaq)) !!}
@endsection

@section('content')
@php
    $sent = session('inquiry_sent');
    $f = fn ($k) => old($k);
    $err = fn ($k) => $errors->first($k);
    $check = '<svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>';
@endphp
@include('partials.page-hero', [
    'slides' => [['src' => '/storage/rg-media/destinations/el-nido-1.jpg']],
    'size' => 'sm',
    'crumbs' => [['Home', url('/')], ['List your business', null]],
    'kicker' => 'For business owners',
    'title' => 'List your business',
    'lede' => 'Run a resort, hotel, restaurant or tour? Tell us about your place and our team will get in touch about putting it on the guides for your town.',
])
@include('partials.business-signup-band')

<section class="bi-wrap">
    <div class="bi-grid">
        <div class="bi-main">
            @if($sent)
                @if(session('inquiry_stored'))
                    {{-- GA4: once per saved inquiry (rgGtag waits for the page view, App\Support\SiteTags) --}}
                    <script>if (window.rgGtag) rgGtag('inquiry_submit'); else if (window.gtag) gtag('event', 'inquiry_submit');</script>
                @endif
                <div class="bi-done" role="status">
                    <span class="bi-done__ico">{!! $check !!}</span>
                    <h2 class="bi-h2">Thank you, we have your details</h2>
                    <p class="mt-2 text-slate-600 leading-relaxed">We received the information for <strong class="text-ink-900">{{ $sent }}</strong>. Someone from our team will reach out by email or phone soon.</p>
                    <div class="mt-6 flex flex-wrap gap-3">
                        <a href="{{ route('destinations.index') }}" class="rg-btn rg-btn--coral">Browse the guides</a>
                        <a href="{{ route('business.inquiry') }}" class="rg-btn rg-btn--outline">Send another business</a>
                    </div>
                </div>
            @else
                <form method="POST" action="{{ route('business.inquiry.store') }}" class="bi-form" novalidate>
                    @csrf
                    <input type="hidden" name="stamp" value="{{ $stamp }}">
                    <input type="hidden" name="from" value="{{ old('from', $from) }}">
                    <div class="bi-trap" aria-hidden="true"><label>Company site <input type="text" name="company_site" tabindex="-1" autocomplete="off"></label></div>

                    @if($errors->any())
                        <div class="bi-alert" role="alert">Please check the fields marked below.</div>
                    @endif

                    <fieldset class="bi-set">
                        <legend class="bi-legend"><span>1</span> Your business</legend>
                        <div class="bi-row">
                            <label class="bi-field bi-field--wide">
                                <span class="bi-label">Business name</span>
                                <input type="text" name="business_name" value="{{ $f('business_name') }}" required maxlength="160" class="pk-field" autocomplete="organization" placeholder="e.g. Casa Laguna Beach Resort">
                                @if($err('business_name'))<span class="bi-error">{{ $err('business_name') }}</span>@endif
                            </label>
                            <label class="bi-field bi-field--wide">
                                <span class="bi-label">What kind of business is it?</span>
                                <select name="business_type" required class="pk-field">
                                    <option value="" disabled @selected(!$f('business_type'))>Choose one</option>
                                    @foreach($types as $k => $label)
                                        <option value="{{ $k }}" @selected($f('business_type') === $k)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                @if($err('business_type'))<span class="bi-error">{{ $err('business_type') }}</span>@endif
                            </label>
                            <label class="bi-field">
                                <span class="bi-label">Town or city</span>
                                <input type="text" name="town" value="{{ $f('town') }}" required maxlength="120" class="pk-field" autocomplete="address-level2" placeholder="e.g. Panglao">
                                @if($err('town'))<span class="bi-error">{{ $err('town') }}</span>@endif
                            </label>
                            <label class="bi-field">
                                <span class="bi-label">Province</span>
                                <input type="text" name="province" value="{{ $f('province') }}" required maxlength="80" class="pk-field" list="bi-provinces" autocomplete="address-level1" placeholder="e.g. Bohol">
                                <datalist id="bi-provinces">@foreach($provinces as $p)<option value="{{ $p }}">@endforeach</datalist>
                                @if($err('province'))<span class="bi-error">{{ $err('province') }}</span>@endif
                            </label>
                            <label class="bi-field bi-field--wide">
                                <span class="bi-label">Website or Facebook page <em>(optional)</em></span>
                                <input type="text" name="website" value="{{ $f('website') }}" maxlength="255" class="pk-field" inputmode="url" placeholder="e.g. facebook.com/yourresort">
                                @if($err('website'))<span class="bi-error">{{ $err('website') }}</span>@endif
                            </label>
                        </div>
                    </fieldset>

                    <hr class="bi-hr">

                    <fieldset class="bi-set">
                        <legend class="bi-legend"><span>2</span> How we can reach you</legend>
                        <div class="bi-row">
                            <label class="bi-field bi-field--wide">
                                <span class="bi-label">Your name</span>
                                <input type="text" name="contact_name" value="{{ $f('contact_name') }}" required maxlength="120" class="pk-field" autocomplete="name">
                                @if($err('contact_name'))<span class="bi-error">{{ $err('contact_name') }}</span>@endif
                            </label>
                            <label class="bi-field">
                                <span class="bi-label">Email</span>
                                <input type="email" name="email" value="{{ $f('email') }}" required maxlength="160" class="pk-field" autocomplete="email" placeholder="you@example.com">
                                @if($err('email'))<span class="bi-error">{{ $err('email') }}</span>@endif
                            </label>
                            <label class="bi-field">
                                <span class="bi-label">Mobile or phone <em>(optional)</em></span>
                                <input type="tel" name="phone" value="{{ $f('phone') }}" maxlength="40" class="pk-field" autocomplete="tel" placeholder="e.g. 0917 123 4567">
                                @if($err('phone'))<span class="bi-error">{{ $err('phone') }}</span>@endif
                            </label>
                            <label class="bi-field bi-field--wide">
                                <span class="bi-label">Anything you would like us to know? <em>(optional)</em></span>
                                <textarea name="message" rows="4" maxlength="2000" class="pk-field" placeholder="Rooms or seats, what makes your place special, the best time to call...">{{ $f('message') }}</textarea>
                                @if($err('message'))<span class="bi-error">{{ $err('message') }}</span>@endif
                            </label>
                        </div>
                    </fieldset>

                    <label class="bi-consent">
                        <input type="checkbox" name="consent" value="1" @checked($f('consent')) required>
                        <span>I agree that {{ $siteName }} may contact me about listing my business, and I have read the <a href="{{ route('privacy') }}" target="_blank" rel="noopener">Privacy Policy</a>.</span>
                    </label>
                    @if($err('consent'))<span class="bi-error">{{ $err('consent') }}</span>@endif

                    <button type="submit" class="rg-btn rg-btn--coral rg-btn--lg mt-6">Send my details</button>
                </form>
            @endif
        </div>

        <aside class="bi-side">
            <div class="pk-card pk-card--ink">
                <p class="text-[.7rem] font-extrabold tracking-[.18em] uppercase text-sun-300">What happens next</p>
                <ol class="bi-steps">
                    <li><span>1</span><div><strong>We read your details</strong><small>Every inquiry is checked by a person on our team.</small></div></li>
                    <li><span>2</span><div><strong>We get in touch</strong><small>By email or phone, to learn about your place.</small></div></li>
                    <li><span>3</span><div><strong>You go on the guides</strong><small>Your listing appears on the guides for your town as listings open.</small></div></li>
                </ol>
            </div>
            <div class="pk-card">
                <p class="text-[.7rem] font-extrabold tracking-[.18em] uppercase text-slate-500">Why list with us</p>
                <ul class="bi-why">
                    <li>{!! $check !!}<span>Travelers read our town guides while they decide where to stay, eat and go.</span></li>
                    <li>{!! $check !!}<span>Your place sits next to the spots, food and festivals of your own town.</span></li>
                    <li>{!! $check !!}<span>Getting listed is free.</span></li>
                </ul>
            </div>
            <p class="bi-note">Questions? Write to <a href="{{ route('contact') }}">our team</a>.</p>
        </aside>
    </div>

    <div class="pk-prose max-w-3xl mt-16">
        <h2>Which businesses can be listed?</h2>
        <p>Any business in the Philippines that travelers can stay at, eat at, book, ride with or buy from:</p>
        <ul>
            <li>resorts, hotels, inns, homestays and vacation rentals</li>
            <li>restaurants and cafes</li>
            <li>tour and activity operators</li>
            <li>transport and travel services</li>
            <li>pasalubong and souvenir shops</li>
        </ul>
        <p>If yours is something else, choose "Something else" in the form and tell us about it.</p>

        <h2>How much does it cost to list a business?</h2>
        <p>Nothing. Sending the form is free and getting listed is free. The form does not ask for a card or a payment.</p>

        @if(\App\Support\Phase::businessesOpen())
        <h2>Should you use the form or make an account?</h2>
        <p>Make a <a href="{{ \App\Support\Phase::businessSignUpUrl() }}">free business account</a> if you want to write the page yourself. You can add products, opening hours, up to 40 photos and up to 10 YouTube videos, and change them at any time. Use the form if you prefer to talk to our team first.</p>

        <h2>What do you need for a business page to go live?</h2>
        <ul>
            <li>the name and type of the business</li>
            <li>a short description of a line or two, and a longer one about what you offer</li>
            <li>the province and town</li>
            <li>one way to reach you: phone, email, website or Facebook</li>
            <li>a logo or at least one photo</li>
        </ul>
        <p>Use your own photos, taken in good light, that show what a guest will see. Write in plain sentences. The page goes live once these details are complete and pass our check.</p>
        @endif

        <h2>Where will travelers see your business?</h2>
        <p>On the guides for your town and nearby places, next to the tourist spots, food and festivals people are already reading about. Look up your town in our <a href="{{ route('destinations.index') }}">destination guides</a> or your area in the <a href="{{ route('food-trip.index') }}">restaurant guides</a> to see what those pages look like.</p>

        <h2>What happens to the details you send?</h2>
        <p>We use them to contact you about your listing. The <a href="{{ route('privacy') }}">privacy policy</a> has the full explanation. If you made a mistake in the form, <a href="{{ route('contact') }}">write to us</a> with the name of the business and the correction.</p>
    </div>
</section>
@endsection

@push('head')
<style>
    .bi-wrap { max-width: 72rem; margin: 0 auto; padding: 3rem 1rem 5rem; }
    .bi-grid { display: grid; gap: 2rem; }
    @media (min-width: 1024px) { .bi-wrap { padding: 4rem 2rem 6rem; } .bi-grid { grid-template-columns: minmax(0, 1fr) 21rem; gap: 2.5rem; align-items: start; } .bi-side { position: sticky; top: calc(var(--rg-header-h, 4rem) + 1.5rem); } }
    .bi-form, .bi-done { background: #fff; border: 1px solid #e3e9f0; border-radius: 1.5rem; padding: 1.5rem; box-shadow: 0 24px 50px -36px rgba(11, 27, 43, .45); }
    @media (min-width: 640px) { .bi-form, .bi-done { padding: 2.25rem; } }
    .bi-set { border: 0; margin: 0; padding: 0; }
    .bi-hr { border: 0; border-top: 1px dashed #dbe3ec; margin: 2rem 0; }
    .bi-form .pk-field { border-radius: .9rem; border-color: #cbd5e1; }
    .bi-legend { display: flex; align-items: center; gap: .65rem; font-family: "Plus Jakarta Sans", Inter, sans-serif; font-weight: 800; font-size: 1.15rem; color: #0b1b2b; margin-bottom: 1.1rem; }
    .bi-legend span { width: 1.8rem; height: 1.8rem; border-radius: 999px; display: inline-grid; place-items: center; background: #fff1ec; color: #d9462a; font-size: .85rem; }
    .bi-row { display: grid; gap: 1rem 1.1rem; }
    @media (min-width: 640px) { .bi-row { grid-template-columns: 1fr 1fr; } .bi-field--wide { grid-column: 1 / -1; } }
    .bi-field { display: block; }
    .bi-label { display: block; font-size: .85rem; font-weight: 700; color: #334155; margin-bottom: .4rem; }
    .bi-label em { font-style: normal; font-weight: 500; color: #94a3b8; }
    .bi-error { display: block; margin-top: .35rem; font-size: .82rem; color: #be123c; }
    .bi-alert { margin-bottom: 1.5rem; padding: .8rem 1rem; border-radius: .9rem; background: #fff1f2; border: 1px solid #fecdd3; color: #9f1239; font-size: .9rem; font-weight: 600; }
    .bi-consent { display: flex; gap: .7rem; align-items: flex-start; margin-top: 1.75rem; font-size: .9rem; color: #475569; line-height: 1.5; cursor: pointer; }
    .bi-consent input { margin-top: .2rem; width: 1.1rem; height: 1.1rem; border-radius: .3rem; color: #d9462a; flex-shrink: 0; }
    .bi-consent a { color: #13669c; font-weight: 600; text-decoration: underline; }
    .bi-trap { position: absolute; left: -9999px; width: 1px; height: 1px; overflow: hidden; }
    .bi-done { text-align: left; }
    .bi-done__ico { width: 3rem; height: 3rem; border-radius: 1rem; display: inline-grid; place-items: center; background: #ecfdf5; color: #047857; margin-bottom: 1rem; }
    .bi-h2 { font-family: "Plus Jakarta Sans", Inter, sans-serif; font-weight: 800; font-size: 1.5rem; color: #0b1b2b; letter-spacing: -.01em; }
    .bi-side { display: grid; gap: 1rem; }
    .bi-steps { margin-top: 1rem; display: grid; gap: 1rem; }
    .bi-steps li { display: flex; gap: .8rem; }
    .bi-steps li > span { width: 1.7rem; height: 1.7rem; border-radius: 999px; display: inline-grid; place-items: center; background: rgba(255, 199, 74, .16); color: #ffc74a; font-weight: 800; font-size: .8rem; flex-shrink: 0; }
    .bi-steps strong { display: block; color: #fff; font-size: .95rem; }
    .bi-steps small { display: block; margin-top: .15rem; color: rgba(255, 255, 255, .7); font-size: .85rem; line-height: 1.45; }
    .bi-why { margin-top: .9rem; display: grid; gap: .7rem; }
    .bi-why li { display: flex; gap: .6rem; font-size: .9rem; color: #334155; line-height: 1.45; }
    .bi-why svg { color: #047857; flex-shrink: 0; margin-top: .05rem; }
    .bi-note { font-size: .85rem; color: #64748b; padding: 0 .25rem; }
    .bi-note a { color: #13669c; font-weight: 600; text-decoration: underline; }
</style>
@endpush
