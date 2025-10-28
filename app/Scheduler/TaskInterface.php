<?php

declare(strict_types=1);

namespace App\Scheduler;

interface TaskInterface
{
    public function getName(): string;

    /**
     * @param array<string, mixed> $context
     */
    public function run(LoggerInterface $logger, array $context = []): void;
}
