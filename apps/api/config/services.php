<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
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

    'supabase' => [
        'url' => rtrim((string) env('SUPABASE_URL', ''), '/'),
        'issuer' => env('SUPABASE_AUTH_ISSUER'),
        'jwks_url' => env('SUPABASE_JWKS_URL'),
        'audience' => env('SUPABASE_JWT_AUDIENCE', 'authenticated'),
        'allowed_algorithms' => array_values(array_filter(array_map(
            'trim',
            explode(',', (string) env('SUPABASE_JWT_ALLOWED_ALGORITHMS', '')),
        ))),
        'jwks_cache_seconds' => (int) env('SUPABASE_JWKS_CACHE_SECONDS', 300),
    ],

    'fcm' => [
        // Firebase project id and the path to a service-account JSON key stored
        // outside the repository (server-only; never in client builds).
        'project_id' => env('FCM_PROJECT_ID', ''),
        'credentials_path' => env('FCM_CREDENTIALS_PATH', ''),
        'timeout_seconds' => (int) env('FCM_TIMEOUT_SECONDS', 10),
    ],

    'mosque_links' => [
        // Public base URL for mosque deep links / QR codes, e.g. https://masjid.example/m
        'base_url' => env('MOSQUE_PUBLIC_LINK_BASE_URL'),
    ],

];
