<?php
$pageTitle = 'Tailwind 预编译示例';
$meta = [
    'description' => '示例页面展示如何使用预编译 Tailwind CSS 的基础布局。',
    'brand' => 'A3 Tailwind',
];
$navigation = [
    ['label' => '首页', 'url' => '/'],
    ['label' => '布局说明', 'url' => '#layout'],
    ['label' => '关于', 'url' => '#about'],
];

ob_start();
?>
<section class="rounded-2xl bg-white p-10 shadow-xl">
    <p class="text-sm font-semibold uppercase tracking-wide text-indigo-600">A3 Tailwind</p>
    <h1 class="mt-4 text-4xl font-bold text-gray-900">预编译 Tailwind CSS 基础布局</h1>
    <p class="mt-4 max-w-3xl text-lg leading-relaxed text-gray-600">
        该页面由原生 PHP 渲染，复用了公共的基础布局，并引入了仓库内提供的
        <span class="font-medium text-gray-800">tailwind.min.css</span> 静态文件。
        你可以在此基础上继续扩展页面内容或扩充组件。
    </p>
    <div class="mt-8 flex flex-wrap gap-4">
        <a class="inline-flex items-center rounded-lg bg-indigo-600 px-6 py-3 font-semibold text-white transition hover:bg-indigo-500" href="#layout">
            查看布局结构
        </a>
        <a class="inline-flex items-center rounded-lg border border-gray-300 px-6 py-3 font-semibold text-gray-700 transition hover:border-gray-400 hover:text-gray-900" href="#about">
            了解更多
        </a>
    </div>
</section>

<section id="layout" class="mt-16 grid gap-8 md:grid-cols-2">
    <div class="rounded-xl border border-gray-200 bg-white p-8 shadow">
        <h2 class="text-2xl font-semibold text-gray-900">布局包含内容</h2>
        <ul class="mt-4 space-y-3 text-gray-600">
            <li>全局 meta 信息和响应式 viewport 设置</li>
            <li>预编译 Tailwind CSS 静态资源引入</li>
            <li>可配置的头部、导航与脚注</li>
            <li>主内容区域通过 <code>ob_start</code> 捕获后插入</li>
        </ul>
    </div>
    <div class="rounded-xl border border-gray-200 bg-white p-8 shadow">
        <h2 class="text-2xl font-semibold text-gray-900">如何扩展</h2>
        <p class="mt-4 text-gray-600">
            新页面只需设置 <code>$pageTitle</code>、<code>$meta</code> 和 <code>$navigation</code>，
            编写内容并包含基础布局即可。Tailwind CSS 提供的实用类可以快速构建统一风格的界面。
        </p>
        <p class="mt-4 text-gray-600">
            如果需要更加复杂的模板特性，可以在 <code>resources/views</code> 目录下继续添加
            片段或辅助函数，实现更贴近 Blade 的体验。
        </p>
    </div>
</section>

<section id="about" class="mt-16 rounded-2xl bg-indigo-50 p-10">
    <h2 class="text-2xl font-semibold text-indigo-900">为何选择预编译</h2>
    <p class="mt-4 max-w-4xl text-gray-700">
        在没有 Node、Docker 或其它构建工具的环境中，直接使用预编译好的 Tailwind CSS 可以让团队
        迅速上手现代化的样式体系。只需维护静态 CSS 文件，即可享受丰富的原子化类名与响应式工具。
    </p>
</section>
<?php
$content = ob_get_clean();

include __DIR__ . '/../layouts/base.php';
