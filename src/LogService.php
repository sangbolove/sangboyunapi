<?php

declare(strict_types=1);

use DateTimeImmutable;
use Exception;
use RuntimeException;

final class LogService
{
    private LogRepository $repository;
    private Config $config;

    public function __construct(LogRepository $repository, Config $config)
    {
        $this->repository = $repository;
        $this->config = $config;
    }

    /**
     * @return array<string, mixed>
     */
    public function getLogs(array $filters, int $page, int $perPage): array
    {
        if ($perPage <= 0) {
            $perPage = $this->config->getDefaultPerPage();
        }

        $perPage = max(1, min($perPage, $this->config->getMaxPerPage()));
        $page = max(1, $page);

        $normalizedFilters = $this->normalizeFilters($filters);
        $offset = ($page - 1) * $perPage;

        $items = $this->repository->fetchLogs($normalizedFilters, $perPage, $offset);
        $total = $this->repository->countLogs($normalizedFilters);

        return [
            'data' => array_map([$this, 'mapListItem'], $items),
            'pagination' => [
                'current_page' => $page,
                'per_page' => $perPage,
                'total' => $total,
                'total_pages' => $perPage > 0 ? max(1, (int) ceil($total / $perPage)) : 1,
            ],
            'availableFilters' => [
                'users' => $this->repository->getDistinctUsers(),
                'statuses' => $this->repository->getDistinctStatuses(),
            ],
        ];
    }

    public function getLogDetail(int $id): ?array
    {
        $log = $this->repository->findById($id);
        if ($log === null) {
            return null;
        }

        return $this->mapDetail($log);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getLogsForExport(array $filters): array
    {
        $normalizedFilters = $this->normalizeFilters($filters);
        $records = $this->repository->fetchAllForExport($normalizedFilters);

        return array_map([$this, 'mapExportItem'], $records);
    }

    public function buildExportFilename(array $filters): string
    {
        $normalizedFilters = $this->normalizeFilters($filters);
        $parts = [];

        if (!empty($normalizedFilters['start_date']) && !empty($normalizedFilters['end_date'])) {
            $parts[] = sprintf(
                '%s-%s',
                $this->formatForFilename($normalizedFilters['start_date']),
                $this->formatForFilename($normalizedFilters['end_date'])
            );
        }

        if (!empty($normalizedFilters['user'])) {
            $parts[] = 'user-' . preg_replace('/[^a-z0-9]+/i', '-', (string) $normalizedFilters['user']);
        }

        if (!empty($normalizedFilters['status'])) {
            $parts[] = 'status-' . preg_replace('/[^a-z0-9]+/i', '-', (string) $normalizedFilters['status']);
        }

        $suffix = empty($parts) ? 'all' : implode('_', array_filter($parts));

        return sprintf('logs_%s_%s.csv', $suffix, (new DateTimeImmutable())->format('Ymd_His'));
    }

    /**
     * @return array<string, mixed>
     */
    private function mapListItem(array $row): array
    {
        return [
            'id' => (int) $row['id'],
            'occurred_at' => $row['occurred_at'],
            'user' => $row['user_name'],
            'status' => $row['status'],
            'method' => $row['method'],
            'endpoint' => $row['endpoint'],
            'response_status' => (int) $row['response_status'],
            'duration_ms' => (int) $row['duration_ms'],
            'ip_address' => $row['ip_address'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function mapDetail(array $row): array
    {
        return [
            'id' => (int) $row['id'],
            'occurred_at' => $row['occurred_at'],
            'user' => $row['user_name'],
            'status' => $row['status'],
            'method' => $row['method'],
            'endpoint' => $row['endpoint'],
            'response_status' => (int) $row['response_status'],
            'duration_ms' => (int) $row['duration_ms'],
            'ip_address' => $row['ip_address'],
            'request_headers' => $this->decodeJsonSafely($row['request_headers']),
            'request_body' => $this->decodeJsonSafely($row['request_body']),
            'response_body' => $this->decodeJsonSafely($row['response_body']),
            'metadata' => $this->decodeJsonSafely($row['metadata']),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function mapExportItem(array $row): array
    {
        return [
            'ID' => (int) $row['id'],
            'Timestamp' => $row['occurred_at'],
            'User' => $row['user_name'],
            'Status' => $row['status'],
            'Method' => $row['method'],
            'Endpoint' => $row['endpoint'],
            'Response Status' => (int) $row['response_status'],
            'Duration (ms)' => (int) $row['duration_ms'],
            'IP Address' => $row['ip_address'],
            'Request Headers' => $row['request_headers'] ?? '',
            'Request Body' => $row['request_body'] ?? '',
            'Response Body' => $row['response_body'] ?? '',
            'Metadata' => $row['metadata'] ?? '',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function normalizeFilters(array $filters): array
    {
        $normalized = [
            'start_date' => null,
            'end_date' => null,
            'user' => $this->normalizeString($filters['user'] ?? null),
            'status' => $this->normalizeString($filters['status'] ?? null),
            'search' => $this->normalizeString($filters['search'] ?? null),
        ];

        if (!empty($filters['start_date'])) {
            $normalized['start_date'] = $this->parseDateBoundary($filters['start_date'], true);
        }

        if (!empty($filters['end_date'])) {
            $normalized['end_date'] = $this->parseDateBoundary($filters['end_date'], false);
        }

        return $normalized;
    }

    private function normalizeString($value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    private function parseDateBoundary(string $date, bool $isStart): string
    {
        try {
            $dateTime = new DateTimeImmutable($date);
        } catch (Exception $exception) {
            throw new RuntimeException('Invalid date provided for filtering', 0, $exception);
        }

        if ($isStart) {
            return $dateTime->setTime(0, 0, 0)->format('Y-m-d H:i:s');
        }

        return $dateTime->setTime(23, 59, 59)->format('Y-m-d H:i:s');
    }

    /**
     * @return array<string, mixed>|string|null
     */
    private function decodeJsonSafely(?string $value)
    {
        if ($value === null || $value === '') {
            return null;
        }

        $decoded = json_decode($value, true);
        if ($decoded === null && json_last_error() !== JSON_ERROR_NONE) {
            return $value;
        }

        return $decoded;
    }

    private function formatForFilename(string $value): string
    {
        return preg_replace('/[^0-9]+/', '', $value) ?? '';
    }
}
