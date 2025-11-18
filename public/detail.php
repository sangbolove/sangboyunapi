<?php

declare(strict_types=1);

require __DIR__ . '/../app/helpers.php';

$slug = isset($_GET['slug']) ? trim((string) $_GET['slug']) : '';
$item = $slug !== '' ? catalog_find($slug) : null;
$isNotFound = $item === null;

if ($isNotFound) {
    http_response_code(404);
}

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo $isNotFound ? '未找到内容' : e($item['name']); ?> - 接口详情</title>
    <style>
        body {
            margin: 0;
            font-family: "Segoe UI", "PingFang SC", "Hiragino Sans GB", "Microsoft Yahei", sans-serif;
            background: #f8fafc;
            color: #111827;
        }

        a {
            color: #2563eb;
            text-decoration: none;
        }

        a:hover {
            text-decoration: underline;
        }

        header {
            background: #1e293b;
            color: #fff;
            padding: 32px 16px;
        }

        header h1 {
            margin: 0;
            font-size: 1.8rem;
            font-weight: 600;
        }

        main {
            padding: 32px 16px 64px;
            display: flex;
            justify-content: center;
        }

        .container {
            width: min(720px, 100%);
            background: #fff;
            border-radius: 16px;
            padding: 32px;
            box-shadow: 0 20px 45px rgba(15, 23, 42, 0.12);
            border: 1px solid #e2e8f0;
        }

        .breadcrumbs {
            font-size: 0.9rem;
            margin-bottom: 16px;
            color: #64748b;
        }

        .type-badge {
            display: inline-flex;
            align-items: center;
            padding: 4px 12px;
            background: rgba(37, 99, 235, 0.1);
            color: #2563eb;
            border-radius: 999px;
            font-weight: 600;
            font-size: 0.85rem;
            margin-bottom: 20px;
        }

        .description {
            font-size: 1rem;
            color: #334155;
            line-height: 1.6;
            margin-bottom: 24px;
        }

        .meta {
            padding: 24px;
            background: #f1f5f9;
            border-radius: 12px;
            margin-bottom: 32px;
        }

        .meta dt {
            font-weight: 600;
            margin-bottom: 6px;
            color: #475569;
        }

        .meta dd {
            margin: 0 0 16px;
            color: #1f2937;
        }

        .keywords {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }

        .keywords span {
            padding: 6px 10px;
            background: #e0f2fe;
            border-radius: 8px;
            font-size: 0.85rem;
            color: #0369a1;
        }

        .not-found {
            text-align: center;
            padding: 64px 32px;
            color: #64748b;
        }

        .not-found h2 {
            font-size: 1.5rem;
            margin-bottom: 16px;
        }

        .actions {
            text-align: center;
            margin-top: 24px;
        }
    </style>
</head>
<body>
<header>
    <h1>接口详情</h1>
</header>
<main>
    <div class="container">
        <div class="breadcrumbs">
            <a href="/index.php">首页</a>
            <span aria-hidden="true"> / </span>
            <span><?php echo $isNotFound ? '未找到内容' : e($item['name']); ?></span>
        </div>

        <?php if ($isNotFound): ?>
            <div class="not-found">
                <h2>未找到相关内容</h2>
                <p>请返回首页重新搜索，或尝试不同的关键字。</p>
                <div class="actions">
                    <a href="/index.php">返回首页</a>
                </div>
            </div>
        <?php else: ?>
            <div class="type-badge">类型：<?php echo e(catalog_type_label($item['type'])); ?></div>
            <h2><?php echo e($item['name']); ?></h2>
            <p class="description"><?php echo e($item['description']); ?></p>

            <dl class="meta">
                <?php if (!empty($item['category'])): ?>
                    <dt>所属分类</dt>
                    <dd><?php echo e((string) $item['category']); ?></dd>
                <?php endif; ?>
                <dt>访问路径</dt>
                <dd><?php echo e($item['url']); ?></dd>
            </dl>

            <?php if (!empty($item['keywords']) && is_array($item['keywords'])): ?>
                <div>
                    <h3>相关关键字</h3>
                    <div class="keywords">
                        <?php foreach ($item['keywords'] as $keyword): ?>
                            <span><?php echo e((string) $keyword); ?></span>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</main>
</body>
</html>
