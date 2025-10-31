<?php
if (!function_exists('tpl_escape')) {
    function tpl_escape(?string $value): string
    {
        return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
    }
}

$siteTitle = $site['title'] ?? 'E1 首页';
$siteTagline = $site['tagline'] ?? '';
$featuredApis = $content['featuredApis'] ?? [];
$announcements = $content['announcements'] ?? [];
$quickStats = $content['quickStats'] ?? [];
$resources = $content['resources'] ?? [];
$cacheEnabled = $cacheContext['enabled'] ?? false;
$ttlSeconds = $cacheContext['ttlSeconds'] ?? 0;
$ttlLabel = '永久';
if ($ttlSeconds > 0) {
    if ($ttlSeconds >= 60 && $ttlSeconds % 60 === 0) {
        $ttlLabel = intdiv($ttlSeconds, 60) . ' 分钟';
    } elseif ($ttlSeconds >= 60) {
        $minutes = intdiv($ttlSeconds, 60);
        $seconds = $ttlSeconds % 60;
        $ttlLabel = $minutes . ' 分 ' . $seconds . ' 秒';
    } else {
        $ttlLabel = $ttlSeconds . ' 秒';
    }
}
$renderedAtTime = $cacheContext['renderedAt'] ?? null;
$expiresAtTime = $cacheContext['expiresAt'] ?? null;
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo tpl_escape($siteTitle); ?></title>
    <style>
        :root {
            color-scheme: light;
            --bg-color: #f6f7fb;
            --text-color: #1f2933;
            --muted-color: #52606d;
            --primary-color: #2563eb;
            --primary-hover: #1e4ecf;
            --border-color: #d9e2ec;
            --card-bg: #ffffff;
            --success-color: #0f9d58;
            --danger-color: #d93025;
        }
        * {
            box-sizing: border-box;
        }
        body {
            margin: 0;
            font-family: 'Helvetica Neue', Arial, sans-serif;
            background-color: var(--bg-color);
            color: var(--text-color);
        }
        header {
            background: linear-gradient(115deg, rgba(37, 99, 235, 0.95), rgba(79, 70, 229, 0.9));
            color: #ffffff;
            padding: 80px 20px 60px;
        }
        .hero {
            max-width: 1080px;
            margin: 0 auto;
            display: flex;
            flex-direction: column;
            gap: 20px;
        }
        .hero h1 {
            font-size: clamp(34px, 5vw, 52px);
            margin: 0;
        }
        .hero p {
            font-size: clamp(18px, 3vw, 22px);
            color: rgba(255, 255, 255, 0.85);
            margin: 0;
            max-width: 640px;
        }
        .hero-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            margin-top: 18px;
        }
        .hero-actions a,
        .hero-actions button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 14px 24px;
            border-radius: 999px;
            font-weight: 600;
            text-decoration: none;
            border: none;
            cursor: pointer;
        }
        .primary-action {
            background: #ffffff;
            color: var(--primary-color);
            transition: box-shadow 0.2s ease, transform 0.2s ease;
        }
        .primary-action:hover {
            box-shadow: 0 12px 30px rgba(15, 32, 128, 0.18);
            transform: translateY(-1px);
        }
        .secondary-action {
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            color: #ffffff;
        }
        main {
            max-width: 1080px;
            margin: -40px auto 0;
            padding: 0 20px 80px;
            display: flex;
            flex-direction: column;
            gap: 32px;
        }
        section {
            background-color: var(--card-bg);
            border-radius: 20px;
            padding: 28px;
            box-shadow: 0 20px 45px rgba(15, 23, 42, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.6);
        }
        section h2 {
            margin: 0 0 18px;
            font-size: 24px;
        }
        .stats {
            display: grid;
            gap: 24px;
            grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
        }
        .stat-item {
            background-color: #f1f5ff;
            border-radius: 16px;
            padding: 20px;
            display: flex;
            flex-direction: column;
            gap: 8px;
        }
        .stat-value {
            font-size: 26px;
            font-weight: 700;
            color: var(--primary-color);
        }
        .stat-label {
            color: var(--muted-color);
            font-size: 15px;
        }
        .featured-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 18px;
        }
        .api-card {
            border: 1px solid var(--border-color);
            border-radius: 18px;
            padding: 22px;
            background-color: #ffffff;
            display: flex;
            flex-direction: column;
            gap: 10px;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        .api-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 16px 32px rgba(15, 32, 128, 0.12);
        }
        .api-meta {
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 14px;
            color: var(--muted-color);
        }
        .api-meta span {
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }
        .api-card a {
            margin-top: auto;
            color: var(--primary-color);
            font-weight: 600;
            text-decoration: none;
        }
        .announcement-list {
            display: flex;
            flex-direction: column;
            gap: 16px;
        }
        .announcement-item {
            padding: 16px 20px;
            border-radius: 14px;
            background: #f3f6ff;
            border: 1px solid rgba(37, 99, 235, 0.08);
        }
        .announcement-item h3 {
            margin: 0 0 6px;
            font-size: 18px;
        }
        .announcement-meta {
            font-size: 13px;
            color: var(--muted-color);
            margin-bottom: 8px;
        }
        .resources-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 18px;
        }
        .resource-card {
            border: 1px solid var(--border-color);
            border-radius: 18px;
            padding: 20px;
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        .resource-type {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 12px;
            color: var(--primary-color);
            font-weight: 600;
            background: rgba(37, 99, 235, 0.1);
            border-radius: 999px;
            padding: 6px 12px;
        }
        .resource-card a {
            margin-top: auto;
            font-weight: 600;
            text-decoration: none;
            color: var(--primary-color);
        }
        .admin-panel {
            border: 1px solid rgba(37, 99, 235, 0.1);
            background: #f9fbff;
        }
        .admin-panel form {
            display: flex;
            flex-direction: column;
            gap: 12px;
            margin-top: 16px;
        }
        label {
            font-weight: 600;
        }
        input[type="password"] {
            padding: 12px 16px;
            border-radius: 12px;
            border: 1px solid var(--border-color);
            font-size: 15px;
        }
        button.invalidate {
            background: var(--danger-color);
            color: #ffffff;
            border: none;
            border-radius: 12px;
            padding: 12px 18px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.2s ease;
        }
        button.invalidate:hover {
            background: #b02017;
        }
        .flash {
            padding: 12px 16px;
            border-radius: 12px;
            font-size: 14px;
            font-weight: 600;
        }
        .flash.success {
            background: rgba(15, 157, 88, 0.12);
            color: var(--success-color);
            border: 1px solid rgba(15, 157, 88, 0.22);
        }
        .flash.error {
            background: rgba(217, 48, 37, 0.12);
            color: var(--danger-color);
            border: 1px solid rgba(217, 48, 37, 0.22);
        }
        footer {
            text-align: center;
            padding: 36px 20px 48px;
            font-size: 14px;
            color: var(--muted-color);
        }
        @media (max-width: 768px) {
            header {
                padding: 60px 18px 50px;
            }
            main {
                margin-top: -28px;
            }
        }
    </style>
</head>
<body>
<header>
    <div class="hero">
        <div>
            <h1><?php echo tpl_escape($siteTitle); ?></h1>
            <?php if ($siteTagline): ?>
                <p><?php echo tpl_escape($siteTagline); ?></p>
            <?php endif; ?>
        </div>
        <div class="hero-actions">
            <a class="primary-action" href="#featured-apis">查看推荐 API</a>
            <a class="secondary-action" href="#resources">开发者资源</a>
        </div>
    </div>
</header>

<main>
    <?php if ($quickStats): ?>
    <section class="stats">
        <?php foreach ($quickStats as $stat): ?>
            <div class="stat-item">
                <span class="stat-value"><?php echo tpl_escape($stat['value'] ?? ''); ?></span>
                <span class="stat-label"><?php echo tpl_escape($stat['label'] ?? ''); ?></span>
            </div>
        <?php endforeach; ?>
    </section>
    <?php endif; ?>

    <?php if ($featuredApis): ?>
    <section id="featured-apis">
        <h2>精选 API 推荐</h2>
        <div class="featured-grid">
            <?php foreach ($featuredApis as $api): ?>
                <article class="api-card">
                    <h3><?php echo tpl_escape($api['name'] ?? ''); ?></h3>
                    <p><?php echo tpl_escape($api['description'] ?? ''); ?></p>
                    <div class="api-meta">
                        <?php if (!empty($api['latency'])): ?>
                            <span>⏱ <?php echo tpl_escape($api['latency']); ?></span>
                        <?php endif; ?>
                        <?php if (!empty($api['uptime'])): ?>
                            <span>⚡ <?php echo tpl_escape($api['uptime']); ?></span>
                        <?php endif; ?>
                    </div>
                    <?php if (!empty($api['link'])): ?>
                        <a href="<?php echo tpl_escape($api['link']); ?>">查看详情 →</a>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>

    <?php if ($announcements): ?>
    <section>
        <h2>平台公告</h2>
        <div class="announcement-list">
            <?php foreach ($announcements as $announcement): ?>
                <article class="announcement-item">
                    <h3><?php echo tpl_escape($announcement['title'] ?? ''); ?></h3>
                    <?php if (!empty($announcement['date'])): ?>
                        <div class="announcement-meta">发布日期：<?php echo tpl_escape($announcement['date']); ?></div>
                    <?php endif; ?>
                    <p><?php echo tpl_escape($announcement['content'] ?? ''); ?></p>
                </article>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>

    <?php if ($resources): ?>
    <section id="resources">
        <h2>开发者资源</h2>
        <div class="resources-grid">
            <?php foreach ($resources as $resource): ?>
                <article class="resource-card">
                    <?php if (!empty($resource['type'])): ?>
                        <span class="resource-type">📁 <?php echo tpl_escape($resource['type']); ?></span>
                    <?php endif; ?>
                    <h3><?php echo tpl_escape($resource['title'] ?? ''); ?></h3>
                    <p><?php echo tpl_escape($resource['description'] ?? ''); ?></p>
                    <?php if (!empty($resource['link'])): ?>
                        <a href="<?php echo tpl_escape($resource['link']); ?>">查看资源 →</a>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>

    <section class="admin-panel" id="cache-admin">
        <h2>缓存管理</h2>
        <p>首页渲染结果默认缓存 <?php echo tpl_escape($ttlLabel); ?>，当前缓存<?php echo $cacheEnabled ? '已启用' : '未启用'; ?>。</p>
        <?php if ($renderedAtTime instanceof DateTimeInterface): ?>
            <p>页面生成时间：<?php echo tpl_escape($renderedAtTime->format('Y-m-d H:i:s')); ?><?php if ($expiresAtTime instanceof DateTimeInterface): ?>，预计失效时间：<?php echo tpl_escape($expiresAtTime->format('Y-m-d H:i:s')); ?><?php endif; ?></p>
        <?php endif; ?>
        <?php if ($adminFlash): ?>
            <div class="flash <?php echo tpl_escape($adminFlash['type'] ?? ''); ?>"><?php echo tpl_escape($adminFlash['message'] ?? ''); ?></div>
        <?php endif; ?>
        <form method="post">
            <input type="hidden" name="invalidate_cache" value="1">
            <label for="invalidate_token">管理员令牌</label>
            <input type="password" name="invalidate_token" id="invalidate_token" placeholder="请输入令牌">
            <button class="invalidate" type="submit">立即失效缓存</button>
        </form>
    </section>
</main>

<footer>
    <p>© <?php echo date('Y'); ?> E1 开放平台 · 页面渲染于 <?php echo $renderedAtTime instanceof DateTimeInterface ? tpl_escape($renderedAtTime->format('Y-m-d H:i:s')) : tpl_escape(date('Y-m-d H:i:s')); ?></p>
</footer>
</body>
</html>
