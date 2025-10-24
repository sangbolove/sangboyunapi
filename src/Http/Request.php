<?php

namespace App\Http;

class Request
{
    private array $headers = [];
    private array $bodyParams = [];
    private array $queryParams = [];
    private array $server = [];
    private ?string $rawBody = null;
    
    public function __construct(
        private string $method,
        private string $uri,
        array $headers = [],
        array $bodyParams = [],
        array $queryParams = [],
        array $server = [],
        ?string $rawBody = null,
    ) {
        $this->headers = $this->normalizeHeaders($headers);
        $this->bodyParams = $bodyParams;
        $this->queryParams = $queryParams;
        $this->server = $server;
        $this->rawBody = $rawBody;
    }
    
    public static function fromGlobals(): self
    {
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        $uri = $_SERVER['REQUEST_URI'] ?? '/';
        $headers = function_exists('getallheaders') ? getallheaders() : [];
        $bodyParams = $_POST;
        $queryParams = $_GET;
        $server = $_SERVER;
        $rawBody = file_get_contents('php://input');
        
        if (empty($headers)) {
            foreach ($server as $key => $value) {
                if (str_starts_with($key, 'HTTP_')) {
                    $headerName = str_replace('_', '-', strtolower(substr($key, 5)));
                    $headers[$headerName] = $value;
                }
            }
        }
        
        $contentType = $server['CONTENT_TYPE'] ?? $server['HTTP_CONTENT_TYPE'] ?? '';
        
        if (empty($bodyParams) && $rawBody !== false && $rawBody !== '') {
            if (str_contains(strtolower($contentType), 'application/json')) {
                $decoded = json_decode($rawBody, true);
                if (is_array($decoded)) {
                    $bodyParams = $decoded;
                }
            }
        }
        
        return new self($method, $uri, $headers, $bodyParams, $queryParams, $server, $rawBody === false ? null : $rawBody);
    }
    
    public function getMethod(): string
    {
        return strtoupper($this->method);
    }
    
    public function getUri(): string
    {
        return $this->uri;
    }
    
    public function getPath(): string
    {
        return parse_url($this->uri, PHP_URL_PATH) ?? '/';
    }
    
    public function getHeader(string $name): ?string
    {
        $key = strtolower($name);
        return $this->headers[$key] ?? null;
    }
    
    public function getHeaders(): array
    {
        return $this->headers;
    }
    
    public function getBodyParam(string $key, mixed $default = null): mixed
    {
        return $this->bodyParams[$key] ?? $default;
    }
    
    public function getAllBodyParams(): array
    {
        return $this->bodyParams;
    }
    
    public function getQueryParam(string $key, mixed $default = null): mixed
    {
        return $this->queryParams[$key] ?? $default;
    }
    
    public function isMethod(string $method): bool
    {
        return $this->getMethod() === strtoupper($method);
    }
    
    public function getServerParam(string $key, mixed $default = null): mixed
    {
        return $this->server[$key] ?? $default;
    }
    
    private function normalizeHeaders(array $headers): array
    {
        $normalized = [];
        foreach ($headers as $name => $value) {
            $normalized[strtolower($name)] = $value;
        }
        
        return $normalized;
    }
}
