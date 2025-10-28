<?php

namespace App\Repository;

use App\Model\SecuritySettings;
use PDO;

class SecuritySettingsRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function getSettings(): SecuritySettings
    {
        $statement = $this->pdo->query('SELECT threshold, whitelist FROM security_settings WHERE id = 1 LIMIT 1');
        $row = $statement->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return new SecuritySettings(5, []);
        }

        $whitelist = json_decode($row['whitelist'], true);
        if (!is_array($whitelist)) {
            $whitelist = [];
        }

        return new SecuritySettings((int) $row['threshold'], $whitelist);
    }

    public function save(SecuritySettings $settings): void
    {
        $data = $settings->toArray();
        $now = (new \DateTimeImmutable())->format('c');

        $statement = $this->pdo->prepare('REPLACE INTO security_settings (id, threshold, whitelist, updated_at) VALUES (1, :threshold, :whitelist, :updated_at)');
        $statement->execute([
            ':threshold' => $data['threshold'],
            ':whitelist' => json_encode($data['whitelist'], JSON_THROW_ON_ERROR),
            ':updated_at' => $now,
        ]);
    }
}
