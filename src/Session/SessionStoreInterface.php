<?php

namespace App\Session;

interface SessionStoreInterface
{
    public function get(string $key): mixed;
    
    public function set(string $key, mixed $value): void;
    
    public function has(string $key): bool;
    
    public function remove(string $key): void;
}
