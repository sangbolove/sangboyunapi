<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\EnvironmentChecker;
use App\View\PhpViewRenderer;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final class InstallController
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
        $httpsStatus = $this->buildHttpsStatus($request);

        return $this->renderer->render($response, 'install.php', [
            'results' => $results,
            'httpsStatus' => $httpsStatus,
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
                '当前 PHP 版本为 %s，至少需要 %s。请升级 PHP 版本后再继续安装。',
                $results['php']['current'],
                $results['php']['required']
            );
        }

        foreach ($results['extensions'] as $extension) {
            if (!$extension['isLoaded']) {
                $messages[] = sprintf(
                    '扩展 %s (%s) 未启用。请在 php.ini 中启用该扩展并重启 PHP 服务。',
                    $extension['name'],
                    $extension['extension']
                );
            }
        }

        foreach ($results['directories'] as $directory) {
            if (!$directory['exists']) {
                $messages[] = sprintf(
                    '目录 %s (%s) 不存在。请创建该目录并确保 PHP 具有写权限（例如 chmod 775）。',
                    $directory['label'],
                    $directory['path']
                );
                continue;
            }

            if (!$directory['isWritable']) {
                $messages[] = sprintf(
                    '目录 %s (%s) 不可写。请为该目录赋予写权限（例如使用 chmod/chown 调整权限）。',
                    $directory['label'],
                    $directory['path']
                );
            }
        }

        return $messages;
    }

    /**
     * @return array{isSecure: bool, message: string}
     */
    private function buildHttpsStatus(ServerRequestInterface $request): array
    {
        $scheme = strtolower($request->getUri()->getScheme());
        $isSecure = $scheme === 'https';

        $message = $isSecure
            ? '已启用 HTTPS 访问，数据传输受到保护。'
            : '当前访问使用 HTTP，建议在生产环境启用 HTTPS 以保障数据安全。';

        return [
            'isSecure' => $isSecure,
            'message' => $message,
        ];
    }
}
