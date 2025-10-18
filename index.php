<?php
declare(strict_types=1);

session_start();

/**
 * 简单的 HTML 转义函数
 */
function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

$fields = [
    'host' => '',
    'port' => '3306',
    'database' => '',
    'user' => '',
    'password' => '',
];

$errors = [];
$generalError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fields['host'] = trim($_POST['host'] ?? '');
    $fields['port'] = trim($_POST['port'] ?? '3306');
    $fields['database'] = trim($_POST['database'] ?? '');
    $fields['user'] = trim($_POST['user'] ?? '');
    $fields['password'] = $_POST['password'] ?? '';

    if ($fields['host'] === '') {
        $errors['host'] = '请输入数据库主机地址。';
    }

    if ($fields['port'] === '') {
        $errors['port'] = '请输入数据库端口。';
    } elseif (!ctype_digit($fields['port'])) {
        $errors['port'] = '端口必须为数字。';
    } else {
        $port = (int) $fields['port'];
        if ($port < 1 || $port > 65535) {
            $errors['port'] = '端口需在 1 至 65535 之间。';
        }
    }

    if ($fields['database'] === '') {
        $errors['database'] = '请输入数据库名称。';
    }

    if ($fields['user'] === '') {
        $errors['user'] = '请输入数据库用户名。';
    }

    if (empty($errors)) {
        $port = (int) $fields['port'];
        $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $fields['host'], $port, $fields['database']);

        try {
            $pdo = new PDO($dsn, $fields['user'], $fields['password'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_TIMEOUT => 5,
            ]);

            // 连接成功后将配置写入 session
            $_SESSION['db_config'] = [
                'host' => $fields['host'],
                'port' => $port,
                'database' => $fields['database'],
                'user' => $fields['user'],
                'password' => $fields['password'],
            ];

            header('Location: install_step2.php');
            exit;
        } catch (PDOException $exception) {
            $generalError = '数据库连接失败：' . $exception->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>安装向导 - 数据库配置</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
</head>
<body class="bg-gray-100 min-h-screen">
<div class="min-h-screen flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
    <div class="max-w-xl w-full space-y-8 bg-white rounded-2xl shadow-xl p-10">
        <div class="text-center">
            <h1 class="text-3xl font-bold text-gray-900">安装向导 - 数据库配置</h1>
            <p class="mt-2 text-sm text-gray-500">请填写数据库连接信息，我们会在下一步继续安装流程。</p>
        </div>

        <?php if ($generalError !== ''): ?>
            <div class="rounded-md bg-red-50 border border-red-200 p-4 text-red-700">
                <?php echo e($generalError); ?>
            </div>
        <?php endif; ?>

        <form id="db-install-form" method="post" novalidate>
            <div class="grid grid-cols-1 gap-6">
                <?php $hostError = $errors['host'] ?? ''; ?>
                <div>
                    <label for="host" class="block text-sm font-medium text-gray-700">数据库主机</label>
                    <input id="host" name="host" type="text" value="<?php echo e($fields['host']); ?>"
                           class="mt-1 block w-full rounded-md border <?php echo $hostError ? 'border-red-400 focus:border-red-500 focus:ring-red-500' : 'border-gray-300 focus:border-blue-500 focus:ring-blue-500'; ?> shadow-sm py-2 px-3"
                           placeholder="例如：127.0.0.1" required>
                    <p class="mt-2 text-sm text-red-600 <?php echo $hostError === '' ? 'hidden' : ''; ?>" data-error="host">
                        <?php echo $hostError !== '' ? e($hostError) : ''; ?>
                    </p>
                </div>

                <?php $portError = $errors['port'] ?? ''; ?>
                <div>
                    <label for="port" class="block text-sm font-medium text-gray-700">数据库端口</label>
                    <input id="port" name="port" type="text" value="<?php echo e($fields['port']); ?>"
                           class="mt-1 block w-full rounded-md border <?php echo $portError ? 'border-red-400 focus:border-red-500 focus:ring-red-500' : 'border-gray-300 focus:border-blue-500 focus:ring-blue-500'; ?> shadow-sm py-2 px-3"
                           placeholder="默认为 3306" inputmode="numeric" required>
                    <p class="mt-2 text-sm text-red-600 <?php echo $portError === '' ? 'hidden' : ''; ?>" data-error="port">
                        <?php echo $portError !== '' ? e($portError) : ''; ?>
                    </p>
                </div>

                <?php $databaseError = $errors['database'] ?? ''; ?>
                <div>
                    <label for="database" class="block text-sm font-medium text-gray-700">数据库名称</label>
                    <input id="database" name="database" type="text" value="<?php echo e($fields['database']); ?>"
                           class="mt-1 block w-full rounded-md border <?php echo $databaseError ? 'border-red-400 focus:border-red-500 focus:ring-red-500' : 'border-gray-300 focus:border-blue-500 focus:ring-blue-500'; ?> shadow-sm py-2 px-3"
                           placeholder="例如：app_db" required>
                    <p class="mt-2 text-sm text-red-600 <?php echo $databaseError === '' ? 'hidden' : ''; ?>" data-error="database">
                        <?php echo $databaseError !== '' ? e($databaseError) : ''; ?>
                    </p>
                </div>

                <?php $userError = $errors['user'] ?? ''; ?>
                <div>
                    <label for="user" class="block text-sm font-medium text-gray-700">数据库用户名</label>
                    <input id="user" name="user" type="text" value="<?php echo e($fields['user']); ?>"
                           class="mt-1 block w-full rounded-md border <?php echo $userError ? 'border-red-400 focus:border-red-500 focus:ring-red-500' : 'border-gray-300 focus:border-blue-500 focus:ring-blue-500'; ?> shadow-sm py-2 px-3"
                           placeholder="请输入用户名" required>
                    <p class="mt-2 text-sm text-red-600 <?php echo $userError === '' ? 'hidden' : ''; ?>" data-error="user">
                        <?php echo $userError !== '' ? e($userError) : ''; ?>
                    </p>
                </div>

                <?php $passwordError = $errors['password'] ?? ''; ?>
                <div>
                    <label for="password" class="block text-sm font-medium text-gray-700">数据库密码</label>
                    <input id="password" name="password" type="password"
                           class="mt-1 block w-full rounded-md border <?php echo $passwordError ? 'border-red-400 focus:border-red-500 focus:ring-red-500' : 'border-gray-300 focus:border-blue-500 focus:ring-blue-500'; ?> shadow-sm py-2 px-3"
                           placeholder="请输入密码">
                    <p class="mt-2 text-sm text-red-600 <?php echo $passwordError === '' ? 'hidden' : ''; ?>" data-error="password">
                        <?php echo $passwordError !== '' ? e($passwordError) : ''; ?>
                    </p>
                </div>
            </div>

            <div class="pt-6">
                <button type="submit"
                        class="w-full flex justify-center py-3 px-4 border border-transparent rounded-md shadow-sm text-base font-medium text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                    测试连接并继续
                </button>
            </div>
        </form>
    </div>
</div>

<script src="assets/js/form-validation.js"></script>
</body>
</html>
