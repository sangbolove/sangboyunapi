#!/usr/bin/env php
<?php

declare(strict_types=1);

$container = require __DIR__ . '/../src/bootstrap.php';

/** @var App\Service\ReminderService $reminderService */
$reminderService = $container['reminderService'];
$config = $container['config'];
$domains = $config['domains'] ?? [];

if (empty($domains)) {
    fwrite(STDOUT, "No domains configured. Please update config/config.php.\n");
    exit(0);
}

$results = $reminderService->run($domains);

foreach ($results as $result) {
    $message = sprintf('[%s] %s%s',
        $result['success'] ? 'OK' : 'ERROR',
        $result['domain'] ?? 'unknown domain',
        $result['message'] ? ' - ' . $result['message'] : ''
    );
    fwrite(STDOUT, $message . "\n");

    foreach ($result['reminders'] as $reminder) {
        $status = strtoupper($reminder['status']);
        $details = sprintf(
            "  -> [%s] %s:%d expiry %s (threshold %d days, %d days remaining)",
            $status,
            $reminder['domain'],
            $reminder['port'],
            $reminder['expiry_date']->format('Y-m-d'),
            $reminder['threshold_days'],
            $reminder['days_until_expiry']
        );
        fwrite(STDOUT, $details . "\n");
        if (!empty($reminder['message'])) {
            fwrite(STDOUT, "     Message: " . $reminder['message'] . "\n");
        }
    }
}
