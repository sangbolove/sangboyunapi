<?php

declare(strict_types=1);

require __DIR__ . '/lib/catalog.php';

$catalog = load_api_catalog();
$categoryTree = build_category_tree($catalog);
$methodOptions = collect_unique_values($catalog, 'method');
$authOptions = collect_unique_values($catalog, 'auth');
$protocolOptions = collect_unique_values($catalog, 'protocol');
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>E3 API 列表</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@3.4.13/dist/tailwind.min.css" rel="stylesheet">
    <script src="assets/app.js" defer></script>
    <style>
        body { font-family: 'Inter', system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; }
    </style>
</head>
<body class="bg-slate-950 text-slate-900" data-api-endpoint="/api/apis.php">
    <header class="bg-gradient-to-r from-indigo-500 via-purple-500 to-slate-900">
        <div class="mx-auto max-w-7xl px-6 py-12">
            <div class="max-w-3xl text-white">
                <p class="text-sm font-semibold uppercase tracking-widest text-white/80">E3 API Catalog</p>
                <h1 class="mt-4 text-4xl font-bold leading-tight md:text-5xl">构建企业级 API 体验</h1>
                <p class="mt-4 text-lg text-white/80">
                    浏览精选的服务接口，按分类折叠与组合筛选，实时获取最新的能力更新。
                </p>
            </div>
        </div>
    </header>

    <main class="relative -mt-12 pb-20">
        <div class="mx-auto max-w-7xl px-6">
            <div class="grid gap-8 lg:grid-cols-[320px_1fr]">
                <aside class="space-y-6">
                    <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
                        <div class="flex items-center justify-between border-b border-slate-200 px-6 py-4">
                            <div>
                                <h2 class="text-base font-semibold text-slate-900">按分类浏览</h2>
                                <p class="text-xs text-slate-500">折叠展开行业与业务场景</p>
                            </div>
                        </div>
                        <div class="divide-y divide-slate-100">
                            <?php foreach ($categoryTree as $group => $categories): ?>
                                <details class="group" open>
                                    <summary class="flex cursor-pointer items-center justify-between px-6 py-4 text-sm font-semibold text-slate-700">
                                        <span><?= htmlspecialchars($group, ENT_QUOTES, 'UTF-8') ?></span>
                                        <svg class="h-4 w-4 text-slate-400 transition group-open:rotate-180" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                                            <path d="M5 7L10 12L15 7" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                                        </svg>
                                    </summary>
                                    <div class="space-y-3 px-6 pb-5">
                                        <?php foreach ($categories as $category => $count): ?>
                                            <label class="flex items-center justify-between gap-4 text-sm text-slate-600">
                                                <span class="flex items-center gap-3">
                                                    <input
                                                        type="checkbox"
                                                        value="<?= htmlspecialchars($category, ENT_QUOTES, 'UTF-8') ?>"
                                                        class="js-category-filter h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                                                    >
                                                    <span class="text-slate-700"><?= htmlspecialchars($category, ENT_QUOTES, 'UTF-8') ?></span>
                                                </span>
                                                <span class="text-xs text-slate-400"><?= (int) $count ?></span>
                                            </label>
                                        <?php endforeach; ?>
                                    </div>
                                </details>
                            <?php endforeach; ?>
                        </div>
                    </section>

                    <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
                        <div class="flex items-center justify-between border-b border-slate-200 px-6 py-4">
                            <div>
                                <h2 class="text-base font-semibold text-slate-900">组合筛选</h2>
                                <p class="text-xs text-slate-500">支持多条件叠加过滤</p>
                            </div>
                        </div>
                        <div class="space-y-6 px-6 py-6 text-sm text-slate-600">
                            <div>
                                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">请求方法</p>
                                <div class="mt-3 space-y-2">
                                    <?php foreach ($methodOptions as $method): ?>
                                        <label class="flex items-center gap-3">
                                            <input
                                                type="checkbox"
                                                value="<?= htmlspecialchars($method, ENT_QUOTES, 'UTF-8') ?>"
                                                class="js-method-filter h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                                            >
                                            <span class="text-slate-700"><?= htmlspecialchars($method, ENT_QUOTES, 'UTF-8') ?></span>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                            </div>

                            <div>
                                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">认证方式</p>
                                <div class="mt-3 space-y-2">
                                    <?php foreach ($authOptions as $auth): ?>
                                        <label class="flex items-center gap-3">
                                            <input
                                                type="checkbox"
                                                value="<?= htmlspecialchars($auth, ENT_QUOTES, 'UTF-8') ?>"
                                                class="js-auth-filter h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                                            >
                                            <span class="text-slate-700"><?= htmlspecialchars($auth, ENT_QUOTES, 'UTF-8') ?></span>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                            </div>

                            <div>
                                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">集成协议</p>
                                <div class="mt-3 space-y-2">
                                    <?php foreach ($protocolOptions as $protocol): ?>
                                        <label class="flex items-center gap-3">
                                            <input
                                                type="checkbox"
                                                value="<?= htmlspecialchars($protocol, ENT_QUOTES, 'UTF-8') ?>"
                                                class="js-protocol-filter h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                                            >
                                            <span class="text-slate-700"><?= htmlspecialchars($protocol, ENT_QUOTES, 'UTF-8') ?></span>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    </section>
                </aside>

                <section class="space-y-6">
                    <div class="flex flex-col gap-4 rounded-2xl border border-slate-200 bg-white px-6 py-6 shadow-sm md:flex-row md:items-center md:justify-between">
                        <div class="relative w-full md:max-w-md">
                            <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-slate-400">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <path d="M11 19C15.4183 19 19 15.4183 19 11C19 6.58172 15.4183 3 11 3C6.58172 3 3 6.58172 3 11C3 15.4183 6.58172 19 11 19Z" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                                    <path d="M20.9999 21.0004L16.6499 16.6504" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                                </svg>
                            </span>
                            <input
                                id="search-input"
                                type="search"
                                placeholder="搜索 API 名称、描述或分类"
                                class="w-full rounded-xl border border-slate-200 bg-slate-50 py-2.5 pl-10 pr-4 text-sm text-slate-700 outline-none transition focus:border-indigo-400 focus:bg-white focus:shadow"
                            >
                        </div>
                        <div class="flex items-center gap-3 self-start md:self-auto">
                            <label for="sort-select" class="text-sm font-medium text-slate-600">排序</label>
                            <select
                                id="sort-select"
                                data-sort-select
                                class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm font-medium text-slate-700 shadow-sm focus:border-indigo-400 focus:outline-none"
                            >
                                <option value="popularity_desc">最受欢迎</option>
                                <option value="updated_desc">最近更新</option>
                                <option value="name_asc">按名称</option>
                                <option value="latency_asc">最低延迟</option>
                            </select>
                        </div>
                    </div>

                    <div id="error-message" class="hidden rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-600"></div>

                    <div id="empty-state" class="hidden rounded-2xl border border-dashed border-slate-200 bg-white px-8 py-16 text-center">
                        <div class="mx-auto max-w-sm space-y-3">
                            <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-slate-100 text-slate-400">
                                <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <path d="M9 9H9.01" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                                    <path d="M15 9H15.01" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                                    <path d="M9.5 15C10 15.6667 11 17 12 17C13 17 14 15.6667 14.5 15" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                                    <path d="M12 22C17.5228 22 22 17.5228 22 12C22 6.47717 17.5228 1.99999 12 1.99999C6.47715 1.99999 2 6.47717 2 12C2 17.5228 6.47715 22 12 22Z" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                                </svg>
                            </div>
                            <h3 class="text-lg font-semibold text-slate-800">暂无匹配的 API</h3>
                            <p class="text-sm text-slate-500">调整筛选条件或清空搜索关键字后再试一次。</p>
                        </div>
                    </div>

                    <div id="api-list" class="grid gap-6 sm:grid-cols-2 xl:grid-cols-3"></div>

                    <div id="list-loader" class="hidden">
                        <div class="flex items-center justify-center gap-3 rounded-2xl border border-slate-200 bg-white px-6 py-4 text-sm text-slate-500">
                            <span class="inline-flex h-4 w-4 animate-spin rounded-full border-2 border-slate-300 border-t-indigo-600"></span>
                            正在加载更多 API ...
                        </div>
                    </div>

                    <div id="scroll-sentinel" class="h-8"></div>
                </section>
            </div>
        </div>
    </main>
</body>
</html>
