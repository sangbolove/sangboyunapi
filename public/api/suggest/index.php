<?php

declare(strict_types=1);

require __DIR__ . '/../../../app/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    header('Allow: GET');
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => 'Method not allowed'], JSON_UNESCAPED_UNICODE);
    exit;
}

header('Content-Type: application/json; charset=utf-8');

$query = $_GET['q'] ?? '';
$limit = isset($_GET['limit']) ? (int) $_GET['limit'] : 10;
if ($limit <= 0) {
    $limit = 10;
}
$limit = min($limit, 20);

$results = catalog_search($query, $limit);

echo json_encode($results, JSON_UNESCAPED_UNICODE);
