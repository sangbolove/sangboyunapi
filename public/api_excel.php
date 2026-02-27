<?php

declare(strict_types=1);

use App\Repositories\ApiImportLogRepository;
use App\Repositories\ApiRepository;
use App\Services\ApiExcelService;
use App\Support\Flash;
use App\Support\UrlGenerator;
use Throwable;

require __DIR__ . '/../src/bootstrap.php';

if (!isset($_SESSION['user_id'])) {
    Flash::add('error', '请先登录。');
    header('Location: ' . UrlGenerator::route('index.php'));
    exit;
}

$apiExcelService = new ApiExcelService();
$apiRepository = new ApiRepository();
$logRepository = new ApiImportLogRepository();

$libraryAvailable = $apiExcelService->isAvailable();
$importResult = null;

$action = $_GET['action'] ?? null;

if ($action === 'template') {
    if (!$libraryAvailable) {
        Flash::add('error', 'PHPSpreadsheet 未安装，无法生成模板。');
        header('Location: ' . UrlGenerator::route('api_excel.php'));
        exit;
    }

    $spreadsheet = $apiExcelService->createTemplateSpreadsheet();
    $apiExcelService->writeSpreadsheetToOutput($spreadsheet, 'api-template-' . date('YmdHis') . '.xlsx');
    exit;
}

if ($action === 'export') {
    if (!$libraryAvailable) {
        Flash::add('error', 'PHPSpreadsheet 未安装，无法导出数据。');
        header('Location: ' . UrlGenerator::route('api_excel.php'));
        exit;
    }

    $spreadsheet = $apiExcelService->createExportSpreadsheet();
    $apiExcelService->writeSpreadsheetToOutput($spreadsheet, 'api-export-' . date('YmdHis') . '.xlsx');
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!$libraryAvailable) {
        Flash::add('error', 'PHPSpreadsheet 未安装，无法执行导入。');
    } elseif (!isset($_FILES['excel']) || !is_array($_FILES['excel'])) {
        Flash::add('error', '请选择要上传的 Excel 文件。');
    } else {
        $file = $_FILES['excel'];
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            Flash::add('error', '文件上传失败：' . upload_error_message((int) $file['error']));
        } else {
            $extension = strtolower((string) pathinfo((string) $file['name'], PATHINFO_EXTENSION));
            if (!in_array($extension, ['xlsx', 'xls'], true)) {
                Flash::add('error', '仅支持上传 .xlsx 或 .xls 格式的文件。');
            } else {
                $temporaryPath = (string) tempnam(sys_get_temp_dir(), 'api-import-');
                if ($temporaryPath === '') {
                    Flash::add('error', '无法创建临时文件，请稍后重试。');
                } elseif (!move_uploaded_file((string) $file['tmp_name'], $temporaryPath)) {
                    Flash::add('error', '移动上传文件失败，请检查权限。');
                    @unlink($temporaryPath);
                } else {
                    try {
                        $importResult = $apiExcelService->importFromFile(
                            $temporaryPath,
                            (int) $_SESSION['user_id'],
                            (string) $file['name']
                        );
                        if ($importResult['failure_count'] === 0) {
                            Flash::add('success', sprintf('成功导入 %d 条 API 定义。', $importResult['success_count']));
                        } else {
                            $messageType = $importResult['success_count'] > 0 ? 'warning' : 'error';
                            Flash::add(
                                $messageType,
                                sprintf(
                                    '导入完成：成功 %d 条，失败 %d 条，请检查下方错误明细。',
                                    $importResult['success_count'],
                                    $importResult['failure_count']
                                )
                            );
                        }
                    } catch (Throwable $exception) {
                        Flash::add('error', '导入失败：' . $exception->getMessage());
                    } finally {
                        @unlink($temporaryPath);
                    }
                }
            }
        }
    }
}

$messages = Flash::consume();
$recentApis = $apiRepository->recent(10);
$apiCount = $apiRepository->count();
$recentLogs = $logRepository->latest(5);

function upload_error_message(int $error): string
{
    return match ($error) {
        UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => '文件大小超过限制。',
        UPLOAD_ERR_PARTIAL => '文件仅部分上传。',
        UPLOAD_ERR_NO_FILE => '未选择文件。',
        UPLOAD_ERR_NO_TMP_DIR => '服务器缺少临时目录。',
        UPLOAD_ERR_CANT_WRITE => '服务器无法写入文件。',
        UPLOAD_ERR_EXTENSION => '文件被 PHP 扩展中断。',
        default => '未知错误。',
    };
}

function format_datetime(?int $timestamp): string
{
    if ($timestamp === null || $timestamp <= 0) {
        return '-';
    }

    return date('Y-m-d H:i:s', $timestamp);
}

?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <title>API Excel 导入导出</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <style>
        body { font-family: Arial, sans-serif; background: #f3f4f6; margin: 0; padding: 40px; }
        .container { max-width: 960px; margin: 0 auto; background: #fff; padding: 32px; border-radius: 12px; box-shadow: 0 4px 12px rgba(15, 23, 42, 0.08); }
        h1 { margin-top: 0; font-size: 28px; }
        .actions { display: flex; flex-wrap: wrap; gap: 12px; margin: 20px 0; }
        .button { display: inline-block; padding: 10px 18px; border-radius: 6px; text-decoration: none; font-weight: 600; }
        .button.primary { background: #2563eb; color: #fff; }
        .button.secondary { background: #e0f2fe; color: #2563eb; }
        .button[aria-disabled="true"], .button.disabled { pointer-events: none; opacity: 0.5; }
        form { margin-bottom: 24px; }
        input[type="file"] { display: block; margin: 12px 0; }
        button[type="submit"] { padding: 10px 18px; background: #16a34a; color: #fff; border: none; border-radius: 6px; font-weight: 600; cursor: pointer; }
        button[type="submit"]:disabled { background: #9ca3af; cursor: not-allowed; }
        .messages { margin-bottom: 20px; }
        .message { padding: 12px; border-radius: 6px; margin-bottom: 10px; }
        .message.error { background: #fee2e2; color: #b91c1c; }
        .message.success { background: #dcfce7; color: #166534; }
        .message.warning { background: #fef9c3; color: #ca8a04; }
        .summary { background: #eff6ff; border-radius: 6px; padding: 16px; margin-bottom: 24px; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        th, td { border: 1px solid #e2e8f0; padding: 10px; text-align: left; font-size: 14px; }
        th { background: #f8fafc; font-weight: 600; }
        .section { margin-top: 32px; }
        .notice { background: #fef3c7; color: #b45309; padding: 12px; border-radius: 6px; margin-bottom: 16px; }
        .help-text { font-size: 14px; color: #475569; }
        .tag { display: inline-block; padding: 2px 8px; border-radius: 9999px; font-size: 12px; }
        .tag.active { background: #dcfce7; color: #166534; }
        .tag.inactive { background: #fee2e2; color: #b91c1c; }
        .top-bar { display: flex; justify-content: space-between; align-items: center; }
        .top-bar a { color: #2563eb; text-decoration: none; }
        .top-bar a:hover { text-decoration: underline; }
        @media (max-width: 640px) {
            body { padding: 16px; }
            .container { padding: 20px; }
            table, th, td { font-size: 12px; }
        }
    </style>
</head>
<body>
<div class="container">
    <div class="top-bar">
        <h1>API Excel 导入导出</h1>
        <a href="<?= htmlspecialchars(UrlGenerator::route('dashboard.php')) ?>">返回控制台</a>
    </div>

    <?php if (!$libraryAvailable): ?>
        <div class="notice">
            PHPSpreadsheet 尚未安装。请在项目根目录执行 <code>composer install</code> 后再使用模板下载、导出或导入功能。
        </div>
    <?php endif; ?>

    <?php if ($messages): ?>
        <div class="messages">
            <?php foreach ($messages as $message): ?>
                <div class="message <?= htmlspecialchars($message['type']) ?>">
                    <?= htmlspecialchars($message['message']) ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <div class="actions">
        <a class="button primary" href="<?= htmlspecialchars(UrlGenerator::route('api_excel.php')) ?>?action=template" <?= $libraryAvailable ? '' : 'aria-disabled="true"' ?>>下载导入模板</a>
        <a class="button secondary" href="<?= htmlspecialchars(UrlGenerator::route('api_excel.php')) ?>?action=export" <?= $libraryAvailable ? '' : 'aria-disabled="true"' ?>>导出全部 API</a>
    </div>

    <form method="post" enctype="multipart/form-data">
        <label for="excel">选择 Excel 文件：</label>
        <input type="file" id="excel" name="excel" accept=".xlsx,.xls" <?= $libraryAvailable ? '' : 'disabled' ?> required>
        <div class="help-text">支持 XLSX/XLS 格式，模板中带 * 的字段为必填项，JSON 字段请填写合法 JSON 字符串。</div>
        <button type="submit" <?= $libraryAvailable ? '' : 'disabled' ?>>上传并导入</button>
    </form>

    <?php if ($importResult !== null): ?>
        <div class="summary">
            <strong>导入结果：</strong>
            成功 <strong><?= (int) $importResult['success_count'] ?></strong> 条，失败 <strong><?= (int) $importResult['failure_count'] ?></strong> 条。
        </div>

        <?php if ($importResult['errors'] !== []): ?>
            <div class="section">
                <h2>错误行明细</h2>
                <table>
                    <thead>
                    <tr>
                        <th style="width: 80px;">行号</th>
                        <th style="width: 240px;">错误原因</th>
                        <th>原始数据</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($importResult['errors'] as $error): ?>
                        <tr>
                            <td>第 <?= (int) $error['row'] ?> 行</td>
                            <td>
                                <ul style="margin: 0; padding-left: 20px;">
                                    <?php foreach ($error['messages'] as $message): ?>
                                        <li><?= htmlspecialchars($message) ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </td>
                            <td>
                                <pre style="margin: 0; white-space: pre-wrap; font-size: 12px; background: #f8fafc; padding: 8px; border-radius: 4px;">
<?= htmlspecialchars(json_encode($error['values'], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)) ?></pre>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    <?php endif; ?>

    <div class="section">
        <h2>API 概览</h2>
        <div class="help-text">当前共有 <?= (int) $apiCount ?> 条 API 定义。</div>
        <?php if ($recentApis === []): ?>
            <p class="help-text">尚未导入任何 API 数据。</p>
        <?php else: ?>
            <table>
                <thead>
                <tr>
                    <th>名称</th>
                    <th>Slug</th>
                    <th>版本</th>
                    <th>方法</th>
                    <th>路径</th>
                    <th>状态</th>
                    <th>创建时间</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($recentApis as $api): ?>
                    <tr>
                        <td><?= htmlspecialchars((string) $api['name']) ?></td>
                        <td><?= htmlspecialchars((string) $api['slug']) ?></td>
                        <td><?= htmlspecialchars((string) $api['version']) ?></td>
                        <td><?= htmlspecialchars(strtoupper((string) $api['method'])) ?></td>
                        <td><?= htmlspecialchars((string) $api['path']) ?></td>
                        <td>
                            <?php if ((int) ($api['is_active'] ?? 1) === 1): ?>
                                <span class="tag active">启用</span>
                            <?php else: ?>
                                <span class="tag inactive">停用</span>
                            <?php endif; ?>
                        </td>
                        <td><?= htmlspecialchars(format_datetime(isset($api['created_at']) ? (int) $api['created_at'] : null)) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>

    <div class="section">
        <h2>导入操作日志</h2>
        <?php if ($recentLogs === []): ?>
            <p class="help-text">暂无导入日志。</p>
        <?php else: ?>
            <table>
                <thead>
                <tr>
                    <th>时间</th>
                    <th>文件名</th>
                    <th>成功</th>
                    <th>失败</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($recentLogs as $log): ?>
                    <tr>
                        <td><?= htmlspecialchars(format_datetime(isset($log['created_at']) ? (int) $log['created_at'] : null)) ?></td>
                        <td><?= htmlspecialchars($log['file_name'] ?? '-') ?></td>
                        <td><?= (int) ($log['success_count'] ?? 0) ?></td>
                        <td><?= (int) ($log['failure_count'] ?? 0) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>
</body>
</html>
