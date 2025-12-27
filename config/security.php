<?php

declare(strict_types=1);

return [
    'rate_limit' => [
        'max_requests' => 100,
        'time_window' => 60,
        'identifier' => 'global',
    ],
    'database' => [
        'dsn' => 'sqlite:' . dirname(__DIR__) . '/storage/database/app.sqlite',
        'username' => null,
        'password' => null,
        'options' => [],
    ],
    'security' => [
        'allowed_tags' => ['b', 'strong', 'i', 'em', 'p', 'ul', 'ol', 'li', 'a', 'br', 'span'],
        'allowed_attributes' => ['href', 'title'],
    ],
];
