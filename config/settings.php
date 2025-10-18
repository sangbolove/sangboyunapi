<?php

declare(strict_types=1);

return [
    'app' => [
        'name' => 'A4 Slim Application',
        'base_path' => '',
        'display_error_details' => true,
        'log_errors' => true,
        'log_error_details' => true,
    ],
    'session' => [
        'name' => 'a4_session',
        'cookie_lifetime' => 7200,
        'cookie_httponly' => true,
        'cookie_secure' => false,
        'cache_limiter' => 'nocache',
    ],
    'routes' => [
        'cache_enabled' => false,
        'cache_file' => __DIR__ . '/../storage/cache/routes.cache.php',
    ],
    'force_https' => [
        'enabled' => false,
        'status_code' => 302,
        'hsts' => false,
        'hsts_max_age' => 31536000,
        'include_sub_domains' => false,
    ],
];
