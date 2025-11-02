<?php

require __DIR__ . '/../autoload.php';

spl_autoload_register(function (string $class): void {
    $prefix = 'PHPUnit\\Framework\\';
    $baseDir = __DIR__ . '/Framework/';

    if (strncmp($class, $prefix, strlen($prefix)) === 0) {
        $relative = substr($class, strlen($prefix));
        $file = $baseDir . str_replace('\\', '/', $relative) . '.php';
        if (is_file($file)) {
            require_once $file;
        }
    }
});
