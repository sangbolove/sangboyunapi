<?php

declare(strict_types=1);

$basePath = dirname(__DIR__, 2);
$storagePath = $basePath . '/storage';

return [
    'paths' => [
        'base' => $basePath,
        'storage' => $storagePath,
        'log_dir' => $storagePath . '/logs',
        'log_archive_dir' => $storagePath . '/logs/archive',
        'backup_dir' => $storagePath . '/backups',
        'scheduler_log' => $storagePath . '/logs/scheduler.log',
    ],
    'scheduler' => [
        'timezone' => 'UTC',
    ],
    'ssl' => [
        'default_warning_days' => 14,
        'connect_timeout' => 10,
        'hosts' => [
            [
                'host' => 'example.com',
                'port' => 443,
                'warning_days' => 30,
            ],
            [
                'host' => 'expired.badssl.com',
                'port' => 443,
                'warning_days' => 7,
            ],
        ],
    ],
    'backup' => [
        'filename_prefix' => 'database-backup',
        'retention' => 5,
        'command' => null,
        'simulation_content' => 'Simulated database backup - replace `command` in app/Config/config.php to run a real backup.',
    ],
    'log_archive' => [
        'pattern' => '*.log',
        'exclude' => [
            'scheduler.log',
        ],
        'compression_level' => 6,
    ],
];
