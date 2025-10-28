<?php

use App\Database\Connection;
use App\Repository\OperationLogRepository;
use App\Repository\SecuritySettingsRepository;
use App\Service\SecurityService;
use PDO;
use PHPUnit\Framework\TestCase;

class SecurityServiceTest extends TestCase
{
    private PDO $pdo;
    private SecurityService $service;
    private OperationLogRepository $logRepository;

    public function setUp(): void
    {
        $this->pdo = Connection::makeTestConnection();
        $settingsRepository = new SecuritySettingsRepository($this->pdo);
        $this->logRepository = new OperationLogRepository($this->pdo);
        $this->service = new SecurityService($settingsRepository, $this->logRepository);
    }

    public function testDefaultSettingsAreCreated(): void
    {
        $settings = $this->service->getSettings();

        $this->assertSame(5, $settings->getThreshold());
        $this->assertEquals([], $settings->getWhitelist());
    }

    public function testUpdateSettingsPersistsChanges(): void
    {
        $this->service->updateSettings(10, ['192.168.1.1', '10.0.0.1']);

        $settings = $this->service->getSettings();

        $this->assertSame(10, $settings->getThreshold());
        $this->assertEquals(['192.168.1.1', '10.0.0.1'], $settings->getWhitelist());
    }

    public function testUpdateSettingsRecordsOperationLog(): void
    {
        $this->service->updateSettings(8, ['192.168.0.2']);

        $recent = $this->logRepository->recent(5);

        $this->assertCount(1, $recent);
        $this->assertSame('更新安全设置', $recent[0]['action']);
        $this->assertNotEmpty($recent[0]['details']);
    }
}
