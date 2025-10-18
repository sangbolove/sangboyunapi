<?php

declare(strict_types=1);

session_start();

require __DIR__ . '/../app/helpers.php';

$errors = [];
$username = '';
$rememberMeChecked = false;

if (attemptRememberMeLogin()) {
    header('Location: dashboard.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $csrf = $_POST['csrf_token'] ?? null;
    $captchaInput = $_POST['captcha'] ?? null;
    $rememberMeChecked = isset($_POST['remember_me']);

    if (!validateCsrfToken(is_string($csrf) ? $csrf : null)) {
        $errors[] = 'CSRF 验证失败，请刷新页面后重新提交。';
    }

    if (!is_string($captchaInput) || $captchaInput === '') {
        $errors[] = '请输入验证码。';
    } elseif (!verifyCaptchaCode($captchaInput)) {
        $errors[] = '验证码错误，请重新输入。';
    }

    if ($username === '') {
        $errors[] = '请输入用户名。';
    }

    if ($password === '') {
        $errors[] = '请输入密码。';
    }

    if (!$errors && !verifyCredentials($username, $password)) {
        $errors[] = '用户名或密码错误。';
    }

    if (!$errors) {
        loginUser($username);

        if ($rememberMeChecked) {
            persistRememberMeToken($username);
        } else {
            clearRememberMeCookie();
        }

        regenerateCsrfToken();

        header('Location: dashboard.php');
        exit;
    }
}

$csrfToken = csrfToken();
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>后台登录</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100">
    <div class="min-h-screen flex items-center justify-center px-4">
        <div class="w-full max-w-md rounded-xl bg-white p-8 shadow-xl">
            <h1 class="text-center text-2xl font-semibold text-gray-800">后台登录</h1>
            <p class="mt-2 text-center text-sm text-gray-500">默认账号：<span class="font-medium text-gray-700">admin</span> / 密码：<span class="font-medium text-gray-700">Password!234</span></p>

            <?php if ($errors): ?>
                <div class="mt-4 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-600">
                    <ul class="list-disc space-y-1 pl-5">
                        <?php foreach ($errors as $error): ?>
                            <li><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form action="" method="post" class="mt-6 space-y-5" novalidate>
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">

                <div>
                    <label for="username" class="block text-sm font-medium text-gray-700">用户名</label>
                    <input
                        type="text"
                        name="username"
                        id="username"
                        value="<?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8') ?>"
                        required
                        autocomplete="username"
                        class="mt-1 block w-full rounded-lg border border-gray-300 px-3 py-2 text-gray-900 shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500"
                    >
                </div>

                <div>
                    <label for="password" class="block text-sm font-medium text-gray-700">密码</label>
                    <input
                        type="password"
                        name="password"
                        id="password"
                        required
                        autocomplete="current-password"
                        class="mt-1 block w-full rounded-lg border border-gray-300 px-3 py-2 text-gray-900 shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500"
                    >
                </div>

                <div>
                    <label for="captcha" class="block text-sm font-medium text-gray-700">验证码</label>
                    <div class="mt-1 flex items-center gap-3">
                        <input
                            type="text"
                            name="captcha"
                            id="captcha"
                            required
                            inputmode="text"
                            pattern="[A-Za-z0-9]{4,6}"
                            placeholder="输入右侧验证码"
                            class="block w-full rounded-lg border border-gray-300 px-3 py-2 text-gray-900 shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500"
                        >
                        <img
                            src="captcha.php?ts=<?= time() ?>"
                            alt="验证码"
                            id="captcha-image"
                            class="h-12 w-32 rounded border border-gray-200 bg-gray-50 object-cover"
                        >
                        <button
                            type="button"
                            id="refresh-captcha"
                            class="rounded-lg border border-gray-300 px-3 py-2 text-sm font-medium text-gray-600 transition hover:border-indigo-400 hover:text-indigo-500"
                        >刷新</button>
                    </div>
                </div>

                <div class="flex items-center justify-between">
                    <label class="flex items-center space-x-2 text-sm text-gray-600" for="remember_me">
                        <input
                            type="checkbox"
                            name="remember_me"
                            id="remember_me"
                            class="h-4 w-4 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500"
                            <?= $rememberMeChecked ? 'checked' : '' ?>
                        >
                        <span>记住我</span>
                    </label>
                    <a href="#" class="text-sm text-indigo-500 hover:text-indigo-600" onclick="return false;">忘记密码？</a>
                </div>

                <button
                    type="submit"
                    class="w-full rounded-lg bg-indigo-600 px-4 py-2 text-center text-sm font-semibold text-white shadow-lg transition hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2"
                >登录</button>
            </form>
        </div>
    </div>

    <script>
        const refreshButton = document.getElementById('refresh-captcha');
        const captchaImage = document.getElementById('captcha-image');

        function refreshCaptcha() {
            const timestamp = Date.now();
            const url = new URL(captchaImage.src, window.location.origin);
            url.searchParams.set('ts', timestamp.toString());
            captchaImage.src = url.toString();
        }

        refreshButton.addEventListener('click', function () {
            refreshCaptcha();
        });

        captchaImage.addEventListener('click', function () {
            refreshCaptcha();
        });
    </script>
</body>
</html>
