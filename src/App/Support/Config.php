<?php

declare(strict_types=1);

namespace App\Support;

final class Config
{
    private static array $config = [];

    public static function load(string $path): void
    {
        if (!file_exists($path)) {
            throw new \RuntimeException('Config file not found: ' . $path);
        }

        $config = require $path;

        if (!is_array($config)) {
            throw new \RuntimeException('Config file must return an array.');
        }

        self::$config = $config;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $segments = explode('.', $key);
        $value = self::$config;

        foreach ($segments as $segment) {
            if (!is_array($value) || !array_key_exists($segment, $value)) {
                return $default;
            }

            $value = $value[$segment];
        }

        return $value;
    }
}
