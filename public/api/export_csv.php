<?php

declare(strict_types=1);

require_once __DIR__ . '/../../src/bootstrap.php';

try {
    $service = getLogService();

    $filters = [
        'start_date' => $_GET['start_date'] ?? null,
        'end_date' => $_GET['end_date'] ?? null,
        'user' => $_GET['user'] ?? null,
        'status' => $_GET['status'] ?? null,
        'search' => $_GET['search'] ?? null,
    ];

    $records = $service->getLogsForExport($filters);
    $filename = $service->buildExportFilename($filters);

    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Pragma: no-cache');
    header('Expires: 0');

    $handle = fopen('php://output', 'wb');
    if ($handle === false) {
        throw new RuntimeException('无法写入导出内容。');
    }

    fwrite($handle, "\xEF\xBB\xBF");

    if (!empty($records)) {
        $headers = array_keys($records[0]);
        fputcsv($handle, $headers);

        foreach ($records as $row) {
            $line = array_map(static function ($value) {
                if (is_array($value) || is_object($value)) {
                    return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                }

                return (string) $value;
            }, $row);

            fputcsv($handle, $line);
        }
    } else {
        fputcsv($handle, ['提示']);
        fputcsv($handle, ['当前筛选条件下没有匹配的日志记录。']);
    }

    fclose($handle);
    exit;
} catch (Throwable $exception) {
    http_response_code(500);
    header('Content-Type: text/plain; charset=UTF-8');
    echo '导出 CSV 时出现错误，请稍后重试。';
}
