<?php

namespace App;

use InvalidArgumentException;

class View
{
    private string $basePath;

    public function __construct(string $basePath = __DIR__ . '/views')
    {
        $this->basePath = rtrim($basePath, '/');
    }

    public function render(string $template, array $parameters = []): string
    {
        $filePath = $this->basePath . '/' . $template . '.php';

        if (!file_exists($filePath)) {
            throw new InvalidArgumentException(sprintf('View "%s" not found.', $template));
        }

        extract($parameters, EXTR_SKIP);

        ob_start();
        include $filePath;

        return ob_get_clean();
    }
}
