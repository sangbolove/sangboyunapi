<?php

namespace Tests\Support;

use App\Session\SessionStoreInterface;

class ArraySessionStore implements SessionStoreInterface
{
    private array $data = [];
    
    public function get(string $key): mixed
    {
        return $this->data[$key] ?? null;
    }
    
    public function set(string $key, mixed $value): void
    {
        $this->data[$key] = $value;
    }
    
    public function has(string $key): bool
    {
        return array_key_exists($key, $this->data);
    }
    
    public function remove(string $key): void
    {
        unset($this->data[$key]);
    }
    
    public function clear(): void
    {
        $this->data = [];
    }
}
