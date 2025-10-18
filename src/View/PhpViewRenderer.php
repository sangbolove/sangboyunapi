<?php

declare(strict_types=1);

namespace App\View;

use Psr\Http\Message\ResponseInterface;

final class PhpViewRenderer
{
    private string $templatesPath;

    public function __construct(string $templatesPath)
    {
        $this->templatesPath = rtrim($templatesPath, DIRECTORY_SEPARATOR);
    }

    /**
     * @param array<string, mixed> $data
     */
    public function render(ResponseInterface $response, string $template, array $data = []): ResponseInterface
    {
        $templatePath = $this->templatesPath . DIRECTORY_SEPARATOR . ltrim($template, DIRECTORY_SEPARATOR);
        if (!is_file($templatePath)) {
            throw new \RuntimeException(sprintf('Template "%s" not found.', $template));
        }

        extract($data, EXTR_SKIP);

        ob_start();
        include $templatePath;
        $output = ob_get_clean();

        if ($output === false) {
            throw new \RuntimeException('Failed to render template output.');
        }

        $response->getBody()->write($output);

        return $response;
    }
}
