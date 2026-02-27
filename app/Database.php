<?php

namespace App;

use PDO;

class Database
{
    private PDO $connection;

    public function __construct(string $databaseFile = __DIR__ . '/../data/database.sqlite')
    {
        $directory = dirname($databaseFile);
        if (!is_dir($directory)) {
            mkdir($directory, 0777, true);
        }

        $this->connection = new PDO('sqlite:' . $databaseFile);
        $this->connection->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->connection->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $this->connection->exec('PRAGMA foreign_keys = ON');

        $this->initialiseSchema();
    }

    public function getConnection(): PDO
    {
        return $this->connection;
    }

    private function initialiseSchema(): void
    {
        $schemaStatements = [
            'CREATE TABLE IF NOT EXISTS apis (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT,
                version TEXT,
                description TEXT,
                endpoint TEXT,
                method TEXT,
                response_example TEXT,
                publish_environment TEXT,
                publish_notes TEXT,
                status TEXT NOT NULL DEFAULT "draft",
                created_at TEXT NOT NULL,
                updated_at TEXT NOT NULL
            )',
            'CREATE TABLE IF NOT EXISTS api_parameters (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                api_id INTEGER NOT NULL,
                parameter_order INTEGER NOT NULL,
                name TEXT,
                type TEXT,
                is_required INTEGER NOT NULL DEFAULT 0,
                description TEXT,
                example TEXT,
                created_at TEXT NOT NULL,
                updated_at TEXT NOT NULL,
                FOREIGN KEY(api_id) REFERENCES apis(id) ON DELETE CASCADE
            )'
        ];

        foreach ($schemaStatements as $statement) {
            $this->connection->exec($statement);
        }
    }
}
