<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Support\Database;
use PDO;

final class PasswordResetRepository
{
    private PDO $connection;

    public function __construct()
    {
        $this->connection = Database::connection();
    }

    public function create(int $userId, string $tokenHash, int $expiresAt): void
    {
        $statement = $this->connection->prepare('INSERT INTO password_resets (user_id, token_hash, expires_at, used_at, created_at) VALUES (:user_id, :token_hash, :expires_at, NULL, :created_at)');
        $statement->execute([
            'user_id' => $userId,
            'token_hash' => $tokenHash,
            'expires_at' => $expiresAt,
            'created_at' => time(),
        ]);
    }

    public function findValidByTokenHash(string $tokenHash): ?array
    {
        $statement = $this->connection->prepare('SELECT * FROM password_resets WHERE token_hash = :token_hash LIMIT 1');
        $statement->execute(['token_hash' => $tokenHash]);
        $reset = $statement->fetch();

        if (!$reset) {
            return null;
        }

        if ($reset['used_at'] !== null) {
            return null;
        }

        if ((int) $reset['expires_at'] < time()) {
            return null;
        }

        return $reset;
    }

    public function markAsUsed(int $resetId): void
    {
        $statement = $this->connection->prepare('UPDATE password_resets SET used_at = :used_at WHERE id = :id');
        $statement->execute([
            'used_at' => time(),
            'id' => $resetId,
        ]);
    }

    public function invalidateExistingTokens(int $userId): void
    {
        $statement = $this->connection->prepare('UPDATE password_resets SET used_at = :used_at WHERE user_id = :user_id AND used_at IS NULL');
        $statement->execute([
            'used_at' => time(),
            'user_id' => $userId,
        ]);
    }
}
