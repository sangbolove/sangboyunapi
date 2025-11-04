<?php

declare(strict_types=1);

$groups = [
    'Commerce' => ['Orders', 'Payments', 'Inventory'],
    'Analytics' => ['Engagement', 'Attribution', 'Forecasting'],
    'Operations' => ['Logistics', 'Monitoring', 'Automation'],
    'Communication' => ['Messaging', 'Voice', 'Email'],
    'Platform' => ['Identity', 'Security', 'Developer Tools'],
];

$methodOptions = ['GET', 'POST', 'PUT', 'PATCH', 'DELETE'];
$authOptions = ['API Key', 'OAuth 2.0', 'HMAC', 'None'];
$protocolOptions = ['REST', 'GraphQL', 'gRPC'];
$latencyOptions = [85, 120, 190, 245, 320, 410];
$versionOptions = ['v1.0', 'v1.2', 'v2.0', 'v2.3', 'v3.0'];
$capabilities = [
    '实时监控业务指标',
    '批量同步核心数据',
    '构建个性化体验',
    '自动化关键流程',
    '跨区域流量调度',
    '智能异常告警',
];
$deliverables = [
    '高可用 REST 接口',
    '低延迟推送能力',
    '端到端权限管理',
    '多云部署策略',
    '批量导出任务',
    '可视化运维看板',
];
$tagPool = ['analytics', 'billing', 'security', 'automation', 'messaging', 'logistics', 'monitoring', 'forecast'];

$catalog = [];
$id = 1;
$baseDate = strtotime('2024-01-01');

foreach ($groups as $groupName => $categories) {
    foreach ($categories as $categoryName) {
        for ($i = 0; $i < 5; $i++) {
            $nameSuffixes = ['Gateway', 'Insights', 'Studio', 'Service', 'Hub', 'Engine', 'Center'];
            $name = sprintf('%s %s API', $categoryName, $nameSuffixes[($id + $i) % count($nameSuffixes)]);
            $description = sprintf(
                '%s，提供%s，适用于企业级扩展场景。',
                $capabilities[($id + $i) % count($capabilities)],
                $deliverables[($id + $i * 2) % count($deliverables)]
            );

            $catalog[] = [
                'id' => $id,
                'group' => $groupName,
                'category' => $categoryName,
                'name' => $name,
                'description' => $description,
                'method' => $methodOptions[($id + $i) % count($methodOptions)],
                'auth' => $authOptions[($id + $i) % count($authOptions)],
                'protocol' => $protocolOptions[($id + (int) floor($i / 2)) % count($protocolOptions)],
                'latency_ms' => $latencyOptions[($id + $i) % count($latencyOptions)],
                'popularity' => 60 + (($id * 7 + $i * 11) % 40),
                'version' => $versionOptions[($id + $i) % count($versionOptions)],
                'updated_at' => date('Y-m-d', $baseDate + ($id * 3 + $i) * 86400),
                'tags' => [
                    strtolower(str_replace(' ', '-', $categoryName)),
                    $tagPool[($id + $i * 3) % count($tagPool)],
                ],
            ];

            $id++;
        }
    }
}

return $catalog;
