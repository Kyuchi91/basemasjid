<?php

return [
    'name' => env('APP_NAME', 'Base Masjid'),
    'version' => 'V1.0.0S',
    'asset_revision' => 'v1.0.0s-1',
    'themes' => [
        'sakura' => 'Emerald',
        'forest' => 'Olive',
        'sunset' => 'Sandstone',
        'violet' => 'Midnight',
        'apricot' => 'Apricot',
    ],
    'env' => env('APP_ENV', 'production'),
    'debug' => (bool) env('APP_DEBUG', false),
    'url' => env('APP_URL', 'http://localhost:8000'),
    'timezone' => env('APP_TIMEZONE', 'Asia/Kuala_Lumpur'),
    'locale' => 'en',
    'fallback_locale' => 'en',
    'faker_locale' => 'en_MY',
    'cipher' => 'AES-256-CBC',
    'key' => env('APP_KEY'),
    'previous_keys' => array_values(array_filter(explode(',', (string) env('APP_PREVIOUS_KEYS', '')))),
    'maintenance' => ['driver' => 'file'],
];
