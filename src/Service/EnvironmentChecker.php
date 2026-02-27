<?php

declare(strict_types=1);

namespace App\Service;

class EnvironmentChecker
{
    private string $projectRoot;

    /**
     * @var string
     */
    private string $minPhpVersion;

    /**
     * @var array<int, array{name: string, extension: string}>
     */
    private array $requiredExtensions;

    /**
     * @var array<int, array{label: string, path: string}>
     */
    private array $writableDirectories;

    /**
     * @param array<int, array{name: string, extension: string}> $requiredExtensions
     * @param array<int, array{label: string, path: string}> $writableDirectories
     */
    public function __construct(string $projectRoot, string $minPhpVersion, array $requiredExtensions, array $writableDirectories)
    {
        $this->projectRoot = rtrim($projectRoot, DIRECTORY_SEPARATOR);
        $this->minPhpVersion = $minPhpVersion;
        $this->requiredExtensions = $requiredExtensions;
        $this->writableDirectories = $writableDirectories;
    }

    /**
     * @return array{
     *     php: array{required: string, current: string, isSatisfied: bool},
     *     extensions: array<int, array{name: string, extension: string, isLoaded: bool}>,
     *     directories: array<int, array{label: string, path: string, exists: bool, isWritable: bool}>
     * }
     */
    public function gather(): array
    {
        $phpVersionIsSatisfied = version_compare(PHP_VERSION, $this->minPhpVersion, '>=');

        $extensions = [];
        foreach ($this->requiredExtensions as $extension) {
            $extensions[] = [
                'name' => $extension['name'],
                'extension' => $extension['extension'],
                'isLoaded' => extension_loaded($extension['extension']),
            ];
        }

        $directories = [];
        foreach ($this->writableDirectories as $directory) {
            $absolutePath = $this->resolvePath($directory['path']);
            $exists = is_dir($absolutePath);
            $directories[] = [
                'label' => $directory['label'],
                'path' => $directory['path'],
                'exists' => $exists,
                'isWritable' => $exists ? is_writable($absolutePath) : false,
            ];
        }

        return [
            'php' => [
                'required' => $this->minPhpVersion,
                'current' => PHP_VERSION,
                'isSatisfied' => $phpVersionIsSatisfied,
            ],
            'extensions' => $extensions,
            'directories' => $directories,
        ];
    }

    /**
     * @param array{
     *     php: array{isSatisfied: bool},
     *     extensions: array<int, array{isLoaded: bool}>,
     *     directories: array<int, array{exists: bool, isWritable: bool}>
     * } $results
     */
    public function isEnvironmentReady(array $results): bool
    {
        if (!$results['php']['isSatisfied']) {
            return false;
        }

        foreach ($results['extensions'] as $extension) {
            if (!$extension['isLoaded']) {
                return false;
            }
        }

        foreach ($results['directories'] as $directory) {
            if (!$directory['exists'] || !$directory['isWritable']) {
                return false;
            }
        }

        return true;
    }

    private function resolvePath(string $relativePath): string
    {
        $relativePath = ltrim($relativePath, DIRECTORY_SEPARATOR);

        return $this->projectRoot . DIRECTORY_SEPARATOR . $relativePath;
    }
}
