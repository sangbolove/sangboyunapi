<?php

declare(strict_types=1);

namespace App\Config;

use RuntimeException;

class SystemSettings
{
    private array $settings;

    private function __construct(array $settings)
    {
        $this->settings = $settings;
    }

    public static function fromArray(array $settings): self
    {
        return new self($settings);
    }

    public static function fromFile(?string $path = null): self
    {
        $path ??= __DIR__ . '/../../config/settings.php';

        if (!is_file($path)) {
            throw new RuntimeException(sprintf('Settings file not found at %s', $path));
        }

        $settings = require $path;

        if (!is_array($settings)) {
            throw new RuntimeException('Settings file must return an array.');
        }

        return new self($settings);
    }

    public function get(string $path, mixed $default = null): mixed
    {
        $segments = explode('.', $path);
        $value = $this->settings;

        foreach ($segments as $segment) {
            if (!is_array($value) || !array_key_exists($segment, $value)) {
                return $default;
            }

            $value = $value[$segment];
        }

        return $value;
    }
}
