<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/../src/functions.php';

$requestedUri = $_SERVER['REQUEST_URI'] ?? '/';
$basePath = parse_url($requestedUri, PHP_URL_PATH);
if (!is_string($basePath) || $basePath === '') {
    $basePath = '/';
}

if (is_installed()) {
    header('Location: /admin/login');
    exit;
}

$allowedSteps = ['admin', 'preferences', 'complete'];
$step = $_GET['step'] ?? 'admin';
if (!is_string($step) || !in_array($step, $allowedSteps, true)) {
    $step = 'admin';
}

$successMessage = $_SESSION['installer_success'] ?? null;
if ($successMessage !== null) {
    unset($_SESSION['installer_success']);
}

$errorMessage = $_SESSION['installer_error'] ?? null;
if ($errorMessage !== null) {
    unset($_SESSION['installer_error']);
}

$adminCache = get_admin_session();
$preferencesCache = get_preferences_session();

if ($step === 'preferences' && $adminCache === null) {
    header('Location: ' . $basePath . '?step=admin');
    exit;
}

if ($step === 'complete') {
    if ($adminCache === null) {
        header('Location: ' . $basePath . '?step=admin');
        exit;
    }

    if ($preferencesCache === null) {
        header('Location: ' . $basePath . '?step=preferences');
        exit;
    }
}

$adminFormState = [
    'values' => [
        'nickname' => $adminCache['nickname'] ?? '',
        'email' => $adminCache['email'] ?? '',
    ],
    'errors' => [],
    'password' => '',
    'password_confirmation' => '',
];

$preferencesFormState = [
    'values' => [
        'system_name' => $preferencesCache['system_name'] ?? '',
        'icp' => $preferencesCache['icp'] ?? '',
        'theme_color' => $preferencesCache['theme_color'] ?? '#2563eb',
        'logo_path' => $preferencesCache['logo_path'] ?? null,
    ],
    'errors' => [],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($step === 'admin') {
        $adminFormState = collect_admin_form_state($_POST);

        if (empty($adminFormState['errors'])) {
            $adminData = [
                'nickname' => $adminFormState['values']['nickname'],
                'email' => $adminFormState['values']['email'],
                'password_hash' => password_hash($adminFormState['password'], PASSWORD_DEFAULT),
                'stored_at' => date('c'),
            ];

            store_admin_session($adminData);
            $_SESSION['installer_success'] = '管理员信息已保存，请继续配置系统偏好。';
            header('Location: ' . $basePath . '?step=preferences');
            exit;
        }
    } elseif ($step === 'preferences') {
        $preferencesFormState = collect_preferences_form_state($_POST, $preferencesCache ?? []);

        if (empty($preferencesFormState['errors'])) {
            try {
                $logoResult = process_logo_upload($_FILES['logo'] ?? null);
            } catch (Throwable $exception) {
                $logoResult = ['path' => null, 'error' => $exception->getMessage()];
            }

            if (!empty($logoResult['error'])) {
                $preferencesFormState['errors']['logo'][] = $logoResult['error'];
            } elseif ($logoResult['path'] !== null) {
                $oldLogoPath = $preferencesCache['logo_path'] ?? null;
                if ($oldLogoPath !== null && $oldLogoPath !== $logoResult['path']) {
                    delete_uploaded_logo($oldLogoPath);
                }
                $preferencesFormState['values']['logo_path'] = $logoResult['path'];
            }

            if (empty($preferencesFormState['errors'])) {
                $preferencesToStore = $preferencesFormState['values'];
                $preferencesToStore['stored_at'] = date('c');
                store_preferences_session($preferencesToStore);
                $_SESSION['installer_success'] = '系统偏好设置已保存，请执行最终安装。';
                header('Location: ' . $basePath . '?step=complete');
                exit;
            }
        }
    } elseif ($step === 'complete') {
        if ($adminCache === null) {
            header('Location: ' . $basePath . '?step=admin');
            exit;
        }
        if ($preferencesCache === null) {
            header('Location: ' . $basePath . '?step=preferences');
            exit;
        }

        $result = finalize_installation($adminCache, $preferencesCache);
        if ($result['success']) {
            clear_installer_cache();
            $_SESSION['installer_success'] = $result['message'];
            header('Location: /admin/login');
            exit;
        }

        $_SESSION['installer_error'] = $result['message'];
        header('Location: ' . $basePath . '?step=complete');
        exit;
    }
}

$canAccessPreferences = $adminCache !== null;
$canAccessComplete = $adminCache !== null && $preferencesCache !== null;
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>B4 安装向导 · 系统偏好与完成</title>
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
            max-width: 820px;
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

        .steps {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 32px;
        }

        .step {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            padding: 10px 18px;
            border-radius: 12px;
            background: rgba(79, 70, 229, 0.08);
            color: #4338ca;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.2s ease;
        }

        .step:hover {
            background: rgba(79, 70, 229, 0.16);
            transform: translateY(-1px);
        }

        .step-index {
            width: 26px;
            height: 26px;
            border-radius: 50%;
            background: rgba(99, 102, 241, 0.15);
            color: #4338ca;
            font-size: 14px;
            display: grid;
            place-items: center;
        }

        .step.is-active {
            background: linear-gradient(135deg, #2563eb, #4f46e5);
            color: #ffffff;
            box-shadow: 0 12px 28px rgba(79, 70, 229, 0.25);
        }

        .step.is-active .step-index {
            background: rgba(255, 255, 255, 0.2);
            color: #ffffff;
        }

        .step.is-disabled {
            opacity: 0.5;
            cursor: not-allowed;
            pointer-events: none;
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

        .field input[type="text"],
        .field input[type="email"],
        .field input[type="password"],
        .field input[type="color"] {
            width: 100%;
            padding: 14px 16px;
            border: 1px solid #d0d7e2;
            border-radius: 10px;
            font-size: 16px;
            background: rgba(255, 255, 255, 0.92);
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
        }

        .field input[type="file"] {
            display: block;
            width: 100%;
            font-size: 16px;
        }

        .field input:focus {
            outline: none;
            border-color: #2563eb;
            box-shadow: 0 0 0 4px rgba(37, 99, 235, 0.15);
        }

        .field.has-error input,
        .field.has-error input[type="color"],
        .field.has-error input[type="file"] {
            border-color: #e11d48;
            box-shadow: 0 0 0 4px rgba(225, 29, 72, 0.08);
        }

        .field small {
            display: block;
            margin-top: 8px;
            color: #64748b;
            font-size: 13px;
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

        .alert.notice {
            background: #eff6ff;
            color: #1d4ed8;
            border: 1px solid rgba(37, 99, 235, 0.18);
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

        .summary-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
        }

        .color-preview {
            display: inline-flex;
            align-items: center;
            gap: 10px;
        }

        .color-dot {
            width: 22px;
            height: 22px;
            border-radius: 50%;
            border: 2px solid rgba(15, 23, 42, 0.1);
            box-shadow: inset 0 0 6px rgba(15, 23, 42, 0.15);
        }

        .logo-preview {
            max-width: 180px;
            border-radius: 12px;
            border: 1px solid rgba(148, 163, 184, 0.35);
            padding: 10px;
            background: rgba(248, 250, 252, 0.8);
        }

        .final-callout {
            margin-top: 24px;
            background: rgba(34, 197, 94, 0.08);
            border: 1px solid rgba(34, 197, 94, 0.24);
            border-radius: 14px;
            padding: 18px 20px;
            color: #166534;
            line-height: 1.6;
        }

        @media (max-width: 640px) {
            .card {
                padding: 24px;
            }

            .page-title {
                font-size: 26px;
            }

            .steps {
                gap: 8px;
            }

            .step {
                padding: 8px 14px;
            }
        }
    </style>
</head>
<body>
<div class="container">
    <header>
        <h1 class="page-title">B4 安装向导 · 系统偏好与完成</h1>
        <p class="page-subtitle">请完成管理员信息填写、系统偏好设置，并执行最终安装。安装完成后，向导将自动禁用并跳转至后台登录。</p>
    </header>

    <nav class="steps">
        <?php $adminStepClass = $step === 'admin' ? 'step is-active' : 'step'; ?>
        <a class="<?php echo $adminStepClass; ?>" href="<?php echo sanitize($basePath); ?>?step=admin">
            <span class="step-index">1</span>
            <span>管理员配置</span>
        </a>

        <?php $preferencesStepClass = 'step' . ($step === 'preferences' ? ' is-active' : '') . (!$canAccessPreferences ? ' is-disabled' : ''); ?>
        <a class="<?php echo $preferencesStepClass; ?>" <?php if ($canAccessPreferences): ?>href="<?php echo sanitize($basePath); ?>?step=preferences"<?php else: ?>href="#" aria-disabled="true"<?php endif; ?>>
            <span class="step-index">2</span>
            <span>系统偏好</span>
        </a>

        <?php $completeStepClass = 'step' . ($step === 'complete' ? ' is-active' : '') . (!$canAccessComplete ? ' is-disabled' : ''); ?>
        <a class="<?php echo $completeStepClass; ?>" <?php if ($canAccessComplete): ?>href="<?php echo sanitize($basePath); ?>?step=complete"<?php else: ?>href="#" aria-disabled="true"<?php endif; ?>>
            <span class="step-index">3</span>
            <span>完成安装</span>
        </a>
    </nav>

    <?php if ($errorMessage): ?>
        <div class="alert error">
            <div>
                <strong>操作失败</strong>
                <span><?php echo sanitize($errorMessage); ?></span>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($successMessage): ?>
        <div class="alert success">
            <div>
                <strong>操作成功</strong>
                <span><?php echo sanitize($successMessage); ?></span>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($step === 'admin'): ?>
        <form class="card" method="post" novalidate>
            <section class="requirements">
                <h2>密码强度要求</h2>
                <ul>
                    <li>长度不少于 12 个字符</li>
                    <li>必须包含大写字母、小写字母、数字与符号</li>
                    <li>避免使用常见词汇或个人信息</li>
                </ul>
            </section>

            <div class="field <?php echo !empty($adminFormState['errors']['nickname']) ? 'has-error' : ''; ?>">
                <label for="nickname">昵称</label>
                <input
                    type="text"
                    id="nickname"
                    name="nickname"
                    value="<?php echo sanitize($adminFormState['values']['nickname']); ?>"
                    autocomplete="name"
                    required
                >
                <?php if (!empty($adminFormState['errors']['nickname'])): ?>
                    <ul class="error-list">
                        <?php foreach ($adminFormState['errors']['nickname'] as $error): ?>
                            <li><?php echo sanitize($error); ?></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>

            <div class="field <?php echo !empty($adminFormState['errors']['email']) ? 'has-error' : ''; ?>">
                <label for="email">邮箱</label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    value="<?php echo sanitize($adminFormState['values']['email']); ?>"
                    autocomplete="email"
                    required
                >
                <?php if (!empty($adminFormState['errors']['email'])): ?>
                    <ul class="error-list">
                        <?php foreach ($adminFormState['errors']['email'] as $error): ?>
                            <li><?php echo sanitize($error); ?></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>

            <div class="field <?php echo !empty($adminFormState['errors']['password']) ? 'has-error' : ''; ?>">
                <label for="password">密码</label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    autocomplete="new-password"
                    required
                >
                <?php if (!empty($adminFormState['errors']['password'])): ?>
                    <ul class="error-list">
                        <?php foreach ($adminFormState['errors']['password'] as $error): ?>
                            <li><?php echo sanitize($error); ?></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>

            <div class="field <?php echo !empty($adminFormState['errors']['password_confirmation']) ? 'has-error' : ''; ?>">
                <label for="password_confirmation">确认密码</label>
                <input
                    type="password"
                    id="password_confirmation"
                    name="password_confirmation"
                    autocomplete="new-password"
                    required
                >
                <?php if (!empty($adminFormState['errors']['password_confirmation'])): ?>
                    <ul class="error-list">
                        <?php foreach ($adminFormState['errors']['password_confirmation'] as $error): ?>
                            <li><?php echo sanitize($error); ?></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>

            <button type="submit" class="submit-button">保存管理员信息并继续</button>
        </form>

        <?php if ($adminCache): ?>
            <section class="card summary">
                <h2>已缓存的管理员信息</h2>
                <p>以下数据保存在当前会话中，可在最终安装时写入目标存储。</p>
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
    <?php elseif ($step === 'preferences'): ?>
        <form class="card" method="post" enctype="multipart/form-data" novalidate>
            <div class="field <?php echo !empty($preferencesFormState['errors']['system_name']) ? 'has-error' : ''; ?>">
                <label for="system_name">系统名称</label>
                <input
                    type="text"
                    id="system_name"
                    name="system_name"
                    value="<?php echo sanitize($preferencesFormState['values']['system_name']); ?>"
                    required
                >
                <?php if (!empty($preferencesFormState['errors']['system_name'])): ?>
                    <ul class="error-list">
                        <?php foreach ($preferencesFormState['errors']['system_name'] as $error): ?>
                            <li><?php echo sanitize($error); ?></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>

            <div class="field <?php echo !empty($preferencesFormState['errors']['logo']) ? 'has-error' : ''; ?>">
                <label for="logo">LOGO 上传</label>
                <input type="file" id="logo" name="logo" accept="image/*">
                <small>建议使用 PNG 或 SVG 格式，文件体积需小于 400KB。</small>
                <?php if (!empty($preferencesFormState['errors']['logo'])): ?>
                    <ul class="error-list">
                        <?php foreach ($preferencesFormState['errors']['logo'] as $error): ?>
                            <li><?php echo sanitize($error); ?></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>

            <div class="field <?php echo !empty($preferencesFormState['errors']['icp']) ? 'has-error' : ''; ?>">
                <label for="icp">备案号</label>
                <input
                    type="text"
                    id="icp"
                    name="icp"
                    value="<?php echo sanitize($preferencesFormState['values']['icp']); ?>"
                    placeholder="选填，例如：粤ICP备12345678号"
                >
                <?php if (!empty($preferencesFormState['errors']['icp'])): ?>
                    <ul class="error-list">
                        <?php foreach ($preferencesFormState['errors']['icp'] as $error): ?>
                            <li><?php echo sanitize($error); ?></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>

            <div class="field <?php echo !empty($preferencesFormState['errors']['theme_color']) ? 'has-error' : ''; ?>">
                <label for="theme_color">主题色</label>
                <input
                    type="color"
                    id="theme_color"
                    name="theme_color"
                    value="<?php echo sanitize($preferencesFormState['values']['theme_color']); ?>"
                    required
                >
                <small>将用于后台主题主色调，需为 6 位十六进制颜色值。</small>
                <?php if (!empty($preferencesFormState['errors']['theme_color'])): ?>
                    <ul class="error-list">
                        <?php foreach ($preferencesFormState['errors']['theme_color'] as $error): ?>
                            <li><?php echo sanitize($error); ?></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>

            <button type="submit" class="submit-button">保存系统偏好并继续</button>
        </form>

        <?php if ($preferencesCache): ?>
            <section class="card summary">
                <h2>当前偏好设置</h2>
                <div class="summary-grid">
                    <div>
                        <dl>
                            <dt>系统名称</dt>
                            <dd><?php echo sanitize($preferencesCache['system_name']); ?></dd>

                            <dt>备案号</dt>
                            <dd><?php echo $preferencesCache['icp'] !== '' ? sanitize($preferencesCache['icp']) : '未填写'; ?></dd>
                        </dl>
                    </div>
                    <div>
                        <dl>
                            <dt>主题色</dt>
                            <dd>
                                <span class="color-preview">
                                    <span class="color-dot" style="background: <?php echo sanitize($preferencesCache['theme_color']); ?>"></span>
                                    <span><?php echo sanitize($preferencesCache['theme_color']); ?></span>
                                </span>
                            </dd>

                            <dt>保存时间</dt>
                            <dd><?php echo sanitize($preferencesCache['stored_at']); ?></dd>
                        </dl>
                    </div>
                </div>

                <?php if (!empty($preferencesCache['logo_path'])): ?>
                    <dl>
                        <dt>LOGO 预览</dt>
                        <dd>
                            <img class="logo-preview" src="/<?php echo sanitize($preferencesCache['logo_path']); ?>" alt="系统 LOGO">
                        </dd>
                    </dl>
                <?php endif; ?>
            </section>
        <?php endif; ?>
    <?php elseif ($step === 'complete' && $adminCache && $preferencesCache): ?>
        <section class="card summary">
            <h2>安装摘要</h2>
            <p>确认以下信息无误后，将执行数据迁移、写入系统配置并生成管理员账号。</p>

            <div class="summary-grid">
                <div>
                    <h3>管理员信息</h3>
                    <dl>
                        <dt>昵称</dt>
                        <dd><?php echo sanitize($adminCache['nickname']); ?></dd>

                        <dt>邮箱</dt>
                        <dd><?php echo sanitize($adminCache['email']); ?></dd>
                    </dl>
                </div>
                <div>
                    <h3>系统偏好</h3>
                    <dl>
                        <dt>系统名称</dt>
                        <dd><?php echo sanitize($preferencesCache['system_name']); ?></dd>

                        <dt>主题色</dt>
                        <dd>
                            <span class="color-preview">
                                <span class="color-dot" style="background: <?php echo sanitize($preferencesCache['theme_color']); ?>"></span>
                                <span><?php echo sanitize($preferencesCache['theme_color']); ?></span>
                            </span>
                        </dd>
                    </dl>
                </div>
            </div>

            <dl>
                <dt>备案号</dt>
                <dd><?php echo $preferencesCache['icp'] !== '' ? sanitize($preferencesCache['icp']) : '未填写'; ?></dd>

                <?php if (!empty($preferencesCache['logo_path'])): ?>
                    <dt>LOGO</dt>
                    <dd>
                        <img class="logo-preview" src="/<?php echo sanitize($preferencesCache['logo_path']); ?>" alt="系统 LOGO">
                    </dd>
                <?php endif; ?>
            </dl>

            <div class="final-callout">
                <strong>即将执行的操作</strong>
                <ul>
                    <li>初始化基础数据结构（模拟迁移）</li>
                    <li>写入系统配置与偏好设置文件</li>
                    <li>生成管理员账号记录</li>
                    <li>创建安装完成标记并禁用向导</li>
                </ul>
                <p>点击下方按钮后，页面将跳转至后台登录入口。</p>
            </div>
        </section>

        <form class="card" method="post">
            <input type="hidden" name="action" value="finalize">
            <button type="submit" class="submit-button">执行迁移并完成安装</button>
        </form>
    <?php endif; ?>
</div>
</body>
</html>
