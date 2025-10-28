<?php

return [
    'site' => [
        'title' => 'E1 开发者中心',
        'tagline' => '为企业提供高可用的 API 服务',
    ],
    'cache' => [
        'enabled' => true,
        'driver' => 'file',
        'ttl_seconds' => 1800,
        'path' => __DIR__ . '/../storage/cache',
        'key' => 'homepage',
    ],
    'admin' => [
        // 管理员可通过缓存失效按钮输入该令牌完成缓存清理，建议上线后修改
        'invalidate_token' => 'invalidate-cache',
    ],
    'content' => [
        'featuredApis' => [
            [
                'name' => '实时交易风控 API',
                'description' => '毫秒级风控策略，保障支付安全。',
                'link' => '#',
                'latency' => '92ms',
                'uptime' => '99.99%',
            ],
            [
                'name' => '智能推荐引擎 API',
                'description' => '基于用户画像提供精准营销推荐。',
                'link' => '#',
                'latency' => '135ms',
                'uptime' => '99.90%',
            ],
            [
                'name' => 'OCR 文档识别 API',
                'description' => '精准识别票据、证照等复杂文档。',
                'link' => '#',
                'latency' => '210ms',
                'uptime' => '99.95%',
            ],
        ],
        'announcements' => [
            [
                'title' => '十一假期运维保障公告',
                'date' => '2024-09-26',
                'content' => '平台将于法定假期期间提供 7x24 小时技术支持，请提前完成压测预约。',
            ],
            [
                'title' => '开放平台 SDK 更新通知',
                'date' => '2024-08-18',
                'content' => '新版 SDK 提供更完善的签名工具与链路追踪能力，建议完成升级。',
            ],
            [
                'title' => '数据安全合规白皮书发布',
                'date' => '2024-07-30',
                'content' => '我们发布了最新的数据安全白皮书，涵盖加密、隐私治理与合规流程。',
            ],
        ],
        'quickStats' => [
            [
                'label' => '合作企业',
                'value' => '1,200+',
            ],
            [
                'label' => '平均可用性',
                'value' => '99.95%',
            ],
            [
                'label' => '单日调用峰值',
                'value' => '3.6 亿次',
            ],
        ],
        'resources' => [
            [
                'title' => '快速接入指南',
                'description' => '十分钟完成 SDK 集成与首个 API 调用。',
                'type' => '文档',
                'link' => '#',
            ],
            [
                'title' => '开放平台沙箱',
                'description' => '面向开发者的真机模拟环境，用于测试和调试。',
                'type' => '工具',
                'link' => '#',
            ],
            [
                'title' => '观测与告警最佳实践',
                'description' => '完善的链路追踪与多级告警策略，保障业务稳定。',
                'type' => '文章',
                'link' => '#',
            ],
        ],
    ],
];
