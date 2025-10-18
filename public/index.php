<?php

declare(strict_types=1);

$container = require __DIR__ . '/../bootstrap/app.php';

$app = $container->get('config.app');

header('Content-Type: text/plain; charset=utf-8');
echo "App: {$app['name']}\n";
echo "Env: {$app['env']}\n";
echo "URL: {$app['url']}\n";
