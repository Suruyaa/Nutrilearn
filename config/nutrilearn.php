<?php

return [
    'gemini' => [
        'api_key' => env('GEMINI_API_KEY', ''),
        'model' => env('GEMINI_MODEL', 'gemini-3.5-flash-lite'),
        'fallback_models' => ['gemini-3.5-flash'],
        'embedding_model' => env('GEMINI_EMBEDDING_MODEL', 'gemini-embedding-001'),
        'base_url' => env('GEMINI_BASE_URL', 'https://generativelanguage.googleapis.com/v1beta'),
        'temperature' => 0.0,
    ],
    'limits' => [
        'daily_scan' => (int) env('NUTRILEARN_DAILY_SCAN_LIMIT', 15),
        'daily_chat' => (int) env('NUTRILEARN_DAILY_CHAT_LIMIT', 30),
        'temp_photo_ttl_days' => (int) env('NUTRILEARN_TEMP_PHOTO_TTL_DAYS', 7),
        'max_image_width' => 800,
        'jpeg_quality' => 75,
    ],
    'quality_gate' => [
        'mode' => 'auto', // Plan A decision: Full Otomatis
        'min_gram_per_item' => 1.0,
        'max_gram_per_item' => 2000.0,
        'max_total_dish_gram' => 3000.0,
    ],
    'auth' => [
        'allowed_email_domains' => array_values(array_filter(array_map(
            'trim',
            explode(',', env('ALLOWED_EMAIL_DOMAINS', 'uym.ac.id,student.uym.ac.id'))
        ))),
        'uym_sso_enabled' => (bool) env('UYM_AUTH_ENABLED', false),
        'uym_college_id' => env('UYM_COLLEGE_ID', '041105'),
        'google' => [
            'client_id' => env('GOOGLE_CLIENT_ID', ''),
            'client_secret' => env('GOOGLE_CLIENT_SECRET', ''),
            'redirect_uri' => env('GOOGLE_REDIRECT_URI', ''),
        ],
    ],
];
