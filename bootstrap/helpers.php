<?php

declare(strict_types=1);

if (!function_exists('env')) {
    function env(string $key, mixed $default = null): mixed
    {
        $value = getenv($key);

        if ($value === false) {
            return $default;
        }

        $normalized = strtolower($value);
        if (in_array($normalized, ['true', '(true)'], true)) {
            return true;
        }

        if (in_array($normalized, ['false', '(false)'], true)) {
            return false;
        }

        if (in_array($normalized, ['empty', '(empty)'], true)) {
            return '';
        }

        if ($normalized === 'null' || $normalized === '(null)') {
            return null;
        }

        return $value;
    }
}
