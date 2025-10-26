<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Setting;

class SettingSeeder
{
    public function run(): void
    {
        $settings = [
            [
                'key' => 'app.name',
                'display_name' => '系统名称',
                'value' => 'Sangbo 云 API 管理控制台',
                'type' => 'string',
                'group' => 'general',
                'description' => '将在后台导航栏和邮件通知中显示的系统名称。',
                'is_editable' => true,
                'autoload' => true,
            ],
            [
                'key' => 'app.locale',
                'display_name' => '默认语言',
                'value' => 'zh_CN',
                'type' => 'string',
                'group' => 'general',
                'description' => '安装完成后后台界面默认使用的语言。',
                'is_editable' => true,
                'autoload' => true,
            ],
            [
                'key' => 'app.timezone',
                'display_name' => '默认时区',
                'value' => 'Asia/Shanghai',
                'type' => 'string',
                'group' => 'general',
                'description' => '系统运行及日志记录所使用的默认时区。',
                'is_editable' => true,
                'autoload' => true,
            ],
            [
                'key' => 'branding.primary_color',
                'display_name' => '主题主色调',
                'value' => '#2563EB',
                'type' => 'string',
                'group' => 'branding',
                'description' => '后台界面主要高亮颜色（十六进制）。',
                'is_editable' => true,
                'autoload' => true,
            ],
            [
                'key' => 'branding.logo_text',
                'display_name' => 'Logo 文案',
                'value' => 'Sangbo API Hub',
                'type' => 'string',
                'group' => 'branding',
                'description' => '登录页和后台菜单显示的品牌文案。',
                'is_editable' => true,
                'autoload' => true,
            ],
            [
                'key' => 'security.enforce_https',
                'display_name' => '强制 HTTPS',
                'value' => '1',
                'type' => 'boolean',
                'group' => 'security',
                'description' => '开启后所有后台访问将被强制跳转到 HTTPS。',
                'is_editable' => false,
                'autoload' => true,
            ],
            [
                'key' => 'security.login_retry_limit',
                'display_name' => '登录失败重试次数',
                'value' => '5',
                'type' => 'integer',
                'group' => 'security',
                'description' => '单个账号连续失败达到次数后触发安全校验。',
                'is_editable' => true,
                'autoload' => true,
            ],
            [
                'key' => 'security.session_timeout',
                'display_name' => '会话超时时长（分钟）',
                'value' => '30',
                'type' => 'integer',
                'group' => 'security',
                'description' => '后台操作超时将要求用户重新登录。',
                'is_editable' => true,
                'autoload' => true,
            ],
            [
                'key' => 'notification.mail_from_address',
                'display_name' => '通知邮箱地址',
                'value' => 'noreply@example.com',
                'type' => 'string',
                'group' => 'notification',
                'description' => '系统发送通知邮件的默认发件人地址。',
                'is_editable' => true,
                'autoload' => false,
            ],
            [
                'key' => 'docs.default_language',
                'display_name' => 'API 文档默认语言',
                'value' => 'zh-CN',
                'type' => 'string',
                'group' => 'documentation',
                'description' => '生成示例文档时采用的默认语言。',
                'is_editable' => true,
                'autoload' => false,
            ],
        ];

        foreach ($settings as $setting) {
            Setting::query()->updateOrCreate(
                ['key' => $setting['key']],
                [
                    'display_name' => $setting['display_name'],
                    'value' => $setting['value'],
                    'type' => $setting['type'],
                    'group' => $setting['group'],
                    'description' => $setting['description'],
                    'is_editable' => $setting['is_editable'],
                    'autoload' => $setting['autoload'],
                ],
            );
        }
    }
}
