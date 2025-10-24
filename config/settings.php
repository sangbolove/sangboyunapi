<?php

declare(strict_types=1);

return [
    'cors' => [
        'allowed_origins' => [
            'https://example.com'
        ],
        'allow_credentials' => false,
        'allowed_methods' => ['GET', 'HEAD', 'OPTIONS'],
        'allowed_headers' => ['Content-Type'],
        'enable_logging' => false,
        'expose_debug_headers' => false,
        'debug_header_name' => 'X-CORS-Debug'
    ],
];
