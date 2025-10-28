<?php

declare(strict_types=1);

namespace App\Tasks;

use App\Scheduler\LoggerInterface;
use App\Scheduler\TaskInterface;
use App\Support\Filesystem;
use RuntimeException;

final class DatabaseBackupTask implements TaskInterface
{
    private string $backupDirectory;

    private string $filenamePrefix;

    private int $retention;

    private ?string $commandTemplate;

    private string $simulationContent;

    /**
     * @param array{paths?: array<string, string>, filename_prefix?: string, retention?: int, command?: string|null, simulation_content?: string} $config
     */
    public function __construct(array $config)
    {
        $this->backupDirectory = (string) ($config['paths']['backup_dir'] ?? $config['backup_dir'] ?? '');

        if ($this->backupDirectory === '') {
            throw new RuntimeException('Backup directory configuration is required.');
        }

        $this->filenamePrefix = (string) ($config['filename_prefix'] ?? 'database-backup');
        $this->retention = max(1, (int) ($config['retention'] ?? 5));
        $this->commandTemplate = $config['command'] ?? null;
        $this->simulationContent = (string) ($config['simulation_content'] ?? 'Simulated database backup.');
    }

    public function getName(): string
    {
        return 'Database Backup Rotation';
    }

    public function run(LoggerInterface $logger, array $context = []): void
    {
        Filesystem::ensureDirectory($this->backupDirectory);

        $backupFile = $this->createBackupFile();
        $logger->info('Database backup created.', ['file' => $backupFile]);

        $removed = $this->enforceRetention();

        foreach ($removed as $file) {
            $logger->info('Removed old backup.', ['file' => $file]);
        }
    }

    private function createBackupFile(): string
    {
        $timestamp = date('Ymd_His');
        $filePath = sprintf('%s/%s_%s.sql', rtrim($this->backupDirectory, '/'), $this->filenamePrefix, $timestamp);

        if ($this->commandTemplate !== null && trim($this->commandTemplate) !== '') {
            $preparedCommand = $this->prepareCommand($filePath);
            $this->executeCommand($preparedCommand);
        } else {
            $content = sprintf("%s\nCreated at: %s\n", $this->simulationContent, date(DATE_ATOM));
            file_put_contents($filePath, $content);
        }

        return $filePath;
    }

    private function prepareCommand(string $filePath): string
    {
        $placeholderCount = substr_count($this->commandTemplate ?? '', '%s');

        if ($placeholderCount > 1) {
            throw new RuntimeException('Backup command template should contain at most one "%s" placeholder.');
        }

        if ($placeholderCount === 0) {
            return trim(($this->commandTemplate ?? '') . ' ' . escapeshellarg($filePath));
        }

        return sprintf($this->commandTemplate ?? '', escapeshellarg($filePath));
    }

    private function executeCommand(string $command): void
    {
        $output = [];
        $exitCode = 0;
        exec($command, $output, $exitCode);

        if ($exitCode !== 0) {
            throw new RuntimeException(sprintf('Backup command failed with exit code %d: %s', $exitCode, $command));
        }
    }

    /**
     * @return list<string>
     */
    private function enforceRetention(): array
    {
        $backups = Filesystem::glob(sprintf('%s/%s_*', rtrim($this->backupDirectory, '/'), $this->filenamePrefix));

        usort($backups, static function (string $a, string $b): int {
            $bTime = @filemtime($b) ?: 0;
            $aTime = @filemtime($a) ?: 0;

            return $bTime <=> $aTime;
        });

        $filesToDelete = array_slice($backups, $this->retention);
        $removed = [];

        foreach ($filesToDelete as $file) {
            if (is_file($file) && unlink($file)) {
                $removed[] = $file;
            }
        }

        return $removed;
    }
}
