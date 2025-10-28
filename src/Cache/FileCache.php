<?php

namespace App\Cache;

use RuntimeException;

class FileCache
{
    private string $directory;
    private int $ttlSeconds;

    public function __construct(string $directory, int $ttlSeconds)
    {
        $this->directory = rtrim($directory, DIRECTORY_SEPARATOR);
        $this->ttlSeconds = $ttlSeconds;

        if (!is_dir($this->directory)) {
            if (!mkdir($this->directory, 0775, true) && !is_dir($this->directory)) {
                throw new RuntimeException(sprintf('无法创建缓存目录：%s', $this->directory));
            }
        }
    }

    public function get(string $key): ?string
    {
        $path = $this->pathForKey($key);

        if (!is_file($path)) {
            return null;
        }

        if ($this->isExpired($path)) {
            @unlink($path);
            return null;
        }

        $contents = @file_get_contents($path);

        if ($contents === false) {
            return null;
        }

        return $contents;
    }

    public function set(string $key, string $contents): void
    {
        $path = $this->pathForKey($key);
        $tmpPath = $path . '.' . uniqid('tmp_', true);

        if (@file_put_contents($tmpPath, $contents, LOCK_EX) === false) {
            throw new RuntimeException(sprintf('无法写入缓存文件：%s', $path));
        }

        if (!@rename($tmpPath, $path)) {
            @unlink($tmpPath);
            throw new RuntimeException(sprintf('无法更新缓存文件：%s', $path));
        }
    }

    public function delete(string $key): void
    {
        $path = $this->pathForKey($key);

        if (is_file($path)) {
            @unlink($path);
        }
    }

    public function lastModified(string $key): ?int
    {
        $path = $this->pathForKey($key);

        if (!is_file($path)) {
            return null;
        }

        if ($this->isExpired($path)) {
            @unlink($path);
            return null;
        }

        $mtime = @filemtime($path);

        return $mtime === false ? null : $mtime;
    }

    private function isExpired(string $path): bool
    {
        if ($this->ttlSeconds <= 0) {
            return false;
        }

        $mtime = @filemtime($path);

        if ($mtime === false) {
            return true;
        }

        return ($mtime + $this->ttlSeconds) < time();
    }

    private function pathForKey(string $key): string
    {
        $hash = sha1($key);

        return $this->directory . DIRECTORY_SEPARATOR . $hash . '.cache';
    }
}
