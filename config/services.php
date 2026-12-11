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

    'gemini' => [
        'api_key' => env('GEMINI_API_KEY'),
        'model' => env('GEMINI_MODEL', 'gemini-3.5-flash-lite'),
    ],

    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => env('GOOGLE_REDIRECT_URI', '/auth/google/callback'),
    ],

    'vnpay' => [
        'tmn_code' => env('VNPAY_TMN_CODE'),
        'hash_secret' => env('VNPAY_HASH_SECRET'),
        'payment_url' => env('VNPAY_PAYMENT_URL', 'https://sandbox.vnpayment.vn/paymentv2/vpcpay.html'),
        'return_url' => env('VNPAY_RETURN_URL', env('APP_URL').'/payments/vnpay/return'),
    ],

    'sepay' => [
        'webhook_secret' => env('SEPAY_WEBHOOK_SECRET'),
    ],

    'tech_news' => [
        'cache_ttl_minutes' => (int) env('TECH_NEWS_CACHE_MINUTES', 15),
        'feeds' => [
            [
                'name' => 'VnExpress Số Hóa',
                'url' => env('TECH_NEWS_PRIMARY_FEED', 'https://vnexpress.net/rss/khoa-hoc-cong-nghe.rss'),
            ],
            [
                'name' => 'Thanh Niên Công Nghệ',
                'url' => env('TECH_NEWS_FALLBACK_FEED', 'https://thanhnien.vn/rss/cong-nghe.rss'),
            ],
        ],
    ],

    'youtube_shorts' => [
        'default_channel_id' => env('YOUTUBE_SHORTS_CHANNEL_ID'),
        'cache_ttl_minutes' => (int) env('YOUTUBE_SHORTS_CACHE_MINUTES', 15),
    ],

];
