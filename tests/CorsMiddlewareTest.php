<?php

declare(strict_types=1);

namespace App\Tests;

use App\Config\SystemSettings;
use App\Http\Request;
use App\Http\Response;
use App\Logging\LoggerInterface;
use App\Middleware\CorsMiddleware;
use PHPUnit\Framework\TestCase;

class CorsMiddlewareTest extends TestCase
{
    public function testBlockedOriginReturnsForbiddenAndDebugHeaderWhenEnabled(): void
    {
        $settings = SystemSettings::fromArray([
            'cors' => [
                'allowed_origins' => ['https://allowed.example.com'],
                'allow_credentials' => true,
                'allowed_methods' => ['GET', 'POST'],
                'allowed_headers' => ['Content-Type', 'X-Custom-Header'],
                'enable_logging' => true,
                'expose_debug_headers' => true,
                'debug_header_name' => 'X-Debug-Cors'
            ],
        ]);

        $logger = new FakeLogger();
        $middleware = new CorsMiddleware($settings, $logger);

        $request = new Request('GET', [
            'Origin' => 'https://malicious.example.com',
        ]);

        $nextCalled = false;
        $response = $middleware->handle($request, function () use (&$nextCalled) {
            $nextCalled = true;
            return new Response();
        });

        self::assertFalse($nextCalled, 'Next middleware should not be executed for blocked origins.');
        self::assertSame(403, $response->getStatus());
        self::assertSame('', $response->getBody());
        self::assertSame('origin-not-allowed', $response->getHeader('X-Debug-Cors'));
        self::assertNull($response->getHeader('Access-Control-Allow-Origin'));
        self::assertCount(0, $logger->infoMessages);
        self::assertCount(1, $logger->warningMessages);
        self::assertSame('https://malicious.example.com', $logger->warningMessages[0]['context']['origin']);
    }

    public function testAllowedOriginAddsCorsHeadersToResponse(): void
    {
        $settings = SystemSettings::fromArray([
            'cors' => [
                'allowed_origins' => ['https://allowed.example.com'],
                'allow_credentials' => true,
                'allowed_methods' => ['GET', 'POST'],
                'allowed_headers' => ['Content-Type', 'X-Custom-Header'],
                'enable_logging' => true,
                'expose_debug_headers' => true,
            ],
        ]);

        $logger = new FakeLogger();
        $middleware = new CorsMiddleware($settings, $logger);

        $request = new Request('GET', [
            'Origin' => 'https://allowed.example.com',
        ]);

        $nextCalled = false;
        $response = $middleware->handle($request, function () use (&$nextCalled) {
            $nextCalled = true;
            return new Response(200, 'OK', ['Content-Type' => 'application/json']);
        });

        self::assertTrue($nextCalled, 'Next middleware should be executed for allowed origins.');
        self::assertSame(200, $response->getStatus());
        self::assertSame('OK', $response->getBody());
        self::assertSame('https://allowed.example.com', $response->getHeader('Access-Control-Allow-Origin'));
        self::assertSame('GET, POST, OPTIONS', $response->getHeader('Access-Control-Allow-Methods'));
        self::assertSame('Content-Type, X-Custom-Header', $response->getHeader('Access-Control-Allow-Headers'));
        self::assertSame('true', $response->getHeader('Access-Control-Allow-Credentials'));
        self::assertSame('Origin', $response->getHeader('Vary'));
        self::assertSame('request-allowed', $response->getHeader('X-CORS-Debug'));
        self::assertCount(1, $logger->infoMessages);
        self::assertSame('https://allowed.example.com', $logger->infoMessages[0]['context']['origin']);
    }

    public function testPreflightRequestShortCircuitsWithNoopResponse(): void
    {
        $settings = SystemSettings::fromArray([
            'cors' => [
                'allowed_origins' => ['https://allowed.example.com'],
                'allow_credentials' => true,
                'allowed_methods' => ['GET', 'POST'],
                'allowed_headers' => ['Content-Type', 'X-Custom-Header'],
                'enable_logging' => true,
                'expose_debug_headers' => true,
                'max_age' => 600,
            ],
        ]);

        $logger = new FakeLogger();
        $middleware = new CorsMiddleware($settings, $logger);

        $request = new Request('OPTIONS', [
            'Origin' => 'https://allowed.example.com',
            'Access-Control-Request-Method' => 'POST',
        ]);

        $nextCalled = false;
        $response = $middleware->handle($request, function () use (&$nextCalled) {
            $nextCalled = true;
            return new Response(200, 'Should not reach here');
        });

        self::assertFalse($nextCalled, 'Preflight must not call the next middleware.');
        self::assertSame(204, $response->getStatus());
        self::assertSame('https://allowed.example.com', $response->getHeader('Access-Control-Allow-Origin'));
        self::assertSame('GET, POST, OPTIONS', $response->getHeader('Access-Control-Allow-Methods'));
        self::assertSame('Content-Type, X-Custom-Header', $response->getHeader('Access-Control-Allow-Headers'));
        self::assertSame('true', $response->getHeader('Access-Control-Allow-Credentials'));
        self::assertSame('600', $response->getHeader('Access-Control-Max-Age'));
        self::assertSame('preflight-allowed', $response->getHeader('X-CORS-Debug'));
        self::assertSame('0', $response->getHeader('Content-Length'));
        self::assertCount(2, $logger->infoMessages);
    }
}

class FakeLogger implements LoggerInterface
{
    /**
     * @var array<int, array{message: string, context: array}>
     */
    public array $infoMessages = [];

    /**
     * @var array<int, array{message: string, context: array}>
     */
    public array $warningMessages = [];

    public function info(string $message, array $context = []): void
    {
        $this->infoMessages[] = ['message' => $message, 'context' => $context];
    }

    public function warning(string $message, array $context = []): void
    {
        $this->warningMessages[] = ['message' => $message, 'context' => $context];
    }
}
