<?php

declare(strict_types=1);

namespace App\Middleware;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

final class SessionMiddleware implements MiddlewareInterface
{
    /**
     * @var array<string, mixed>
     */
    private array $options;

    /**
     * @param array<string, mixed> $options
     */
    public function __construct(array $options = [])
    {
        $this->options = $options;
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        if (session_status() === PHP_SESSION_NONE) {
            $this->startSession();
        }

        return $handler->handle($request);
    }

    private function startSession(): void
    {
        if (isset($this->options['cache_limiter'])) {
            session_cache_limiter((string) $this->options['cache_limiter']);
        }

        if (isset($this->options['cache_expire'])) {
            session_cache_expire((int) $this->options['cache_expire']);
        }

        $sessionOptions = $this->filterSessionOptions($this->options);

        if ($sessionOptions !== []) {
            session_start($sessionOptions);

            return;
        }

        session_start();
    }

    /**
     * @param array<string, mixed> $options
     *
     * @return array<string, mixed>
     */
    private function filterSessionOptions(array $options): array
    {
        $excludedKeys = [
            'cache_limiter',
            'cache_expire',
        ];

        return array_diff_key($options, array_flip($excludedKeys));
    }
}
