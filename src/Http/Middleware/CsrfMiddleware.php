<?php

namespace App\Http\Middleware;

use App\Http\Request;
use App\Http\Response;
use App\Logging\LoggerInterface;
use App\Security\CsrfTokenManager;

class CsrfMiddleware implements MiddlewareInterface
{
    private const PROTECTED_METHODS = ['POST', 'PUT', 'PATCH', 'DELETE'];
    private const TOKEN_FIELD_NAMES = ['_token', '_csrf_token'];
    private const TOKEN_HEADER_NAME = 'X-CSRF-Token';

    public function __construct(
        private CsrfTokenManager $tokenManager,
        private array $whitelist = [],
        private ?LoggerInterface $logger = null,
        private string $failureMessage = 'CSRF 验证失败，缺少或令牌无效。',
    ) {
    }

    public function handle(Request $request, callable $next): Response
    {
        if (!$this->requiresProtection($request)) {
            return $next($request);
        }

        if ($this->isWhitelisted($request)) {
            $this->logInfo('CSRF 白名单，跳过验证', $request);
            return $next($request);
        }

        $token = $this->extractToken($request);

        if ($token === null) {
            $this->logWarning('CSRF 验证失败：缺少令牌', $request);
            return $this->rejectRequest();
        }

        if (!$this->tokenManager->validateToken($token)) {
            $this->logWarning('CSRF 验证失败：令牌无效', $request);
            return $this->rejectRequest();
        }

        $this->logInfo('CSRF 验证通过', $request);

        return $next($request);
    }

    private function requiresProtection(Request $request): bool
    {
        return in_array($request->getMethod(), self::PROTECTED_METHODS, true);
    }

    private function isWhitelisted(Request $request): bool
    {
        $path = $request->getPath();

        foreach ($this->whitelist as $pattern) {
            if ($this->matchesPattern($path, $pattern)) {
                return true;
            }
        }

        return false;
    }

    private function matchesPattern(string $path, string $pattern): bool
    {
        if (function_exists('fnmatch')) {
            return fnmatch($pattern, $path);
        }

        $escapedPattern = str_replace('\\*', '.*', preg_quote($pattern, '#'));

        return (bool) preg_match('#^' . $escapedPattern . '$#', $path);
    }

    private function extractToken(Request $request): ?string
    {
        foreach (self::TOKEN_FIELD_NAMES as $fieldName) {
            $token = $request->getBodyParam($fieldName);
            if ($token !== null && $token !== '') {
                return $token;
            }
        }

        $headerToken = $request->getHeader(self::TOKEN_HEADER_NAME);

        return $headerToken !== null && $headerToken !== '' ? $headerToken : null;
    }

    private function rejectRequest(): Response
    {
        return Response::json([
            'message' => $this->failureMessage,
        ], 419);
    }

    private function logInfo(string $message, Request $request): void
    {
        if ($this->logger === null) {
            return;
        }

        $this->logger->info($message, $this->buildContext($request));
    }

    private function logWarning(string $message, Request $request): void
    {
        if ($this->logger === null) {
            return;
        }

        $this->logger->warning($message, $this->buildContext($request));
    }

    private function buildContext(Request $request): array
    {
        return [
            'method' => $request->getMethod(),
            'path' => $request->getPath(),
            'ip' => $request->getServerParam('REMOTE_ADDR'),
        ];
    }
}
