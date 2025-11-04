<?php

declare(strict_types=1);

namespace App\Logging;

interface LoggerInterface
{
    public function info(string $message, array $context = []): void;

    public function warning(string $message, array $context = []): void;
}
