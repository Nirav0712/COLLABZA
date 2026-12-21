<?php

declare(strict_types=1);

return [
    'session' => [
        'name' => Env::get('SESSION_NAME', 'COLLABZA_SESSID'),
        'lifetime' => Env::int('SESSION_LIFETIME', 7200),
        'save_path' => dirname(__DIR__) . '/storage/sessions',
        'secure' => Env::bool('SESSION_SECURE', false),
        'httponly' => true,
        'samesite' => 'Lax',
    ],
    'csrf' => [
        'ttl' => Env::int('CSRF_TOKEN_TTL', 7200),
    ],
    'uploads' => [
        'max_image_bytes' => 5 * 1024 * 1024, // 5 MB
        'max_kyc_bytes' => 8 * 1024 * 1024,   // 8 MB
        'allowed_image_mimes' => [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
        ],
        'allowed_kyc_mimes' => [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'application/pdf' => 'pdf',
        ],
    ],
    'rate_limits' => [
        'login' => ['max' => 5, 'window_seconds' => 300],
        'register' => ['max' => 5, 'window_seconds' => 600],
        'password_reset' => ['max' => 3, 'window_seconds' => 900],
        'quotation' => ['max' => 20, 'window_seconds' => 3600],
        'message' => ['max' => 60, 'window_seconds' => 300],
    ],
    'cron_secret' => Env::get('CRON_SECRET', ''),
];
