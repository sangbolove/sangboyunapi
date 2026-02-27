<?php
declare(strict_types=1);

use App\ApiRepository;
use App\Database;
use App\View;
use App\WizardController;

if (!function_exists('str_starts_with')) {
    function str_starts_with(string $haystack, string $needle): bool
    {
        if ($needle === '') {
            return true;
        }

        return strncmp($haystack, $needle, strlen($needle)) === 0;
    }
}

spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    $baseDir = __DIR__ . '/../app/';

    if (str_starts_with($class, $prefix)) {
        $relativeClass = substr($class, strlen($prefix));
        $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';
        if (file_exists($file)) {
            require_once $file;
        }
    }
});

$database = new Database();
$repository = new ApiRepository($database);
$view = new View();
$controller = new WizardController($repository, $view);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $response = $controller->handlePost();
    if ($response !== null) {
        echo $response;
    }
    return;
}

echo $controller->handleGet();
