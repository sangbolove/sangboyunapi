<?php

namespace App\Service;

use App\Repository\ReminderRepository;
use DateTimeImmutable;
use DateTimeZone;
use Throwable;

class ReminderService
{
    private ReminderRepository $repository;
    private CertificateService $certificateService;
    private NotificationService $notificationService;
    private array $thresholds;

    public function __construct(ReminderRepository $repository, CertificateService $certificateService, NotificationService $notificationService, array $thresholds = [30, 14, 7, 3])
    {
        $this->repository = $repository;
        $this->certificateService = $certificateService;
        $this->notificationService = $notificationService;
        $this->thresholds = $thresholds;
    }

    public function run(array $domains): array
    {
        $results = [];
        foreach ($domains as $domainConfig) {
            $results[] = $this->processDomain($domainConfig);
        }

        return $results;
    }

    private function processDomain(array $domainConfig): array
    {
        $host = $domainConfig['host'] ?? null;
        $port = isset($domainConfig['port']) ? (int) $domainConfig['port'] : 443;
        $name = $domainConfig['name'] ?? null;
        $emails = $domainConfig['emails'] ?? [];

        if (!$host) {
            return [
                'domain' => null,
                'success' => false,
                'message' => 'Host not configured.',
                'reminders' => [],
            ];
        }

        try {
            $expiryDate = $this->certificateService->fetchExpiry($host, $port);
        } catch (Throwable $exception) {
            return [
                'domain' => $host,
                'success' => false,
                'message' => $exception->getMessage(),
                'reminders' => [],
            ];
        }

        $now = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $interval = $now->diff($expiryDate);
        $daysUntilExpiry = (int) $interval->format('%r%a');

        $createdReminders = [];
        foreach ($this->thresholds as $threshold) {
            if ($daysUntilExpiry > $threshold) {
                continue;
            }

            $existing = $this->repository->findByUniqueKey($host, $port, $threshold, $expiryDate);
            if ($existing) {
                continue;
            }

            $reminder = $this->repository->create([
                'domain' => $host,
                'port' => $port,
                'name' => $name,
                'threshold_days' => $threshold,
                'expiry_date' => $expiryDate,
                'days_until_expiry' => $daysUntilExpiry,
                'email_recipients' => $emails,
                'status' => 'pending',
            ]);

            $notificationResult = $this->notificationService->send($reminder);
            $status = match ($notificationResult['status']) {
                'sent' => 'sent',
                'partial' => 'partial',
                'failed' => 'failed',
                'skipped' => 'pending',
                default => 'pending',
            };

            $sentAt = in_array($status, ['sent', 'partial'], true) ? new DateTimeImmutable('now', new DateTimeZone('UTC')) : null;
            $this->repository->updateStatus($reminder['id'], $status, $notificationResult['message'] ?? null, $sentAt);

            $reminder['status'] = $status;
            $reminder['message'] = $notificationResult['message'] ?? null;
            $reminder['sent_at'] = $sentAt;

            $createdReminders[] = $reminder;
        }

        return [
            'domain' => $host,
            'success' => true,
            'message' => sprintf('Checked certificate, expiry on %s', $expiryDate->format('Y-m-d H:i:s T')),
            'reminders' => $createdReminders,
        ];
    }
}
