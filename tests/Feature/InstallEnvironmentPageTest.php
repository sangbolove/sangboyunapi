<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Controller\InstallController;
use App\Service\EnvironmentChecker;
use App\View\PhpViewRenderer;
use Psr\Http\Message\ResponseInterface;
use Slim\App;
use Slim\Factory\AppFactory;
use Slim\Psr7\Factory\ServerRequestFactory;

final class InstallEnvironmentPageTest
{
    /**
     * @var list<string>
     */
    private array $tempRoots = [];

    public function run(): void
    {
        $this->environmentReadyShowsContinueButton();
        $this->environmentIssuesBlockProgress();
        $this->cleanupTempRoots();
    }

    private function environmentReadyShowsContinueButton(): void
    {
        $root = $this->createTempProjectRoot(['storage', 'storage/logs', 'storage/cache']);

        $checker = new EnvironmentChecker(
            projectRoot: $root,
            minPhpVersion: '8.0.0',
            requiredExtensions: [
                ['name' => 'JSON', 'extension' => 'json'],
            ],
            writableDirectories: [
                ['label' => '存储目录', 'path' => 'storage'],
                ['label' => '日志目录', 'path' => 'storage/logs'],
                ['label' => '缓存目录', 'path' => 'storage/cache'],
            ]
        );

        $app = $this->createApp($checker);

        $requestFactory = new ServerRequestFactory();
        $request = $requestFactory->createServerRequest('GET', 'https://example.test/install/environment');

        $response = $app->handle($request);
        $this->assertStatusCode(200, $response, '环境就绪时应返回 200。');

        $body = (string) $response->getBody();
        $this->assertStringContains('继续下一步', $body, '环境就绪时应展示继续按钮。');
        $this->assertStringNotContains('环境未准备好', $body, '环境就绪时不应展示禁用按钮。');
        $this->assertStringContains('已启用 HTTPS 访问', $body, 'HTTPS 使用 https 时应提示安全。');
    }

    private function environmentIssuesBlockProgress(): void
    {
        $root = $this->createTempProjectRoot(['storage']);
        // 故意不创建 storage/logs 目录以触发错误

        $checker = new EnvironmentChecker(
            projectRoot: $root,
            minPhpVersion: '8.0.0',
            requiredExtensions: [
                ['name' => '假扩展', 'extension' => 'imaginary'],
            ],
            writableDirectories: [
                ['label' => '存储目录', 'path' => 'storage'],
                ['label' => '日志目录', 'path' => 'storage/logs'],
            ]
        );

        $app = $this->createApp($checker);

        $requestFactory = new ServerRequestFactory();
        $request = $requestFactory->createServerRequest('GET', 'http://example.test/install/environment');

        $response = $app->handle($request);
        $this->assertStatusCode(200, $response, '存在问题时页面应仍返回 200。');

        $body = (string) $response->getBody();
        $this->assertStringContains('环境未准备好', $body, '存在问题时继续按钮应禁用。');
        $this->assertStringContains('扩展 假扩展 (imaginary) 未启用', $body, '应提示缺失扩展。');
        $this->assertStringContains('请创建该目录', $body, '应提示创建缺失目录。');
        $this->assertStringContains('建议在生产环境中通过 Nginx/Apache 配置 HTTPS', $body, 'HTTP 访问时应有 HTTPS 提示。');
    }

    /**
     * @param list<string> $directories
     */
    private function createTempProjectRoot(array $directories): string
    {
        $root = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'install-wizard-' . uniqid();
        if (!mkdir($root) && !is_dir($root)) {
            throw new \RuntimeException('无法创建临时目录：' . $root);
        }

        foreach ($directories as $directory) {
            $path = $root . DIRECTORY_SEPARATOR . $directory;
            if (!is_dir($path) && !mkdir($path, 0777, true) && !is_dir($path)) {
                throw new \RuntimeException('无法创建目录：' . $path);
            }
        }

        $this->tempRoots[] = $root;

        return $root;
    }

    private function createApp(EnvironmentChecker $checker): App
    {
        $renderer = new PhpViewRenderer(dirname(__DIR__, 2) . '/templates');
        $controller = new InstallController($checker, $renderer);

        $app = AppFactory::create();
        $app->addRoutingMiddleware();
        $app->addErrorMiddleware(true, true, true);

        $app->get('/install/environment', $controller);

        return $app;
    }

    private function cleanupTempRoots(): void
    {
        foreach ($this->tempRoots as $root) {
            $this->deleteDirectory($root);
        }

        $this->tempRoots = [];
    }

    private function deleteDirectory(string $path): void
    {
        if (!is_dir($path)) {
            return;
        }

        $items = scandir($path);
        if ($items === false) {
            return;
        }

        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }

            $fullPath = $path . DIRECTORY_SEPARATOR . $item;
            if (is_dir($fullPath)) {
                $this->deleteDirectory($fullPath);
                continue;
            }

            @unlink($fullPath);
        }

        @rmdir($path);
    }

    private function assertStatusCode(int $expected, ResponseInterface $response, string $message): void
    {
        if ($response->getStatusCode() !== $expected) {
            throw new \RuntimeException($message . sprintf('（预期 %d，实际 %d）', $expected, $response->getStatusCode()));
        }
    }

    private function assertStringContains(string $needle, string $haystack, string $message): void
    {
        if (strpos($haystack, $needle) === false) {
            throw new \RuntimeException($message . "（未找到：{$needle}）");
        }
    }

    private function assertStringNotContains(string $needle, string $haystack, string $message): void
    {
        if (strpos($haystack, $needle) !== false) {
            throw new \RuntimeException($message . "（意外找到：{$needle}）");
        }
    }
}
