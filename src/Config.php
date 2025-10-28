<?php

declare(strict_types=1);

final class Config
{
    private string $dbPath;
    private int $defaultPerPage;
    private int $maxPerPage;

    public function __construct(string $rootDir)
    {
        $this->dbPath = rtrim($rootDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR . 'logs.sqlite';
        $this->defaultPerPage = 10;
        $this->maxPerPage = 100;
    }

    public function getDbPath(): string
    {
        return $this->dbPath;
    }

    public function getDefaultPerPage(): int
    {
        return $this->defaultPerPage;
    }

    public function getMaxPerPage(): int
    {
        return $this->maxPerPage;
    }
}
