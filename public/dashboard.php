<?php

declare(strict_types=1);

use App\Repositories\UserRepository;
use App\Support\Flash;
use App\Support\UrlGenerator;

require __DIR__ . '/../src/bootstrap.php';

if (!isset($_SESSION['user_id'])) {
    Flash::add('error', '请先登录。');
    header('Location: ' . UrlGenerator::route('index.php'));
    exit;
}

$userRepository = new UserRepository();
$user = $userRepository->findById((int) $_SESSION['user_id']);

if ($user === null) {
    session_unset();
    session_regenerate_id(true);
    Flash::add('error', '未找到用户。');
    header('Location: ' . UrlGenerator::route('index.php'));
    exit;
}

$messages = Flash::consume();

?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <title>控制台</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <style>
        body { font-family: Arial, sans-serif; background: #f3f4f6; padding: 40px; }
        .container { max-width: 500px; margin: 0 auto; background: #fff; padding: 24px; border-radius: 8px; box-shadow: 0 2px 6px rgba(0,0,0,0.1); }
        h1 { margin-bottom: 16px; }
        .messages { margin-bottom: 16px; }
        .message { padding: 10px; border-radius: 4px; margin-bottom: 8px; }
        .message.error { background: #fee2e2; color: #b91c1c; }
        .message.success { background: #dcfce7; color: #166534; }
        .actions { margin-top: 16px; display: flex; flex-direction: column; gap: 8px; }
        .actions a { color: #2563eb; text-decoration: none; font-weight: bold; }
        .actions a:hover { text-decoration: underline; }

</head>
<body>
    <div class="container">
        <h1>欢迎，<?= htmlspecialchars($user['email']) ?></h1>

        <?php if ($messages): ?>
            <div class="messages">
                <?php foreach ($messages as $message): ?>
                    <div class="message <?= htmlspecialchars($message['type']) ?>">
                        <?= htmlspecialchars($message['message']) ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <p>您已成功登录。默认测试账户：<code>user@example.com</code> / <code>Password123!</code></p>

        <div class="actions">
        <a href="<?= htmlspecialchars(UrlGenerator::route('api_excel.php')) ?>">API Excel 导入导出</a>
        <a href="<?= htmlspecialchars(UrlGenerator::route('logout.php')) ?>">退出登录</a>
        </div>

</body>
</html>
