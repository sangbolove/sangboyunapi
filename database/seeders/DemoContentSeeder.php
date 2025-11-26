<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Api;
use App\Models\Category;

class DemoContentSeeder
{
    public function run(): void
    {
        $categories = [
            [
                'name' => '天气服务',
                'slug' => 'weather-services',
                'description' => '提供天气预报、空气质量和气象监测数据接口。',
                'display_order' => 1,
            ],
            [
                'name' => '金融行情',
                'slug' => 'financial-data',
                'description' => '涵盖股票、外汇、数字货币等实时行情与历史数据。',
                'display_order' => 2,
            ],
            [
                'name' => '开放数据',
                'slug' => 'open-data',
                'description' => '聚合交通、公共服务与地理信息等开放性数据源。',
                'display_order' => 3,
            ],
        ];

        $categoryMap = [];
        foreach ($categories as $categoryData) {
            $category = Category::query()->updateOrCreate(
                ['slug' => $categoryData['slug']],
                [
                    'name' => $categoryData['name'],
                    'description' => $categoryData['description'],
                    'display_order' => $categoryData['display_order'],
                    'is_active' => true,
                ],
            );

            $categoryMap[$categoryData['slug']] = $category;
        }

        $apis = [
            [
                'name' => '全球天气即时查询',
                'slug' => 'global-weather',
                'category_slug' => 'weather-services',
                'version' => '1.0',
                'base_url' => 'https://demo-api.sangbo.com/weather',
                'description' => '示例天气 API，支持全球城市实时天气、未来七天预报及空气质量指数。',
                'configuration' => [
                    'authentication' => [
                        'type' => 'api_key',
                        'header' => 'X-API-KEY',
                        'example' => 'demo-weather-key',
                    ],
                    'documentation' => [
                        'overview' => '使用 API Key 访问天气数据，所有响应均为 JSON 格式。',
                        'endpoints' => [
                            [
                                'method' => 'GET',
                                'path' => '/current',
                                'description' => '根据城市编码获取实时天气数据。',
                                'query' => [
                                    'city_id' => 'string|required 城市编码，如 101010100',
                                    'units' => 'string|optional 温度单位，支持 metric / imperial',
                                ],
                            ],
                            [
                                'method' => 'GET',
                                'path' => '/forecast',
                                'description' => '返回未来七天的逐日天气预报。',
                                'query' => [
                                    'city_id' => 'string|required 城市编码',
                                    'days' => 'integer|optional 默认 7 天，最大 14 天',
                                ],
                            ],
                        ],
                        'sample_response' => [
                            'temperature' => 23.4,
                            'humidity' => 0.62,
                            'wind_speed' => 3.5,
                            'condition' => '晴',
                        ],
                    ],
                ],
            ],
            [
                'name' => '全球市场行情网关',
                'slug' => 'market-quotes',
                'category_slug' => 'financial-data',
                'version' => '2.1',
                'base_url' => 'https://demo-api.sangbo.com/quotes',
                'description' => '提供股票、外汇及数字货币行情，支持实时推送与历史回溯。',
                'configuration' => [
                    'authentication' => [
                        'type' => 'oauth2',
                        'flows' => ['client_credentials'],
                        'token_endpoint' => 'https://demo-api.sangbo.com/oauth/token',
                    ],
                    'documentation' => [
                        'overview' => '基于 OAuth2 Client Credentials 授权，所有接口均返回 ISO 8601 时间戳。',
                        'endpoints' => [
                            [
                                'method' => 'GET',
                                'path' => '/realtime',
                                'description' => '实时获取指定标的最新行情。',
                                'query' => [
                                    'symbol' => 'string|required 交易标的代码，如 AAPL',
                                    'market' => 'string|optional 交易市场编码，如 NASDAQ',
                                ],
                            ],
                            [
                                'method' => 'GET',
                                'path' => '/history',
                                'description' => '分页返回历史行情数据，可按时间窗口筛选。',
                                'query' => [
                                    'symbol' => 'string|required 交易标的代码',
                                    'start_at' => 'datetime|required 起始时间',
                                    'end_at' => 'datetime|required 结束时间',
                                ],
                            ],
                        ],
                    ],
                ],
            ],
            [
                'name' => '城市开放数据聚合',
                'slug' => 'city-open-data',
                'category_slug' => 'open-data',
                'version' => '0.9',
                'base_url' => 'https://demo-api.sangbo.com/open-data',
                'description' => '聚合多城市交通、政务、教育等开放数据接口，支持统一查询语法。',
                'configuration' => [
                    'authentication' => [
                        'type' => 'none',
                        'note' => '公共数据，无需认证即可访问。',
                    ],
                    'documentation' => [
                        'overview' => '采用统一查询参数访问不同领域的开放数据，响应包含数据来源说明。',
                        'endpoints' => [
                            [
                                'method' => 'GET',
                                'path' => '/traffic/roads',
                                'description' => '按城市与道路类型列出当前道路通行状态。',
                                'query' => [
                                    'city' => 'string|required 城市拼音，如 beijing',
                                    'road_type' => 'string|optional 道路类型，默认 expressway',
                                ],
                            ],
                            [
                                'method' => 'GET',
                                'path' => '/education/schools',
                                'description' => '返回指定城市的重点学校列表及评分。',
                                'query' => [
                                    'city' => 'string|required 城市拼音',
                                    'level' => 'string|optional 学校层级，如 primary/junior/high',
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];

        foreach ($apis as $apiData) {
            $category = $categoryMap[$apiData['category_slug']] ?? null;

            if ($category === null) {
                continue;
            }

            Api::query()->updateOrCreate(
                ['slug' => $apiData['slug']],
                [
                    'category_id' => $category->id,
                    'created_by' => null,
                    'name' => $apiData['name'],
                    'version' => $apiData['version'],
                    'base_url' => $apiData['base_url'],
                    'description' => $apiData['description'],
                    'configuration' => $apiData['configuration'],
                    'is_active' => true,
                ],
            );
        }
    }
}
