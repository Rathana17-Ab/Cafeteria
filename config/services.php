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

    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => env('GOOGLE_REDIRECT_URI', '/auth/google/callback'),
    ],

    /*
    | Bakong KHQR (National Bank of Cambodia)
    |
    | account_id    Your Bakong account, e.g. "cafeteria@aclb". Every QR pays this account.
    | token         Bakong Open API token (register at https://api-bakong.nbc.gov.kh/register,
    |               renew every 90 days). Without it payments cannot be verified with the bank.
    | sandbox       When true and no token is set, a "simulate payment" button appears in
    |               local development only. Never enable in production.
    */
    'bakong' => [
        'account_id' => env('BAKONG_ACCOUNT_ID'),
        'merchant_id' => env('BAKONG_MERCHANT_ID'),
        'acquiring_bank' => env('BAKONG_ACQUIRING_BANK'),
        'merchant_name' => env('BAKONG_MERCHANT_NAME', 'Campus Dining'),
        'merchant_city' => env('BAKONG_MERCHANT_CITY', 'Phnom Penh'),
        'currency' => env('BAKONG_CURRENCY', 'USD'),
        'khr_rate' => (int) env('BAKONG_KHR_RATE', 4100),
        'token' => env('BAKONG_TOKEN'),
        'api_url' => env('BAKONG_API_URL', 'https://api-bakong.nbc.gov.kh'),
        'expires_minutes' => (int) env('BAKONG_QR_EXPIRES_MINUTES', 10),
        'sandbox' => (bool) env('BAKONG_SANDBOX', true),
    ],

    /*
    | Web Push (VAPID) credentials for browser push notifications.
    | Generate keys via `npx web-push generate-vapid-keys` and set in .env.
    */
    'webpush' => [
        'public_key' => env('VAPID_PUBLIC_KEY'),
        'private_key' => env('VAPID_PRIVATE_KEY'),
        'subject' => env('VAPID_SUBJECT', env('APP_URL', 'mailto:admin@campusbite.local')),
    ],

];
