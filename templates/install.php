<?php
/**
 * @var array{
 *     php: array{required: string, current: string, isSatisfied: bool},
 *     extensions: array<int, array{name: string, extension: string, isLoaded: bool}>,
 *     directories: array<int, array{label: string, path: string, exists: bool, isWritable: bool}>
 * } $results
 * @var array{isSecure: bool, message: string} $httpsStatus
 * @var bool $isReady
 * @var list<string> $blockingMessages
 */
$phpResult = $results['php'];
$extensionResults = $results['extensions'];
$directoryResults = $results['directories'];

$statusBadgeClasses = static function (bool $status): string {
    return $status
        ? 'inline-flex items-center px-3 py-1 text-sm font-medium text-green-800 bg-green-100 rounded-full'
        : 'inline-flex items-center px-3 py-1 text-sm font-medium text-red-800 bg-red-100 rounded-full';
};

$statusText = static fn (bool $status): string => $status ? '通过' : '未通过';
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>安装向导 - 环境检测</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/tailwindcss/3.4.14/tailwind.min.css" integrity="sha512-+EmPOZYmg6awS6zLzioG9Z6yg9LtG3+TVAo8Em5RwAIX7lDyQHGNxAWVo0MU/TQtMJVP3e4CiqRzAH7VU2US+Q==" crossorigin="anonymous" referrerpolicy="no-referrer" />
</head>
<body class="min-h-screen bg-slate-100">
<div class="max-w-4xl px-4 py-12 mx-auto">
    <div class="p-8 bg-white shadow-sm rounded-2xl">
        <div class="flex flex-wrap items-center justify-between gap-4 mb-8">
            <div>
                <h1 class="text-2xl font-semibold text-slate-900">安装向导 - 环境检测</h1>
                <p class="mt-2 text-sm text-slate-600">请确认服务器环境满足安装要求。</p>
            </div>
            <span class="<?php echo $statusBadgeClasses($isReady); ?>">
                <?php echo htmlspecialchars($statusText($isReady), ENT_QUOTES, 'UTF-8'); ?>
            </span>
        </div>

        <div class="space-y-10">
            <section>
                <h2 class="mb-4 text-lg font-medium text-slate-800">PHP 版本</h2>
                <div class="p-4 border rounded-xl border-slate-200">
                    <div class="flex flex-wrap items-center justify-between gap-y-4">
                        <div>
                            <p class="text-sm text-slate-600">当前版本</p>
                            <p class="mt-1 text-xl font-semibold text-slate-900">
                                <?php echo htmlspecialchars($phpResult['current'], ENT_QUOTES, 'UTF-8'); ?>
                            </p>
                        </div>
                        <div class="text-right">
                            <p class="text-sm text-slate-600">最低要求</p>
                            <p class="mt-1 text-lg font-medium text-slate-800">
                                <?php echo htmlspecialchars($phpResult['required'], ENT_QUOTES, 'UTF-8'); ?>
                            </p>
                        </div>
                        <span class="mt-2 sm:mt-0 <?php echo $statusBadgeClasses($phpResult['isSatisfied']); ?>">
                            <?php echo htmlspecialchars($statusText($phpResult['isSatisfied']), ENT_QUOTES, 'UTF-8'); ?>
                        </span>
                    </div>
                </div>
            </section>

            <section>
                <h2 class="mb-4 text-lg font-medium text-slate-800">必要扩展</h2>
                <div class="grid gap-4 md:grid-cols-2">
                    <?php foreach ($extensionResults as $extension): ?>
                        <div class="p-4 border rounded-xl border-slate-200">
                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="text-base font-medium text-slate-900">
                                        <?php echo htmlspecialchars($extension['name'], ENT_QUOTES, 'UTF-8'); ?>
                                    </p>
                                    <p class="text-sm text-slate-500">
                                        扩展标识：<?php echo htmlspecialchars($extension['extension'], ENT_QUOTES, 'UTF-8'); ?>
                                    </p>
                                </div>
                                <span class="<?php echo $statusBadgeClasses($extension['isLoaded']); ?>">
                                    <?php echo htmlspecialchars($statusText($extension['isLoaded']), ENT_QUOTES, 'UTF-8'); ?>
                                </span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>

            <section>
                <h2 class="mb-4 text-lg font-medium text-slate-800">目录写权限</h2>
                <div class="space-y-4">
                    <?php foreach ($directoryResults as $directory): ?>
                        <div class="p-4 border rounded-xl border-slate-200">
                            <div class="flex flex-wrap items-center justify-between gap-y-4">
                                <div>
                                    <p class="text-base font-medium text-slate-900">
                                        <?php echo htmlspecialchars($directory['label'], ENT_QUOTES, 'UTF-8'); ?>
                                    </p>
                                    <p class="text-sm text-slate-500">
                                        路径：<?php echo htmlspecialchars($directory['path'], ENT_QUOTES, 'UTF-8'); ?>
                                    </p>
                                    <p class="mt-1 text-sm <?php echo $directory['exists'] ? 'text-green-600' : 'text-red-600'; ?>">
                                        <?php echo $directory['exists'] ? '目录存在' : '目录不存在'; ?>
                                    </p>
                                </div>
                                <span class="<?php echo $statusBadgeClasses($directory['exists'] && $directory['isWritable']); ?>">
                                    <?php echo htmlspecialchars($statusText($directory['exists'] && $directory['isWritable']), ENT_QUOTES, 'UTF-8'); ?>
                                </span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>

            <section>
                <h2 class="mb-4 text-lg font-medium text-slate-800">HTTPS 配置</h2>
                <div class="p-4 border rounded-xl border-slate-200">
                    <div class="flex flex-wrap items-center justify-between gap-y-4">
                        <p class="text-sm text-slate-600 max-w-xl">
                            <?php echo htmlspecialchars($httpsStatus['message'], ENT_QUOTES, 'UTF-8'); ?>
                        </p>
                        <span class="<?php echo $statusBadgeClasses($httpsStatus['isSecure']); ?>">
                            <?php echo htmlspecialchars($statusText($httpsStatus['isSecure']), ENT_QUOTES, 'UTF-8'); ?>
                        </span>
                    </div>
                    <?php if (!$httpsStatus['isSecure']): ?>
                        <p class="mt-3 text-sm text-slate-500">
                            建议在生产环境中通过 Nginx/Apache 配置 HTTPS，可使用 Let's Encrypt 等免费证书服务。
                        </p>
                    <?php endif; ?>
                </div>
            </section>
        </div>

        <div class="pt-8 mt-10 border-t border-slate-200">
            <?php if (!$isReady && !empty($blockingMessages)): ?>
                <div class="p-4 mb-6 border border-red-200 rounded-xl bg-red-50">
                    <h3 class="text-base font-medium text-red-800">请先解决以下问题：</h3>
                    <ul class="mt-3 space-y-2 text-sm text-red-700 list-disc list-inside">
                        <?php foreach ($blockingMessages as $message): ?>
                            <li><?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
            <div class="flex items-center justify-end gap-3">
                <?php if ($isReady): ?>
                    <a href="/install/database" class="inline-flex items-center px-5 py-2 text-sm font-medium text-white transition bg-blue-600 rounded-lg hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">继续下一步</a>
                <?php else: ?>
                    <button type="button" class="inline-flex items-center px-5 py-2 text-sm font-medium text-white bg-slate-400 rounded-lg cursor-not-allowed opacity-70" disabled>环境未准备好</button>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
</body>
</html>
