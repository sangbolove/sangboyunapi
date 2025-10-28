<?php

declare(strict_types=1);

namespace App\Support;

use RuntimeException;

final class Filesystem
{
    /**
     * Ensure the provided directory exists, creating it recursively when necessary.
     */
    public static function ensureDirectory(string $path): void
    {
        if (is_dir($path)) {
            return;
        }

        if (!mkdir($concurrentDirectory = $path, 0775, true) && !is_dir($concurrentDirectory)) {
            throw new RuntimeException(sprintf('Unable to create directory: %s', $path));
        }
    }

    /**
     * Return matching files for the provided glob pattern.
     *
     * @return list<string>
     */
    public static function glob(string $pattern): array
    {
        $matches = glob($pattern);

        if ($matches === false) {
            return [];
        }

        sort($matches);

        return array_values($matches);
    }
}
