<?php

declare(strict_types=1);

require __DIR__ . '/../lib/catalog.php';

header('Content-Type: application/json; charset=utf-8');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    http_response_code(405);
    echo json_encode([
        'error' => 'Method Not Allowed',
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

$catalog = load_api_catalog();

$page = isset($_GET['page']) ? max(1, (int) $_GET['page']) : 1;
$pageSize = isset($_GET['pageSize']) ? (int) $_GET['pageSize'] : 12;
$pageSize = $pageSize > 0 ? min($pageSize, 50) : 12;

$categories = read_query_list($_GET['categories'] ?? null);
$methods = read_query_list($_GET['methods'] ?? null);
$auths = read_query_list($_GET['auths'] ?? ($_GET['auth'] ?? null));
$protocols = read_query_list($_GET['protocols'] ?? null);
$search = isset($_GET['search']) ? sanitize_query_string($_GET['search']) : '';
$sort = isset($_GET['sort']) ? sanitize_query_string($_GET['sort']) : 'popularity_desc';

$allowedSorts = ['popularity_desc', 'name_asc', 'updated_desc', 'latency_asc'];
if (!in_array($sort, $allowedSorts, true)) {
    $sort = 'popularity_desc';
}

$filtered = array_values(array_filter($catalog, static function (array $api) use ($categories, $methods, $auths, $protocols, $search): bool {
    if ($categories && !in_array($api['category'], $categories, true)) {
        return false;
    }
    if ($methods && !in_array($api['method'], $methods, true)) {
        return false;
    }
    if ($auths && !in_array($api['auth'], $auths, true)) {
        return false;
    }
    if ($protocols && !in_array($api['protocol'], $protocols, true)) {
        return false;
    }
    if ($search !== '') {
        $haystack = strtolower($api['name'] . ' ' . $api['description'] . ' ' . $api['category']);
        if (strpos($haystack, strtolower($search)) === false) {
            return false;
        }
    }

    return true;
}));

usort($filtered, static function (array $a, array $b) use ($sort): int {
    return match ($sort) {
        'name_asc' => strcasecmp($a['name'], $b['name']),
        'updated_desc' => strcmp($b['updated_at'], $a['updated_at']),
        'latency_asc' => $a['latency_ms'] <=> $b['latency_ms'],
        default => $b['popularity'] <=> $a['popularity'],
    };
});

$total = count($filtered);
$totalPages = $pageSize > 0 ? (int) ceil($total / $pageSize) : 0;

if ($totalPages > 0 && $page > $totalPages) {
    $page = $totalPages;
}

if ($totalPages === 0) {
    $page = 1;
}

$offset = ($page - 1) * $pageSize;
$items = $pageSize > 0 ? array_slice($filtered, $offset, $pageSize) : [];

$response = [
    'meta' => [
        'page' => $page,
        'pageSize' => $pageSize,
        'total' => $total,
        'totalPages' => $totalPages,
        'hasNext' => $totalPages > 0 && $page < $totalPages,
        'hasPrevious' => $page > 1,
    ],
    'appliedFilters' => [
        'categories' => $categories,
        'methods' => $methods,
        'auths' => $auths,
        'protocols' => $protocols,
        'search' => $search,
        'sort' => $sort,
    ],
    'data' => array_map(static function (array $api): array {
        return [
            'id' => $api['id'],
            'group' => $api['group'],
            'category' => $api['category'],
            'name' => $api['name'],
            'description' => $api['description'],
            'method' => $api['method'],
            'auth' => $api['auth'],
            'protocol' => $api['protocol'],
            'latency_ms' => $api['latency_ms'],
            'popularity' => $api['popularity'],
            'version' => $api['version'],
            'updated_at' => $api['updated_at'],
            'tags' => $api['tags'],
        ];
    }, $items),
];

echo json_encode($response, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
