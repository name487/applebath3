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

    /*
    |--------------------------------------------------------------------------
    | Razorpay (online payments at checkout)
    |--------------------------------------------------------------------------
    |
    | Keys from the Razorpay dashboard, Account & Settings > API keys. Test keys
    | start with rzp_test_. The webhook secret is the one you choose when adding
    | the webhook (Settings > Webhooks) for /razorpay/webhook.
    |
    */

    'razorpay' => [
        'key' => env('RAZORPAY_KEY'),
        'secret' => env('RAZORPAY_SECRET'),
        'webhook_secret' => env('RAZORPAY_WEBHOOK_SECRET'),
        'base_url' => env('RAZORPAY_BASE', 'https://api.razorpay.com/v1'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Shiprocket (delivery)
    |--------------------------------------------------------------------------
    |
    | The API user from Shiprocket, Settings > API. pickup_location must be the
    | nickname of a pickup address saved in Shiprocket (php artisan shiprocket:check
    | lists them). Package sizes are used for products without their own.
    |
    */

    'shiprocket' => [
        'email' => env('SHIPROCKET_EMAIL'),
        'password' => env('SHIPROCKET_PASSWORD'),
        'base_url' => rtrim(env('SHIPROCKET_BASE', 'https://apiv2.shiprocket.in/v1/external'), '/'),
        'pickup_location' => env('SHIPROCKET_PICKUP_LOCATION', 'work'),
        'channel_id' => env('SHIPROCKET_CHANNEL_ID'),
        'pickup_pincode' => env('SHIPROCKET_PICKUP_PINCODE'),
        'pickup_city' => env('SHIPROCKET_PICKUP_CITY'),
        'pickup_state' => env('SHIPROCKET_PICKUP_STATE'),
        'company_name' => env('SHIPROCKET_COMPANY_NAME'),
        'warehouse' => [
            'address' => env('SHIPROCKET_WAREHOUSE_ADDRESS'),
            'city' => env('SHIPROCKET_WAREHOUSE_CITY'),
            'state' => env('SHIPROCKET_WAREHOUSE_STATE'),
            'pincode' => env('SHIPROCKET_WAREHOUSE_PINCODE'),
            'phone' => env('SHIPROCKET_WAREHOUSE_PHONE'),
        ],
        'default_package' => [
            'weight' => (float) env('SHIPROCKET_DEFAULT_WEIGHT', 40),
            'length' => (int) env('SHIPROCKET_DEFAULT_LENGTH', 175),
            'breadth' => (int) env('SHIPROCKET_DEFAULT_BREADTH', 85),
            'height' => (int) env('SHIPROCKET_DEFAULT_HEIGHT', 65),
        ],
    ],

];
