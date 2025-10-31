<?php

namespace App\Service;

use DateTimeImmutable;
use RuntimeException;

class CertificateService
{
    public function fetchExpiry(string $host, int $port = 443, int $timeout = 30): DateTimeImmutable
    {
        $context = stream_context_create([
            'ssl' => [
                'capture_peer_cert' => true,
                'verify_peer' => true,
                'verify_peer_name' => true,
                'allow_self_signed' => false,
            ],
        ]);

        $client = @stream_socket_client(
            sprintf('ssl://%s:%d', $host, $port),
            $errno,
            $errstr,
            $timeout,
            STREAM_CLIENT_CONNECT,
            $context
        );

        if (!$client) {
            throw new RuntimeException(sprintf('Unable to connect to %s:%d (%s)', $host, $port, $errstr ?: $errno));
        }

        $params = stream_context_get_params($client);
        fclose($client);

        if (!isset($params['options']['ssl']['peer_certificate'])) {
            throw new RuntimeException(sprintf('SSL certificate not found for %s:%d', $host, $port));
        }

        $cert = $params['options']['ssl']['peer_certificate'];
        $parsed = openssl_x509_parse($cert);

        if (!isset($parsed['validTo_time_t'])) {
            throw new RuntimeException(sprintf('Unable to parse certificate expiry for %s:%d', $host, $port));
        }

        return (new DateTimeImmutable('@' . $parsed['validTo_time_t']))->setTimezone(new \DateTimeZone('UTC'));
    }
}
