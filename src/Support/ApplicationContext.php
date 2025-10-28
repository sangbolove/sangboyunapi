<?php

declare(strict_types=1);

namespace App\Support;

class ApplicationContext
{
    /**
     * @var array<string, mixed>
     */
    private static array $registry = [];

    public static function set(string $key, mixed $value): void
    {
        self::$registry[$key] = $value;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return self::$registry[$key] ?? $default;
    }

    public static function has(string $key): bool
    {
        return array_key_exists($key, self::$registry);
    }
}
