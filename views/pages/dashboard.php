<?php
/** @var array<int, array{title: string, value: string, change: string, trend: string}> $metrics */
/** @var array<int, array{label: string, value: string}> $channels */
/** @var array<int, array{time: string, title: string, description: string}> $timeline */

$metrics = $metrics ?? [];
$channels = $channels ?? [];
$timeline = $timeline ?? [];
?>
<section>
    <div class="grid gap-6 sm:grid-cols-2 xl:grid-cols-4">
        <?php foreach ($metrics as $metric): ?>
            <?php $trendUp = ($metric['trend'] ?? 'up') === 'up'; ?>
            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between">
                    <p class="text-sm font-medium text-gray-500"><?= html_attr($metric['title']) ?></p>
                    <span class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-xs font-medium <?= $trendUp ? 'bg-green-50 text-green-600' : 'bg-red-50 text-red-600' ?>">
                        <svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <?php if ($trendUp): ?>
                                <path d="M4 11.5 8.5 7l2.5 2.5L16 5l0 10H4z"></path>
                            <?php else: ?>
                                <path d="M4 8.5 8.5 13l2.5-2.5L16 15l0-10H4z"></path>
                            <?php endif; ?>
                        </svg>
                        <?= html_attr($metric['change']) ?>
                    </span>
                </div>
                <p class="mt-3 text-2xl font-semibold text-gray-900"><?= html_attr($metric['value']) ?></p>
                <p class="mt-1 text-xs text-gray-400">较昨日</p>
            </div>
        <?php endforeach; ?>
    </div>
</section>
<section class="grid gap-6 lg:grid-cols-2">
    <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
        <div class="flex items-center justify-between">
            <h2 class="text-base font-semibold text-gray-900">渠道转化情况</h2>
            <a href="#" class="text-sm font-medium text-indigo-600 hover:text-indigo-700">查看详情</a>
        </div>
        <div class="mt-5 space-y-4">
            <?php foreach ($channels as $channel): ?>
                <div>
                    <div class="flex items-center justify-between text-sm font-medium text-gray-600">
                        <span><?= html_attr($channel['label']) ?></span>
                        <span><?= html_attr($channel['value']) ?></span>
                    </div>
                    <div class="mt-2 h-2 w-full rounded-full bg-gray-100">
                        <div class="h-2 rounded-full bg-indigo-500" style="width: <?= html_attr($channel['value']) ?>;"></div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
        <div class="flex items-center justify-between">
            <h2 class="text-base font-semibold text-gray-900">最新动态</h2>
            <span class="text-xs text-gray-400">实时同步</span>
        </div>
        <ol class="mt-5 space-y-4 text-sm">
            <?php foreach ($timeline as $item): ?>
                <li class="relative pl-6">
                    <span class="absolute left-0 top-0 h-2.5 w-2.5 rounded-full bg-indigo-500"></span>
                    <p class="text-xs uppercase tracking-wide text-gray-400"><?= html_attr($item['time']) ?></p>
                    <p class="mt-1 font-medium text-gray-900"><?= html_attr($item['title']) ?></p>
                    <p class="mt-1 text-gray-500"><?= html_attr($item['description']) ?></p>
                </li>
            <?php endforeach; ?>
        </ol>
    </div>
</section>
