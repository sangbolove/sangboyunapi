<?php

namespace Tests\Http\Middleware;

use App\Http\Middleware\CsrfMiddleware;
use App\Http\Middleware\MiddlewarePipeline;
use App\Http\Request;
use App\Http\Response;
use App\Security\CsrfTokenManager;
use PHPUnit\Framework\TestCase;
use Tests\Support\ArraySessionStore;
use Tests\Support\InMemoryLogger;

class CsrfMiddlewareTest extends TestCase
{
    private ArraySessionStore $session;
    private CsrfTokenManager $tokenManager;
    private InMemoryLogger $logger;
    
    protected function setUp(): void
    {
        $this->session = new ArraySessionStore();
        $this->tokenManager = new CsrfTokenManager($this->session);
        $this->logger = new InMemoryLogger();
    }
    
    public function testRequestWithValidTokenPasses(): void
    {
        $middleware = new CsrfMiddleware($this->tokenManager, [], $this->logger);
        $pipeline = new MiddlewarePipeline([$middleware]);
        
        $token = $this->tokenManager->generateToken();
        $request = new Request('POST', '/submit', [], ['_token' => $token]);
        
        $response = $pipeline->handle($request, fn (Request $request): Response => Response::json(['status' => 'ok']));
        
        $this->assertSame(200, $response->getStatusCode());
        $this->assertEmpty($this->logger->getWarnings());
    }
    
    public function testRequestWithoutTokenFails(): void
    {
        $middleware = new CsrfMiddleware($this->tokenManager, [], $this->logger);
        $pipeline = new MiddlewarePipeline([$middleware]);
        
        $this->tokenManager->generateToken();
        $request = new Request('POST', '/submit');
        
        $response = $pipeline->handle($request, fn (Request $request): Response => Response::json(['status' => 'ok']));
        
        $this->assertSame(419, $response->getStatusCode());
        $content = $response->getContent();
        $this->assertStringContainsString('CSRF', $content);
        $this->assertNotEmpty($this->logger->getWarnings());
    }
    
    public function testWhitelistedRouteBypassesValidation(): void
    {
        $middleware = new CsrfMiddleware($this->tokenManager, ['/api/webhook/*'], $this->logger);
        $pipeline = new MiddlewarePipeline([$middleware]);
        
        $this->tokenManager->generateToken();
        $request = new Request('POST', '/api/webhook/event');
        
        $response = $pipeline->handle($request, fn (Request $request): Response => Response::json(['status' => 'ok']));
        
        $this->assertSame(200, $response->getStatusCode());
        $this->assertEmpty($this->logger->getWarnings());
    }
    
    public function testSafeMethodsAreExcludedFromValidation(): void
    {
        $middleware = new CsrfMiddleware($this->tokenManager, [], $this->logger);
        $pipeline = new MiddlewarePipeline([$middleware]);
        
        $request = new Request('GET', '/submit');
        
        $response = $pipeline->handle($request, fn (Request $request): Response => Response::json(['status' => 'ok']));
        
        $this->assertSame(200, $response->getStatusCode());
        $this->assertEmpty($this->logger->getWarnings());
    }
    
    public function testTokenCanBeReadFromHeader(): void
    {
        $middleware = new CsrfMiddleware($this->tokenManager, [], $this->logger);
        $pipeline = new MiddlewarePipeline([$middleware]);
        
        $token = $this->tokenManager->generateToken();
        $request = new Request('POST', '/submit', ['X-CSRF-Token' => $token]);
        
        $response = $pipeline->handle($request, fn (Request $request): Response => Response::json(['status' => 'ok']));
        
        $this->assertSame(200, $response->getStatusCode());
        $this->assertEmpty($this->logger->getWarnings());
    }
}
