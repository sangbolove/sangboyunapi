<?php

declare(strict_types=1);

use PDO;
use PDOException;

final class Database
{
    private PDO $connection;

    public function __construct(string $dbPath)
    {
        $directory = dirname($dbPath);
        if (!is_dir($directory)) {
            mkdir($directory, 0777, true);
        }

        try {
            $this->connection = new PDO('sqlite:' . $dbPath);
            $this->connection->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->connection->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            $this->connection->exec('PRAGMA foreign_keys = ON');
        } catch (PDOException $exception) {
            throw new RuntimeException('Unable to connect to the SQLite database: ' . $exception->getMessage(), 0, $exception);
        }
    }

    public function getConnection(): PDO
    {
        return $this->connection;
    }
}
