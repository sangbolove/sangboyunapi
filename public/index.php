<?php

declare(strict_types=1);

use App\Http\Middleware\CorsMiddleware;
use App\Http\Middleware\CsrfMiddleware;
use App\Http\Middleware\MiddlewarePipeline;
use App\Http\Request;
use App\Http\Response;
use App\Security\CsrfTokenManager;
use App\Support\ApplicationContext;
use App\Support\Config;
use App\Support\Session;
use App\Validation\RequestValidator;

require __DIR__ . '/../bootstrap/autoload.php';
require __DIR__ . '/../bootstrap/helpers.php';

$config = Config::load(__DIR__ . '/../config/app.php');

$session = new Session();
$session->start();

$csrfTokenManager = new CsrfTokenManager(
    $session,
    $config->get('csrf.storage_key', '_csrf_token')
);

ApplicationContext::set('config', $config);
ApplicationContext::set('csrf', $csrfTokenManager);

$request = Request::fromGlobals();

$pipeline = new MiddlewarePipeline();
$pipeline->pipe(new CorsMiddleware($config->get('cors', [])));
$pipeline->pipe(new CsrfMiddleware($csrfTokenManager, $config->get('csrf.token_field', '_token')));

$response = $pipeline->process($request, static function (Request $request): Response {
    $response = new Response();

    if ($request->getPath() === '/' && $request->getMethod() === 'GET') {
        $htmlTemplate = <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CSRF Protected Form</title>
</head>
<body>
    <h1>CSRF Protected Form</h1>
    <form method="POST" action="/submit">
        <label for="name">Name</label>
        <input type="text" id="name" name="name" required>

        <label for="email">Email</label>
        <input type="email" id="email" name="email" required>
        %s
        <button type="submit">Submit</button>
    </form>
</body>
</html>
HTML;

        $fieldName = ApplicationContext::get('config')->get('csrf.token_field', '_token');
        $html = sprintf($htmlTemplate, csrf_field($fieldName));

        return $response
            ->setHeader('Content-Type', 'text/html; charset=utf-8')
            ->setBody($html);
    }

    if ($request->getPath() === '/submit' && $request->getMethod() === 'POST') {
        $validator = new RequestValidator();
        $isValid = $validator->validate($request->getParsedBody(), [
            'name' => 'required|string|min:3',
            'email' => 'required|email',
        ]);

        if (! $isValid) {
            return $response->setJson([
                'message' => 'Validation failed.',
                'errors' => $validator->errors(),
            ], 422);
        }

        return $response->setJson([
            'message' => 'Form submitted successfully.',
        ]);
    }

    return $response->setJson([
        'message' => 'Not Found',
    ], 404);
});

$response->send();
