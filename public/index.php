<?php

declare(strict_types=1);

require __DIR__ . '/../autoload.php';

use App\Config\SystemSettings;
use App\Http\Request;
use App\Http\Response;
use App\Middleware\CorsMiddleware;

$settings = SystemSettings::fromFile();
$middleware = new CorsMiddleware($settings);
$request = Request::fromGlobals();

$response = $middleware->handle($request, static function (Request $request): Response {
    return new Response(200, 'OK');
});

$response->send();
