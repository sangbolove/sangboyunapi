<?php

namespace App\Repository;

use DateTimeImmutable;
use PDO;
use RuntimeException;
use App\Database\Connection;

class ReminderRepository
{
    private PDO $pdo;

    public function __construct(Connection $connection)
    {
        $this->pdo = $connection->pdo();
        $this->ensureSchema();
    }

    private function ensureSchema(): void
    {
        $sql = <<<SQL
            CREATE TABLE IF NOT EXISTS reminders (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                domain TEXT NOT NULL,
                port INTEGER NOT NULL DEFAULT 443,
                name TEXT,
                threshold_days INTEGER NOT NULL,
                expiry_date TEXT NOT NULL,
                days_until_expiry INTEGER NOT NULL,
                status TEXT NOT NULL,
                message TEXT,
                email_recipients TEXT NOT NULL,
                created_at TEXT NOT NULL,
                updated_at TEXT NOT NULL,
                sent_at TEXT,
                UNIQUE(domain, port, threshold_days, expiry_date)
            )
        SQL;

        $this->pdo->exec($sql);
    }

    public function findByUniqueKey(string $domain, int $port, int $thresholdDays, DateTimeImmutable $expiryDate): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM reminders WHERE domain = :domain AND port = :port AND threshold_days = :threshold AND expiry_date = :expiry LIMIT 1');
        $stmt->execute([
            ':domain' => $domain,
            ':port' => $port,
            ':threshold' => $thresholdDays,
            ':expiry' => $expiryDate->format(DATE_ATOM),
        ]);

        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? $this->hydrate($row) : null;
    }

    public function create(array $data): array
    {
        $now = new DateTimeImmutable('now');
        $stmt = $this->pdo->prepare(
            'INSERT INTO reminders (domain, port, name, threshold_days, expiry_date, days_until_expiry, status, message, email_recipients, created_at, updated_at, sent_at)
             VALUES (:domain, :port, :name, :threshold_days, :expiry_date, :days_until_expiry, :status, :message, :email_recipients, :created_at, :updated_at, :sent_at)'
        );

        $result = $stmt->execute([
            ':domain' => $data['domain'],
            ':port' => $data['port'],
            ':name' => $data['name'] ?? null,
            ':threshold_days' => $data['threshold_days'],
            ':expiry_date' => $data['expiry_date']->format(DATE_ATOM),
            ':days_until_expiry' => $data['days_until_expiry'],
            ':status' => $data['status'] ?? 'pending',
            ':message' => $data['message'] ?? null,
            ':email_recipients' => json_encode(array_values($data['email_recipients'] ?? []), JSON_THROW_ON_ERROR),
            ':created_at' => $now->format(DATE_ATOM),
            ':updated_at' => $now->format(DATE_ATOM),
            ':sent_at' => isset($data['sent_at']) ? $data['sent_at']->format(DATE_ATOM) : null,
        ]);

        if (!$result) {
            throw new RuntimeException('Unable to create reminder record.');
        }

        $data['id'] = (int) $this->pdo->lastInsertId();
        $data['status'] = $data['status'] ?? 'pending';
        $data['created_at'] = $now;
        $data['updated_at'] = $now;
        $data['sent_at'] = $data['sent_at'] ?? null;

        return $data;
    }

    public function updateStatus(int $id, string $status, ?string $message = null, ?DateTimeImmutable $sentAt = null): void
    {
        $stmt = $this->pdo->prepare('UPDATE reminders SET status = :status, message = :message, sent_at = :sent_at, updated_at = :updated_at WHERE id = :id');
        $stmt->execute([
            ':status' => $status,
            ':message' => $message,
            ':sent_at' => $sentAt ? $sentAt->format(DATE_ATOM) : null,
            ':updated_at' => (new DateTimeImmutable('now'))->format(DATE_ATOM),
            ':id' => $id,
        ]);
    }

    public function all(?string $status = null): array
    {
        if ($status) {
            $stmt = $this->pdo->prepare('SELECT * FROM reminders WHERE status = :status ORDER BY expiry_date ASC, threshold_days ASC');
            $stmt->execute([':status' => $status]);
        } else {
            $stmt = $this->pdo->query('SELECT * FROM reminders ORDER BY expiry_date ASC, threshold_days ASC');
        }

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return array_map(fn (array $row) => $this->hydrate($row), $rows);
    }

    private function hydrate(array $row): array
    {
        return [
            'id' => (int) $row['id'],
            'domain' => $row['domain'],
            'port' => (int) $row['port'],
            'name' => $row['name'],
            'threshold_days' => (int) $row['threshold_days'],
            'expiry_date' => new DateTimeImmutable($row['expiry_date']),
            'days_until_expiry' => (int) $row['days_until_expiry'],
            'status' => $row['status'],
            'message' => $row['message'],
            'email_recipients' => json_decode($row['email_recipients'], true, 512, JSON_THROW_ON_ERROR) ?: [],
            'created_at' => new DateTimeImmutable($row['created_at']),
            'updated_at' => new DateTimeImmutable($row['updated_at']),
            'sent_at' => $row['sent_at'] ? new DateTimeImmutable($row['sent_at']) : null,
        ];
    }
}
