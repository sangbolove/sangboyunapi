<?php

namespace App;

use DateTimeImmutable;
use PDO;
use Throwable;

class ApiRepository
{
    private PDO $connection;

    public function __construct(Database $database)
    {
        $this->connection = $database->getConnection();
    }

    public function saveDraft(array $wizardData, ?int $apiId = null): int
    {
        return $this->persist($wizardData, 'draft', $apiId);
    }

    public function publish(array $wizardData, ?int $apiId = null): int
    {
        return $this->persist($wizardData, 'published', $apiId);
    }

    public function find(int $id): ?array
    {
        $stmt = $this->connection->prepare('SELECT * FROM apis WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $api = $stmt->fetch();

        if (!$api) {
            return null;
        }

        $paramsStmt = $this->connection->prepare('SELECT * FROM api_parameters WHERE api_id = :api_id ORDER BY parameter_order ASC');
        $paramsStmt->execute([':api_id' => $id]);
        $parameters = $paramsStmt->fetchAll();

        return [
            'api' => $api,
            'parameters' => $parameters,
        ];
    }

    private function persist(array $wizardData, string $status, ?int $apiId): int
    {
        $now = (new DateTimeImmutable())->format(DATE_ATOM);
        $basic = $wizardData['basic'] ?? [];
        $publish = $wizardData['publish'] ?? [];
        $responseExample = $wizardData['response_example'] ?? null;

        $payload = [
            ':name' => $basic['name'] ?? null,
            ':version' => $basic['version'] ?? null,
            ':description' => $basic['description'] ?? null,
            ':endpoint' => $basic['endpoint'] ?? null,
            ':method' => $basic['method'] ?? null,
            ':response_example' => $responseExample,
            ':publish_environment' => $publish['environment'] ?? null,
            ':publish_notes' => $publish['notes'] ?? null,
            ':status' => $status,
            ':updated_at' => $now,
        ];

        $this->connection->beginTransaction();

        try {
            if ($apiId) {
                $payload[':id'] = $apiId;
                $update = $this->connection->prepare(
                    'UPDATE apis SET
                        name = :name,
                        version = :version,
                        description = :description,
                        endpoint = :endpoint,
                        method = :method,
                        response_example = :response_example,
                        publish_environment = :publish_environment,
                        publish_notes = :publish_notes,
                        status = :status,
                        updated_at = :updated_at
                    WHERE id = :id'
                );
                $update->execute($payload);
            } else {
                $payload[':created_at'] = $now;
                $insert = $this->connection->prepare(
                    'INSERT INTO apis (
                        name,
                        version,
                        description,
                        endpoint,
                        method,
                        response_example,
                        publish_environment,
                        publish_notes,
                        status,
                        created_at,
                        updated_at
                    ) VALUES (
                        :name,
                        :version,
                        :description,
                        :endpoint,
                        :method,
                        :response_example,
                        :publish_environment,
                        :publish_notes,
                        :status,
                        :created_at,
                        :updated_at
                    )'
                );
                $insert->execute($payload);
                $apiId = (int)$this->connection->lastInsertId();
            }

            $this->syncParameters($apiId, $wizardData['parameters'] ?? []);

            $this->connection->commit();
        } catch (Throwable $exception) {
            $this->connection->rollBack();
            throw $exception;
        }

        return (int)$apiId;
    }

    private function syncParameters(int $apiId, array $parameters): void
    {
        $deleteStmt = $this->connection->prepare('DELETE FROM api_parameters WHERE api_id = :api_id');
        $deleteStmt->execute([':api_id' => $apiId]);

        $insertStmt = $this->connection->prepare(
            'INSERT INTO api_parameters (
                api_id,
                parameter_order,
                name,
                type,
                is_required,
                description,
                example,
                created_at,
                updated_at
            ) VALUES (
                :api_id,
                :parameter_order,
                :name,
                :type,
                :is_required,
                :description,
                :example,
                :created_at,
                :updated_at
            )'
        );

        $timestamp = (new DateTimeImmutable())->format(DATE_ATOM);

        foreach ($parameters as $index => $parameter) {
            if ($this->isParameterEmpty($parameter)) {
                continue;
            }

            $insertStmt->execute([
                ':api_id' => $apiId,
                ':parameter_order' => $index + 1,
                ':name' => $parameter['name'] ?? null,
                ':type' => $parameter['type'] ?? null,
                ':is_required' => !empty($parameter['required']) ? 1 : 0,
                ':description' => $parameter['description'] ?? null,
                ':example' => $parameter['example'] ?? null,
                ':created_at' => $timestamp,
                ':updated_at' => $timestamp,
            ]);
        }
    }

    private function isParameterEmpty(array $parameter): bool
    {
        foreach (['name', 'type', 'description', 'example'] as $key) {
            if (!empty($parameter[$key])) {
                return false;
            }
        }

        return empty($parameter['required']);
    }
}
