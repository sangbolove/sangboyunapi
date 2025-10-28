<?php

namespace App\Repository;

use DateTimeImmutable;
use DateTimeInterface;
use PDO;

class OperationLogRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function add(string $action, ?string $details = null): void
    {
        $statement = $this->pdo->prepare('INSERT INTO operation_logs (action, details, created_at) VALUES (:action, :details, :created_at)');
        $statement->execute([
            ':action' => $action,
            ':details' => $details,
            ':created_at' => (new DateTimeImmutable())->format('c'),
        ]);
    }

    public function recent(int $limit = 20): array
    {
        $statement = $this->pdo->prepare('SELECT id, action, details, created_at FROM operation_logs ORDER BY created_at DESC, id DESC LIMIT :limit');
        $statement->bindValue(':limit', $limit, PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function findInRange(?DateTimeInterface $from, ?DateTimeInterface $to): array
    {
        $query = 'SELECT id, action, details, created_at FROM operation_logs WHERE 1 = 1';
        $params = [];

        if ($from !== null) {
            $query .= ' AND created_at >= :from';
            $params[':from'] = $from->format('c');
        }

        if ($to !== null) {
            $query .= ' AND created_at <= :to';
            $params[':to'] = $to->format('c');
        }

        $query .= ' ORDER BY created_at ASC, id ASC';

        $statement = $this->pdo->prepare($query);
        foreach ($params as $param => $value) {
            $statement->bindValue($param, $value);
        }

        $statement->execute();

        return $statement->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function count(): int
    {
        $statement = $this->pdo->query('SELECT COUNT(*) AS total FROM operation_logs');
        $row = $statement->fetch(PDO::FETCH_ASSOC);

        return (int) ($row['total'] ?? 0);
    }
}
