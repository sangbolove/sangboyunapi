<?php
/** @var array<int, array{title: string, amount: string, rate: string, status: string}> $reportSummary */
/** @var array<int, array{channel: string, pv: string, uv: string, conversion: string}> $channelTable */

$reportSummary = $reportSummary ?? [];
$channelTable = $channelTable ?? [];
?>
<section class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
    <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
        <div>
            <h2 class="text-base font-semibold text-gray-900">周度核心指标</h2>
            <p class="mt-1 text-sm text-gray-500">系统自动计算的转化趋势，可用于复盘行为漏斗。</p>
        </div>
        <div class="flex flex-wrap items-center gap-2 text-sm">
            <button class="rounded-lg border border-gray-200 px-3 py-1.5 text-gray-600 transition hover:bg-gray-100">导出报表</button>
            <button class="rounded-lg bg-indigo-600 px-3 py-1.5 font-medium text-white transition hover:bg-indigo-700">创建自定义视图</button>
        </div>
    </div>
    <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <?php foreach ($reportSummary as $item): ?>
            <div class="rounded-lg border border-gray-100 bg-indigo-50 bg-opacity-50 p-4">
                <p class="text-xs font-medium uppercase tracking-wide text-indigo-500"><?= html_attr($item['title']) ?></p>
                <p class="mt-2 text-2xl font-semibold text-gray-900"><?= html_attr($item['amount']) ?></p>
                <p class="mt-1 text-sm text-gray-500">转化率 <?= html_attr($item['rate']) ?> · <?= html_attr($item['status']) ?></p>
            </div>
        <?php endforeach; ?>
    </div>
</section>
<section class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
    <div class="flex items-center justify-between">
        <h2 class="text-base font-semibold text-gray-900">渠道表现明细</h2>
        <span class="text-xs text-gray-400">近 7 日</span>
    </div>
    <div class="mt-4 overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200 text-sm">
            <thead class="bg-gray-50">
                <tr class="text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
                    <th class="px-4 py-3">投放渠道</th>
                    <th class="px-4 py-3">浏览量 (PV)</th>
                    <th class="px-4 py-3">访客数 (UV)</th>
                    <th class="px-4 py-3">下单转化</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 bg-white">
                <?php foreach ($channelTable as $row): ?>
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-3 font-medium text-gray-900"><?= html_attr($row['channel']) ?></td>
                        <td class="px-4 py-3 text-gray-600"><?= html_attr($row['pv']) ?></td>
                        <td class="px-4 py-3 text-gray-600"><?= html_attr($row['uv']) ?></td>
                        <td class="px-4 py-3 text-gray-600"><?= html_attr($row['conversion']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
