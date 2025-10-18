<?php

return [
    'database' => [
        'path' => __DIR__ . '/../data/database.sqlite',
    ],
    'auth' => [
        'max_failed_attempts' => 5,
        'lock_minutes' => 15,
    ],
    'password_reset' => [
        'token_lifetime_minutes' => 30,
    ],
    'mail' => [
        'from_address' => 'no-reply@example.com',
        'from_name' => 'Security Team',
        'log_path' => __DIR__ . '/../data/mail.log',
    ],
];
