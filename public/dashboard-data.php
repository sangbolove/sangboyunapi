<?php

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

$today = new DateTimeImmutable('today');
$labels = [];
$successSeries = [];
$errorSeries = [];

for ($offset = 6; $offset >= 0; $offset--) {
    $date = $today->sub(new DateInterval("P{$offset}D"));
    $labels[] = $date->format('m-d');
    $successSeries[] = 1180 + ($offset * 25) + ($offset % 3) * 45;
    $errorSeries[] = 18 + ($offset % 4) * 4;
}

$successCalls = array_sum($successSeries);
$errorCount = array_sum($errorSeries);
$timeoutCount = 42;
$totalCalls = $successCalls + $errorCount + $timeoutCount;
$successRate = $totalCalls > 0 ? $successCalls / $totalCalls : 0;

$response = [
    'summary' => [
        'total_calls' => $totalCalls,
        'success_rate' => $successRate,
        'error_count' => $errorCount,
        'success_calls' => $successCalls,
        'timeout_count' => $timeoutCount,
        'average_latency' => 123.4,
        'last_updated' => (new DateTimeImmutable())->format('Y-m-d H:i'),
    ],
    'trend' => [
        'labels' => $labels,
        'success' => $successSeries,
        'errors' => $errorSeries,
    ],
];

echo json_encode($response, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
