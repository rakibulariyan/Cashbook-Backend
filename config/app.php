<?php

return [

    'name' => env('APP_NAME', 'CashBook One'),

    'env' => env('APP_ENV', 'production'),

    'debug' => (bool) env('APP_DEBUG', false),

    'url' => env('APP_URL', 'https://api-cashbook.barakwebsoft.com'),

    'api_domain' => env('API_DOMAIN', 'api-cashbook.barakwebsoft.com'),
    'admin_domain' => env('ADMIN_DOMAIN', 'admin-cashbook.barakwebsoft.com'),

    'timezone' => 'Asia/Kolkata',

    'locale' => env('APP_LOCALE', 'en'),

    'fallback_locale' => env('APP_FALLBACK_LOCALE', 'en'),

    'faker_locale' => env('APP_FAKER_LOCALE', 'en_IN'),

    'cipher' => 'AES-256-CBC',

    'key' => env('APP_KEY'),

    'previous_keys' => [
        ...array_filter(
            explode(',', (string) env('APP_PREVIOUS_KEYS', ''))
        ),
    ],

    'maintenance' => [
        'driver' => env('APP_MAINTENANCE_DRIVER', 'file'),
        'store' => env('APP_MAINTENANCE_STORE', 'database'),
    ],

];
