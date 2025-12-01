<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Http\Request;
use App\Http\Response;
use App\Security\CsrfTokenManager;

class CsrfMiddleware implements MiddlewareInterface
{
    private CsrfTokenManager $tokenManager;

    private string $tokenField;

    /**
     * @var array<int, string>
     */
    private array $exceptMethods = ['GET', 'HEAD', 'OPTIONS'];

    public function __construct(CsrfTokenManager $tokenManager, string $tokenField = '_token')
    {
        $this->tokenManager = $tokenManager;
        $this->tokenField = $tokenField;
    }

    public function handle(Request $request, callable $next): Response
    {
        $this->tokenManager->getToken();

        if ($this->isReading($request)) {
            return $next($request);
        }

        $token = $this->extractTokenFromRequest($request);

        if (! $this->tokenManager->validateToken($token)) {
            return (new Response())
                ->setStatus(419)
                ->setJson([
                    'message' => 'CSRF token mismatch.',
                ], 419);
        }

        return $next($request);
    }

    private function isReading(Request $request): bool
    {
        return in_array($request->getMethod(), $this->exceptMethods, true);
    }

    private function extractTokenFromRequest(Request $request): ?string
    {
        $headerNames = ['X-CSRF-TOKEN', 'X-XSRF-TOKEN', 'CSRF-TOKEN'];
        foreach ($headerNames as $headerName) {
            $headerToken = $request->getHeader($headerName);
            if (is_string($headerToken) && $headerToken !== '') {
                return $headerToken;
            }
        }

        $body = $request->getParsedBody();
        $fieldToken = $body[$this->tokenField] ?? null;
        if (is_string($fieldToken) && $fieldToken !== '') {
            return $fieldToken;
        }

        $cookieNames = ['XSRF-TOKEN', 'CSRF-TOKEN'];
        foreach ($cookieNames as $cookieName) {
            $cookieToken = $request->getCookie($cookieName);
            if (is_string($cookieToken) && $cookieToken !== '') {
                return $cookieToken;
            }
        }

        return null;
    }
}
