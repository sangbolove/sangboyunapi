<?php

declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';

$metrics = [
    ['title' => '新增用户', 'value' => '1,240', 'change' => '+12.5%', 'trend' => 'up'],
    ['title' => '活跃会话', 'value' => '3,845', 'change' => '+5.3%', 'trend' => 'up'],
    ['title' => '转化订单', 'value' => '982', 'change' => '-2.1%', 'trend' => 'down'],
    ['title' => '客服响应', 'value' => '92%', 'change' => '+1.2%', 'trend' => 'up'],
];

$channels = [
    ['label' => '广告投放', 'value' => '64%'],
    ['label' => '内容营销', 'value' => '48%'],
    ['label' => '私域裂变', 'value' => '32%'],
    ['label' => '线下活动', 'value' => '18%'],
];

$timeline = [
    ['time' => '09:30', 'title' => '支付成功率回升至 97%', 'description' => '昨日支付失败告警已解除，渠道变更上线生效。'],
    ['time' => '11:15', 'title' => '新客裂变活动开始投放', 'description' => '市场团队更新了活动资源位，实时监控点击率。'],
    ['time' => '14:20', 'title' => '仓储库存预警', 'description' => '华东仓低库存 SKU 数量达到 18，请跟进补货计划。'],
];

render_page([
    'title' => '仪表盘',
    'breadcrumbs' => [
        ['label' => '仪表盘'],
    ],
    'activeNav' => 'dashboard',
    'view' => 'dashboard.php',
    'data' => compact('metrics', 'channels', 'timeline'),
]);
