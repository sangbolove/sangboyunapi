<?php
if (!function_exists('render_nav_icon')) {
    function render_nav_icon(string $name, bool $active): string
    {
        $common = 'w-5 h-5 flex-shrink-0';
        $stroke = $active ? 'stroke-current text-white' : 'stroke-current text-gray-400';

        return match ($name) {
            'home' => '<svg class="' . $common . ' ' . $stroke . '" viewBox="0 0 24 24" fill="none" stroke-width="1.8" aria-hidden="true"><path d="M3 11.5 12 4l9 7.5" stroke-linecap="round" stroke-linejoin="round"></path><path d="M6 9.5v10h5v-5h2v5h5v-10" stroke-linecap="round" stroke-linejoin="round"></path></svg>',
            'chart' => '<svg class="' . $common . ' ' . $stroke . '" viewBox="0 0 24 24" fill="none" stroke-width="1.8" aria-hidden="true"><path d="M4 5v14h16" stroke-linecap="round" stroke-linejoin="round"></path><path d="M8.5 13.5V9m4 6V6m4 12V11" stroke-linecap="round"></path></svg>',
            'users' => '<svg class="' . $common . ' ' . $stroke . '" viewBox="0 0 24 24" fill="none" stroke-width="1.8" aria-hidden="true"><path d="M15.5 8a3.5 3.5 0 1 0-7 0 3.5 3.5 0 0 0 7 0Z" stroke-linecap="round"></path><path d="M4.75 18.75a6.25 6.25 0 0 1 12.5 0" stroke-linecap="round" stroke-linejoin="round"></path><path d="M17.75 11.75a2.25 2.25 0 1 0 0-4.5" stroke-linecap="round"></path><path d="M20.5 18.75a4.5 4.5 0 0 0-4.5-4.5" stroke-linecap="round" stroke-linejoin="round"></path></svg>',
            'settings' => '<svg class="' . $common . ' ' . $stroke . '" viewBox="0 0 24 24" fill="none" stroke-width="1.8" aria-hidden="true"><path d="M12 15.25a3.25 3.25 0 1 0 0-6.5 3.25 3.25 0 0 0 0 6.5Z" stroke-linecap="round" stroke-linejoin="round"></path><path d="m19.4 14.5-.62 1.08a1.75 1.75 0 0 0 .15 2l.05.05a1.4 1.4 0 0 1-1.98 1.98l-.05-.05a1.75 1.75 0 0 0-2-.15l-1.08.62a1.75 1.75 0 0 1-2.6-1.52v-.24a1.75 1.75 0 0 0-1.05-1.6 1.75 1.75 0 0 0-1.6 0 1.75 1.75 0 0 0-1.05 1.6v.24a1.75 1.75 0 0 1-2.6 1.52l-1.08-.62a1.75 1.75 0 0 0-2 .15l-.05.05a1.4 1.4 0 0 1-1.98-1.98l.05-.05a1.75 1.75 0 0 0 .15-2L2.6 14.5a1.75 1.75 0 0 1 0-2.6l.62-1.08a1.75 1.75 0 0 0-.15-2l-.05-.05a1.4 1.4 0 0 1 1.98-1.98l.05.05a1.75 1.75 0 0 0 2 .15l1.08-.62a1.75 1.75 0 0 1 2.6 1.52v.24c0 .7.41 1.34 1.05 1.6a1.75 1.75 0 0 0 1.6 0 1.75 1.75 0 0 0 1.05-1.6v-.24a1.75 1.75 0 0 1 2.6-1.52l1.08.62a1.75 1.75 0 0 0 2-.15l.05-.05a1.4 1.4 0 0 1 1.98 1.98l-.05.05a1.75 1.75 0 0 0-.15 2l.62 1.08a1.75 1.75 0 0 1 0 2.6Z" stroke-linecap="round" stroke-linejoin="round"></path></svg>',
            default => '<svg class="' . $common . ' ' . $stroke . '" viewBox="0 0 24 24" fill="none" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="2"></circle><path d="M4 12h4m8 0h4M12 4v4m0 8v4" stroke-linecap="round"></path></svg>',
        };
    }
}
?>
<div class="fixed inset-0 z-30 hidden bg-gray-900 bg-opacity-50 lg:hidden" data-sidebar-overlay></div>
<aside id="sidebar" class="fixed inset-y-0 left-0 z-40 w-72 -translate-x-full transform bg-white shadow-xl transition-transform duration-300 ease-in-out lg:translate-x-0 lg:shadow-none" data-sidebar>
    <div class="flex h-full flex-col border-r border-gray-200">
        <div class="flex h-16 items-center justify-between px-6">
            <div class="flex items-center gap-2">
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-indigo-600 text-lg font-semibold text-white">D1</span>
                <span class="text-lg font-semibold text-gray-900">控制台</span>
            </div>
            <button type="button" class="inline-flex items-center rounded-md p-1 text-gray-500 transition hover:bg-gray-100 hover:text-gray-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 lg:hidden" data-sidebar-close>
                <span class="sr-only">关闭导航</span>
                <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="m7 7 10 10m0-10L7 17" stroke-linecap="round"></path></svg>
            </button>
        </div>
        <nav class="flex-1 overflow-y-auto px-4 py-4">
            <ul class="space-y-1">
                <?php foreach ($navItems as $item): ?>
                    <?php
                        $isActive = $item['id'] === $activeNav;
                        $linkClasses = $isActive
                            ? 'bg-indigo-600 text-white hover:bg-indigo-600'
                            : 'text-gray-600 hover:bg-gray-100 hover:text-gray-900';
                    ?>
                    <li>
                        <a href="<?= html_attr($item['href']) ?>" class="group flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition <?= $linkClasses ?>" data-nav-item="<?= html_attr($item['id']) ?>" aria-current="<?= $isActive ? 'page' : 'false' ?>">
                            <?= render_nav_icon($item['icon'], $isActive) ?>
                            <span><?= html_attr($item['label']) ?></span>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </nav>
        <div class="border-t border-gray-200 px-6 py-4">
            <div class="rounded-lg bg-gray-50 p-4 text-xs text-gray-500">
                <p class="font-semibold text-gray-700">今日概览</p>
                <p class="mt-1 leading-relaxed">保持关注最新业务动态，及时处理告警与待办事项。</p>
            </div>
        </div>
    </div>
</aside>
