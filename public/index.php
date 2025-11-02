<?php

require __DIR__ . '/../autoload.php';

use App\Database\Connection;
use App\Repository\OperationLogRepository;
use App\Repository\SecuritySettingsRepository;
use App\Service\OperationLogService;
use App\Service\SecurityService;
use InvalidArgumentException;

$pdo = Connection::getPdo();
$settingsRepository = new SecuritySettingsRepository($pdo);
$logRepository = new OperationLogRepository($pdo);
$securityService = new SecurityService($settingsRepository, $logRepository);
$logService = new OperationLogService($logRepository);

$from = null;
$to = null;

if (isset($_GET['export']) && $_GET['export'] === '1') {
    $from = parseDateTime($_GET['from'] ?? null);
    $to = parseDateTime($_GET['to'] ?? null);

    $csv = $logService->exportCsv($from, $to);

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="operation_logs_' . date('Ymd_His') . '.csv"');
    header('Content-Length: ' . strlen($csv));

    echo $csv;
    exit;
}

$message = null;
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $threshold = (int) ($_POST['threshold'] ?? 0);
    $whitelistInput = (string) ($_POST['whitelist'] ?? '');
    $whitelist = sanitizeWhitelist($whitelistInput);

    try {
        $securityService->updateSettings($threshold, $whitelist);
        $message = '安全设置已更新';
    } catch (InvalidArgumentException $exception) {
        $error = $exception->getMessage();
    }
}

$settings = $securityService->getSettings();
$logs = $logService->recent(30);

function sanitizeWhitelist(string $whitelistInput): array
{
    $parts = preg_split('/[\r\n,]+/', $whitelistInput) ?: [];

    return array_values(array_filter(array_map('trim', $parts), static fn ($value) => $value !== ''));
}

function parseDateTime(?string $value): ?\DateTimeImmutable
{
    if ($value === null || trim($value) === '') {
        return null;
    }

    try {
        return new \DateTimeImmutable($value);
    } catch (\Exception) {
        return null;
    }
}

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

?><!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <title>安全设置</title>
    <link rel="stylesheet" href="/styles.css">
</head>
<body>
<header>
    <h1>安全设置面板</h1>
</header>
<main>
    <?php if ($message !== null): ?>
        <div class="alert success"><?= e($message) ?></div>
    <?php endif; ?>

    <?php if ($error !== null): ?>
        <div class="alert error"><?= e($error) ?></div>
    <?php endif; ?>

    <section class="card">
        <h2>阈值与白名单</h2>
        <form method="post">
            <div class="form-group">
                <label for="threshold">安全阈值</label>
                <input type="number" id="threshold" name="threshold" min="1" required value="<?= e((string) $settings->getThreshold()) ?>">
            </div>
            <div class="form-group">
                <label for="whitelist">白名单 IP（每行一个或使用逗号分隔）</label>
                <textarea id="whitelist" name="whitelist" rows="6" placeholder="例如：192.168.1.10&#10;10.0.0.2"><?php
                    echo e(implode(PHP_EOL, $settings->getWhitelist()));
                ?></textarea>
            </div>
            <button type="submit">保存设置</button>
        </form>
    </section>

    <section class="card">
        <h2>操作日志导出</h2>
        <form method="get">
            <input type="hidden" name="export" value="1">
            <div class="form-row">
                <div class="form-group">
                    <label for="from">开始时间</label>
                    <input type="datetime-local" id="from" name="from" value="<?= isset($_GET['from']) ? e((string) $_GET['from']) : '' ?>">
                </div>
                <div class="form-group">
                    <label for="to">结束时间</label>
                    <input type="datetime-local" id="to" name="to" value="<?= isset($_GET['to']) ? e((string) $_GET['to']) : '' ?>">
                </div>
            </div>
            <button type="submit">导出 CSV</button>
        </form>
    </section>

    <section class="card">
        <h2>最近操作日志</h2>
        <?php if ($logs === []): ?>
            <p>暂无日志记录。</p>
        <?php else: ?>
            <table>
                <thead>
                <tr>
                    <th>ID</th>
                    <th>动作</th>
                    <th>详情</th>
                    <th>时间</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($logs as $log): ?>
                    <tr>
                        <td><?= e((string) $log['id']) ?></td>
                        <td><?= e((string) $log['action']) ?></td>
                        <td class="details"><?= e((string) ($log['details'] ?? '')) ?></td>
                        <td><?= e((string) $log['created_at']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>
</main>
<footer>
    <p>安全控制中心</p>
</footer>
</body>
</html>
