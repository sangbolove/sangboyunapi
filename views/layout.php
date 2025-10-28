<?php
/** @var string $title */
/** @var array<int, array{label: string, href?: string}> $breadcrumbs */
/** @var string $activeNav */
/** @var array<int, array{id: string, label: string, href: string, icon: string}> $navItems */
/** @var string $pageView */
/** @var array<string, mixed> $data */
?>
<!DOCTYPE html>
<html lang="zh-CN" class="h-full bg-gray-100">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= html_attr($title) ?> · D1 控制台</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= asset('css/tailwind.min.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/app.css') ?>">
</head>
<body class="h-full font-sans antialiased text-gray-900">
    <div class="min-h-screen bg-gray-50">
        <?php include view_path('partials/sidebar.php'); ?>
        <div class="flex min-h-screen flex-col lg:pl-64">
            <?php include view_path('partials/header.php'); ?>
            <main class="flex-1 px-4 py-6 sm:px-6 lg:px-8">
                <?php include view_path('partials/breadcrumbs.php'); ?>
                <div class="mt-6 space-y-6">
                    <?php
                        $viewData = $data;
                        unset($data);
                        extract($viewData, EXTR_SKIP);
                        include $pageView;
                    ?>
                </div>
            </main>
            <?php include view_path('partials/footer.php'); ?>
        </div>
    </div>
    <script src="<?= asset('js/app.js') ?>" defer></script>
</body>
</html>
