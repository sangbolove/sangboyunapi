<?php

declare(strict_types=1);

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Slim\App;
use Slim\Routing\RouteCollectorProxy;

return static function (App $app): void {
    $app->get('/', function (ServerRequestInterface $request, ResponseInterface $response): ResponseInterface {
        $response->getBody()->write('A4 Slim application is running.');

        return $response->withHeader('Content-Type', 'text/plain');
    });

    $app->group('/api', function (RouteCollectorProxy $group): void {
        $group->get('/ping', function (ServerRequestInterface $request, ResponseInterface $response): ResponseInterface {
            $payload = [
                'status' => 'ok',
                'timestamp' => (new DateTimeImmutable())->format(DATE_ATOM),
            ];

            $response->getBody()->write((string) json_encode($payload, JSON_THROW_ON_ERROR));

            return $response->withHeader('Content-Type', 'application/json');
        });
    });
};
