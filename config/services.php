<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        // RESEND_API is the name used in Laravel Cloud
        'key' => env('RESEND_API_KEY') ?: env('RESEND_KEY') ?: env('RESEND_API'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    // Shared secret used by the mother super-admin's Live Editor to
    // HMAC-sign a token that proves "this iframe request originated
    // from an authenticated admin session". Set the same LIVE_EDIT_SECRET
    // value in both apps' .env. See app/Support/LiveEditToken.php.
    'live_edit' => [
        'secret' => env('LIVE_EDIT_SECRET'),
    ],

    // Claude API for the AI trip planner (TripAi). Without a key the planner works without the AI button.
    'anthropic' => [
        'key' => env('ANTHROPIC_API_KEY'),
        'model' => env('ANTHROPIC_MODEL', 'claude-opus-5-5'),
    ],

    // Google Maps browser key (Maps JavaScript API + Routes API, restricted to the site's domain). With a key the
    // trip builder animates the route on Google Maps along real roads; without one it shows Google's keyless
    // embedded route map for each day (town to town).
    'google_maps' => [
        'key' => env('GOOGLE_MAPS_KEY'),
    ],

    // Google sign-in (App\Services\GoogleOAuth) for members (/login, /register) and the admin (/admin/login).
    // A Web OAuth client from Google Cloud > APIs & Services > Credentials. The buttons show only when the id
    // and secret are set. Redirect URI: empty = https://<this host>/auth/google/callback.
    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => env('GOOGLE_REDIRECT_URI'),
    ],

];
