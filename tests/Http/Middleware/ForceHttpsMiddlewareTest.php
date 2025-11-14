<?php

declare(strict_types=1);

namespace App\Tests\Http\Middleware;

use App\Http\Middleware\ForceHttpsMiddleware;
use App\Http\Middleware\ForceHttpsPolicy;
use App\Http\Request;
use App\Http\Response;
use PHPUnit\Framework\TestCase;

final class ForceHttpsMiddlewareTest extends TestCase
{
    public function testRedirectsToHttpsWhenPolicyRequiresItAndRequestIsInsecure(): void
    {
        $policy = $this->makePolicy(['APP_ENV' => 'production']);
        $middleware = new ForceHttpsMiddleware($policy);

        $request = new Request([
            'HTTP_HOST' => 'example.com',
            'REQUEST_URI' => '/foo?bar=baz',
        ]);

        $response = $middleware->handle($request, function (): Response {
            $this->fail('Next middleware should not be invoked when redirecting.');
        });

        self::assertSame(301, $response->getStatus());
        self::assertSame('https://example.com/foo?bar=baz', $response->getHeader('Location'));
        self::assertSame('X-Forwarded-Proto', $response->getHeader('Vary'));
    }

    public function testSecureRequestPassesThroughWhenAlreadyHttps(): void
    {
        $policy = $this->makePolicy(['APP_ENV' => 'production']);
        $middleware = new ForceHttpsMiddleware($policy);

        $request = new Request([
            'HTTP_HOST' => 'secure.example.com',
            'REQUEST_URI' => '/dashboard',
            'HTTPS' => 'on',
        ]);

        $downstream = function (Request $incoming): Response {
            return new Response(200, ['Content-Type' => 'text/plain'], $incoming->getUrl());
        };

        $response = $middleware->handle($request, $downstream);

        self::assertSame(200, $response->getStatus());
        self::assertSame('text/plain', $response->getHeader('Content-Type'));
        self::assertSame('https://secure.example.com/dashboard', $response->getBody());
    }

    public function testProxyHeadersAreRespectedForSecureRequests(): void
    {
        $policy = $this->makePolicy(['APP_ENV' => 'production']);
        $middleware = new ForceHttpsMiddleware($policy);

        $request = new Request([
            'HTTP_HOST' => 'proxy.example.com',
            'REQUEST_URI' => '/behind-proxy',
            'HTTP_X_FORWARDED_PROTO' => 'https,http',
        ]);

        $response = $middleware->handle($request, fn () => new Response(204));

        self::assertSame(204, $response->getStatus());
    }

    public function testNonProductionEnvironmentDoesNotForceHttpsByDefault(): void
    {
        $policy = $this->makePolicy(['APP_ENV' => 'development']);
        $middleware = new ForceHttpsMiddleware($policy);

        $request = new Request([
            'HTTP_HOST' => 'dev.example.test',
            'REQUEST_URI' => '/welcome',
        ]);

        $response = $middleware->handle($request, fn () => new Response(200));

        self::assertSame(200, $response->getStatus());
    }

    public function testExplicitlyDisablingHttpsInProductionTriggersWarning(): void
    {
        $policy = $this->makePolicy([
            'APP_ENV' => 'production',
            'FORCE_HTTPS' => 'false',
        ]);

        $warnings = [];
        $logger = static function (string $message) use (&$warnings): void {
            $warnings[] = $message;
        };

        $middleware = new ForceHttpsMiddleware($policy, $logger);

        $request = new Request([
            'HTTP_HOST' => 'example.com',
            'REQUEST_URI' => '/',
        ]);

        $response = $middleware->handle($request, fn () => new Response(200));

        self::assertSame(200, $response->getStatus());
        self::assertCount(1, $warnings);
        self::assertStringContainsString('Force HTTPS is disabled while APP_ENV is production', $warnings[0]);
    }

    public function testExplicitlyEnablingHttpsInDevelopmentForcesRedirect(): void
    {
        $policy = $this->makePolicy([
            'APP_ENV' => 'development',
            'FORCE_HTTPS' => 'true',
        ]);
        $middleware = new ForceHttpsMiddleware($policy);

        $request = new Request([
            'HTTP_HOST' => 'dev.example.com:8080',
            'REQUEST_URI' => '/status',
        ]);

        $response = $middleware->handle($request, function (): Response {
            $this->fail('Next middleware should not run when HTTPS is forced.');
        });

        self::assertSame(301, $response->getStatus());
        self::assertSame('https://dev.example.com:8080/status', $response->getHeader('Location'));
    }

    /**
     * @param array<string, string> $env
     */
    private function makePolicy(array $env): ForceHttpsPolicy
    {
        $resolver = static function (string $key) use ($env): ?string {
            return $env[$key] ?? null;
        };

        return new ForceHttpsPolicy($resolver);
    }
}
