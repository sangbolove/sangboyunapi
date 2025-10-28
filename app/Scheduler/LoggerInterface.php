<?php

declare(strict_types=1);

namespace App\Scheduler;

interface LoggerInterface
{
    public function log(string $level, string $message, array $context = []): void;

    public function info(string $message, array $context = []): void;

    public function warning(string $message, array $context = []): void;

    public function error(string $message, array $context = []): void;
}
