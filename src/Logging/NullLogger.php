<?php

declare(strict_types=1);

namespace App\Logging;

class NullLogger implements LoggerInterface
{
    public function info(string $message, array $context = []): void
    {
        // Intentionally left blank.
    }

    public function warning(string $message, array $context = []): void
    {
        // Intentionally left blank.
    }
}
