<?php

return [

    'auth_service' => ['url' => env('AUTH_SERVICE_URL'), 'profile_handoff_secret' => env('PROFILE_HANDOFF_SECRET')],
    'profiles_reviews' => ['url' => env('PROFILES_REVIEWS_SERVICE_URL', 'http://127.0.0.1:8003')],
    'booking_service' => ['url' => env('BOOKING_SERVICE_URL', 'http://127.0.0.1:8001')],
    'payment_service' => ['url' => env('PAYMENT_SERVICE_URL', 'http://127.0.0.1:8000'), 'booking_checkout_secret' => env('BOOKING_PAYMENT_SECRET')],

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

    // Authentication Service - Layan
    'auth_service' => [
        'url' => env('AUTH_SERVICE_URL'),
        'profile_handoff_secret' => env('PROFILE_HANDOFF_SECRET'),
    ],

    // Booking Service - Nada
    'booking_service' => [
        'url' => env('BOOKING_SERVICE_URL'),
    ],

];
