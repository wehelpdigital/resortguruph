<?php

return [
    // Accounts (sign in, sign up, the trip planner, Save to trip, comments): on unless RG_ACCOUNTS_OPEN=false.
    // Self-serve business listings (Become a Partner, business sign-up, bids): off unless RG_LISTINGS_OPEN=true;
    // while off, "List your business" goes to the inquiry form. See App\Support\Phase.
    'accounts_open' => (bool) env('RG_ACCOUNTS_OPEN', true),
    'listings_open' => (bool) env('RG_LISTINGS_OPEN', false),

    // Business inquiries are stored here and forwarded to the btc-check admin (the "mother" site):
    // its intake URL (https://<admin host>/api/resort-guru/inquiries) and the key both sides share.
    'mother_inquiry_url' => env('RG_MOTHER_INQUIRY_URL'),
    'mother_inquiry_key' => env('RG_MOTHER_INQUIRY_KEY'),

    // The one host the site answers on, e.g. www.example.ph. When set, GET/HEAD requests on any other
    // host (the *.laravel.cloud address, the bare domain) get a 301 to https://{host}{path}, so search
    // engines see a single copy (App\Http\Middleware\CanonicalUrl). Leave empty until the domain is live.
    'canonical_host' => env('RG_CANONICAL_HOST'),

    // Analytics and tracking code (App\Support\SiteTags) loads only in production unless this is true.
    'analytics_everywhere' => (bool) env('RG_ANALYTICS_EVERYWHERE', false),

    // Fallbacks for the btc-check settings of the same name (Resort Guru > Settings): used while the
    // setting is empty, so a code can also be set in the host's environment.
    'site_tags' => [
        'verify_google' => env('RG_VERIFY_GOOGLE', ''),
        'verify_bing' => env('RG_VERIFY_BING', ''),
        'analytics_ga4_id' => env('RG_GA4_ID', ''),
        'analytics_gtm_id' => env('RG_GTM_ID', ''),
    ],
];
