<?php

declare(strict_types=1);

return [
    'host' => env('DB_HOST', '127.0.0.1'),
    'port' => (int) env('DB_PORT', 3306),
    'name' => env('DB_NAME', 'lahdha'),
    'user' => env('DB_USER', 'root'),
    'pass' => env('DB_PASS', ''),
    'charset' => 'utf8mb4',

    // مستخدمون إضافيون لقاعدة البيانات (لتوزيع الاتصالات)
    'pool' => [
        ['user' => env('DB_USER_2', ''), 'pass' => env('DB_PASS_2', '')],
        ['user' => env('DB_USER_3', ''), 'pass' => env('DB_PASS_3', '')],
    ],

    'remote' => [
        'host' => env('REMOTE_DB_HOST', ''),
        'port' => (int) env('REMOTE_DB_PORT', 3306),
        'name' => env('REMOTE_DB_NAME', ''),
        'user' => env('REMOTE_DB_USER', ''),
        'pass' => env('REMOTE_DB_PASS', ''),
        'charset' => 'utf8mb4',
    ],
];
