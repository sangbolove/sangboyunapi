<?php

declare(strict_types=1);

namespace App\Support;

final class UrlGenerator
{
    public static function baseUrl(): string
    {
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $scriptName = $_SERVER['SCRIPT_NAME'] ?? '/';
        $directory = rtrim(str_replace(basename($scriptName), '', $scriptName), '/');

        return sprintf('%s://%s%s', $scheme, $host, $directory === '' ? '' : $directory . '/');
    }

    public static function route(string $path): string
    {
        $base = self::baseUrl();

        return rtrim($base, '/') . '/' . ltrim($path, '/');
    }
}
