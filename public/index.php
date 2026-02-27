<?php

declare(strict_types=1);

use App\Controller\InstallController;
use App\Service\EnvironmentChecker;
use App\View\PhpViewRenderer;
use Slim\Factory\AppFactory;
use Psr\Http\Message\ResponseInterface;

require __DIR__ . '/../vendor/autoload.php';

$app = AppFactory::create();

$app->addRoutingMiddleware();
$app->addErrorMiddleware(true, true, true);

$checker = new EnvironmentChecker(
    projectRoot: dirname(__DIR__),
    minPhpVersion: '8.0.0',
    requiredExtensions: [
        ['name' => 'PDO', 'extension' => 'pdo'],
        ['name' => 'Mbstring', 'extension' => 'mbstring'],
        ['name' => 'JSON', 'extension' => 'json'],
    ],
    writableDirectories: [
        ['label' => '存储目录', 'path' => 'storage'],
        ['label' => '日志目录', 'path' => 'storage/logs'],
        ['label' => '缓存目录', 'path' => 'storage/cache'],
    ]
);

$renderer = new PhpViewRenderer(__DIR__ . '/../templates');
$installController = new InstallController($checker, $renderer);

$app->get('/', function ($request, ResponseInterface $response) {
    return $response
        ->withHeader('Location', '/install')
        ->withStatus(302);
});

$app->get('/install', $installController);

$app->run();
