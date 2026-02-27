<?php
/** @var string $title */
/** @var string $content */
/** @var array|null $flash */
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($title ?? 'D4 API 管理四步向导', ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="stylesheet" href="/css/styles.css">
</head>
<body>
<div class="container">
    <?php if (!empty($flash)): ?>
        <div class="alert alert-<?= htmlspecialchars($flash['type'], ENT_QUOTES, 'UTF-8') ?>">
            <?= htmlspecialchars($flash['message'], ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>
    <?= $content ?>
</div>
<script src="/js/wizard.js"></script>
</body>
</html>
