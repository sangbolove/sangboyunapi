<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Http\Request;
use App\Http\Response;

class MiddlewarePipeline
{
    /**
     * @var array<int, MiddlewareInterface>
     */
    private array $middlewares = [];

    /**
     * @param MiddlewareInterface $middleware
     */
    public function pipe(MiddlewareInterface $middleware): self
    {
        $this->middlewares[] = $middleware;
        return $this;
    }

    /**
     * @param callable $destination
     */
    public function process(Request $request, callable $destination): Response
    {
        $middlewareStack = array_reverse($this->middlewares);
        $next = $destination;

        foreach ($middlewareStack as $middleware) {
            $next = function (Request $request) use ($middleware, $next): Response {
                return $middleware->handle($request, $next);
            };
        }

        return $next($request);
    }
}
