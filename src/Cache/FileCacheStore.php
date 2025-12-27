<?php

declare(strict_types=1);

namespace App\Cache;

class FileCacheStore
{
    private string $directory;

    public function __construct(string $directory)
    {
        $this->directory = rtrim($directory, '/');

        if (!is_dir($this->directory)) {
            mkdir($this->directory, 0775, true);
        }
    }

    public function increment(string $key, int $ttl): int
    {
        $cacheKey = $this->mapKey($key);
        $payload = $this->read($cacheKey);

        $now = time();
        if ($payload === null || ($payload['expires_at'] ?? 0) <= $now) {
            $payload = [
                'count' => 0,
                'expires_at' => $now + $ttl,
            ];
        }

        $payload['count']++;
        $payload['expires_at'] = $payload['expires_at'] ?? ($now + $ttl);

        $this->write($cacheKey, $payload);

        return (int) $payload['count'];
    }

    /**
     * @return array{count:int,expires_at:int}|null
     */
    public function get(string $key): ?array
    {
        $cacheKey = $this->mapKey($key);
        $payload = $this->read($cacheKey);

        if ($payload === null) {
            return null;
        }

        if (($payload['expires_at'] ?? 0) <= time()) {
            $this->forget($key);

            return null;
        }

        return $payload;
    }

    public function ttl(string $key): ?int
    {
        $payload = $this->get($key);

        if ($payload === null) {
            return null;
        }

        $remaining = $payload['expires_at'] - time();

        return $remaining > 0 ? $remaining : 0;
    }

    public function put(string $key, array $value, int $ttl): void
    {
        $value['expires_at'] = time() + $ttl;
        $this->write($this->mapKey($key), $value);
    }

    public function forget(string $key): void
    {
        $path = $this->mapKey($key);
        if (is_file($path)) {
            unlink($path);
        }
    }

    private function mapKey(string $key): string
    {
        $safeKey = preg_replace('/[^A-Za-z0-9\-_.]/', '_', $key) ?? 'cache';

        return $this->directory . '/' . $safeKey . '.json';
    }

    /**
     * @return array<string, mixed>|null
     */
    private function read(string $path): ?array
    {
        if (!is_file($path)) {
            return null;
        }

        $contents = file_get_contents($path);
        if ($contents === false) {
            return null;
        }

        $decoded = json_decode($contents, true);

        return is_array($decoded) ? $decoded : null;
    }

    /**
     * @param array<string, mixed> $data
     */
    private function write(string $path, array $data): void
    {
        $payload = json_encode($data, JSON_THROW_ON_ERROR);
        file_put_contents($path, $payload, LOCK_EX);
    }
}
