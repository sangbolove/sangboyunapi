<?php

declare(strict_types=1);

session_start();

require __DIR__ . '/../app/helpers.php';

if (!attemptRememberMeLogin()) {
    if (!isAuthenticated()) {
        header('Location: index.php');
        exit;
    }
}

$user = currentUser();
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>后台首页</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100">
    <div class="min-h-screen bg-gradient-to-br from-indigo-50 via-white to-indigo-100">
        <header class="bg-white shadow">
            <div class="mx-auto flex max-w-5xl items-center justify-between px-6 py-4">
                <div>
                    <h1 class="text-xl font-semibold text-gray-800">管理后台</h1>
                    <p class="text-sm text-gray-500">欢迎使用简单的后台管理面板</p>
                </div>
                <div class="flex items-center space-x-4">
                    <span class="text-sm text-gray-600">当前用户：<strong><?= htmlspecialchars((string) $user, ENT_QUOTES, 'UTF-8') ?></strong></span>
                    <a href="logout.php" class="rounded-md border border-red-200 px-3 py-1.5 text-sm font-medium text-red-500 transition hover:bg-red-500 hover:text-white">退出登录</a>
                </div>
            </div>
        </header>

        <main class="mx-auto mt-10 max-w-5xl px-6">
            <div class="rounded-2xl bg-white p-8 shadow-xl">
                <h2 class="text-2xl font-semibold text-gray-800">仪表盘</h2>
                <p class="mt-4 text-gray-600">
                    恭喜！您已成功登录。此页面示例展示了一个最简的后台首页，可根据业务需求继续拓展功能。
                </p>

                <div class="mt-8 grid gap-6 sm:grid-cols-2">
                    <div class="rounded-xl border border-indigo-100 bg-indigo-50 p-6">
                        <h3 class="text-lg font-semibold text-indigo-600">会话状态</h3>
                        <p class="mt-2 text-sm text-indigo-700">当前会话使用 PHP Session 存储登录信息。</p>
                    </div>
                    <div class="rounded-xl border border-emerald-100 bg-emerald-50 p-6">
                        <h3 class="text-lg font-semibold text-emerald-600">记住我</h3>
                        <p class="mt-2 text-sm text-emerald-700">已支持持久化 Cookie 登录体验。</p>
                    </div>
                </div>
            </div>
        </main>
    </div>
</body>
</html>
