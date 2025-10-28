<?php

declare(strict_types=1);

namespace App\Scheduler;

use Throwable;

final class Scheduler
{
    /** @var list<TaskInterface> */
    private array $tasks = [];

    private LoggerInterface $logger;

    public function __construct(LoggerInterface $logger)
    {
        $this->logger = $logger;
    }

    public function addTask(TaskInterface $task): void
    {
        $this->tasks[] = $task;
    }

    public function run(array $context = []): void
    {
        foreach ($this->tasks as $task) {
            $taskName = $task->getName();
            $this->logger->info(sprintf('Starting task: %s', $taskName));

            try {
                $task->run($this->logger, $context);
                $this->logger->info(sprintf('Finished task: %s', $taskName));
            } catch (Throwable $exception) {
                $this->logger->error(
                    sprintf('Task failed: %s', $taskName),
                    [
                        'exception' => get_class($exception),
                        'message' => $exception->getMessage(),
                    ]
                );
            }
        }
    }
}
