<?php

declare(strict_types=1);

return [
    'cors' => [
        'allowed_origins' => [
            'http://localhost:3000',
            'http://127.0.0.1:3000',
        ],
        'allowed_methods' => ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'],
        'allowed_headers' => ['Content-Type', 'X-Requested-With', 'X-CSRF-TOKEN'],
        'exposed_headers' => ['Content-Type'],
        'max_age' => 7200,
        'allow_credentials' => true,
    ],
    'csrf' => [
        'token_field' => '_token',
        'storage_key' => '_csrf_token',
    ],
];
