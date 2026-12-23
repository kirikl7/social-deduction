<?php

return ['name' => env('APP_NAME', 'Вычет'), 'env' => env('APP_ENV', 'production'),
    'debug' => (bool) env('APP_DEBUG', false), 'url' => env('APP_URL', 'http://localhost:8080'),
    'frontend_url' => env('FRONTEND_URL', 'http://localhost:5173'), 'timezone' => 'Europe/Moscow',
    'locale' => 'ru', 'fallback_locale' => 'ru', 'faker_locale' => 'ru_RU',
    'key' => env('APP_KEY'), 'cipher' => 'AES-256-CBC',
    'maintenance' => ['driver' => 'file']];
