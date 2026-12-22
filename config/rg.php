<?php

return [
    // Accounts (sign in, sign up, the trip planner, Save to trip, comments): on unless RG_ACCOUNTS_OPEN=false.
    // Self-serve business listings (Become a Partner, business sign-up, bids): off unless RG_LISTINGS_OPEN=true;
    // while off, "List your business" goes to the inquiry form. See App\Support\Phase.
    'accounts_open' => (bool) env('RG_ACCOUNTS_OPEN', true),
    'listings_open' => (bool) env('RG_LISTINGS_OPEN', false),

    // Free business profiles (Dashboard > My businesses): business sign-up, the store page, products, and
    // the AI placement on keyword pages and in the trip builder. On unless RG_BUSINESSES_OPEN=false; needs
    // accounts. Separate from the paid listings and bids above, which stay behind RG_LISTINGS_OPEN.
    'businesses_open' => (bool) env('RG_BUSINESSES_OPEN', true),

    // Business inquiries are stored here and forwarded to the btc-check admin (the "mother" site):
    // its intake URL (https://<admin host>/api/resort-guru/inquiries) and the key both sides share.
    'mother_inquiry_url' => env('RG_MOTHER_INQUIRY_URL'),
    'mother_inquiry_key' => env('RG_MOTHER_INQUIRY_KEY'),

    // Account and business events (App\Services\AxisEvents: account.created, business.published, ...) go to
    // this URL with the same key. Empty = the inquiry URL with its trailing /inquiries replaced by /events.
    'mother_events_url' => env('RG_MOTHER_EVENTS_URL'),

    // The one host the site answers on, e.g. www.example.ph. When set, GET/HEAD requests on any other
    // host (the *.laravel.cloud address, the bare domain) get a 301 to https://{host}{path}, so search
    // engines see a single copy (App\Http\Middleware\CanonicalUrl). Leave empty until the domain is live.
    'canonical_host' => env('RG_CANONICAL_HOST'),

    // Analytics and tracking code (App\Support\SiteTags) and the first-party visitor behavior recording
    // (App\Support\Behavior) run only in production unless this is true.
    'analytics_everywhere' => (bool) env('RG_ANALYTICS_EVERYWHERE', false),

    // Visitor behavior reports for the btc-check admin (/bh/api, App\Support\Behavior): the key it sends
    // in X-RG-Insights-Key (empty = the inquiry key above), and the origins allowed to frame the
    // heatmap view of a page (?_hm=1), comma separated (empty = the origin of the inquiry URL above).
    'insights_key' => env('RG_INSIGHTS_KEY'),
    'admin_origins' => env('RG_ADMIN_ORIGINS'),

    // Fallbacks for the btc-check settings of the same name (Resort Guru > Settings): used while the
    // setting is empty, so a code can also be set in the host's environment.
    'site_tags' => [
        'verify_google' => env('RG_VERIFY_GOOGLE', ''),
        'verify_bing' => env('RG_VERIFY_BING', ''),
        'analytics_ga4_id' => env('RG_GA4_ID', ''),
        'analytics_gtm_id' => env('RG_GTM_ID', ''),
    ],
];
