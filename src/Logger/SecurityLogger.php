<?php

declare(strict_types=1);

namespace App\Logger;

use App\Http\Request;

class SecurityLogger
{
    private string $logFile;

    public function __construct(string $logFile)
    {
        $this->logFile = $logFile;

        $directory = dirname($logFile);
        if (!is_dir($directory)) {
            mkdir($directory, 0775, true);
        }
    }

    /**
     * @param array<string, mixed> $context
     */
    public function logBlockedRequest(Request $request, array $context = []): void
    {
        $entry = [
            'timestamp' => date('c'),
            'ip' => $request->getClientIp(),
            'method' => $request->getMethod(),
            'uri' => $request->getUri(),
            'context' => $context,
        ];

        $payload = json_encode($entry, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if ($payload === false) {
            return;
        }

        file_put_contents($this->logFile, $payload . PHP_EOL, FILE_APPEND | LOCK_EX);
    }
}
