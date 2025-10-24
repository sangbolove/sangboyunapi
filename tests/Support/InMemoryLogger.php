<?php

namespace Tests\Support;

use App\Logging\LoggerInterface;

class InMemoryLogger implements LoggerInterface
{
    private array $records = [];
    
    public function info(string $message, array $context = []): void
    {
        $this->records[] = ['level' => 'info', 'message' => $message, 'context' => $context];
    }
    
    public function warning(string $message, array $context = []): void
    {
        $this->records[] = ['level' => 'warning', 'message' => $message, 'context' => $context];
    }
    
    public function getRecords(): array
    {
        return $this->records;
    }
    
    public function getWarnings(): array
    {
        return array_filter($this->records, fn ($record) => $record['level'] === 'warning');
    }
}
