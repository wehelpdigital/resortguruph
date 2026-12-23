@extends('layouts.public')

@section('title') Contact {{ \App\Models\RgSetting::get('site_name', 'Tourist Guide Ph') }}: Corrections and Listings @endsection
@section('meta_description') Reach the team behind {{ \App\Models\RgSetting::get('site_name', 'Tourist Guide Ph') }} for corrections, listings, partnership inquiries and travel questions. Email contact@touristguide.ph. @endsection
@section('canonical') {{ route('contact') }} @endsection

@section('jsonld')
@php
    $ctSg = app(\App\Services\SchemaGenerator::class);
    $ctOrg = $ctSg->organization();
    unset($ctOrg['@context']);
@endphp
<script type="application/ld+json">{!! json_encode([
    "\x40context" => 'https://schema.org',
    '@type' => 'ContactPage',
    'name' => 'Contact ' . $ctSg->siteName(),
    'url' => route('contact'),
    'inLanguage' => 'en-PH',
    'isPartOf' => $ctSg->websiteRef(),
    'mainEntity' => $ctOrg,
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
{!! $ctSg->emit($ctSg->breadcrumb([['name' => 'Home', 'url' => url('/')], ['name' => 'Contact', 'url' => route('contact')]])) !!}
@endsection

@section('content')
@php
    $hasBlocks = strlen(trim($renderedBlocks ?? '')) > 0;
    $contactEmail = 'contact@touristguide.ph';
    // Social links — placeholder profile URLs. Update the `url` values to
    // the real accounts when ready (icons stay the same).
    $socials = [
        ['name' => 'Facebook',  'url' => 'https://www.facebook.com/touristguideph',  'path' => 'M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z'],
        ['name' => 'Instagram', 'url' => 'https://www.instagram.com/touristguideph', 'path' => 'M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zM12 0C8.741 0 8.333.014 7.053.072 2.695.272.273 2.69.073 7.052.014 8.333 0 8.741 0 12c0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98C8.333 23.986 8.741 24 12 24c3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98C15.668.014 15.259 0 12 0zm0 5.838a6.162 6.162 0 1 0 0 12.324 6.162 6.162 0 0 0 0-12.324zM12 16a4 4 0 1 1 0-8 4 4 0 0 1 0 8zm6.406-11.845a1.44 1.44 0 1 0 0 2.881 1.44 1.44 0 0 0 0-2.881z'],
        ['name' => 'TikTok',    'url' => 'https://www.tiktok.com/@touristguideph',    'path' => 'M12.525.02c1.31-.02 2.61-.01 3.91-.02.08 1.53.63 3.09 1.75 4.17 1.12 1.11 2.7 1.62 4.24 1.79v4.03c-1.44-.05-2.89-.35-4.2-.97-.57-.26-1.1-.59-1.62-.93-.01 2.92.01 5.84-.02 8.75-.08 1.4-.54 2.79-1.35 3.94-1.31 1.92-3.58 3.17-5.91 3.21-1.43.08-2.86-.31-4.08-1.03-2.02-1.19-3.44-3.37-3.65-5.71-.02-.5-.03-1-.01-1.49.18-1.9 1.12-3.72 2.58-4.96 1.66-1.44 3.98-2.13 6.15-1.72.02 1.48-.04 2.96-.04 4.44-.99-.32-2.15-.23-3.02.37-.63.41-1.11 1.04-1.36 1.75-.21.51-.15 1.07-.14 1.61.24 1.64 1.82 3.02 3.5 2.87 1.12-.01 2.19-.66 2.77-1.61.19-.33.4-.67.41-1.06.1-1.79.06-3.57.07-5.36.01-4.03-.01-8.05.02-12.07z'],
        ['name' => 'X',         'url' => 'https://x.com/touristguideph',              'path' => 'M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z'],
        ['name' => 'YouTube',   'url' => 'https://www.youtube.com/@touristguideph',   'path' => 'M23.498 6.186a3.016 3.016 0 0 0-2.122-2.136C19.505 3.545 12 3.545 12 3.545s-7.505 0-9.377.505A3.017 3.017 0 0 0 .502 6.186C0 8.07 0 12 0 12s0 3.93.502 5.814a3.016 3.016 0 0 0 2.122 2.136c1.871.505 9.376.505 9.376.505s7.505 0 9.377-.505a3.015 3.015 0 0 0 2.122-2.136C24 15.93 24 12 24 12s0-3.93-.502-5.814zM9.545 15.568V8.432L15.818 12l-6.273 3.568z'],
    ];
@endphp

@php $intro = \App\Support\PageKit::intro('contact-page'); @endphp
@include('partials.page-hero', [
    'slides' => $intro['image'] ? [['src' => $intro['image']]] : [],
    'size' => 'sm',
    'crumbs' => [['Home', url('/')], ['Contact', null]],
    'kicker' => $intro['eyebrow'] ?: 'Contact Us',
    'title' => $intro['heading'] ?: 'Get in Touch',
    'lede' => $intro['lede'] ?: 'Questions, partnership ideas, or a place we should add? We would love to hear from you.',
])
<div class="page-contact">
    <section class="mx-auto max-w-2xl px-4 pt-12 pb-16 md:pt-16 md:pb-24">
        {{-- Email card --}}
        <div class="rounded-2xl border border-slate-200 bg-white p-8 text-center shadow-sm md:p-10">
            <div class="mx-auto mb-5 flex h-14 w-14 items-center justify-center rounded-2xl bg-blue-50 text-brand-600">
                <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>
            </div>
            <p class="mb-2 text-xs font-bold uppercase tracking-[0.18em] text-slate-400">Email us</p>
            <a href="mailto:{{ $contactEmail }}" class="break-all text-2xl font-extrabold text-slate-900 transition hover:text-brand-600 md:text-3xl">{{ $contactEmail }}</a>
            <p class="mx-auto mt-3 max-w-md text-slate-600">We read every message ourselves and usually reply within a day or two.</p>
        </div>

        {{-- Social links --}}
        <div class="mt-10 text-center">
            <p class="mb-4 text-xs font-bold uppercase tracking-[0.18em] text-slate-400">Follow Along</p>
            <div class="flex flex-wrap items-center justify-center gap-3">
                @foreach($socials as $s)
                    <a href="{{ $s['url'] }}" target="_blank" rel="noopener noreferrer" aria-label="{{ $s['name'] }}" title="{{ $s['name'] }}" class="flex h-12 w-12 items-center justify-center rounded-full border border-slate-200 bg-white text-slate-500 transition hover:-translate-y-0.5 hover:border-brand-300 hover:text-brand-600 hover:shadow-md">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="{{ $s['path'] }}"/></svg>
                    </a>
                @endforeach
            </div>
        </div>

        {{-- What to write to us about --}}
        <div class="pk-prose mt-10">
            <h2>What can you contact us about?</h2>
            <p>Write to us about a mistake in a guide, a place we should add, a business listing, your account, or a question about a trip in the Philippines. One email address handles all of it. Put the topic in the subject line so we can see quickly what you need.</p>

            <h2>How do you report a mistake in a guide?</h2>
            <p>Places close, bus routes change and festivals move to new dates. If something on a page is wrong, send us:</p>
            <ul>
                <li>the link to the page</li>
                <li>the sentence or detail that is wrong</li>
                <li>what it should say</li>
                <li>where we can check it, such as the town's official page or the place's own page</li>
            </ul>
            <p>A photo of a sign, a schedule or a notice helps too.</p>

            <h2>How do you suggest a place, dish or festival?</h2>
            <p>Tell us its name, its town and province, and why a traveler should know about it. Check first if we already have it in the <a href="{{ route('destinations.index') }}">destination guides</a>, the <a href="{{ route('foods.index') }}">list of Filipino dishes</a> or the <a href="{{ route('fiestas.index') }}">festival guide</a>. If it is there but the page is missing something, tell us what to add.</p>

            <h2>How do you list your business?</h2>
            <p>Use the <a href="{{ route('business.inquiry') }}">List your business</a> page, not email. It asks for the details we need: the name and type of your business, your town and how to reach you. Listing is free.</p>

            <h2>Can we book a hotel, boat or tour for you?</h2>
            <p>No. {{ \App\Models\RgSetting::get('site_name', 'Tourist Guide Ph') }} is a travel guide, not a booking site or a travel agency. To reserve, or to change or cancel a booking, contact the hotel, restaurant or tour operator directly. We cannot see bookings made with them.</p>

            <h2>Can you ask us a travel question?</h2>
            <p>Yes. Tell us where you are starting from, how many days you have, the month you plan to go and what you like to do. We can then point you to the right guides. For entry and visa rules, start with our <a href="{{ route('travel.index') }}">travel essentials</a>, which link to the official sources.</p>

            <h2>What about photos and your personal data?</h2>
            <p>If you took a photo on this site and the credit is wrong, or you want us to look at how it is used, send us the link to the page and to your original. For questions about your account or your personal data, write from the email address you signed up with. Never send us your password. Our <a href="{{ route('privacy') }}">privacy policy</a> explains what we keep.</p>

            <h2>When will you get a reply?</h2>
            <p>We usually reply within a day or two. If you do not hear from us, check your spam folder, then write again with the same subject line.</p>
        </div>
    </section>
</div>
@endsection
