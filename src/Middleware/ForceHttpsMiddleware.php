<?php

declare(strict_types=1);

namespace App\Middleware;

use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

final class ForceHttpsMiddleware implements MiddlewareInterface
{
    private bool $enabled;

    private int $statusCode;

    private bool $hsts;

    private int $hstsMaxAge;

    private bool $includeSubDomains;

    public function __construct(
        private readonly ResponseFactoryInterface $responseFactory,
        array $config = []
    ) {
        $this->enabled = (bool) ($config['enabled'] ?? false);
        $this->statusCode = (int) ($config['status_code'] ?? 302);
        $this->hsts = (bool) ($config['hsts'] ?? false);
        $this->hstsMaxAge = (int) ($config['hsts_max_age'] ?? 31536000);
        $this->includeSubDomains = (bool) ($config['include_sub_domains'] ?? false);
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        if ($this->enabled && !$this->isHttps($request)) {
            $securedUri = $request
                ->getUri()
                ->withScheme('https');

            $response = $this->responseFactory->createResponse($this->statusCode);

            return $response->withHeader('Location', (string) $securedUri);
        }

        $response = $handler->handle($request);

        if ($this->enabled && $this->hsts) {
            $value = sprintf(
                'max-age=%d%s',
                $this->hstsMaxAge,
                $this->includeSubDomains ? '; includeSubDomains' : ''
            );

            return $response->withHeader('Strict-Transport-Security', $value);
        }

        return $response;
    }

    private function isHttps(ServerRequestInterface $request): bool
    {
        if ($request->getUri()->getScheme() === 'https') {
            return true;
        }

        $forwardedProto = $request->getHeaderLine('X-Forwarded-Proto');

        if ($forwardedProto === '') {
            return false;
        }

        foreach (explode(',', $forwardedProto) as $proto) {
            if (trim($proto) === 'https') {
                return true;
            }
        }

        return false;
    }
}
