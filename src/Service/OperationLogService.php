<?php

namespace App\Service;

use App\Repository\OperationLogRepository;
use DateTimeInterface;

class OperationLogService
{
    public function __construct(private readonly OperationLogRepository $repository)
    {
    }

    public function recent(int $limit = 20): array
    {
        return $this->repository->recent($limit);
    }

    public function exportCsv(?DateTimeInterface $from, ?DateTimeInterface $to): string
    {
        $rows = $this->repository->findInRange($from, $to);

        $handle = fopen('php://temp', 'r+');
        fputcsv($handle, ['ID', '动作', '详情', '时间']);

        foreach ($rows as $row) {
            fputcsv($handle, [
                $row['id'],
                $row['action'],
                $row['details'],
                $row['created_at'],
            ]);
        }

        rewind($handle);
        $csv = stream_get_contents($handle) ?: '';
        fclose($handle);

        return $csv;
    }
}
