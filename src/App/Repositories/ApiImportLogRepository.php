<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Support\Database;
use PDO;

final class ApiImportLogRepository
{
    private PDO $connection;

    public function __construct()
    {
        $this->connection = Database::connection();
    }

    /**
     * @param array{user_id: int|null, file_name: string|null, success_count: int, failure_count: int, errors_json: string, created_at: int} $payload
     */
    public function create(array $payload): void
    {
        $statement = $this->connection->prepare(
            'INSERT INTO api_import_logs (user_id, file_name, success_count, failure_count, errors_json, created_at)
             VALUES (:user_id, :file_name, :success_count, :failure_count, :errors_json, :created_at)'
        );

        $statement->execute([
            'user_id' => $payload['user_id'],
            'file_name' => $payload['file_name'],
            'success_count' => $payload['success_count'],
            'failure_count' => $payload['failure_count'],
            'errors_json' => $payload['errors_json'],
            'created_at' => $payload['created_at'],
        ]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function latest(int $limit = 5): array
    {
        $limit = max(1, $limit);
        $statement = $this->connection->prepare(
            'SELECT * FROM api_import_logs ORDER BY created_at DESC LIMIT :limit'
        );
        $statement->bindValue(':limit', $limit, PDO::PARAM_INT);
        $statement->execute();

        $records = $statement->fetchAll();

        return is_array($records) ? $records : [];
    }
}
