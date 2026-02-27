<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Support\Database;
use PDO;

final class ApiRepository
{
    private PDO $connection;

    public function __construct()
    {
        $this->connection = Database::connection();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function all(): array
    {
        $statement = $this->connection->query('SELECT * FROM apis ORDER BY name ASC, version ASC');
        $records = $statement->fetchAll();

        return is_array($records) ? $records : [];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function recent(int $limit = 10): array
    {
        $limit = max(1, $limit);
        $statement = $this->connection->prepare('SELECT * FROM apis ORDER BY created_at DESC LIMIT :limit');
        $statement->bindValue(':limit', $limit, PDO::PARAM_INT);
        $statement->execute();
        $records = $statement->fetchAll();

        return is_array($records) ? $records : [];
    }

    public function count(): int
    {
        $statement = $this->connection->query('SELECT COUNT(*) FROM apis');

        return (int) $statement->fetchColumn();
    }

    public function existsBySlugAndVersion(string $slug, string $version): bool
    {
        $statement = $this->connection->prepare('SELECT COUNT(*) FROM apis WHERE slug = :slug AND version = :version');
        $statement->execute([
            'slug' => $slug,
            'version' => $version,
        ]);

        return (int) $statement->fetchColumn() > 0;
    }

    /**
     * @param array<int, array<string, mixed>> $records
     */
    public function insertMany(array $records): void
    {
        if ($records === []) {
            return;
        }

        $this->connection->beginTransaction();

        try {
            $statement = $this->connection->prepare(
                'INSERT INTO apis (name, slug, version, method, path, base_url, description, request_example, response_example, is_active, created_by, created_at, updated_at)
                 VALUES (:name, :slug, :version, :method, :path, :base_url, :description, :request_example, :response_example, :is_active, :created_by, :created_at, :updated_at)'
            );

            foreach ($records as $record) {
                $statement->execute([
                    'name' => $record['name'],
                    'slug' => $record['slug'],
                    'version' => $record['version'],
                    'method' => $record['method'],
                    'path' => $record['path'],
                    'base_url' => $record['base_url'],
                    'description' => $record['description'],
                    'request_example' => $record['request_example'],
                    'response_example' => $record['response_example'],
                    'is_active' => $record['is_active'] ? 1 : 0,
                    'created_by' => $record['created_by'],
                    'created_at' => $record['created_at'],
                    'updated_at' => $record['updated_at'],
                ]);
            }

            $this->connection->commit();
        } catch (\Throwable $exception) {
            $this->connection->rollBack();

            throw $exception;
        }
    }

    /**
     * @return array<string, bool>
     */
    public function existingSlugVersionMap(): array
    {
        $statement = $this->connection->query('SELECT slug, version FROM apis');
        $map = [];

        while ($row = $statement->fetch()) {
            if (!isset($row['slug'], $row['version'])) {
                continue;
            }

            $map[$row['slug'] . '::' . $row['version']] = true;
        }

        return $map;
    }
}
