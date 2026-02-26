<?php
/** @var array<int, array{name: string, role: string, email: string, status: string, lastActive: string}> $members */
$members = $members ?? [];
?>
<section class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
    <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
        <div>
            <h2 class="text-base font-semibold text-gray-900">成员列表</h2>
            <p class="mt-1 text-sm text-gray-500">统一管理后台成员、角色与登录状态。</p>
        </div>
        <div class="flex flex-wrap items-center gap-2 text-sm">
            <button class="rounded-lg border border-gray-200 px-3 py-1.5 text-gray-600 transition hover:bg-gray-100">邀请成员</button>
            <button class="rounded-lg bg-indigo-600 px-3 py-1.5 font-medium text-white transition hover:bg-indigo-700">同步企业微信</button>
        </div>
    </div>
    <div class="mt-6 overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200 text-sm">
            <thead class="bg-gray-50">
                <tr class="text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
                    <th class="px-4 py-3">姓名</th>
                    <th class="px-4 py-3">角色</th>
                    <th class="px-4 py-3">邮箱</th>
                    <th class="px-4 py-3">状态</th>
                    <th class="px-4 py-3">最近活跃</th>
                    <th class="px-4 py-3 text-right">操作</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 bg-white">
                <?php foreach ($members as $member): ?>
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-3 font-medium text-gray-900">
                            <div>
                                <p><?= html_attr($member['name']) ?></p>
                                <p class="text-xs text-gray-400">ID <?= substr(md5($member['email']), 0, 6) ?></p>
                            </div>
                        </td>
                        <td class="px-4 py-3 text-gray-600"><?= html_attr($member['role']) ?></td>
                        <td class="px-4 py-3 text-gray-600"><?= html_attr($member['email']) ?></td>
                        <td class="px-4 py-3">
                            <span class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-semibold <?= $member['status'] === 'active' ? 'bg-green-50 text-green-600' : 'bg-yellow-50 text-yellow-600' ?>">
                                <?= $member['status'] === 'active' ? '正常' : '待确认' ?>
                            </span>
                        </td>
                        <td class="px-4 py-3 text-gray-600"><?= html_attr($member['lastActive']) ?></td>
                        <td class="px-4 py-3 text-right">
                            <button class="rounded-lg border border-gray-200 px-3 py-1 text-xs font-medium text-gray-600 transition hover:bg-gray-100">更多</button>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
