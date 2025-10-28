<?php

declare(strict_types=1);

namespace App\Tasks;

use App\Scheduler\LoggerInterface;
use App\Scheduler\TaskInterface;

final class SslCheckTask implements TaskInterface
{
    /** @var list<array<string, mixed>> */
    private array $hosts;

    private int $defaultWarningDays;

    private int $connectTimeout;

    /**
     * @param array{hosts: list<array<string, mixed>>, default_warning_days?: int, connect_timeout?: int} $config
     */
    public function __construct(array $config)
    {
        $this->hosts = $config['hosts'] ?? [];
        $this->defaultWarningDays = isset($config['default_warning_days']) ? (int) $config['default_warning_days'] : 14;
        $this->connectTimeout = isset($config['connect_timeout']) ? (int) $config['connect_timeout'] : 10;
    }

    public function getName(): string
    {
        return 'SSL Certificate Check';
    }

    public function run(LoggerInterface $logger, array $context = []): void
    {
        if ($this->hosts === []) {
            $logger->warning('No SSL hosts configured.');
            return;
        }

        foreach ($this->hosts as $hostConfig) {
            $host = (string) ($hostConfig['host'] ?? '');
            $port = (int) ($hostConfig['port'] ?? 443);

            if ($host === '') {
                $logger->warning('Skipping SSL check for missing host configuration.');
                continue;
            }

            $warningDays = (int) ($hostConfig['warning_days'] ?? $this->defaultWarningDays);

            $logger->info('Checking SSL certificate.', [
                'host' => $host,
                'port' => $port,
            ]);

            $result = $this->checkCertificate($host, $port);

            if (!$result['success']) {
                $logger->error('SSL check failed.', [
                    'host' => $host,
                    'error' => $result['error'] ?? 'Unknown error',
                ]);
                continue;
            }

            $daysRemaining = $result['days_remaining'];

            if ($daysRemaining < 0) {
                $logger->error('SSL certificate has expired.', [
                    'host' => $host,
                    'expired_days' => abs($daysRemaining),
                    'valid_until' => $result['valid_until'],
                ]);
            } elseif ($daysRemaining <= $warningDays) {
                $logger->warning('SSL certificate is nearing expiry.', [
                    'host' => $host,
                    'days_remaining' => $daysRemaining,
                    'valid_until' => $result['valid_until'],
                ]);
            } else {
                $logger->info('SSL certificate is valid.', [
                    'host' => $host,
                    'days_remaining' => $daysRemaining,
                    'valid_until' => $result['valid_until'],
                ]);
            }
        }
    }

    /**
     * @return array{success: bool, days_remaining: int|null, valid_until: string|null, error?: string}
     */
    private function checkCertificate(string $host, int $port): array
    {
        $contextOptions = [
            'ssl' => [
                'capture_peer_cert' => true,
                'verify_peer' => false,
                'verify_peer_name' => false,
            ],
        ];

        $context = stream_context_create($contextOptions);
        $client = @stream_socket_client(
            sprintf('ssl://%s:%d', $host, $port),
            $errno,
            $errStr,
            $this->connectTimeout,
            STREAM_CLIENT_CONNECT,
            $context
        );

        if ($client === false) {
            return [
                'success' => false,
                'days_remaining' => null,
                'valid_until' => null,
                'error' => sprintf('Connection failed: [%d] %s', $errno ?? 0, $errStr ?? 'Unknown error'),
            ];
        }

        $params = stream_context_get_params($client);
        fclose($client);

        if (!isset($params['options']['ssl']['peer_certificate'])) {
            return [
                'success' => false,
                'days_remaining' => null,
                'valid_until' => null,
                'error' => 'Unable to retrieve SSL certificate.',
            ];
        }

        $certificate = openssl_x509_parse($params['options']['ssl']['peer_certificate']);

        if ($certificate === false || !isset($certificate['validTo_time_t'])) {
            return [
                'success' => false,
                'days_remaining' => null,
                'valid_until' => null,
                'error' => 'Unable to parse certificate details.',
            ];
        }

        $validUntil = (int) $certificate['validTo_time_t'];
        $daysRemaining = (int) floor(($validUntil - time()) / 86400);

        return [
            'success' => true,
            'days_remaining' => $daysRemaining,
            'valid_until' => gmdate('Y-m-d H:i:s', $validUntil),
        ];
    }
}
