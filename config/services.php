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

    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
        'scheme' => 'https',
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'square' => [
        'environment' => env('SQUARE_ENVIRONMENT', 'sandbox'),
        'application_id' => env('SQUARE_APPLICATION_ID'),
        'access_token' => env('SQUARE_ACCESS_TOKEN'),
        'location_id' => env('SQUARE_LOCATION_ID'),
        'webhook_signature_key' => env('SQUARE_WEBHOOK_SIGNATURE_KEY'),
        'webhook_url' => env('SQUARE_WEBHOOK_URL'),
        'api_version' => env('SQUARE_API_VERSION', '2026-01-22'),
        'amount' => env('SQUARE_AMOUNT', 5000),
        'currency' => env('SQUARE_CURRENCY', 'GBP'),
        // Time of day (HH:MM, app timezone) when nursery:charge runs.
        'charge_time' => env('SQUARE_CHARGE_TIME', '00:00'),
    ],

    'telnyx' => [
        'api_key' => env('TELNYX_API_KEY'),
        'messaging_profile_id' => env('TELNYX_MESSAGING_PROFILE_ID'),
        'from' => env('TELNYX_FROM'),
        'messages_url' => env('TELNYX_MESSAGES_URL', 'https://api.telnyx.com/v2/messages'),
        'timeout' => env('TELNYX_TIMEOUT', 30),
        'supported_country_prefixes' => array_values(array_filter(array_map(
            'trim',
            explode(',', (string) env('TELNYX_SUPPORTED_COUNTRY_PREFIXES', ''))
        ))),
    ],


    // Spam sign-ups (client fix list 1): Cloudflare Turnstile "I'm not a robot" check on sign-up,
    // login and forgot password. Off until both keys are set in .env.
    'turnstile' => [
        'site_key' => env('TURNSTILE_SITE_KEY'),
        'secret_key' => env('TURNSTILE_SECRET_KEY'),
    ],
];
