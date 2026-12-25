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
        'model' => env('GEMINI_MODEL', 'gemini-2.5-flash-lite'),
        'fallback_model' => env('GEMINI_FALLBACK_MODEL', 'gemini-2.5-flash'),
    ],

    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => env('GOOGLE_REDIRECT_URI', '/auth/google/callback'),
    ],

    'facebook' => [
        'client_id' => env('FACEBOOK_CLIENT_ID'),
        'client_secret' => env('FACEBOOK_CLIENT_SECRET'),
        'redirect' => env('FACEBOOK_REDIRECT_URI', '/auth/facebook/callback'),
    ],

    'github' => [
        'client_id' => env('GITHUB_CLIENT_ID'),
        'client_secret' => env('GITHUB_CLIENT_SECRET'),
        'redirect' => env('GITHUB_REDIRECT_URI', '/auth/github/callback'),
    ],

    'discord' => [
        'client_id' => env('DISCORD_CLIENT_ID'),
        'client_secret' => env('DISCORD_CLIENT_SECRET'),
        'redirect' => env('DISCORD_REDIRECT_URI', '/auth/discord/callback'),
    ],

    'vnpay' => [
        'mode' => env('VNPAY_MODE', 'sandbox'),
        'tmn_code' => env('VNPAY_TMN_CODE'),
        'hash_secret' => env('VNPAY_HASH_SECRET'),
        'payment_url' => match (env('VNPAY_MODE', 'sandbox')) {
            'sandbox' => 'https://sandbox.vnpayment.vn/paymentv2/vpcpay.html',
            'production' => 'https://pay.vnpay.vn/vpcpay.html',
            default => null,
        },
        'return_url' => env('VNPAY_RETURN_URL', env('APP_URL').'/payments/vnpay/return'),
    ],

    'paypal' => [
        'mode' => env('PAYPAL_MODE', 'sandbox'),
        'client_id' => env('PAYPAL_CLIENT_ID'),
        'client_secret' => env('PAYPAL_CLIENT_SECRET'),
        'base_url' => match (env('PAYPAL_MODE', 'sandbox')) {
            'sandbox' => env('PAYPAL_BASE_URL', 'https://api-m.sandbox.paypal.com'),
            'production' => 'https://api-m.paypal.com',
            default => null,
        },
        'vnd_per_usd' => env('PAYPAL_VND_PER_USD'),
    ],

    'momo' => [
        'mode' => env('MOMO_MODE', 'sandbox'),
        'partner_code' => env('MOMO_PARTNER_CODE'),
        'access_key' => env('MOMO_ACCESS_KEY'),
        'secret_key' => env('MOMO_SECRET_KEY'),
        'payment_url' => match (env('MOMO_MODE', 'sandbox')) {
            'sandbox' => env('MOMO_PAYMENT_URL', 'https://test-payment.momo.vn/v2/gateway/api/create'),
            'production' => 'https://payment.momo.vn/v2/gateway/api/create',
            default => null,
        },
        'request_type' => env(
            'MOMO_REQUEST_TYPE',
            env('MOMO_MODE', 'sandbox') === 'sandbox' ? 'payWithATM' : 'captureWallet',
        ),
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

    'turnstile' => [
        'enabled' => (bool) env('TURNSTILE_ENABLED', true),
        'site_key' => env('TURNSTILE_SITE_KEY'),
        'secret_key' => env('TURNSTILE_SECRET_KEY'),
        'verify_url' => env('TURNSTILE_VERIFY_URL', 'https://challenges.cloudflare.com/turnstile/v0/siteverify'),
    ],

    'ui_translation' => [
        'provider' => env('UI_TRANSLATION_PROVIDER', 'gtx_first'),
        'cache_ttl_days' => (int) env('UI_TRANSLATION_CACHE_DAYS', 30),
    ],

];
