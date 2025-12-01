<?php

declare(strict_types=1);

namespace App\Support;

class Config
{
    /**
     * @var array<string, mixed>
     */
    private array $items;

    public function __construct(array $items = [])
    {
        $this->items = $items;
    }

    public static function load(string $path): self
    {
        if (! file_exists($path)) {
            throw new \InvalidArgumentException(sprintf('Config file not found at path: %s', $path));
        }

        $items = require $path;
        if (! is_array($items)) {
            throw new \RuntimeException('Config file must return an array.');
        }

        return new self($items);
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $segments = explode('.', $key);
        $value = $this->items;

        foreach ($segments as $segment) {
            if (! is_array($value) || ! array_key_exists($segment, $value)) {
                return $default;
            }
            $value = $value[$segment];
        }

        return $value;
    }

    public function set(string $key, mixed $value): void
    {
        $segments = explode('.', $key);
        $items = &$this->items;

        while (count($segments) > 1) {
            $segment = array_shift($segments);
            if (! isset($items[$segment]) || ! is_array($items[$segment])) {
                $items[$segment] = [];
            }
            $items = &$items[$segment];
        }

        $items[array_shift($segments)] = $value;
    }

    /**
     * @return array<string, mixed>
     */
    public function all(): array
    {
        return $this->items;
    }
}
