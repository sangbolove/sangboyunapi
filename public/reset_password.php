<?php

declare(strict_types=1);

use App\Services\PasswordResetService;
use App\Support\Flash;
use App\Support\UrlGenerator;

require __DIR__ . '/../src/bootstrap.php';

$service = new PasswordResetService();
$token = (string) ($_GET['token'] ?? $_POST['token'] ?? '');

if ($token === '') {
    Flash::add('error', '缺少重置令牌。');
    header('Location: ' . UrlGenerator::route('index.php'));
    exit;
}

$errors = [];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $password = (string) ($_POST['password'] ?? '');
    $confirm = (string) ($_POST['password_confirmation'] ?? '');

    if ($password === '' || $confirm === '') {
        $errors[] = '请输入新密码并确认。';
    } elseif ($password !== $confirm) {
        $errors[] = '两次输入的密码不一致。';
    } elseif (strlen($password) < 8) {
        $errors[] = '密码至少需要 8 个字符。';
    }

    if ($errors === []) {
        $result = $service->resetPassword($token, $password);

        if ($result->isSuccess()) {
            Flash::add('success', '密码已重置，请使用新密码登录。');
            header('Location: ' . UrlGenerator::route('index.php'));
            exit;
        }

        $errors[] = $result->getMessage();
    }
}

$tokenModel = $service->verifyToken($token);

if ($tokenModel === null) {
    Flash::add('error', '重置链接无效或已过期。');
    header('Location: ' . UrlGenerator::route('index.php'));
    exit;
}

?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <title>重置密码</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <style>
        body { font-family: Arial, sans-serif; background: #f3f4f6; padding: 40px; }
        .container { max-width: 400px; margin: 0 auto; background: #fff; padding: 24px; border-radius: 8px; box-shadow: 0 2px 6px rgba(0,0,0,0.1); }
        h1 { text-align: center; margin-bottom: 24px; }
        label { display: block; margin-bottom: 8px; font-weight: bold; }
        input[type="password"] { width: 100%; padding: 10px; margin-bottom: 16px; border: 1px solid #cbd5f5; border-radius: 4px; box-sizing: border-box; }
        button { width: 100%; padding: 10px; background: #2563eb; color: #fff; border: none; border-radius: 4px; font-weight: bold; cursor: pointer; }
        button:hover { background: #1d4ed8; }
        .errors { margin-bottom: 16px; }
        .errors li { background: #fee2e2; color: #b91c1c; padding: 8px; border-radius: 4px; margin-bottom: 6px; list-style: none; }
    </style>
</head>
<body>
    <div class="container">
        <h1>设置新密码</h1>

        <?php if ($errors): ?>
            <ul class="errors">
                <?php foreach ($errors as $error): ?>
                    <li><?= htmlspecialchars($error) ?></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <form method="post" action="">
            <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">

            <label for="password">新密码</label>
            <input type="password" id="password" name="password" required>

            <label for="password_confirmation">确认新密码</label>
            <input type="password" id="password_confirmation" name="password_confirmation" required>

            <button type="submit">确认重置</button>
        </form>
    </div>
</body>
</html>
