<?php

declare(strict_types=1);

namespace App\Http;

final class Response
{
    private int $status;

    /**
     * @var array<string, string>
     */
    private array $headers = [];

    private string $body;

    /**
     * @param array<string, string> $headers
     */
    public function __construct(int $status = 200, array $headers = [], string $body = '')
    {
        $this->status = $status;
        foreach ($headers as $name => $value) {
            $this->headers[$this->normalizeHeaderName($name)] = $value;
        }
        $this->body = $body;
    }

    public static function redirect(string $location, int $status = 302): self
    {
        return new self($status, ['Location' => $location]);
    }

    public function getStatus(): int
    {
        return $this->status;
    }

    /**
     * @return array<string, string>
     */
    public function getHeaders(): array
    {
        return $this->headers;
    }

    public function getHeader(string $name): ?string
    {
        $normalized = $this->normalizeHeaderName($name);

        return $this->headers[$normalized] ?? null;
    }

    public function withHeader(string $name, string $value): self
    {
        $clone = clone $this;
        $clone->headers[$this->normalizeHeaderName($name)] = $value;

        return $clone;
    }

    public function getBody(): string
    {
        return $this->body;
    }

    private function normalizeHeaderName(string $name): string
    {
        return strtolower($name);
    }
}
