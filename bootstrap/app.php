<?php

declare(strict_types=1);

use Dotenv\\Dotenv;
use Illuminate\\Container\\Container;
use Illuminate\\Database\\Capsule\\Manager as Capsule;
use Illuminate\\Events\\Dispatcher;

$basePath = dirname(__DIR__);

if (file_exists($basePath . '/vendor/autoload.php')) {
    require $basePath . '/vendor/autoload.php';
}

if (file_exists($basePath . '/.env')) {
    $dotenv = Dotenv::createImmutable($basePath);
    $dotenv->safeLoad();
}

$container = new Container();
Container::setInstance($container);

$capsule = new Capsule($container);

$config = require $basePath . '/config/database.php';
$connections = $config['connections'] ?? [];
$defaultConnection = $config['default'] ?? 'sqlite';

if (!isset($connections[$defaultConnection])) {
    throw new RuntimeException(sprintf('Database connection "%s" is not configured.', $defaultConnection));
}

foreach ($connections as $name => $settings) {
    $capsule->addConnection($settings, $name);
}

$capsule->setEventDispatcher(new Dispatcher($container));
$capsule->setAsGlobal();
$capsule->bootEloquent();

$capsule->getDatabaseManager()->setDefaultConnection($defaultConnection);

$container->instance('config', [
    'database.migrations' => $config['migrations'] ?? 'migrations',
]);

return [
    'container' => $container,
    'capsule' => $capsule,
    'config' => $config,
];
