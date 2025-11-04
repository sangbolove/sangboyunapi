<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Config\SystemSettings;
use App\Http\Request;
use App\Http\Response;
use App\Logging\LoggerInterface;
use App\Logging\NullLogger;

class CorsMiddleware
{
    /**
     * @var string[]
     */
    private array $allowedOrigins;

    private bool $allowCredentials;

    /**
     * @var string[]
     */
    private array $allowedMethods;

    /**
     * @var string[]
     */
    private array $allowedHeaders;

    private bool $enableLogging;

    private bool $exposeDebugHeaders;

    private string $debugHeaderName;

    private int $maxAge;

    private LoggerInterface $logger;

    public function __construct(SystemSettings $settings, ?LoggerInterface $logger = null)
    {
        $this->logger = $logger ?? new NullLogger();

        $cors = $settings->get('cors', []);
        if (!is_array($cors)) {
            $cors = [];
        }

        $this->allowedOrigins = $this->normaliseOrigins($cors['allowed_origins'] ?? []);
        $this->allowCredentials = (bool)($cors['allow_credentials'] ?? false);
        $this->allowedMethods = $this->normaliseMethods($cors['allowed_methods'] ?? []);
        $this->allowedHeaders = $this->normaliseHeaders($cors['allowed_headers'] ?? []);
        $this->enableLogging = (bool)($cors['enable_logging'] ?? false);
        $this->exposeDebugHeaders = (bool)($cors['expose_debug_headers'] ?? false);
        $this->debugHeaderName = is_string($cors['debug_header_name'] ?? null)
            ? $cors['debug_header_name']
            : 'X-CORS-Debug';
        $this->maxAge = (int)($cors['max_age'] ?? 0);

        if (!in_array('OPTIONS', $this->allowedMethods, true)) {
            $this->allowedMethods[] = 'OPTIONS';
        }

        if (empty($this->allowedMethods)) {
            $this->allowedMethods = ['GET', 'HEAD', 'OPTIONS'];
        }

        if (empty($this->allowedHeaders)) {
            $this->allowedHeaders = ['Content-Type'];
        }
    }

    public function handle(Request $request, callable $next): Response
    {
        $origin = $request->getOrigin();

        if ($origin === null) {
            $this->logInfo('Skipping CORS handling for request without Origin header.');
            return $next($request);
        }

        if (!$this->isOriginAllowed($origin)) {
            $this->logWarning('Blocked CORS request from origin.', ['origin' => $origin]);

            $response = new Response(403);
            $response->setBody('');

            if ($this->exposeDebugHeaders) {
                $response->setHeader($this->debugHeaderName, 'origin-not-allowed');
            }

            return $response;
        }

        if ($request->isCorsPreflight()) {
            $this->logInfo('Accepted CORS preflight request.', ['origin' => $origin]);

            $response = $this->preflightResponse($origin);

            $this->logInfo('Responded to CORS preflight request.', ['origin' => $origin]);

            return $response;
        }

        $this->logInfo('Allowed CORS request.', ['origin' => $origin]);

        $response = $next($request);

        return $this->applyCorsHeaders($response, $origin, 'request-allowed');
    }

    private function preflightResponse(string $origin): Response
    {
        $response = new Response(204);
        $response->setBody('');
        $response->setHeader('Content-Length', '0');

        return $this->applyCorsHeaders($response, $origin, 'preflight-allowed');
    }

    private function applyCorsHeaders(Response $response, string $origin, string $debugValue): Response
    {
        $response->setHeader('Access-Control-Allow-Origin', $origin);
        $response->setHeader('Access-Control-Allow-Methods', implode(', ', $this->allowedMethods));
        $response->setHeader('Access-Control-Allow-Headers', implode(', ', $this->allowedHeaders));
        $response->addVaryHeader('Origin');

        if ($this->allowCredentials) {
            $response->setHeader('Access-Control-Allow-Credentials', 'true');
        }

        if ($this->maxAge > 0) {
            $response->setHeader('Access-Control-Max-Age', (string)$this->maxAge);
        }

        if ($this->exposeDebugHeaders) {
            $response->setHeader($this->debugHeaderName, $debugValue);
        }

        return $response;
    }

    /**
     * @param string[] $origins
     * @return string[]
     */
    private function normaliseOrigins(array $origins): array
    {
        return array_values(array_unique(array_filter(array_map(static function ($origin) {
            return is_string($origin) ? trim($origin) : null;
        }, $origins))));
    }

    /**
     * @param string[] $methods
     * @return string[]
     */
    private function normaliseMethods(array $methods): array
    {
        $normalised = array_map(static function ($method) {
            return is_string($method) ? strtoupper(trim($method)) : null;
        }, $methods);

        $normalised = array_filter($normalised, static fn($method) => !empty($method));

        if (empty($normalised)) {
            return ['GET', 'HEAD'];
        }

        return array_values(array_unique($normalised));
    }

    /**
     * @param string[] $headers
     * @return string[]
     */
    private function normaliseHeaders(array $headers): array
    {
        $normalised = array_map(static function ($header) {
            return is_string($header) ? trim($header) : null;
        }, $headers);

        $normalised = array_filter($normalised, static fn($header) => $header !== null && $header !== '');

        if (empty($normalised)) {
            return ['Content-Type'];
        }

        return array_values(array_unique($normalised));
    }

    private function isOriginAllowed(string $origin): bool
    {
        foreach ($this->allowedOrigins as $allowedOrigin) {
            if ($this->originMatches($allowedOrigin, $origin)) {
                return true;
            }
        }

        return false;
    }

    private function originMatches(string $allowedOrigin, string $origin): bool
    {
        if ($allowedOrigin === '*') {
            return true;
        }

        if (str_contains($allowedOrigin, '*')) {
            $pattern = '/^' . str_replace('\\*', '.*', preg_quote($allowedOrigin, '/')) . '$/i';
            return preg_match($pattern, $origin) === 1;
        }

        return strcasecmp($allowedOrigin, $origin) === 0;
    }

    private function logInfo(string $message, array $context = []): void
    {
        if ($this->enableLogging) {
            $this->logger->info($message, $context);
        }
    }

    private function logWarning(string $message, array $context = []): void
    {
        if ($this->enableLogging) {
            $this->logger->warning($message, $context);
        }
    }
}
