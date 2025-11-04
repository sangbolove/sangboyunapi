<?php

declare(strict_types=1);

function load_api_catalog(): array
{
    static $catalog = null;

    if ($catalog === null) {
        $catalog = include __DIR__ . '/../data/catalog.php';
    }

    return $catalog;
}

function build_category_tree(array $catalog): array
{
    $tree = [];

    foreach ($catalog as $api) {
        $group = $api['group'];
        $category = $api['category'];

        if (!isset($tree[$group])) {
            $tree[$group] = [];
        }

        if (!isset($tree[$group][$category])) {
            $tree[$group][$category] = 0;
        }

        $tree[$group][$category]++;
    }

    ksort($tree, SORT_STRING);

    foreach ($tree as &$categories) {
        ksort($categories, SORT_STRING);
    }

    return $tree;
}

function collect_unique_values(array $catalog, string $key): array
{
    $values = [];

    foreach ($catalog as $api) {
        $value = $api[$key] ?? null;

        if ($value !== null) {
            $values[$value] = true;
        }
    }

    $unique = array_keys($values);
    sort($unique, SORT_STRING);

    return $unique;
}

function sanitize_query_string(string $value): string
{
    return trim(filter_var($value, FILTER_UNSAFE_RAW, FILTER_FLAG_STRIP_LOW));
}

function read_query_list(?string $value): array
{
    if ($value === null || trim($value) === '') {
        return [];
    }

    $parts = array_map('trim', explode(',', $value));
    $parts = array_map(static fn (string $item) => sanitize_query_string($item), $parts);
    $parts = array_filter($parts, static fn (string $item) => $item !== '');

    return array_values(array_unique($parts));
}
