<?php
declare(strict_types=1);

session_start();

if (!isset($_SESSION['db_config']) || !is_array($_SESSION['db_config'])) {
    header('Location: index.php');
    exit;
}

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
    <title>安装向导 - 下一步</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
</head>
<body class="bg-gray-100 min-h-screen">
<div class="min-h-screen flex items-center justify-center py-12 px-4 sm:px-6 lg:px-8">
    <div class="max-w-lg w-full bg-white rounded-2xl shadow-xl p-10 space-y-6 text-center">
        <h1 class="text-3xl font-bold text-gray-900">安装流程下一步</h1>
        <p class="text-gray-600">此页面为后续安装步骤的占位示例。您可以在此基础上继续完成剩余的配置流程。</p>
        <a href="index.php"
           class="inline-flex items-center justify-center px-4 py-2 border border-transparent text-base font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700">返回数据库配置</a>
    </div>
</div>
</body>
</html>
