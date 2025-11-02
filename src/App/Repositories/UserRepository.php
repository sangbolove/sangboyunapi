<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Support\Database;
use PDO;

final class UserRepository
{
    private PDO $connection;

    public function __construct()
    {
        $this->connection = Database::connection();
    }

    public function findByEmail(string $email): ?array
    {
        $statement = $this->connection->prepare('SELECT * FROM users WHERE email = :email');
        $statement->execute(['email' => $email]);
        $user = $statement->fetch();

        return $user ?: null;
    }

    public function findById(int $id): ?array
    {
        $statement = $this->connection->prepare('SELECT * FROM users WHERE id = :id');
        $statement->execute(['id' => $id]);
        $user = $statement->fetch();

        return $user ?: null;
    }

    public function resetFailedAttempts(int $userId): void
    {
        $statement = $this->connection->prepare('UPDATE users SET failed_attempts = 0, locked_until = NULL WHERE id = :id');
        $statement->execute(['id' => $userId]);
    }

    public function incrementFailedAttempts(int $userId, int $maxAttempts, int $lockDurationMinutes): array
    {
        $this->connection->beginTransaction();

        try {
            $statement = $this->connection->prepare('SELECT failed_attempts FROM users WHERE id = :id');
            $statement->execute(['id' => $userId]);
            $failedAttempts = (int) $statement->fetchColumn();

            $failedAttempts++;
            $lockedUntil = null;

            if ($failedAttempts >= $maxAttempts) {
                $lockedUntil = time() + ($lockDurationMinutes * 60);
                $failedAttempts = 0;
            }

            $update = $this->connection->prepare('UPDATE users SET failed_attempts = :failed_attempts, locked_until = :locked_until WHERE id = :id');
            $update->execute([
                'failed_attempts' => $failedAttempts,
                'locked_until' => $lockedUntil,
                'id' => $userId,
            ]);

            $this->connection->commit();
        } catch (\Throwable $exception) {
            $this->connection->rollBack();
            throw $exception;
        }

        return [
            'failed_attempts' => $failedAttempts,
            'locked_until' => $lockedUntil,
        ];
    }

    public function clearLockIfExpired(int $userId): void
    {
        $update = $this->connection->prepare('UPDATE users SET locked_until = NULL, failed_attempts = 0 WHERE id = :id');
        $update->execute(['id' => $userId]);
    }

    public function updatePassword(int $userId, string $passwordHash): void
    {
        $statement = $this->connection->prepare('UPDATE users SET password_hash = :password_hash, failed_attempts = 0, locked_until = NULL WHERE id = :id');
        $statement->execute([
            'password_hash' => $passwordHash,
            'id' => $userId,
        ]);
    }
}
