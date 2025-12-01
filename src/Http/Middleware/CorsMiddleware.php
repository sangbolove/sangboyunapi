<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Http\Request;
use App\Http\Response;

class CorsMiddleware implements MiddlewareInterface
{
    /**
     * @var array<int, string>
     */
    private array $allowedOrigins;

    /**
     * @var array<int, string>
     */
    private array $allowedMethods;

    /**
     * @var array<int, string>
     */
    private array $allowedHeaders;

    /**
     * @var array<int, string>
     */
    private array $exposedHeaders;

    private int $maxAge;

    private bool $allowCredentials;

    private bool $allowAllOrigins = false;

    public function __construct(array $config)
    {
        $this->allowedOrigins = array_map(static fn ($origin) => strtolower(trim((string) $origin)), $config['allowed_origins'] ?? []);
        $this->allowedMethods = array_map(static fn ($method) => strtoupper(trim((string) $method)), $config['allowed_methods'] ?? []);
        $this->allowedHeaders = array_map(static fn ($header) => trim((string) $header), $config['allowed_headers'] ?? []);
        $this->exposedHeaders = array_map('trim', $config['exposed_headers'] ?? []);
        $this->maxAge = (int) ($config['max_age'] ?? 0);
        $this->allowCredentials = (bool) ($config['allow_credentials'] ?? false);
        $this->allowAllOrigins = in_array('*', $this->allowedOrigins, true);
    }

    public function handle(Request $request, callable $next): Response
    {
        $origin = $request->getHeader('Origin');
        $hasOrigin = is_string($origin) && $origin !== '';
        $allowedOrigin = null;

        if ($hasOrigin) {
            if (! $this->isOriginAllowed($origin)) {
                return (new Response())
                    ->setStatus(403)
                    ->setJson([
                        'message' => 'Origin not allowed.',
                    ], 403);
            }

            $allowedOrigin = $this->resolveAllowedOrigin($origin);
        }

        if ($request->getMethod() === 'OPTIONS') {
            $response = new Response();
            $this->applyHeaders($response, $allowedOrigin, $hasOrigin);
            $response->setStatus(204);
            return $response;
        }

        $response = $next($request);
        $this->applyHeaders($response, $allowedOrigin, $hasOrigin);

        return $response;
    }

    private function applyHeaders(Response $response, ?string $allowedOrigin, bool $hasOrigin): void
    {
        if ($hasOrigin && $allowedOrigin !== null) {
            $response->setHeader('Access-Control-Allow-Origin', $allowedOrigin);

            $existingVary = $response->getHeader('Vary');
            if ($existingVary !== null) {
                $varyValues = array_map('trim', explode(',', $existingVary));
                if (! in_array('Origin', $varyValues, true)) {
                    $varyValues[] = 'Origin';
                }
                $response->setHeader('Vary', implode(', ', $varyValues));
            } else {
                $response->setHeader('Vary', 'Origin');
            }
        }

        if (! empty($this->allowedMethods)) {
            $response->setHeader('Access-Control-Allow-Methods', implode(', ', $this->allowedMethods));
        }

        if (! empty($this->allowedHeaders)) {
            $response->setHeader('Access-Control-Allow-Headers', implode(', ', $this->allowedHeaders));
        }

        if (! empty($this->exposedHeaders)) {
            $response->setHeader('Access-Control-Expose-Headers', implode(', ', $this->exposedHeaders));
        }

        if ($this->maxAge > 0) {
            $response->setHeader('Access-Control-Max-Age', (string) $this->maxAge);
        }

        if ($this->allowCredentials) {
            $response->setHeader('Access-Control-Allow-Credentials', 'true');
        }
    }

    private function isOriginAllowed(string $origin): bool
    {
        if ($this->allowAllOrigins) {
            return true;
        }

        return in_array(strtolower($origin), $this->allowedOrigins, true);
    }

    private function resolveAllowedOrigin(string $origin): string
    {
        if (! $this->allowAllOrigins) {
            return $origin;
        }

        if ($this->allowCredentials) {
            return $origin;
        }

        return '*';
    }
}
