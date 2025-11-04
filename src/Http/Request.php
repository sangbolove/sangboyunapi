<?php

declare(strict_types=1);

namespace App\Http;

class Request
{
    private string $method;

    /**
     * @var array<string, string>
     */
    private array $headers;

    public function __construct(string $method, array $headers = [])
    {
        $this->method = strtoupper($method);
        $this->headers = [];

        foreach ($headers as $name => $value) {
            $this->setHeader($name, $value);
        }
    }

    public static function fromGlobals(): self
    {
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

        $headers = [];
        foreach ($_SERVER as $key => $value) {
            if (str_starts_with($key, 'HTTP_')) {
                $headerName = str_replace(' ', '-', ucwords(strtolower(str_replace('_', ' ', substr($key, 5)))));
                $headers[$headerName] = $value;
            }
        }

        return new self($method, $headers);
    }

    public function getMethod(): string
    {
        return $this->method;
    }

    public function getOrigin(): ?string
    {
        return $this->getHeader('Origin');
    }

    public function isCorsPreflight(): bool
    {
        return $this->method === 'OPTIONS' && $this->getHeader('Access-Control-Request-Method') !== null;
    }

    public function getHeader(string $name): ?string
    {
        $normalized = strtolower($name);

        return $this->headers[$normalized] ?? null;
    }

    private function setHeader(string $name, string $value): void
    {
        $this->headers[strtolower($name)] = $value;
    }
}
