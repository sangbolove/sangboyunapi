<?php
declare(strict_types=1);

use App\Cache\FileCache;

$dateTimezone = ini_get('date.timezone');
if (!$dateTimezone) {
    date_default_timezone_set('Asia/Shanghai');
}

$config = require __DIR__ . '/config/app.php';
$cacheConfig = $config['cache'] ?? [];
$adminConfig = $config['admin'] ?? [];

$cacheEnabled = ($cacheConfig['enabled'] ?? false) === true && ($cacheConfig['driver'] ?? '') === 'file';
$cacheKey = (string)($cacheConfig['key'] ?? 'homepage');
$cacheTtl = (int)($cacheConfig['ttl_seconds'] ?? 1800);
$cacheDirectory = (string)($cacheConfig['path'] ?? (__DIR__ . '/storage/cache'));

$cache = null;
if ($cacheEnabled) {
    require_once __DIR__ . '/src/Cache/FileCache.php';
    $cache = new FileCache($cacheDirectory, $cacheTtl);
}

$adminFlash = null;
$skipCache = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['invalidate_cache'])) {
    $submittedToken = trim((string)($_POST['invalidate_token'] ?? ''));
    $expectedToken = (string)($adminConfig['invalidate_token'] ?? '');

    if ($expectedToken === '') {
        $adminFlash = [
            'type' => 'error',
            'message' => '未配置管理员令牌，无法执行缓存失效。',
        ];
    } elseif ($submittedToken === '' || !hash_equals($expectedToken, $submittedToken)) {
        $adminFlash = [
            'type' => 'error',
            'message' => '管理员令牌不正确，缓存未被清理。',
        ];
    } else {
        if ($cache instanceof FileCache) {
            $cache->delete($cacheKey);
        }

        $adminFlash = [
            'type' => 'success',
            'message' => '首页缓存已失效，并已基于最新内容重新生成。',
        ];

        $skipCache = true;
    }
}

if ($cacheEnabled && !$skipCache && $cache instanceof FileCache) {
    $cachedHtml = $cache->get($cacheKey);
    if ($cachedHtml !== null) {
        header('X-Cache-Status: HIT');
        echo $cachedHtml;
        return;
    }
}

$site = $config['site'] ?? [];
$content = $config['content'] ?? [];
$renderedAt = new DateTimeImmutable('now');
$expiresAt = $cacheTtl > 0 ? $renderedAt->modify(sprintf('+%d seconds', $cacheTtl)) : null;

ob_start();

$cacheContext = [
    'enabled' => $cacheEnabled,
    'ttlSeconds' => $cacheTtl,
    'renderedAt' => $renderedAt,
    'expiresAt' => $expiresAt,
];

require __DIR__ . '/templates/homepage.php';

$html = ob_get_clean();

$cacheStatus = 'BYPASS';

if ($cacheEnabled && $cache instanceof FileCache) {
    $cache->set($cacheKey, $html);
    $cacheStatus = 'MISS';
}

header('X-Cache-Status: ' . $cacheStatus);
echo $html;
