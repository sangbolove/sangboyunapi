<?php

return [
    'database' => [
        'path' => __DIR__ . '/../data/reminders.sqlite',
    ],
    'notification' => [
        'from_email' => 'no-reply@domain.local',
        'log_file' => __DIR__ . '/../data/notifications.log',
    ],
    'domains' => [],
];
