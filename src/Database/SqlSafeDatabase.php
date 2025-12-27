<?php

declare(strict_types=1);

namespace App\Database;

use PDO;

class SqlSafeDatabase
{
    private PDO $pdo;

    public function __construct(string $dsn, ?string $username = null, ?string $password = null, array $options = [])
    {
        $defaults = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];

        $options = $options + $defaults;

        $this->pdo = new PDO($dsn, $username ?? '', $password ?? '', $options);
    }

    public function initialize(): void
    {
        $this->pdo->exec(
            'CREATE TABLE IF NOT EXISTS messages (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT NOT NULL,
                message TEXT NOT NULL,
                created_at TEXT NOT NULL
            )'
        );
    }

    public function insertMessage(string $name, string $message): void
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO messages (name, message, created_at) VALUES (:name, :message, :created_at)'
        );

        $statement->execute([
            ':name' => $name,
            ':message' => $message,
            ':created_at' => date('c'),
        ]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function fetchMessages(): array
    {
        $statement = $this->pdo->prepare('SELECT name, message, created_at FROM messages ORDER BY id DESC');
        $statement->execute();

        return $statement->fetchAll();
    }

    public function runStatement(string $query, array $parameters = []): bool
    {
        $statement = $this->pdo->prepare($query);

        return $statement->execute($parameters);
    }

    public function getPdo(): PDO
    {
        return $this->pdo;
    }
}
