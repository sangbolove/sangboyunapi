<?php

declare(strict_types=1);

namespace App\Http;

class Request
{
    private array $server;
    private array $query;
    private array $post;
    private array $headers;
    private array $jsonBody;

    public function __construct(array $server, array $query = [], array $post = [], array $jsonBody = [])
    {
        $this->server = $server;
        $this->query = $query;
        $this->post = $post;
        $this->jsonBody = $jsonBody;
        $this->headers = $this->extractHeaders($server);
    }

    public static function fromGlobals(): self
    {
        $server = $_SERVER ?? [];
        $jsonBody = self::parseJsonBody($server);

        return new self($server, $_GET ?? [], $_POST ?? [], $jsonBody);
    }

    public function getMethod(): string
    {
        return strtoupper($this->server['REQUEST_METHOD'] ?? 'GET');
    }

    public function getUri(): string
    {
        return $this->server['REQUEST_URI'] ?? '/';
    }

    public function getClientIp(): string
    {
        $keys = ['HTTP_CLIENT_IP', 'HTTP_X_FORWARDED_FOR', 'HTTP_X_REAL_IP', 'REMOTE_ADDR'];

        foreach ($keys as $key) {
            $value = $this->server[$key] ?? null;
            if (empty($value)) {
                continue;
            }

            $ipList = array_map('trim', explode(',', (string) $value));
            foreach ($ipList as $ip) {
                if (filter_var($ip, FILTER_VALIDATE_IP)) {
                    return $ip;
                }
            }
        }

        return '0.0.0.0';
    }

    public function all(): array
    {
        return array_replace_recursive($this->query, $this->post, $this->jsonBody);
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $data = $this->all();

        return $data[$key] ?? $default;
    }

    public function header(string $name, mixed $default = null): mixed
    {
        $normalized = strtolower(str_replace('_', '-', $name));

        foreach ($this->headers as $key => $value) {
            if (strtolower($key) === $normalized) {
                return $value;
            }
        }

        return $default;
    }

    public function headers(): array
    {
        return $this->headers;
    }

    /**
     * @return array<string, array|string>
     */
    private function extractHeaders(array $server): array
    {
        $headers = [];

        foreach ($server as $key => $value) {
            if (strncmp($key, 'HTTP_', 5) === 0) {
                $header = strtolower(str_replace('_', '-', substr($key, 5)));
                $headers[$header] = $value;
            }
        }

        if (isset($server['CONTENT_TYPE'])) {
            $headers['content-type'] = $server['CONTENT_TYPE'];
        }

        if (isset($server['CONTENT_LENGTH'])) {
            $headers['content-length'] = $server['CONTENT_LENGTH'];
        }

        return $headers;
    }

    private static function parseJsonBody(array $server): array
    {
        $contentType = $server['CONTENT_TYPE'] ?? '';
        if (!is_string($contentType) || stripos($contentType, 'application/json') === false) {
            return [];
        }

        $raw = file_get_contents('php://input');
        if ($raw === false || $raw === '') {
            return [];
        }

        $decoded = json_decode($raw, true);

        return is_array($decoded) ? $decoded : [];
    }
}
