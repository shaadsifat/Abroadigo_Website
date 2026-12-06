<?php

declare(strict_types=1);

/**
 * Application configuration. Values come from .env; anything a non-developer
 * should change lives in the `settings` table (Admin → Settings) instead.
 */
return [
    'app' => [
        'env'        => env('APP_ENV', 'production'),
        'debug'      => filter_var(env('APP_DEBUG', 'false'), FILTER_VALIDATE_BOOL),
        'url'        => rtrim((string) env('APP_URL', 'http://localhost'), '/'),
        'key'        => (string) env('APP_KEY', ''),
        'timezone'   => env('TIMEZONE', 'Asia/Dhaka'),
        'admin_path' => trim((string) env('ADMIN_PATH', 'admin'), '/'),
        'version'    => '0.1.0',
    ],
    'db' => [
        'host' => env('DB_HOST', '127.0.0.1'),
        'port' => (int) env('DB_PORT', '3306'),
        'name' => env('DB_NAME', 'abroadigo'),
        'user' => env('DB_USER', 'root'),
        'pass' => env('DB_PASS', ''),
    ],
    'session' => [
        'name'          => env('SESSION_NAME', 'abroadigo_sess'),
        'idle_minutes'  => 120,   // PLAN 17: 2-hour idle timeout in admin
        'remember_days' => 30,    // PLAN 10.14
    ],
    'auth' => [
        'max_attempts'    => 5,   // PLAN 10.14: lockout after 5 failed attempts…
        'lockout_minutes' => 15,  // …for 15 minutes per IP + email
        'min_password'    => 10,  // PLAN 17
        'reset_minutes'   => 30,
    ],
    'media' => [
        'max_upload_mb' => (int) env('MEDIA_MAX_UPLOAD_MB', 10),
    ],

    'logs' => [
        'keep_days' => 14,
    ],
];
