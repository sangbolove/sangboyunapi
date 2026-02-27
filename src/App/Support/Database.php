<?php

declare(strict_types=1);

namespace App\Support;

use PDO;
use PDOException;

final class Database
{
    private static ?PDO $connection = null;

    public static function connection(): PDO
    {
        if (self::$connection === null) {
            $dbPath = Config::get('database.path');

            if ($dbPath === null) {
                throw new \RuntimeException('Database path not configured.');
            }

            $directory = dirname($dbPath);
            if (!is_dir($directory)) {
                if (!mkdir($directory, 0777, true) && !is_dir($directory)) {
                    throw new \RuntimeException('Failed to create database directory: ' . $directory);
                }
            }

            try {
                self::$connection = new PDO('sqlite:' . $dbPath);
                self::$connection->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                self::$connection->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            } catch (PDOException $exception) {
                throw new \RuntimeException('Unable to connect to database: ' . $exception->getMessage(), 0, $exception);
            }

            self::migrate(self::$connection);
        }

        return self::$connection;
    }

    private static function migrate(PDO $pdo): void
    {
        $pdo->exec('CREATE TABLE IF NOT EXISTS users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            email TEXT NOT NULL UNIQUE,
            password_hash TEXT NOT NULL,
            failed_attempts INTEGER NOT NULL DEFAULT 0,
            locked_until INTEGER NULL,
            created_at INTEGER NOT NULL
        )');

        $pdo->exec('CREATE TABLE IF NOT EXISTS password_resets (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER NOT NULL,
            token_hash TEXT NOT NULL,
            expires_at INTEGER NOT NULL,
            used_at INTEGER NULL,
            created_at INTEGER NOT NULL,
            FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
        )');
        $pdo->exec('CREATE TABLE IF NOT EXISTS apis (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            slug TEXT NOT NULL,
            version TEXT NOT NULL,
            method TEXT NOT NULL,
            path TEXT NOT NULL,
            base_url TEXT NULL,
            description TEXT NULL,
            request_example TEXT NULL,
            response_example TEXT NULL,
            is_active INTEGER NOT NULL DEFAULT 1,
            created_by INTEGER NULL,
            created_at INTEGER NOT NULL,
            updated_at INTEGER NOT NULL,
            FOREIGN KEY(created_by) REFERENCES users(id) ON DELETE SET NULL
        )');
        $pdo->exec('CREATE UNIQUE INDEX IF NOT EXISTS idx_apis_slug_version ON apis(slug, version)');
        $pdo->exec('CREATE TABLE IF NOT EXISTS api_import_logs (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER NULL,
            file_name TEXT,
            success_count INTEGER NOT NULL,
            failure_count INTEGER NOT NULL,
            errors_json TEXT,
            created_at INTEGER NOT NULL,
            FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE SET NULL
        )');

        self::seedDefaultUser($pdo);
    }

    private static function seedDefaultUser(PDO $pdo): void
    {
        $statement = $pdo->query('SELECT COUNT(*) FROM users');
        $count = (int) $statement->fetchColumn();

        if ($count > 0) {
            return;
        }

        $email = 'user@example.com';
        $passwordHash = password_hash('Password123!', PASSWORD_DEFAULT);
        $now = time();

        $insert = $pdo->prepare('INSERT INTO users (email, password_hash, failed_attempts, locked_until, created_at) VALUES (:email, :password_hash, 0, NULL, :created_at)');
        $insert->execute([
            'email' => $email,
            'password_hash' => $passwordHash,
            'created_at' => $now,
        ]);
    }
}
