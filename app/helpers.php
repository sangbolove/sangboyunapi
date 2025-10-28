<?php

declare(strict_types=1);

function catalog_data(): array
{
    static $catalog;

    if ($catalog === null) {
        $catalog = include __DIR__ . '/data/catalog.php';
    }

    return $catalog;
}

function catalog_search(string $query, int $limit = 10): array
{
    $query = trim($query);
    if ($query === '') {
        return [];
    }

    $results = [];

    foreach (catalog_data() as $item) {
        $score = null;
        $position = PHP_INT_MAX;

        $matchPosition = mb_stripos($item['name'], $query);
        if ($matchPosition !== false) {
            $score = $matchPosition === 0 ? 0 : 1;
            $position = $matchPosition;
        } else {
            foreach ($item['keywords'] ?? [] as $keyword) {
                if (mb_stripos((string) $keyword, $query) !== false) {
                    $score = 2;
                    break;
                }
            }
        }

        if ($score !== null) {
            $results[] = [
                'item' => $item,
                'score' => $score,
                'position' => $position,
            ];
        }
    }

    usort($results, static function (array $a, array $b): int {
        if ($a['score'] === $b['score']) {
            if ($a['position'] === $b['position']) {
                return strcmp($a['item']['name'], $b['item']['name']);
            }

            return $a['position'] <=> $b['position'];
        }

        return $a['score'] <=> $b['score'];
    });

    $results = array_slice($results, 0, $limit);

    return array_map(static function (array $entry): array {
        $item = $entry['item'];

        return [
            'label' => $item['name'],
            'type' => $item['type'],
            'url' => $item['url'],
            'description' => $item['description'],
            'category' => $item['category'] ?? null,
        ];
    }, $results);
}

function catalog_find(string $slug): ?array
{
    foreach (catalog_data() as $item) {
        if ($item['slug'] === $slug) {
            return $item;
        }
    }

    return null;
}

function catalog_type_label(string $type): string
{
    switch ($type) {
        case 'category':
            return '分类';
        case 'api':
            return 'API';
        default:
            return $type;
    }
}
