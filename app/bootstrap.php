<?php

declare(strict_types=1);

if (!defined('APP_BASE_PATH')) {
    define('APP_BASE_PATH', dirname(__DIR__));
}

if (!defined('APP_AUTOLOADER_REGISTERED')) {
    define('APP_AUTOLOADER_REGISTERED', true);

    spl_autoload_register(
        static function (string $class): void {
            $prefix = 'App\\';
            $baseDir = APP_BASE_PATH . '/app/';
            $prefixLength = strlen($prefix);

            if (strncmp($class, $prefix, $prefixLength) !== 0) {
                return;
            }

            $relativeClass = substr($class, $prefixLength);
            $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';

            if (is_file($file)) {
                require $file;
            }
        }
    );
}
