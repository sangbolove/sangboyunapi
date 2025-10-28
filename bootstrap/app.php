<?php

declare(strict_types=1);

use App\Middleware\ForceHttpsMiddleware;
use App\Middleware\SessionMiddleware;
use Slim\Factory\AppFactory;

$settings = require __DIR__ . '/../config/settings.php';

if (($settings['routes']['cache_enabled'] ?? false) && isset($settings['routes']['cache_file'])) {
    $cacheFile = $settings['routes']['cache_file'];
    $cacheDirectory = dirname($cacheFile);

    if (!is_dir($cacheDirectory)) {
        mkdir($cacheDirectory, 0775, true);
    }

    AppFactory::setRouteCollectorCacheFile($cacheFile);
}

$app = AppFactory::create();

if (!empty($settings['app']['base_path'])) {
    $app->setBasePath($settings['app']['base_path']);
}

$app->addRoutingMiddleware();

$app->add(new SessionMiddleware($settings['session'] ?? []));

$app->add(new ForceHttpsMiddleware($app->getResponseFactory(), $settings['force_https'] ?? []));

$app->addErrorMiddleware(
    $settings['app']['display_error_details'] ?? false,
    $settings['app']['log_errors'] ?? true,
    $settings['app']['log_error_details'] ?? true
);

(require __DIR__ . '/routes.php')($app);

return $app;
