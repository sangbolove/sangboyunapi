<?php

namespace App\Database;

use PDO;
use PDOException;

class Connection
{
    private static ?PDO $pdo = null;
    private static string $databasePath = __DIR__ . '/../../storage/database.sqlite';

    public static function setDatabasePath(string $path): void
    {
        self::$databasePath = $path;
        self::$pdo = null;
    }

    public static function reset(): void
    {
        self::$pdo = null;
    }

    public static function getPdo(): PDO
    {
        if (self::$pdo === null) {
            self::$pdo = self::buildConnection();
            self::migrate(self::$pdo);
        }

        return self::$pdo;
    }

    public static function migrate(PDO $pdo): void
    {
        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS security_settings (
                id INTEGER PRIMARY KEY CHECK (id = 1),
                threshold INTEGER NOT NULL,
                whitelist TEXT NOT NULL,
                updated_at TEXT NOT NULL
            )'
        );

        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS operation_logs (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                action TEXT NOT NULL,
                details TEXT,
                created_at TEXT NOT NULL
            )'
        );

        self::ensureDefaultSettings($pdo);
    }

    public static function makeTestConnection(): PDO
    {
        $pdo = new PDO('sqlite::memory:');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        self::migrate($pdo);

        return $pdo;
    }

    private static function buildConnection(): PDO
    {
        if (self::$databasePath !== ':memory:' && !is_dir(dirname(self::$databasePath))) {
            if (!mkdir($concurrentDirectory = dirname(self::$databasePath), 0777, true) && !is_dir($concurrentDirectory)) {
                throw new PDOException('Unable to create database directory.');
            }
        }

        $dsn = self::$databasePath === ':memory:'
            ? 'sqlite::memory:'
            : 'sqlite:' . self::$databasePath;

        $pdo = new PDO($dsn);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        return $pdo;
    }

    private static function ensureDefaultSettings(PDO $pdo): void
    {
        $statement = $pdo->query('SELECT COUNT(*) AS count FROM security_settings WHERE id = 1');
        $row = $statement->fetch(PDO::FETCH_ASSOC);
        if ((int)($row['count'] ?? 0) === 0) {
            $now = (new \DateTimeImmutable())->format('c');
            $insert = $pdo->prepare('INSERT INTO security_settings (id, threshold, whitelist, updated_at) VALUES (1, :threshold, :whitelist, :updated_at)');
            $insert->execute([
                ':threshold' => 5,
                ':whitelist' => json_encode([], JSON_THROW_ON_ERROR),
                ':updated_at' => $now,
            ]);
        }
    }
}
