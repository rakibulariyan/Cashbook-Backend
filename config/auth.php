<?php

use App\Models\AdminUser;
use App\Models\User;

return [

    'defaults' => [
        'guard' => env('AUTH_GUARD', 'web'),
        'passwords' => env('AUTH_PASSWORD_BROKER', 'users'),
    ],

    'guards' => [
        'web' => [
            'driver' => 'session',
            'provider' => 'users',
        ],

        'admin' => [
            'driver' => 'session',
            'provider' => 'admin_users',
        ],

        'api' => [
            'driver' => 'sanctum',
            'provider' => 'users',
        ],
    ],

    'providers' => [
        'users' => [
            'driver' => 'eloquent',
            'model' => env('AUTH_MODEL', User::class),
        ],

        'admin_users' => [
            'driver' => 'eloquent',
            'model' => AdminUser::class,
        ],
    ],

    'passwords' => [
        'users' => [
            'provider' => 'users',
            'table' => env('AUTH_PASSWORD_RESET_TOKEN_TABLE', 'password_reset_tokens'),
            'expire' => 60,
            'throttle' => 60,
        ],
    ],

    'password_timeout' => env('AUTH_PASSWORD_TIMEOUT', 10800),

    /*
    |--------------------------------------------------------------------------
    | CashBook One OTP & Token Policies
    |--------------------------------------------------------------------------
    */
    'otp_expiration_seconds' => (int) env('OTP_EXPIRATION_SECONDS', 300),
    'otp_cooldown_seconds' => (int) env('OTP_COOLDOWN_SECONDS', 60),
    'otp_max_attempts' => (int) env('OTP_MAX_ATTEMPTS', 5),
    'otp_rate_limit_per_hour' => (int) env('OTP_RATE_LIMIT_PER_HOUR', 5),

    'access_token_expires_minutes' => (int) env('ACCESS_TOKEN_EXPIRES_MINUTES', 60),
    'refresh_token_expires_days' => (int) env('REFRESH_TOKEN_EXPIRES_DAYS', 30),

];
