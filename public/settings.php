<?php

declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';

render_page([
    'title' => '系统设置',
    'breadcrumbs' => [
        ['label' => '系统设置'],
    ],
    'activeNav' => 'settings',
    'view' => 'settings.php',
    'data' => [],
]);
