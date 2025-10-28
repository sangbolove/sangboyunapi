<?php

declare(strict_types=1);

namespace App\Support;

class Session
{
    public function start(): void
    {
        if (PHP_SAPI === 'cli') {
            if (session_status() === PHP_SESSION_ACTIVE) {
                return;
            }

            session_id(bin2hex(random_bytes(16)));
        }

        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $_SESSION[$key] ?? $default;
    }

    public function set(string $key, mixed $value): void
    {
        $_SESSION[$key] = $value;
    }

    public function has(string $key): bool
    {
        return array_key_exists($key, $_SESSION);
    }

    public function remove(string $key): void
    {
        unset($_SESSION[$key]);
    }
}
