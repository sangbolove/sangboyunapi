<?php

namespace Tests\Http\Middleware;

use App\Http\Middleware\MiddlewareInterface;
use App\Http\Middleware\MiddlewarePipeline;
use App\Http\Request;
use App\Http\Response;
use PHPUnit\Framework\TestCase;

class MiddlewarePipelineTest extends TestCase
{
    public function testEmptyPipelineExecutesDestination(): void
    {
        $pipeline = new MiddlewarePipeline();
        $request = new Request('GET', '/');
        
        $response = $pipeline->handle(
            $request,
            fn (Request $request): Response => Response::json(['test' => 'ok'])
        );
        
        $this->assertSame(200, $response->getStatusCode());
        $this->assertStringContainsString('ok', $response->getContent());
    }
    
    public function testMiddlewareExecutesInOrder(): void
    {
        $executionOrder = [];
        
        $middleware1 = new class($executionOrder) implements MiddlewareInterface {
            public function __construct(private array &$executionOrder) {}
            
            public function handle(Request $request, callable $next): Response
            {
                $this->executionOrder[] = 'middleware1_before';
                $response = $next($request);
                $this->executionOrder[] = 'middleware1_after';
                return $response;
            }
        };
        
        $middleware2 = new class($executionOrder) implements MiddlewareInterface {
            public function __construct(private array &$executionOrder) {}
            
            public function handle(Request $request, callable $next): Response
            {
                $this->executionOrder[] = 'middleware2_before';
                $response = $next($request);
                $this->executionOrder[] = 'middleware2_after';
                return $response;
            }
        };
        
        $pipeline = new MiddlewarePipeline([$middleware1, $middleware2]);
        $request = new Request('GET', '/');
        
        $pipeline->handle($request, function (Request $request) use (&$executionOrder): Response {
            $executionOrder[] = 'destination';
            return Response::json(['test' => 'ok']);
        });
        
        $this->assertEquals([
            'middleware1_before',
            'middleware2_before',
            'destination',
            'middleware2_after',
            'middleware1_after'
        ], $executionOrder);
    }
    
    public function testMiddlewareCanShortCircuit(): void
    {
        $shortCircuitMiddleware = new class implements MiddlewareInterface {
            public function handle(Request $request, callable $next): Response
            {
                return Response::json(['blocked' => true], 403);
            }
        };
        
        $pipeline = new MiddlewarePipeline([$shortCircuitMiddleware]);
        $request = new Request('GET', '/');
        
        $response = $pipeline->handle($request, function (): Response {
            throw new \RuntimeException('Destination should not be reached');
        });
        
        $this->assertSame(403, $response->getStatusCode());
        $this->assertStringContainsString('blocked', $response->getContent());
    }
}
