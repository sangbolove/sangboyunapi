<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Http\Request;
use App\Http\Response;

final class ForceHttpsMiddleware
{
    private ForceHttpsPolicy $policy;

    /**
     * @var callable
     */
    private $logger;

    public function __construct(?ForceHttpsPolicy $policy = null, ?callable $logger = null)
    {
        $this->policy = $policy ?? new ForceHttpsPolicy();
        $this->logger = $logger ?? static function (string $message): void {
            error_log($message);
        };
    }

    /**
     * @param callable(Request): Response $next
     */
    public function handle(Request $request, callable $next): Response
    {
        $decision = $this->policy->decide();

        if ($decision->shouldWarn() && $decision->getWarningMessage() !== '') {
            $logger = $this->logger;
            $logger($decision->getWarningMessage());
        }

        if ($decision->shouldForceHttps() && !$request->isSecure()) {
            $target = $request->toHttpsUrl();
            if ($target !== null) {
                return Response::redirect($target, 301)
                    ->withHeader('Vary', 'X-Forwarded-Proto');
            }
        }

        return $next($request);
    }
}
