<?php

declare(strict_types=1);

namespace App\Http;

class Response
{
    private int $status = 200;

    /**
     * @var array<string, string>
     */
    private array $headers = [];

    private string $body = '';

    public function __construct(?string $body = null, int $status = 200, array $headers = [])
    {
        if ($body !== null) {
            $this->body = $body;
        }

        $this->status = $status;

        foreach ($headers as $name => $value) {
            $this->setHeader($name, $value);
        }
    }

    public function setStatus(int $status): self
    {
        $this->status = $status;
        return $this;
    }

    public function getStatus(): int
    {
        return $this->status;
    }

    public function setHeader(string $name, string $value): self
    {
        $this->headers[$name] = $value;
        return $this;
    }

    public function addHeader(string $name, string $value): self
    {
        if (! isset($this->headers[$name])) {
            $this->headers[$name] = $value;
            return $this;
        }

        $this->headers[$name] .= ', ' . $value;
        return $this;
    }

    public function getHeader(string $name, ?string $default = null): ?string
    {
        return $this->headers[$name] ?? $default;
    }

    /**
     * @return array<string, string>
     */
    public function getHeaders(): array
    {
        return $this->headers;
    }

    public function setBody(string $body): self
    {
        $this->body = $body;
        return $this;
    }

    public function appendBody(string $content): self
    {
        $this->body .= $content;
        return $this;
    }

    public function getBody(): string
    {
        return $this->body;
    }

    public function setJson(array $payload, int $status = 200): self
    {
        $this->setHeader('Content-Type', 'application/json; charset=utf-8');
        $this->setBody(json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        $this->setStatus($status);

        return $this;
    }

    public function send(): void
    {
        if (! headers_sent()) {
            http_response_code($this->status);
            foreach ($this->headers as $name => $value) {
                header($name . ': ' . $value);
            }
        }

        echo $this->body;
    }
}
