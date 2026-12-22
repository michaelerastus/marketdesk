<?php
return [
    'name' => 'MarketDesk',
    'env' => env('APP_ENV', 'production'),
    'debug' => (bool) env('APP_DEBUG', false),
    'url' => env('APP_URL', 'http://127.0.0.1:8082'),
    'timezone' => 'UTC', 'locale' => 'en', 'fallback_locale' => 'en',
    'cipher' => 'AES-256-CBC', 'key' => env('APP_KEY'),
];
