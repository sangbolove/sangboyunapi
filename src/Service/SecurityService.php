<?php

namespace App\Service;

use App\Model\SecuritySettings;
use App\Repository\OperationLogRepository;
use App\Repository\SecuritySettingsRepository;
use InvalidArgumentException;

class SecurityService
{
    public function __construct(
        private readonly SecuritySettingsRepository $settingsRepository,
        private readonly OperationLogRepository $logRepository,
    ) {
    }

    public function getSettings(): SecuritySettings
    {
        return $this->settingsRepository->getSettings();
    }

    public function updateSettings(int $threshold, array $whitelist): SecuritySettings
    {
        if ($threshold < 1) {
            throw new InvalidArgumentException('阈值必须为正整数');
        }

        $normalizedWhitelist = $this->normalizeWhitelist($whitelist);

        $settings = new SecuritySettings($threshold, $normalizedWhitelist);
        $this->settingsRepository->save($settings);

        $this->logRepository->add('更新安全设置', json_encode([
            'threshold' => $threshold,
            'whitelist' => $normalizedWhitelist,
        ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));

        return $settings;
    }

    private function normalizeWhitelist(array $whitelist): array
    {
        $filtered = [];

        foreach ($whitelist as $entry) {
            $value = trim((string) $entry);
            if ($value === '') {
                continue;
            }

            if (!filter_var($value, FILTER_VALIDATE_IP)) {
                throw new InvalidArgumentException(sprintf('无效的 IP 地址：%s', $value));
            }

            $filtered[] = $value;
        }

        return array_values(array_unique($filtered));
    }
}
