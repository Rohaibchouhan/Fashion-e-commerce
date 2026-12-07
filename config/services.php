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

    'stripe' => [
        'webhook_secret' => env('STRIPE_WEBHOOK_SECRET'),
        'api_key' => env('STRIPE_SECRET_KEY'),
        'publishable_key' => env('STRIPE_PUBLISHABLE_KEY'),
    ],

    'paypal' => [
        'client_id' => env('PAYPAL_CLIENT_ID'),
        'client_secret' => env('PAYPAL_CLIENT_SECRET'),
        'webhook_id' => env('PAYPAL_WEBHOOK_ID'),
        'mode' => env('PAYPAL_MODE', 'sandbox'),
    ],

    'test_payment' => [
        'enabled' => env('TEST_PAYMENT_ENABLED', false),
        'webhook_secret' => env('TEST_PAYMENT_WEBHOOK_SECRET', 'whsec_test_payment_sandbox_key_998877'),
    ],

    'revalidation' => [
        'secret' => env('REVALIDATION_SECRET'),
    ],

    'firebase' => [
        'enabled' => filter_var(env('FCM_ENABLED', false), FILTER_VALIDATE_BOOLEAN),
        'project_id' => env('FIREBASE_PROJECT_ID'),
        'client_email' => env('FIREBASE_CLIENT_EMAIL'),
        'private_key' => env('FIREBASE_PRIVATE_KEY'),
        'timeout' => (int) env('FCM_HTTP_TIMEOUT', 3),
        'web' => [
            'apiKey' => env('NEXT_PUBLIC_FIREBASE_API_KEY'),
            'authDomain' => env('NEXT_PUBLIC_FIREBASE_AUTH_DOMAIN'),
            'projectId' => env('NEXT_PUBLIC_FIREBASE_PROJECT_ID'),
            'messagingSenderId' => env('NEXT_PUBLIC_FIREBASE_MESSAGING_SENDER_ID'),
            'appId' => env('NEXT_PUBLIC_FIREBASE_APP_ID'),
            'vapidKey' => env('NEXT_PUBLIC_FIREBASE_VAPID_KEY'),
        ],
    ],

];
