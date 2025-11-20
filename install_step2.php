<?php
declare(strict_types=1);

session_start();

if (!isset($_SESSION['db_config']) || !is_array($_SESSION['db_config'])) {
    header('Location: index.php');
    exit;
}

$config = $_SESSION['db_config'];

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>安装向导 - 数据库连接成功</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
</head>
<body class="bg-gray-100 min-h-screen">
<div class="min-h-screen flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
    <div class="max-w-2xl w-full bg-white rounded-2xl shadow-xl p-10 space-y-6">
        <div class="text-center">
            <div class="inline-flex items-center justify-center w-16 h-16 rounded-full bg-green-100 text-green-600 mb-4">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8" viewBox="0 0 20 20" fill="currentColor">
                    <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-7.25 7.25a1 1 0 01-1.414 0l-3.25-3.25a1 1 0 111.414-1.414l2.543 2.543 6.543-6.543a1 1 0 011.414 0z" clip-rule="evenodd" />
                </svg>
            </div>
            <h1 class="text-3xl font-bold text-gray-900">数据库连接成功</h1>
            <p class="mt-2 text-sm text-gray-500">配置已保存至当前会话，您可以继续后续的安装步骤。</p>
        </div>

        <div class="bg-gray-50 border border-gray-200 rounded-xl p-6">
            <h2 class="text-lg font-semibold text-gray-800 mb-4">当前数据库配置</h2>
            <dl class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-4 text-sm">
                <div>
                    <dt class="font-medium text-gray-500">数据库主机</dt>
                    <dd class="mt-1 text-gray-900"><?php echo e((string) ($config['host'] ?? '')); ?></dd>
                </div>
                <div>
                    <dt class="font-medium text-gray-500">数据库端口</dt>
                    <dd class="mt-1 text-gray-900"><?php echo e((string) ($config['port'] ?? '')); ?></dd>
                </div>
                <div>
                    <dt class="font-medium text-gray-500">数据库名称</dt>
                    <dd class="mt-1 text-gray-900"><?php echo e((string) ($config['database'] ?? '')); ?></dd>
                </div>
                <div>
                    <dt class="font-medium text-gray-500">数据库用户名</dt>
                    <dd class="mt-1 text-gray-900"><?php echo e((string) ($config['user'] ?? '')); ?></dd>
                </div>
                <div>
                    <dt class="font-medium text-gray-500">数据库密码</dt>
                    <dd class="mt-1 text-gray-900"><?php echo isset($config['password']) && $config['password'] !== '' ? '********' : '未设置'; ?></dd>
                </div>
            </dl>
        </div>

        <div class="flex flex-col sm:flex-row sm:justify-between gap-4 pt-4">
            <a href="index.php"
               class="inline-flex items-center justify-center px-4 py-2 border border-gray-300 text-base font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50">返回修改配置</a>
            <a href="install_step3.php"
               class="inline-flex items-center justify-center px-4 py-2 border border-transparent text-base font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700">继续下一步</a>
        </div>
    </div>
</div>
</body>
</html>
