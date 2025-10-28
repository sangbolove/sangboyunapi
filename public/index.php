<?php

declare(strict_types=1);

require __DIR__ . '/../bootstrap.php';

use App\Cache\FileCacheStore;
use App\Database\SqlSafeDatabase;
use App\Http\Request;
use App\Logger\SecurityLogger;
use App\Middleware\RateLimiter;
use App\Security\HtmlPurifier;
use App\Security\InputCleaner;

$request = Request::fromGlobals();
$config = require BASE_PATH . '/config/security.php';

$rateLimitConfig = $config['rate_limit'];
$identifier = $rateLimitConfig['identifier'] ?? 'global';

$cacheStore = new FileCacheStore(BASE_PATH . '/storage/cache');
$securityLogger = new SecurityLogger(BASE_PATH . '/storage/logs/security.log');
$rateLimiter = new RateLimiter(
    $cacheStore,
    $securityLogger,
    (int) $rateLimitConfig['max_requests'],
    (int) $rateLimitConfig['time_window'],
    'rate-limit'
);

if (!$rateLimiter->allowRequest($request, $identifier)) {
    $retryAfter = $rateLimiter->retryAfter($request, $identifier);

    header('Content-Type: application/json');
    header('Retry-After: ' . $retryAfter);
    http_response_code(429);

    echo json_encode(
        [
            'message' => 'Too many requests. Please try again later.',
            'retry_after' => $retryAfter,
        ],
        JSON_UNESCAPED_UNICODE
    );

    return;
}

$purifier = new HtmlPurifier(
    $config['security']['allowed_tags'],
    $config['security']['allowed_attributes']
);
$cleaner = new InputCleaner($purifier);
$cleanData = $cleaner->clean($request->all());

$databaseConfig = $config['database'];
$database = new SqlSafeDatabase(
    $databaseConfig['dsn'],
    $databaseConfig['username'],
    $databaseConfig['password'],
    $databaseConfig['options']
);
$database->initialize();

header('Content-Type: application/json');

switch ($request->getMethod()) {
    case 'POST':
        $name = isset($cleanData['name']) ? (string) $cleanData['name'] : '';
        $message = isset($cleanData['message']) ? (string) $cleanData['message'] : '';

        if ($name === '' || $message === '') {
            http_response_code(422);
            echo json_encode(
                ['message' => 'Both name and message are required.'],
                JSON_UNESCAPED_UNICODE
            );
            return;
        }

        $database->insertMessage($name, $message);

        echo json_encode(
            ['message' => 'Message stored securely.'],
            JSON_UNESCAPED_UNICODE
        );

        return;

    case 'GET':
        $messages = $database->fetchMessages();
        echo json_encode(
            ['messages' => $messages],
            JSON_UNESCAPED_UNICODE
        );

        return;

    default:
        http_response_code(405);
        echo json_encode(
            ['message' => 'Method not allowed.'],
            JSON_UNESCAPED_UNICODE
        );
}
