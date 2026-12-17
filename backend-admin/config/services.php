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

    'ota' => [
        'publish_token' => env('OTA_PUBLISH_TOKEN'),
    ],

    'akurasi' => [
        'url' => env('AKURASI_API_URL', 'https://akurasi-api.aqpa-indonesia.com/api/integration'),
        'api_key' => env('AKURASI_API_KEY'),
        'verify_ssl' => filter_var(env('AKURASI_VERIFY_SSL', true), FILTER_VALIDATE_BOOL),
        'timeout' => env('AKURASI_API_TIMEOUT', 30),
    ],

    'nats' => [
        'url' => env('NATS_URL'),
        'production_subject' => env('NATS_PRODUCTION_SUBJECT'),
        'delivery_cost_sync_request_subject' => env('NATS_DELIVERY_COST_SYNC_REQUEST_SUBJECT'),
        'delivery_cost_sync_response_subject' => env('NATS_DELIVERY_COST_SYNC_RESPONSE_SUBJECT'),
        'connect_timeout' => (float) env('NATS_CONNECT_TIMEOUT', 5),
        'timeout' => (float) env('NATS_TIMEOUT', 10),
    ],

    'webpush' => [
        'public_key' => env('VAPID_PUBLIC_KEY'),
        'private_key' => env('VAPID_PRIVATE_KEY'),
        'subject' => env('VAPID_SUBJECT', 'mailto:admin@aqpa-indonesia.com'),
    ],

];
