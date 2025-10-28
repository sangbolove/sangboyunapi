#!/usr/bin/env php
<?php

declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';

use App\Scheduler\Logger;
use App\Scheduler\Scheduler;
use App\Tasks\DatabaseBackupTask;
use App\Tasks\LogArchiveTask;
use App\Tasks\SslCheckTask;

$config = require __DIR__ . '/../app/Config/config.php';

if (isset($config['scheduler']['timezone'])) {
    date_default_timezone_set($config['scheduler']['timezone']);
}

$logger = new Logger($config['paths']['scheduler_log']);
$scheduler = new Scheduler($logger);

$scheduler->addTask(new SslCheckTask($config['ssl'] ?? []));
$scheduler->addTask(new DatabaseBackupTask(array_merge($config['backup'] ?? [], ['paths' => $config['paths'] ?? []])));
$scheduler->addTask(new LogArchiveTask(array_merge($config['log_archive'] ?? [], ['paths' => $config['paths'] ?? []])));

$logger->info('Scheduler run initiated.');
$scheduler->run(['config' => $config]);
$logger->info('Scheduler run completed.');
