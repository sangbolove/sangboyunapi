<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\EnvironmentChecker;
use App\View\PhpViewRenderer;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

class InstallController
{
    private EnvironmentChecker $checker;

    private PhpViewRenderer $renderer;

    public function __construct(EnvironmentChecker $checker, PhpViewRenderer $renderer)
    {
        $this->checker = $checker;
        $this->renderer = $renderer;
    }

    public function __invoke(ServerRequestInterface $request, ResponseInterface $response): ResponseInterface
    {
        $results = $this->checker->gather();
        $isReady = $this->checker->isEnvironmentReady($results);

        $blockingMessages = $this->collectBlockingMessages($results);

        return $this->renderer->render($response, 'install.php', [
            'results' => $results,
            'isReady' => $isReady,
            'blockingMessages' => $blockingMessages,
        ]);
    }

    /**
     * @param array{
     *     php: array{required: string, current: string, isSatisfied: bool},
     *     extensions: array<int, array{name: string, extension: string, isLoaded: bool}>,
     *     directories: array<int, array{label: string, path: string, exists: bool, isWritable: bool}>
     * } $results
     *
     * @return list<string>
     */
    private function collectBlockingMessages(array $results): array
    {
        $messages = [];

        if (!$results['php']['isSatisfied']) {
            $messages[] = sprintf(
                '当前 PHP 版本为 %s，至少需要 %s。',
                $results['php']['current'],
                $results['php']['required']
            );
        }

        foreach ($results['extensions'] as $extension) {
            if (!$extension['isLoaded']) {
                $messages[] = sprintf('扩展 %s (%s) 未启用。', $extension['name'], $extension['extension']);
            }
        }

        foreach ($results['directories'] as $directory) {
            if (!$directory['exists']) {
                $messages[] = sprintf('目录 %s (%s) 不存在。', $directory['label'], $directory['path']);
            } elseif (!$directory['isWritable']) {
                $messages[] = sprintf('目录 %s (%s) 不可写。', $directory['label'], $directory['path']);
            }
        }

        return $messages;
    }
}
