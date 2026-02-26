<section class="space-y-6">
    <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
        <div class="max-w-2xl">
            <h2 class="text-base font-semibold text-gray-900">基础设置</h2>
            <p class="mt-1 text-sm text-gray-500">配置站点名称、域名与品牌相关内容。</p>
        </div>
        <form class="mt-6 space-y-5">
            <div>
                <label for="site-name" class="block text-sm font-medium text-gray-700">站点名称</label>
                <input id="site-name" name="site-name" type="text" value="D1 智能运营" class="mt-1 w-full rounded-lg border border-gray-200 px-3 py-2 text-sm text-gray-900 focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500">
            </div>
            <div>
                <label for="site-domain" class="block text-sm font-medium text-gray-700">访问域名</label>
                <div class="mt-1 flex rounded-lg border border-gray-200">
                    <span class="inline-flex items-center rounded-l-lg bg-gray-50 px-3 text-sm text-gray-500">https://</span>
                    <input id="site-domain" name="site-domain" type="text" value="admin.example.com" class="w-full rounded-r-lg border-0 px-3 py-2 text-sm text-gray-900 focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500">
                </div>
            </div>
            <div class="flex items-center justify-between rounded-lg border border-gray-100 bg-gray-50 p-4">
                <div>
                    <p class="text-sm font-medium text-gray-900">启用安全加固</p>
                    <p class="text-xs text-gray-500">强制开启双因素认证，保护内部数据。</p>
                </div>
                <label class="switch">
                    <input type="checkbox" checked>
                    <span class="switch-track"></span>
                </label>
            </div>
            <div class="flex gap-3">
                <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white transition hover:bg-indigo-700">保存更改</button>
                <button type="button" class="rounded-lg border border-gray-200 px-4 py-2 text-sm text-gray-600 transition hover:bg-gray-100">重置</button>
            </div>
        </form>
    </div>
    <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
        <div class="max-w-2xl">
            <h2 class="text-base font-semibold text-gray-900">通知策略</h2>
            <p class="mt-1 text-sm text-gray-500">针对不同事件配置提醒渠道，确保在关键时刻触达相关负责人。</p>
        </div>
        <div class="mt-6 divide-y divide-gray-100">
            <?php
            $notifications = [
                ['title' => '订单异常', 'desc' => '当订单超过 15 分钟未支付或库存不足时提醒。', 'channels' => ['企业微信', '短信']],
                ['title' => '系统告警', 'desc' => '服务状态波动、API 错误，将第一时间推送。', 'channels' => ['钉钉', '邮箱']],
                ['title' => '运营日报', 'desc' => '每天早晨推送上一日核心指标、待办事项。', 'channels' => ['邮箱']],
            ];
            ?>
            <?php foreach ($notifications as $item): ?>
                <div class="py-4">
                    <div class="flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between">
                        <div class="sm:max-w-xl">
                            <p class="text-sm font-medium text-gray-900"><?= html_attr($item['title']) ?></p>
                            <p class="text-sm text-gray-500"><?= html_attr($item['desc']) ?></p>
                        </div>
                        <div class="flex flex-wrap gap-1 text-xs font-semibold text-indigo-600">
                            <?php foreach ($item['channels'] as $channel): ?>
                                <span class="rounded-full bg-indigo-50 px-2 py-0.5"><?= html_attr($channel) ?></span>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
