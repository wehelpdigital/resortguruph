<?php

return [
    // Phase 1 (SEO launch): sign in, sign up, the trip planner and business sign-up are hidden, and
    // "List your business" goes to the inquiry form. RG_ACCOUNTS_OPEN=true brings them all back.
    'accounts_open' => (bool) env('RG_ACCOUNTS_OPEN', false),

    // Business inquiries are stored here and forwarded to the btc-check admin (the "mother" site):
    // its intake URL (https://<admin host>/api/resort-guru/inquiries) and the key both sides share.
    'mother_inquiry_url' => env('RG_MOTHER_INQUIRY_URL'),
    'mother_inquiry_key' => env('RG_MOTHER_INQUIRY_KEY'),
];
