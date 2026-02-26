<?php

declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';

$reportSummary = [
    ['title' => 'GMV 总额', 'amount' => '¥ 1,280,400', 'rate' => '23.6%', 'status' => '同比增长'],
    ['title' => '回访用户', 'amount' => '18,642', 'rate' => '8.2%', 'status' => '较上周'],
    ['title' => '会员续费', 'amount' => '4,590', 'rate' => '12.1%', 'status' => '完成目标'],
    ['title' => '退款率', 'amount' => '1.8%', 'rate' => '-0.6%', 'status' => '趋势下降'],
];

$channelTable = [
    ['channel' => '信息流广告', 'pv' => '1,203,884', 'uv' => '532,118', 'conversion' => '3.24%'],
    ['channel' => '社交私域', 'pv' => '864,322', 'uv' => '436,207', 'conversion' => '4.02%'],
    ['channel' => '搜索投放', 'pv' => '642,110', 'uv' => '284,116', 'conversion' => '3.88%'],
    ['channel' => '线下场景', 'pv' => '214,908', 'uv' => '98,772', 'conversion' => '2.15%'],
];

render_page([
    'title' => '报表中心',
    'breadcrumbs' => [
        ['label' => '数据报表', 'href' => '/reports.php'],
        ['label' => '渠道分析'],
    ],
    'activeNav' => 'reports',
    'view' => 'reports.php',
    'data' => compact('reportSummary', 'channelTable'),
]);
