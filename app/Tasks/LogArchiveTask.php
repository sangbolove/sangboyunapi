<?php

declare(strict_types=1);

namespace App\Tasks;

use App\Scheduler\LoggerInterface;
use App\Scheduler\TaskInterface;
use App\Support\Filesystem;
use RuntimeException;

final class LogArchiveTask implements TaskInterface
{
    private string $sourceDirectory;

    private string $archiveDirectory;

    private string $pattern;

    /** @var list<string> */
    private array $exclude;

    private int $compressionLevel;

    /**
     * @param array{paths?: array<string, string>, pattern?: string, exclude?: list<string>, compression_level?: int} $config
     */
    public function __construct(array $config)
    {
        $this->sourceDirectory = (string) ($config['paths']['log_dir'] ?? $config['source_dir'] ?? '');
        $this->archiveDirectory = (string) ($config['paths']['log_archive_dir'] ?? $config['archive_dir'] ?? '');

        if ($this->sourceDirectory === '' || $this->archiveDirectory === '') {
            throw new RuntimeException('Log source and archive directories must be configured.');
        }

        $this->pattern = (string) ($config['pattern'] ?? '*.log');
        $this->exclude = $config['exclude'] ?? [];
        $this->compressionLevel = max(-1, min(9, (int) ($config['compression_level'] ?? 6)));
    }

    public function getName(): string
    {
        return 'Log Compression & Archival';
    }

    public function run(LoggerInterface $logger, array $context = []): void
    {
        Filesystem::ensureDirectory($this->sourceDirectory);
        Filesystem::ensureDirectory($this->archiveDirectory);

        $pattern = rtrim($this->sourceDirectory, '/') . '/' . $this->pattern;
        $logFiles = Filesystem::glob($pattern);

        if ($logFiles === []) {
            $logger->info('No log files found for archival.', ['pattern' => $pattern]);
            return;
        }

        foreach ($logFiles as $file) {
            if (!$this->shouldArchive($file)) {
                continue;
            }

            $archivePath = $this->archivePathFor($file);
            $this->compressFile($file, $archivePath);
            $logger->info('Archived log file.', [
                'file' => $file,
                'archive' => $archivePath,
            ]);
        }
    }

    private function shouldArchive(string $file): bool
    {
        if (!is_file($file)) {
            return false;
        }

        $basename = basename($file);

        if (in_array($basename, $this->exclude, true)) {
            return false;
        }

        if ($this->endsWith($basename, '.gz') || $this->endsWith($basename, '.zip')) {
            return false;
        }

        return true;
    }

    private function archivePathFor(string $file): string
    {
        $basename = basename($file);
        $timestamp = date('Ymd_His');

        return sprintf('%s/%s.%s.gz', rtrim($this->archiveDirectory, '/'), $basename, $timestamp);
    }

    private function compressFile(string $source, string $destination): void
    {
        $content = file_get_contents($source);

        if ($content === false) {
            throw new RuntimeException(sprintf('Failed to read log file: %s', $source));
        }

        $compressed = gzencode($content, $this->compressionLevel);

        if ($compressed === false) {
            throw new RuntimeException(sprintf('Failed to compress log file: %s', $source));
        }

        file_put_contents($destination, $compressed);
        file_put_contents($source, '');
    }

    private function endsWith(string $haystack, string $needle): bool
    {
        $needleLength = strlen($needle);

        if ($needleLength === 0) {
            return true;
        }

        return substr($haystack, -$needleLength) === $needle;
    }
}
