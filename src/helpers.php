<?php

declare(strict_types=1);

/**
 * Build an absolute path anchored from the project root.
 */
function base_path(string $path = ''): string
{
    $path = ltrim($path, '/');
    return rtrim(BASE_PATH . ($path !== '' ? '/' . $path : ''), '/');
}

/**
 * Convenience helper to resolve view partial paths.
 */
function view_path(string $path): string
{
    return base_path('views/' . ltrim($path, '/'));
}

/**
 * Resolve a public asset path.
 */
function asset(string $path): string
{
    return '/assets/' . ltrim($path, '/');
}

/**
 * Provide the definition for the primary navigation menu.
 */
function admin_navigation(): array
{
    return include base_path('config/navigation.php');
}

/**
 * Render a full layout around the provided page view.
 *
 * @param array{
 *     title?: string,
 *     breadcrumbs?: array<int, array{label: string, href?: string}>,
 *     activeNav?: string,
 *     view: string,
 *     data?: array<string, mixed>
 * } $options
 */
function render_page(array $options): void
{
    $title = $options['title'] ?? 'D1 控制台';
    $breadcrumbs = $options['breadcrumbs'] ?? [];
    $activeNav = $options['activeNav'] ?? '';
    $view = $options['view'] ?? null;
    $data = $options['data'] ?? [];
    $navItems = admin_navigation();

    if ($view === null) {
        throw new InvalidArgumentException('A view must be provided to render_page.');
    }

    // Ensure the breadcrumb trail starts from the dashboard.
    $dashboardCrumb = ['label' => '总览', 'href' => '/index.php'];
    if ($breadcrumbs === [] || ($breadcrumbs[0]['label'] ?? null) !== $dashboardCrumb['label']) {
        array_unshift($breadcrumbs, $dashboardCrumb);
    }

    $layoutPath = view_path('layout.php');
    if (!file_exists($layoutPath)) {
        throw new RuntimeException('Layout view not found: ' . $layoutPath);
    }

    $pagePath = view_path('pages/' . ltrim($view, '/'));
    if (!is_file($pagePath)) {
        throw new RuntimeException('Page view not found: ' . $pagePath);
    }

    // Make variables available to the layout scope.
    $pageView = $pagePath;
    include $layoutPath;
}

/**
 * Safely render HTML attributes.
 */
function html_attr(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}
