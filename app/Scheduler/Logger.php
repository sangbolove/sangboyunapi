<?php

declare(strict_types=1);

namespace App\Scheduler;

use App\Support\Filesystem;
use DateTimeImmutable;
use DateTimeZone;
use RuntimeException;

final class Logger implements LoggerInterface
{
    private string $logFile;

    private DateTimeZone $timezone;

    private bool $alsoOutput;

    public function __construct(string $logFile, ?DateTimeZone $timezone = null, bool $alsoOutput = true)
    {
        $this->logFile = $logFile;
        $this->timezone = $timezone ?? new DateTimeZone(date_default_timezone_get());
        $this->alsoOutput = $alsoOutput;

        $directory = dirname($logFile);
        Filesystem::ensureDirectory($directory);

        if (!is_writable($directory)) {
            throw new RuntimeException(sprintf('Log directory is not writable: %s', $directory));
        }
    }

    public function log(string $level, string $message, array $context = []): void
    {
        $timestamp = new DateTimeImmutable('now', $this->timezone);
        $formattedContext = $this->formatContext($context);
        $line = sprintf('[%s] [%s] %s%s', $timestamp->format('Y-m-d H:i:s'), strtoupper($level), $message, $formattedContext);

        $this->write($line);
    }

    public function info(string $message, array $context = []): void
    {
        $this->log('info', $message, $context);
    }

    public function warning(string $message, array $context = []): void
    {
        $this->log('warning', $message, $context);
    }

    public function error(string $message, array $context = []): void
    {
        $this->log('error', $message, $context);
    }

    private function write(string $line): void
    {
        $lineWithNewLine = $line . PHP_EOL;
        file_put_contents($this->logFile, $lineWithNewLine, FILE_APPEND | LOCK_EX);

        if ($this->alsoOutput) {
            fwrite(STDOUT, $lineWithNewLine);
        }
    }

    private function formatContext(array $context): string
    {
        if ($context === []) {
            return '';
        }

        return ' ' . json_encode($context, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
}
