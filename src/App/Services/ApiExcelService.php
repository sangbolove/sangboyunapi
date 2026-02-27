<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\ApiImportLogRepository;
use App\Repositories\ApiRepository;
use App\Support\Config;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

final class ApiExcelService
{
    private const HEADERS = [
        'A' => 'API 名称*',
        'B' => '唯一标识 Slug*',
        'C' => '版本*',
        'D' => '请求方法*',
        'E' => '路径*',
        'F' => '基础 URL',
        'G' => '描述',
        'H' => '请求示例(JSON)',
        'I' => '响应示例(JSON)',
        'J' => '是否启用(1/0)',
    ];

    private ApiRepository $apis;
    private ApiImportLogRepository $logs;
    /**
     * @var array<int, string>
     */
    private array $allowedMethods;
    private ?string $logPath;

    public function __construct()
    {
        $this->apis = new ApiRepository();
        $this->logs = new ApiImportLogRepository();
        $this->allowedMethods = Config::get('api_excel.allowed_methods', ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS']);
        $this->logPath = Config::get('api_excel.log_path');
    }

    public function isAvailable(): bool
    {
        return class_exists(Spreadsheet::class);
    }

    public function createTemplateSpreadsheet(): Spreadsheet
    {
        $this->assertLibraryAvailable();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('API 模板');

        $sheet->mergeCells('A1:J1');
        $sheet->setCellValue(
            'A1',
            sprintf(
                '带 * 的列为必填。请求方法仅支持：%s。JSON 列需为合法 JSON 字符串。',
                implode('/', $this->allowedMethods)
            )
        );
        $sheet->getStyle('A1')->getFont()->setBold(true);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
        $sheet->getStyle('A1')->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getStyle('A1')->getAlignment()->setWrapText(true);
        $sheet->getRowDimension(1)->setRowHeight(50);

        $this->applyHeaders($sheet, 2);
        $this->applyValidations($sheet);
        $this->autoSizeColumns($sheet);

        return $spreadsheet;
    }

    public function createExportSpreadsheet(): Spreadsheet
    {
        $spreadsheet = $this->createTemplateSpreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('API 列表');

        $row = 3;
        foreach ($this->apis->all() as $record) {
            $sheet->setCellValue('A' . $row, (string) $record['name']);
            $sheet->setCellValue('B' . $row, (string) $record['slug']);
            $sheet->setCellValue('C' . $row, (string) $record['version']);
            $sheet->setCellValue('D' . $row, strtoupper((string) $record['method']));
            $sheet->setCellValue('E' . $row, (string) $record['path']);
            $sheet->setCellValue('F' . $row, (string) ($record['base_url'] ?? ''));
            $sheet->setCellValue('G' . $row, (string) ($record['description'] ?? ''));
            $sheet->setCellValue('H' . $row, $this->encodeJsonColumn($record['request_example'] ?? ''));
            $sheet->setCellValue('I' . $row, $this->encodeJsonColumn($record['response_example'] ?? ''));
            $sheet->setCellValue('J' . $row, (int) ($record['is_active'] ?? 1));
            $row++;
        }

        return $spreadsheet;
    }

    /**
     * @return array{success_count: int, failure_count: int, errors: array<int, array<string, mixed>>}
     */
    public function importFromFile(string $path, ?int $userId = null, ?string $fileName = null): array
    {
        $this->assertLibraryAvailable();

        try {
            $spreadsheet = IOFactory::load($path);
        } catch (\Throwable $exception) {
            throw new \RuntimeException('无法读取 Excel 文件：' . $exception->getMessage(), 0, $exception);
        }

        $sheet = $spreadsheet->getActiveSheet();
        $highestRow = max(3, $sheet->getHighestDataRow());

        $errors = [];
        $validRows = [];
        $existingMap = $this->apis->existingSlugVersionMap();
        $seenMap = [];
        $now = time();

        for ($row = 3; $row <= $highestRow; $row++) {
            $values = $this->extractRowValues($sheet, $row);

            if ($this->isRowEmpty($values)) {
                continue;
            }

            $rowErrors = $this->validateRow($values, $existingMap, $seenMap);

            if ($rowErrors !== []) {
                $errors[] = [
                    'row' => $row,
                    'messages' => $rowErrors,
                    'values' => $this->prepareErrorValues($values),
                ];

                continue;
            }

            $slugKey = $values['slug'] . '::' . $values['version'];
            $seenMap[$slugKey] = true;

            $validRows[] = [
                'name' => $values['name'],
                'slug' => $values['slug'],
                'version' => $values['version'],
                'method' => $values['method'],
                'path' => $values['path'],
                'base_url' => $values['base_url'],
                'description' => $values['description'],
                'request_example' => $values['request_example'],
                'response_example' => $values['response_example'],
                'is_active' => $values['is_active'],
                'created_by' => $userId,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        if ($validRows !== []) {
            $this->apis->insertMany($validRows);
        }

        $result = [
            'success_count' => count($validRows),
            'failure_count' => count($errors),
            'errors' => $errors,
        ];

        $this->storeLog($result, $userId, $fileName);

        $spreadsheet->disconnectWorksheets();

        return $result;
    }

    public function writeSpreadsheetToOutput(Spreadsheet $spreadsheet, string $filename): void
    {
        $this->assertLibraryAvailable();

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: max-age=0');

        $writer = new Xlsx($spreadsheet);
        $writer->save('php://output');
    }

    private function assertLibraryAvailable(): void
    {
        if (!$this->isAvailable()) {
            throw new \RuntimeException('PHPSpreadsheet 未安装，请先执行 composer install。');
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function extractRowValues(Worksheet $sheet, int $row): array
    {
        [$requestExample, $requestRaw, $requestError] = $this->normaliseJson($sheet->getCell('H' . $row)->getValue());
        [$responseExample, $responseRaw, $responseError] = $this->normaliseJson($sheet->getCell('I' . $row)->getValue());
        $isActiveRaw = (string) $sheet->getCell('J' . $row)->getValue();

        return [
            'name' => trim((string) $sheet->getCell('A' . $row)->getValue()),
            'slug' => strtolower(trim((string) $sheet->getCell('B' . $row)->getValue())),
            'version' => trim((string) $sheet->getCell('C' . $row)->getValue()),
            'method' => strtoupper(trim((string) $sheet->getCell('D' . $row)->getValue())),
            'path' => trim((string) $sheet->getCell('E' . $row)->getValue()),
            'base_url' => trim((string) $sheet->getCell('F' . $row)->getValue()),
            'description' => trim((string) $sheet->getCell('G' . $row)->getValue()),
            'request_example' => $requestExample,
            'request_example_raw' => $requestRaw,
            'request_error' => $requestError,
            'response_example' => $responseExample,
            'response_example_raw' => $responseRaw,
            'response_error' => $responseError,
            'is_active' => $this->normaliseBoolean($isActiveRaw),
            'is_active_raw' => trim($isActiveRaw),
        ];
    }

    /**
     * @param array<string, mixed> $values
     * @param array<string, bool> $existingMap
     * @param array<string, bool> $seenMap
     * @return array<int, string>
     */
    private function validateRow(array $values, array $existingMap, array $seenMap): array
    {
        $errors = [];

        if ($values['name'] === '') {
            $errors[] = 'API 名称不能为空。';
        }

        if ($values['slug'] === '') {
            $errors[] = '唯一标识 Slug 不能为空。';
        } elseif (!preg_match('/^[a-z0-9][a-z0-9\-_.]*$/', $values['slug'])) {
            $errors[] = 'Slug 仅支持小写字母、数字、短横线、下划线和点，且需以字母或数字开头。';
        }

        if ($values['version'] === '') {
            $errors[] = '版本不能为空。';
        }

        if ($values['method'] === '') {
            $errors[] = '请求方法不能为空。';
        } elseif (!in_array($values['method'], $this->allowedMethods, true)) {
            $errors[] = '请求方法必须为：' . implode('/', $this->allowedMethods) . ' 之一。';
        }

        if ($values['path'] === '') {
            $errors[] = '路径不能为空。';
        } elseif (!str_starts_with($values['path'], '/')) {
            $errors[] = '路径必须以 / 开头。';
        }

        if ($values['base_url'] !== '' && !filter_var($values['base_url'], FILTER_VALIDATE_URL)) {
            $errors[] = '基础 URL 格式不正确。';
        }

        if ($values['request_error'] !== null) {
            $errors[] = '请求示例 JSON 格式不正确：' . $values['request_error'];
        }

        if ($values['response_error'] !== null) {
            $errors[] = '响应示例 JSON 格式不正确：' . $values['response_error'];
        }

        $slugKey = $values['slug'] . '::' . $values['version'];

        if (isset($existingMap[$slugKey])) {
            $errors[] = '数据库中已存在相同的 Slug 与版本组合。';
        }

        if (isset($seenMap[$slugKey])) {
            $errors[] = '导入文件内存在重复的 Slug 与版本组合。';
        }

        return $errors;
    }

    /**
     * @param array<string, mixed> $values
     */
    private function isRowEmpty(array $values): bool
    {
        $fields = [
            'name',
            'slug',
            'version',
            'method',
            'path',
            'base_url',
            'description',
            'request_example_raw',
            'response_example_raw',
            'is_active_raw',
        ];

        foreach ($fields as $field) {
            if ($values[$field] !== '') {
                return false;
            }
        }

        return true;
    }

    private function applyHeaders(Worksheet $sheet, int $row): void
    {
        foreach (self::HEADERS as $column => $label) {
            $sheet->setCellValue($column . $row, $label);
        }

        $sheet->getStyle('A' . $row . ':J' . $row)->getFont()->setBold(true);
        $sheet->getStyle('A' . $row . ':J' . $row)->getFill()->setFillType(Fill::FILL_SOLID);
        $sheet->getStyle('A' . $row . ':J' . $row)->getFill()->getStartColor()->setARGB('FFE0F2FE');
        $sheet->freezePane('A' . ($row + 1));
    }

    private function applyValidations(Worksheet $sheet): void
    {
        $methodList = '"' . implode(',', $this->allowedMethods) . '"';

        for ($row = 3; $row <= 502; $row++) {
            $methodValidation = $sheet->getCell('D' . $row)->getDataValidation();
            $methodValidation->setType(DataValidation::TYPE_LIST);
            $methodValidation->setErrorStyle(DataValidation::STYLE_STOP);
            $methodValidation->setAllowBlank(false);
            $methodValidation->setShowDropDown(true);
            $methodValidation->setErrorTitle('无效的方法');
            $methodValidation->setError('请选择允许的方法。');
            $methodValidation->setFormula1($methodList);

            $activeValidation = $sheet->getCell('J' . $row)->getDataValidation();
            $activeValidation->setType(DataValidation::TYPE_LIST);
            $activeValidation->setAllowBlank(true);
            $activeValidation->setShowDropDown(true);
            $activeValidation->setFormula1('"1,0"');
        }
    }

    private function autoSizeColumns(Worksheet $sheet): void
    {
        foreach (array_keys(self::HEADERS) as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }
    }

    private function encodeJsonColumn(string $value): string
    {
        if ($value === '') {
            return '';
        }

        $decoded = json_decode($value, true);
        if ($decoded === null && json_last_error() !== JSON_ERROR_NONE) {
            return $value;
        }

        $encoded = json_encode($decoded, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        return $encoded === false ? $value : $encoded;
    }

    /**
     * @return array{0: string, 1: string, 2: ?string}
     */
    private function normaliseJson(mixed $value): array
    {
        $raw = trim((string) $value);
        if ($raw === '') {
            return ['', '', null];
        }

        $decoded = json_decode($raw, true);
        if ($decoded === null && json_last_error() !== JSON_ERROR_NONE) {
            return ['', $raw, json_last_error_msg()];
        }

        $normalised = json_encode($decoded, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        return [$normalised === false ? '' : $normalised, $raw, null];
    }

    private function normaliseBoolean(string $value): int
    {
        $trimmed = strtolower(trim($value));

        if ($trimmed === '') {
            return 1;
        }

        if (in_array($trimmed, ['1', 'true', 'yes', 'y', '启用'], true)) {
            return 1;
        }

        if (in_array($trimmed, ['0', 'false', 'no', 'n', '禁用'], true)) {
            return 0;
        }

        return 1;
    }

    /**
     * @param array<string, mixed> $values
     * @return array<string, string>
     */
    private function prepareErrorValues(array $values): array
    {
        return [
            'name' => $values['name'],
            'slug' => $values['slug'],
            'version' => $values['version'],
            'method' => $values['method'],
            'path' => $values['path'],
            'base_url' => $values['base_url'],
            'description' => $values['description'],
            'request_example' => $values['request_example_raw'],
            'response_example' => $values['response_example_raw'],
            'is_active' => $values['is_active_raw'],
        ];
    }

    private function storeLog(array $result, ?int $userId, ?string $fileName): void
    {
        $payload = [
            'user_id' => $userId,
            'file_name' => $fileName,
            'success_count' => $result['success_count'],
            'failure_count' => $result['failure_count'],
            'errors_json' => json_encode($result['errors'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '[]',
            'created_at' => time(),
        ];

        $this->logs->create($payload);

        if ($this->logPath === null || $this->logPath === '') {
            return;
        }

        $directory = dirname($this->logPath);
        if (!is_dir($directory)) {
            if (!mkdir($directory, 0777, true) && !is_dir($directory)) {
                return;
            }
        }

        $line = sprintf(
            '[%s] file=%s success=%d failure=%d user=%s errors=%s%s',
            date('Y-m-d H:i:s'),
            $fileName ?? 'N/A',
            $result['success_count'],
            $result['failure_count'],
            $userId !== null ? (string) $userId : 'guest',
            json_encode($result['errors'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            PHP_EOL
        );

        file_put_contents($this->logPath, $line, FILE_APPEND);
    }
}
