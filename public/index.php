<?php

declare(strict_types=1);

use App\Presentation\Actions\HomeAction;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Slim\App;

/** @var App $app */
$app = require __DIR__ . '/../bootstrap/app.php';

$app->get('/', HomeAction::class);

$app->get('/health', function (ServerRequestInterface $request, ResponseInterface $response): ResponseInterface {
    $data = [
        'status' => 'healthy',
        'service' => 'Slim 4 Application',
        'timestamp' => date(DATE_ATOM),
    ];

    $response->getBody()->write((string) json_encode($data, JSON_THROW_ON_ERROR));

    return $response->withHeader('Content-Type', 'application/json');
});

$app->run();
