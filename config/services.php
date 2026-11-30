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

    // UC09.08: Mailgun Inbound Routes chuyển email tới {inbox_token}@domain về webhook; khóa ký của Mailgun (NFR05)
    'inbound_email' => [
        'signing_key' => env('MAILGUN_WEBHOOK_SIGNING_KEY'),
        'domain' => env('INBOUND_EMAIL_DOMAIN', 'inbox.kairo.test'),
        'shared' => env('INBOUND_EMAIL_SHARED', 'x'), // địa chỉ chung `x@domain` (Email forwarding kiểu Asana, Q7)
    ],

    // 2026-11-26, Meeting: Gemini viết biên bản, gợi ý việc (gói miễn phí: dữ liệu được Google dùng cải thiện sản phẩm)
    'gemini' => [
        'key' => env('GEMINI_API_KEY'),
        'model' => env('GEMINI_MODEL', 'gemini-3.5-flash,gemini-flash-latest,gemini-3.8-flash'), // danh sách: model quá tải thì sang model sau
    ],

    // 2026-11-26, Meeting bước 4: OAuth client (Web application) ở Google Cloud; redirect mặc định APP_URL/google/callback
    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => env('GOOGLE_REDIRECT_URI'),
        // 2026-11-29, Google Picker (gắn tệp Drive): API key giới hạn theo HTTP referrer, app_id = số project Google Cloud
        'api_key' => env('GOOGLE_API_KEY'),
        'app_id' => env('GOOGLE_APP_ID'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

];
