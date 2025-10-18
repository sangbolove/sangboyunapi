<?php

declare(strict_types=1);

return [
    'default' => env('DB_CONNECTION', 'mysql'),

    'connections' => [
        'sqlite' => [
            'driver' => 'sqlite',
            'database' => env('DB_DATABASE', ':memory:'),
        ],

        'mysql' => [
            'driver' => 'mysql',
            'host' => env('DB_HOST', '127.0.0.1'),
            'port' => (int) env('DB_PORT', 3306),
            'database' => env('DB_DATABASE', 'app'),
            'username' => env('DB_USERNAME', 'root'),
            'password' => env('DB_PASSWORD', ''),
            'charset' => env('DB_CHARSET', 'utf8mb4'),
            'collation' => env('DB_COLLATION', 'utf8mb4_unicode_ci'),
        ],

        'pgsql' => [
            'driver' => 'pgsql',
            'host' => env('PG_HOST', env('DB_HOST', '127.0.0.1')),
            'port' => (int) env('PG_PORT', env('DB_PORT', 5432)),
            'database' => env('PG_DATABASE', env('DB_DATABASE', 'app')),
            'username' => env('PG_USERNAME', env('DB_USERNAME', 'postgres')),
            'password' => env('PG_PASSWORD', env('DB_PASSWORD', '')),
            'charset' => 'utf8',
        ],
    ],
];
