<?php

declare(strict_types=1);

namespace App\Http;

class Response
{
    private int $status;

    private string $body;

    /**
     * @var array<string, array{name: string, value: string}>
     */
    private array $headers = [];

    public function __construct(int $status = 200, string $body = '', array $headers = [])
    {
        $this->status = $status;
        $this->body = $body;

        foreach ($headers as $name => $value) {
            $this->setHeader($name, $value);
        }
    }

    public function getStatus(): int
    {
        return $this->status;
    }

    public function setStatus(int $status): void
    {
        $this->status = $status;
    }

    public function getBody(): string
    {
        return $this->body;
    }

    public function setBody(string $body): void
    {
        $this->body = $body;
    }

    public function setHeader(string $name, string $value): void
    {
        $key = strtolower($name);
        $this->headers[$key] = [
            'name' => $name,
            'value' => $value,
        ];
    }

    public function addVaryHeader(string $value): void
    {
        $existing = $this->getHeader('Vary');
        $values = [];

        if ($existing !== null) {
            $values = array_map('trim', explode(',', $existing));
        }

        if (!in_array($value, $values, true)) {
            $values[] = $value;
        }

        $this->setHeader('Vary', implode(', ', array_filter($values)));
    }

    public function getHeader(string $name): ?string
    {
        $key = strtolower($name);

        return $this->headers[$key]['value'] ?? null;
    }

    /**
     * @return array<string, string>
     */
    public function getHeaders(): array
    {
        $result = [];
        foreach ($this->headers as $header) {
            $result[$header['name']] = $header['value'];
        }

        return $result;
    }

    public function send(): void
    {
        http_response_code($this->status);
        foreach ($this->headers as $header) {
            header($header['name'] . ': ' . $header['value']);
        }

        echo $this->body;
    }
}
