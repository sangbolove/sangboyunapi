<?php

declare(strict_types=1);

use DateInterval;
use DateTimeImmutable;
use PDO;
use PDOException;
use RuntimeException;

final class LogRepository
{
    private PDO $connection;

    public function __construct(Database $database)
    {
        $this->connection = $database->getConnection();
    }

    public function initialize(): void
    {
        $this->connection->exec(
            'CREATE TABLE IF NOT EXISTS logs (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                occurred_at TEXT NOT NULL,
                user_name TEXT NOT NULL,
                status TEXT NOT NULL,
                method TEXT NOT NULL,
                endpoint TEXT NOT NULL,
                response_status INTEGER NOT NULL,
                duration_ms INTEGER NOT NULL,
                ip_address TEXT NOT NULL,
                request_headers TEXT NOT NULL,
                request_body TEXT,
                response_body TEXT,
                metadata TEXT
            )'
        );

        $this->connection->exec('CREATE INDEX IF NOT EXISTS idx_logs_occurred_at ON logs (occurred_at DESC)');
        $this->connection->exec('CREATE INDEX IF NOT EXISTS idx_logs_user ON logs (user_name)');
        $this->connection->exec('CREATE INDEX IF NOT EXISTS idx_logs_status ON logs (status)');
    }

    public function seed(): void
    {
        $countStatement = $this->connection->query('SELECT COUNT(*) as aggregate FROM logs');
        $count = (int) $countStatement->fetchColumn();
        if ($count > 0) {
            return;
        }

        $users = ['alice', 'bob', 'charlie', 'daniel', 'eva'];
        $statuses = ['success', 'warning', 'error'];
        $methods = ['GET', 'POST', 'PUT', 'DELETE'];
        $endpoints = [
            '/api/users',
            '/api/orders',
            '/api/payments',
            '/api/inventory',
            '/api/auth/login',
            '/api/notifications',
        ];

        $now = new DateTimeImmutable();
        $random = random_int(40, 65);
        $this->connection->beginTransaction();
        try {
            $statement = $this->connection->prepare(
                'INSERT INTO logs (
                    occurred_at,
                    user_name,
                    status,
                    method,
                    endpoint,
                    response_status,
                    duration_ms,
                    ip_address,
                    request_headers,
                    request_body,
                    response_body,
                    metadata
                ) VALUES (
                    :occurred_at,
                    :user_name,
                    :status,
                    :method,
                    :endpoint,
                    :response_status,
                    :duration_ms,
                    :ip_address,
                    :request_headers,
                    :request_body,
                    :response_body,
                    :metadata
                )'
            );

            for ($i = 0; $i < $random; $i++) {
                $user = $users[array_rand($users)];
                $status = $statuses[array_rand($statuses)];
                $method = $methods[array_rand($methods)];
                $endpoint = $endpoints[array_rand($endpoints)];
                $timestamp = $now->sub(new DateInterval('PT' . ($i * random_int(5, 45)) . 'M'));
                $responseStatus = $status === 'error' ? 500 : ($status === 'warning' ? 202 : 200);
                $duration = random_int(45, 1200);
                $ipAddress = sprintf('192.168.%d.%d', random_int(0, 2), random_int(10, 250));

                $requestHeaders = json_encode([
                    'Accept' => 'application/json',
                    'User-Agent' => 'LogClient/1.0 (' . ucfirst($user) . ')',
                    'X-Request-ID' => bin2hex(random_bytes(6)),
                ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

                $requestPayload = json_encode([
                    'sample' => 'payload',
                    'user' => $user,
                    'action' => $endpoint,
                ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

                $responsePayload = json_encode([
                    'status' => $status,
                    'message' => $status === 'success' ? 'Operation completed' : 'Check request details',
                ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

                $metadata = json_encode([
                    'duration_ms' => $duration,
                    'ip_address' => $ipAddress,
                    'trace_id' => bin2hex(random_bytes(8)),
                ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

                $statement->execute([
                    ':occurred_at' => $timestamp->format('Y-m-d H:i:s'),
                    ':user_name' => $user,
                    ':status' => $status,
                    ':method' => $method,
                    ':endpoint' => $endpoint,
                    ':response_status' => $responseStatus,
                    ':duration_ms' => $duration,
                    ':ip_address' => $ipAddress,
                    ':request_headers' => $requestHeaders,
                    ':request_body' => $requestPayload,
                    ':response_body' => $responsePayload,
                    ':metadata' => $metadata,
                ]);
            }

            $this->connection->commit();
        } catch (PDOException $exception) {
            $this->connection->rollBack();
            throw new RuntimeException('Unable to seed logs table: ' . $exception->getMessage(), 0, $exception);
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function fetchLogs(array $filters, int $limit, int $offset): array
    {
        [$whereClause, $params] = $this->buildFilterClause($filters);

        $sql = 'SELECT id, occurred_at, user_name, status, method, endpoint, response_status, duration_ms, ip_address
                FROM logs ' . $whereClause . '
                ORDER BY datetime(occurred_at) DESC
                LIMIT :limit OFFSET :offset';

        $statement = $this->connection->prepare($sql);
        foreach ($params as $key => $value) {
            $statement->bindValue($key, $value);
        }
        $statement->bindValue(':limit', $limit, PDO::PARAM_INT);
        $statement->bindValue(':offset', $offset, PDO::PARAM_INT);
        $statement->execute();

        return (array) $statement->fetchAll();
    }

    public function countLogs(array $filters): int
    {
        [$whereClause, $params] = $this->buildFilterClause($filters);
        $statement = $this->connection->prepare('SELECT COUNT(*) FROM logs ' . $whereClause);
        foreach ($params as $key => $value) {
            $statement->bindValue($key, $value);
        }
        $statement->execute();

        return (int) $statement->fetchColumn();
    }

    public function findById(int $id): ?array
    {
        $statement = $this->connection->prepare('SELECT * FROM logs WHERE id = :id');
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->execute();
        $result = $statement->fetch();

        return $result === false ? null : $result;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function fetchAllForExport(array $filters): array
    {
        [$whereClause, $params] = $this->buildFilterClause($filters);
        $statement = $this->connection->prepare('SELECT * FROM logs ' . $whereClause . ' ORDER BY datetime(occurred_at) DESC');
        foreach ($params as $key => $value) {
            $statement->bindValue($key, $value);
        }
        $statement->execute();

        return (array) $statement->fetchAll();
    }

    /**
     * @return array<int, string>
     */
    public function getDistinctUsers(): array
    {
        $statement = $this->connection->query('SELECT DISTINCT user_name FROM logs ORDER BY user_name ASC');
        return array_map(static fn (array $row): string => (string) $row['user_name'], $statement->fetchAll());
    }

    /**
     * @return array<int, string>
     */
    public function getDistinctStatuses(): array
    {
        $statement = $this->connection->query('SELECT DISTINCT status FROM logs ORDER BY status ASC');
        return array_map(static fn (array $row): string => (string) $row['status'], $statement->fetchAll());
    }

    /**
     * @return array{0:string,1:array<string,mixed>}
     */
    private function buildFilterClause(array $filters): array
    {
        $conditions = [];
        $params = [];

        if (!empty($filters['start_date'])) {
            $conditions[] = 'datetime(occurred_at) >= datetime(:start_date)';
            $params[':start_date'] = $filters['start_date'];
        }

        if (!empty($filters['end_date'])) {
            $conditions[] = 'datetime(occurred_at) <= datetime(:end_date)';
            $params[':end_date'] = $filters['end_date'];
        }

        if (!empty($filters['user'])) {
            $conditions[] = 'user_name = :user';
            $params[':user'] = $filters['user'];
        }

        if (!empty($filters['status'])) {
            $conditions[] = 'status = :status';
            $params[':status'] = $filters['status'];
        }

        if (!empty($filters['search'])) {
            $conditions[] = '(endpoint LIKE :search OR method LIKE :search OR request_body LIKE :search OR response_body LIKE :search)';
            $params[':search'] = '%' . $filters['search'] . '%';
        }

        if (empty($conditions)) {
            return ['WHERE 1=1', $params];
        }

        return ['WHERE ' . implode(' AND ', $conditions), $params];
    }
}
