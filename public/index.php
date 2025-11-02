<?php

declare(strict_types=1);

use App\Services\AuthService;
use App\Support\Flash;
use App\Support\UrlGenerator;

require __DIR__ . '/../src/bootstrap.php';

$authService = new AuthService();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if ($email === '' || $password === '') {
        Flash::add('error', '请输入邮箱和密码。');
    } else {
        $result = $authService->attemptLogin($email, $password);

        if ($result->isSuccess()) {
            $_SESSION['user_id'] = $result->getUserId();
            Flash::add('success', '登录成功。');
            header('Location: ' . UrlGenerator::route('dashboard.php'));
            exit;
        }

        Flash::add('error', $result->getMessage() ?? '登录失败。');
    }
}

$messages = Flash::consume();

?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <title>登录</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <style>
        body { font-family: Arial, sans-serif; background: #f3f4f6; padding: 40px; }
        .container { max-width: 400px; margin: 0 auto; background: #fff; padding: 24px; border-radius: 8px; box-shadow: 0 2px 6px rgba(0,0,0,0.1); }
        h1 { text-align: center; margin-bottom: 24px; }
        label { display: block; margin-bottom: 8px; font-weight: bold; }
        input[type="email"], input[type="password"] { width: 100%; padding: 10px; margin-bottom: 16px; border: 1px solid #cbd5f5; border-radius: 4px; box-sizing: border-box; }
        button { width: 100%; padding: 10px; background: #2563eb; color: #fff; border: none; border-radius: 4px; font-weight: bold; cursor: pointer; }
        button:hover { background: #1d4ed8; }
        .messages { margin-bottom: 16px; }
        .message { padding: 10px; border-radius: 4px; margin-bottom: 8px; }
        .message.error { background: #fee2e2; color: #b91c1c; }
        .message.success { background: #dcfce7; color: #166534; }
        .links { text-align: center; margin-top: 16px; }
        .links a { color: #2563eb; text-decoration: none; }
        .links a:hover { text-decoration: underline; }
    </style>
</head>
<body>
    <div class="container">
        <h1>账号登录</h1>

        <?php if ($messages): ?>
            <div class="messages">
                <?php foreach ($messages as $message): ?>
                    <div class="message <?= htmlspecialchars($message['type']) ?>">
                        <?= htmlspecialchars($message['message']) ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="post" action="">
            <label for="email">邮箱</label>
            <input type="email" id="email" name="email" required>

            <label for="password">密码</label>
            <input type="password" id="password" name="password" required>

            <button type="submit">登录</button>
        </form>

        <div class="links">
            <a href="<?= htmlspecialchars(UrlGenerator::route('request_password_reset.php')) ?>">忘记密码？</a>
        </div>
    </div>
</body>
</html>
