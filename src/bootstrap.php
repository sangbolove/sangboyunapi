<?php

declare(strict_types=1);

require_once __DIR__ . '/Config.php';
require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/LogRepository.php';
require_once __DIR__ . '/LogService.php';

function getLogService(): LogService
{
    static $service = null;

    if ($service === null) {
        $rootDir = dirname(__DIR__);
        $config = new Config($rootDir);
        $database = new Database($config->getDbPath());
        $repository = new LogRepository($database);
        $repository->initialize();
        $repository->seed();
        $service = new LogService($repository, $config);
    }

    return $service;
}
