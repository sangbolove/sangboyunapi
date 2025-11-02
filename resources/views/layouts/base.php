<?php
$pageTitle = $pageTitle ?? 'A3 Demo';
$meta = isset($meta) ? array_merge([
    'description' => 'A3 Tailwind CSS demonstration layout rendered with native PHP.',
    'brand' => 'A3 Demo',
], $meta) : [
    'description' => 'A3 Tailwind CSS demonstration layout rendered with native PHP.',
    'brand' => 'A3 Demo',
];
$navigation = $navigation ?? [
    ['label' => '首页', 'url' => '/'],
];
$content = $content ?? '';
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="<?= htmlspecialchars($meta['description'], ENT_QUOTES, 'UTF-8') ?>">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="stylesheet" href="/assets/css/tailwind.min.css">
</head>
<body class="bg-gray-50 text-gray-900">
    <div class="flex min-h-screen flex-col">
        <header class="bg-white shadow">
            <div class="mx-auto flex max-w-6xl items-center justify-between px-4 py-6 sm:px-6 lg:px-8">
                <a class="text-xl font-semibold text-gray-900" href="/">
                    <?= htmlspecialchars($meta['brand'], ENT_QUOTES, 'UTF-8') ?>
                </a>
                <?php if (!empty($navigation)): ?>
                    <nav class="hidden gap-4 text-sm font-medium text-gray-600 md:flex">
                        <?php foreach ($navigation as $item): ?>
                            <a class="rounded-md px-3 py-2 transition hover:bg-gray-100 hover:text-gray-900"
                               href="<?= htmlspecialchars($item['url'], ENT_QUOTES, 'UTF-8') ?>">
                                <?= htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8') ?>
                            </a>
                        <?php endforeach; ?>
                    </nav>
                <?php endif; ?>
            </div>
        </header>

        <main class="flex-1">
            <div class="mx-auto max-w-6xl px-4 py-10 sm:px-6 lg:px-8">
                <?= $content ?>
            </div>
        </main>

        <footer class="bg-gray-900 py-6 text-sm text-gray-300">
            <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
                <p>&copy; <?= date('Y') ?> <?= htmlspecialchars($meta['brand'], ENT_QUOTES, 'UTF-8') ?>. All rights reserved.</p>
            </div>
        </footer>
    </div>
</body>
</html>
