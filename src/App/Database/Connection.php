<?php

namespace App\Database;

use PDO;
use PDOException;
use RuntimeException;

class Connection
{
    private PDO $pdo;

    public function __construct(string $path)
    {
        $directory = dirname($path);
        if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
            throw new RuntimeException(sprintf('Unable to create database directory: %s', $directory));
        }

        try {
            $this->pdo = new PDO('sqlite:' . $path);
            $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->pdo->exec('PRAGMA foreign_keys = ON');
        } catch (PDOException $exception) {
            throw new RuntimeException('Unable to create database connection: ' . $exception->getMessage(), 0, $exception);
        }
    }

    public static function fromConfig(array $config): self
    {
        if (!isset($config['database']['path'])) {
            throw new RuntimeException('Database path missing from configuration.');
        }

        return new self($config['database']['path']);
    }

    public function pdo(): PDO
    {
        return $this->pdo;
    }
}
