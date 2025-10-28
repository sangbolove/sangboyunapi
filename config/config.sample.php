<?php

return [
    'database' => [
        'path' => __DIR__ . '/../data/reminders.sqlite',
    ],
    'notification' => [
        'from_email' => 'no-reply@yourdomain.com',
        'log_file' => __DIR__ . '/../data/notifications.log',
    ],
    'domains' => [
        [
            'name' => 'Example Production',
            'host' => 'example.com',
            'port' => 443,
            'emails' => ['admin@example.com'],
        ],
    ],
];
