<?php

declare(strict_types=1);

return [
    'name' => Env::get('APP_NAME', 'COLLABZA'),
    'tagline' => Env::get('APP_TAGLINE', 'Where Brands Meet Creators.'),
    'env' => Env::get('APP_ENV', 'production'),
    'debug' => Env::bool('APP_DEBUG', false),
    'url' => rtrim((string) Env::get('APP_URL', 'http://127.0.0.1:8080'), '/'),
    'timezone' => Env::get('APP_TIMEZONE', 'Asia/Kolkata'),
    'key' => Env::get('APP_KEY', 'collabza-dev-fallback-key-change-in-prod'),
    'google_maps' => [
        'browser_key' => Env::get('GOOGLE_MAPS_BROWSER_KEY', ''),
        'api_key' => Env::get('GOOGLE_MAPS_API_KEY', ''),
        'places_key' => Env::get('GOOGLE_PLACES_API_KEY', ''),
        'geocoding_key' => Env::get('GOOGLE_GEOCODING_API_KEY', ''),
    ],
    'paths' => [
        'root' => dirname(__DIR__),
        'public' => dirname(__DIR__) . '/public',
        'views' => dirname(__DIR__) . '/views',
        'storage' => dirname(__DIR__) . '/storage',
        'kyc' => dirname(__DIR__) . '/storage/kyc',
        'logs' => dirname(__DIR__) . '/storage/logs',
        'uploads' => dirname(__DIR__) . '/public/uploads',
    ],
];
