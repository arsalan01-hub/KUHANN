<?php

declare(strict_types=1);

return [
    'db' => [
        'host' => env('DB_HOST', 'db'),
        'port' => env('DB_PORT', '3306'),
        'name' => env('DB_NAME', 'kuhhan'),
        'user' => env('DB_USER', 'kuhhan'),
        'pass' => env('DB_PASSWORD', ''),
    ],
    'app' => [
        'name' => env('APP_NAME', 'KUHANN'),
        'url' => rtrim((string) env('APP_URL', ''), '/'),
        'preview' => env('BASE44_PREVIEW_MODE') === '1',
        'per_page' => 12,
        'upload_max_bytes' => 6 * 1024 * 1024,
        'upload_dir' => PUBLIC_PATH . '/uploads',
        'upload_url' => '/uploads',
        'secret' => env('SECRET_KEY', 'kuhhan-local-development-secret'),
    ],
    'mail' => [
        'host' => env('MAIL_HOST', 'mailpit'),
        'port' => (int) env('MAIL_PORT', '1025'),
        'from' => env('MAIL_FROM', 'no-reply@kuhann.local'),
        'from_name' => env('MAIL_FROM_NAME', 'KUHANN'),
        'username' => env('MAIL_USERNAME', ''),
        'password' => env('MAIL_PASSWORD', ''),
    ],
];
