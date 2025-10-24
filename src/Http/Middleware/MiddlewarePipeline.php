<?php

namespace App\Http\Middleware;

use App\Http\Request;
use App\Http\Response;

class MiddlewarePipeline
{
    /** @var MiddlewareInterface[] */
    private array $middleware = [];
    
    /** @param MiddlewareInterface[] $middleware */
    public function __construct(array $middleware = [])
    {
        foreach ($middleware as $item) {
            $this->add($item);
        }
    }
    
    public function add(MiddlewareInterface $middleware): void
    {
        $this->middleware[] = $middleware;
    }
    
    public function handle(Request $request, callable $destination): Response
    {
        $pipeline = array_reduce(
            array_reverse($this->middleware),
            function (callable $next, MiddlewareInterface $middleware) {
                return function (Request $request) use ($middleware, $next): Response {
                    return $middleware->handle($request, $next);
                };
            },
            function (Request $request) use ($destination): Response {
                $response = $destination($request);
                
                if (!$response instanceof Response) {
                    throw new \RuntimeException('最终处理器必须返回 Response 实例');
                }
                
                return $response;
            }
        );
        
        return $pipeline($request);
    }
}
