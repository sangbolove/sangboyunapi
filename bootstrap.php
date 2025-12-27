<?php

declare(strict_types=1);

const BASE_PATH = __DIR__;

spl_autoload_register(
    function (string $class): void {
        $prefix = 'App\\';
        $prefixLength = strlen($prefix);

        if (strncmp($class, $prefix, $prefixLength) !== 0) {
            return;
        }

        $relativeClass = substr($class, $prefixLength);
        $file = BASE_PATH . '/src/' . str_replace('\\', '/', $relativeClass) . '.php';

        if (is_file($file)) {
            require_once $file;
        }
    }
);

$directories = [
    BASE_PATH . '/storage',
    BASE_PATH . '/storage/cache',
    BASE_PATH . '/storage/logs',
    BASE_PATH . '/storage/database',
];

foreach ($directories as $directory) {
    if (!is_dir($directory)) {
        mkdir($directory, 0775, true);
    }
}
