<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../src/functions.php';

$formState = [
    'values' => [
        'nickname' => '',
        'email' => '',
    ],
    'errors' => [],
    'password' => '',
    'password_confirmation' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formState = collect_admin_form_state($_POST);

    if (empty($formState['errors'])) {
        $adminData = [
            'nickname' => $formState['values']['nickname'],
            'email' => $formState['values']['email'],
            'password_hash' => password_hash($formState['password'], PASSWORD_DEFAULT),
            'stored_at' => date('c'),
        ];

        store_admin_session($adminData);
        $_SESSION['installer_success'] = '管理员账号已准备好写入数据库。';

        $redirectPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
        if (!is_string($redirectPath) || $redirectPath === '') {
            $redirectPath = '/';
        }

        header('Location: ' . $redirectPath);
        exit;
    }
}

$successMessage = $_SESSION['installer_success'] ?? null;
if ($successMessage !== null) {
    unset($_SESSION['installer_success']);
}

$adminCache = get_admin_session();
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>B3 安装向导 · 管理员创建</title>
    <style>
        :root {
            color-scheme: light;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: "Segoe UI", -apple-system, BlinkMacSystemFont, "PingFang SC", "Hiragino Sans GB", "Microsoft YaHei", sans-serif;
            background: radial-gradient(circle at 20% 20%, #f0f4ff 0%, #f9fafc 60%, #f3f4f7 100%);
            color: #1f2933;
            min-height: 100vh;
        }

        .container {
            max-width: 720px;
            margin: 48px auto 80px;
            padding: 0 24px;
        }

        .page-title {
            font-size: 32px;
            margin-bottom: 12px;
            letter-spacing: 0.04em;
        }

        .page-subtitle {
            margin: 0 0 28px;
            color: #52606d;
            line-height: 1.6;
        }

        .card {
            background: #ffffff;
            border-radius: 18px;
            box-shadow: 0 24px 60px rgba(15, 23, 42, 0.08);
            padding: 32px 36px;
            margin-bottom: 32px;
        }

        form.card {
            margin-bottom: 36px;
        }

        .field {
            margin-bottom: 22px;
        }

        .field label {
            display: block;
            font-weight: 600;
            margin-bottom: 10px;
            color: #344054;
            letter-spacing: 0.02em;
        }

        .field input {
            width: 100%;
            padding: 14px 16px;
            border: 1px solid #d0d7e2;
            border-radius: 10px;
            font-size: 16px;
            background: rgba(255, 255, 255, 0.9);
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
        }

        .field input:focus {
            outline: none;
            border-color: #2563eb;
            box-shadow: 0 0 0 4px rgba(37, 99, 235, 0.15);
        }

        .field.has-error input {
            border-color: #e11d48;
            box-shadow: 0 0 0 4px rgba(225, 29, 72, 0.08);
        }

        .error-list {
            margin: 10px 0 0;
            padding-left: 20px;
            color: #e11d48;
            font-size: 14px;
            line-height: 1.5;
        }

        .error-list li {
            margin-bottom: 4px;
        }

        .alert {
            border-radius: 12px;
            padding: 16px 20px;
            margin-bottom: 24px;
            font-size: 15px;
            line-height: 1.6;
            display: flex;
            gap: 12px;
            align-items: flex-start;
        }

        .alert strong {
            display: block;
            font-weight: 700;
            margin-bottom: 4px;
        }

        .alert.error {
            background: #fef2f2;
            color: #b91c1c;
            border: 1px solid rgba(220, 38, 38, 0.1);
        }

        .alert.success {
            background: #ecfdf5;
            color: #047857;
            border: 1px solid rgba(5, 150, 105, 0.18);
        }

        .requirements {
            background: rgba(37, 99, 235, 0.06);
            border: 1px dashed rgba(37, 99, 235, 0.25);
            border-radius: 12px;
            padding: 16px 18px;
            margin: 0 0 24px;
            color: #1d4ed8;
        }

        .requirements h2 {
            font-size: 16px;
            font-weight: 600;
            margin: 0 0 8px;
        }

        .requirements ul {
            margin: 0;
            padding-left: 20px;
            line-height: 1.6;
        }

        .submit-button {
            width: 100%;
            border: none;
            border-radius: 12px;
            background: linear-gradient(135deg, #2563eb, #4f46e5);
            color: #ffffff;
            font-size: 17px;
            font-weight: 600;
            padding: 14px 18px;
            cursor: pointer;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .submit-button:hover {
            transform: translateY(-1px);
            box-shadow: 0 18px 32px rgba(79, 70, 229, 0.2);
        }

        .submit-button:active {
            transform: translateY(0);
            box-shadow: 0 8px 18px rgba(79, 70, 229, 0.18);
        }

        .summary dl {
            margin: 0;
        }

        .summary dt {
            font-weight: 600;
            color: #334155;
            margin-top: 12px;
            letter-spacing: 0.01em;
        }

        .summary dd {
            margin: 4px 0 10px;
            color: #475569;
            word-break: break-all;
        }

        code {
            background: rgba(15, 23, 42, 0.05);
            padding: 2px 6px;
            border-radius: 6px;
            font-size: 85%;
        }

        @media (max-width: 640px) {
            .card {
                padding: 24px;
            }

            .page-title {
                font-size: 26px;
            }
        }
    </style>
</head>
<body>
<div class="container">
    <header>
        <h1 class="page-title">B3 安装向导 · 管理员创建</h1>
        <p class="page-subtitle">请填写管理员基础信息。系统会在本地会话中缓存结果，以便下一步写入数据库。</p>
    </header>

    <?php if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($formState['errors'])): ?>
        <div class="alert error">
            <div>
                <strong>提交失败</strong>
                <span>请检查表单中的提示，确保所有信息符合要求后再次提交。</span>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($successMessage): ?>
        <div class="alert success">
            <div>
                <strong>保存成功</strong>
                <span><?php echo sanitize($successMessage); ?></span>
            </div>
        </div>
    <?php endif; ?>

    <form class="card" method="post" novalidate>
        <section class="requirements">
            <h2>密码强度要求</h2>
            <ul>
                <li>长度不少于 12 个字符</li>
                <li>必须包含大写字母、小写字母、数字与符号</li>
                <li>避免使用常见词汇或个人信息</li>
            </ul>
        </section>

        <div class="field <?php echo !empty($formState['errors']['nickname']) ? 'has-error' : ''; ?>">
            <label for="nickname">昵称</label>
            <input
                type="text"
                id="nickname"
                name="nickname"
                value="<?php echo sanitize($formState['values']['nickname']); ?>"
                autocomplete="name"
                required
            >
            <?php if (!empty($formState['errors']['nickname'])): ?>
                <ul class="error-list">
                    <?php foreach ($formState['errors']['nickname'] as $error): ?>
                        <li><?php echo sanitize($error); ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>

        <div class="field <?php echo !empty($formState['errors']['email']) ? 'has-error' : ''; ?>">
            <label for="email">邮箱</label>
            <input
                type="email"
                id="email"
                name="email"
                value="<?php echo sanitize($formState['values']['email']); ?>"
                autocomplete="email"
                required
            >
            <?php if (!empty($formState['errors']['email'])): ?>
                <ul class="error-list">
                    <?php foreach ($formState['errors']['email'] as $error): ?>
                        <li><?php echo sanitize($error); ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>

        <div class="field <?php echo !empty($formState['errors']['password']) ? 'has-error' : ''; ?>">
            <label for="password">密码</label>
            <input
                type="password"
                id="password"
                name="password"
                autocomplete="new-password"
                required
            >
            <?php if (!empty($formState['errors']['password'])): ?>
                <ul class="error-list">
                    <?php foreach ($formState['errors']['password'] as $error): ?>
                        <li><?php echo sanitize($error); ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>

        <div class="field <?php echo !empty($formState['errors']['password_confirmation']) ? 'has-error' : ''; ?>">
            <label for="password_confirmation">确认密码</label>
            <input
                type="password"
                id="password_confirmation"
                name="password_confirmation"
                autocomplete="new-password"
                required
            >
            <?php if (!empty($formState['errors']['password_confirmation'])): ?>
                <ul class="error-list">
                    <?php foreach ($formState['errors']['password_confirmation'] as $error): ?>
                        <li><?php echo sanitize($error); ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>

        <button type="submit" class="submit-button">保存管理员信息</button>
    </form>

    <?php if ($adminCache): ?>
        <section class="card summary">
            <h2>待写入的管理员信息</h2>
            <p>以下数据已缓存至当前会话，可用于后续数据表写入。</p>
            <dl>
                <dt>昵称</dt>
                <dd><?php echo sanitize($adminCache['nickname']); ?></dd>

                <dt>邮箱</dt>
                <dd><?php echo sanitize($adminCache['email']); ?></dd>

                <dt>密码哈希</dt>
                <dd><code><?php echo sanitize($adminCache['password_hash']); ?></code></dd>

                <dt>缓存时间</dt>
                <dd><?php echo sanitize($adminCache['stored_at']); ?></dd>
            </dl>
        </section>
    <?php endif; ?>
</div>
</body>
</html>
