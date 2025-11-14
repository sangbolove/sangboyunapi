<?php

declare(strict_types=1);

namespace App\Http;

final class Request
{
    /**
     * @var array<string, mixed>
     */
    private array $server;

    /**
     * @param array<string, mixed> $server
     */
    public function __construct(array $server)
    {
        $this->server = $server;
    }

    public function isSecure(): bool
    {
        $https = $this->valueAsString('HTTPS');
        if ($https !== null) {
            $normalizedHttps = strtolower($https);
            if (in_array($normalizedHttps, ['on', '1', 'true', 'https', 'yes'], true)) {
                return true;
            }
        }

        $forwardedProto = $this->valueAsString('HTTP_X_FORWARDED_PROTO');
        if ($forwardedProto !== null) {
            foreach (explode(',', $forwardedProto) as $proto) {
                if (trim(strtolower($proto)) === 'https') {
                    return true;
                }
            }
        }

        $forwardedSsl = $this->valueAsString('HTTP_X_FORWARDED_SSL');
        if ($forwardedSsl !== null && strtolower($forwardedSsl) === 'on') {
            return true;
        }

        $serverPort = $this->valueAsString('SERVER_PORT');
        if ($serverPort === '443') {
            return true;
        }

        return false;
    }

    public function getHost(): string
    {
        $host = $this->valueAsString('HTTP_HOST');
        if ($host !== null && $host !== '') {
            return $host;
        }

        $name = $this->valueAsString('SERVER_NAME');
        return $name !== null ? $name : '';
    }

    public function getRequestUri(): string
    {
        $uri = $this->valueAsString('REQUEST_URI');
        return $uri !== null && $uri !== '' ? $uri : '/';
    }

    public function getScheme(): string
    {
        return $this->isSecure() ? 'https' : 'http';
    }

    public function getUrl(): string
    {
        $host = $this->getHost();
        if ($host === '') {
            return $this->getRequestUri();
        }

        return sprintf('%s://%s%s', $this->getScheme(), $host, $this->getRequestUri());
    }

    public function toHttpsUrl(): ?string
    {
        $host = $this->getHost();
        if ($host === '') {
            return null;
        }

        return sprintf('https://%s%s', $host, $this->getRequestUri());
    }

    /**
     * @return array<string, mixed>
     */
    public function getServer(): array
    {
        return $this->server;
    }

    private function valueAsString(string $key): ?string
    {
        if (!array_key_exists($key, $this->server)) {
            return null;
        }

        $value = $this->server[$key];

        if (is_scalar($value) || (is_object($value) && method_exists($value, '__toString'))) {
            return (string) $value;
        }

        return null;
    }
}
