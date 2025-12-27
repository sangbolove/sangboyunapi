<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Cache\FileCacheStore;
use App\Http\Request;
use App\Logger\SecurityLogger;

class RateLimiter
{
    private FileCacheStore $cache;
    private SecurityLogger $logger;
    private int $maxAttempts;
    private int $decaySeconds;
    private string $prefix;

    public function __construct(FileCacheStore $cache, SecurityLogger $logger, int $maxAttempts, int $decaySeconds, string $prefix = 'rate-limit')
    {
        $this->cache = $cache;
        $this->logger = $logger;
        $this->maxAttempts = max(1, $maxAttempts);
        $this->decaySeconds = max(1, $decaySeconds);
        $this->prefix = $prefix;
    }

    public function allowRequest(Request $request, ?string $identifier = null): bool
    {
        $key = $this->resolveKey($request, $identifier);
        $attempts = $this->cache->increment($key, $this->decaySeconds);

        if ($attempts > $this->maxAttempts) {
            $this->logger->logBlockedRequest(
                $request,
                [
                    'reason' => 'rate_limit_exceeded',
                    'max_attempts' => $this->maxAttempts,
                    'decay_seconds' => $this->decaySeconds,
                    'retry_after' => $this->retryAfter($request, $identifier),
                ]
            );

            return false;
        }

        return true;
    }

    public function retryAfter(Request $request, ?string $identifier = null): int
    {
        $key = $this->resolveKey($request, $identifier);
        $ttl = $this->cache->ttl($key);

        if ($ttl === null) {
            return $this->decaySeconds;
        }

        return max(0, $ttl);
    }

    public function remainingAttempts(Request $request, ?string $identifier = null): int
    {
        $key = $this->resolveKey($request, $identifier);
        $payload = $this->cache->get($key);

        $attempts = $payload['count'] ?? 0;

        return max(0, $this->maxAttempts - $attempts);
    }

    private function resolveKey(Request $request, ?string $identifier = null): string
    {
        $id = $identifier ?? 'default';

        return sprintf('%s:%s:%s', $this->prefix, $id, $request->getClientIp());
    }
}
