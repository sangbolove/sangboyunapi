<header class="sticky top-0 z-20 flex items-center justify-between border-b border-gray-200 bg-white px-4 py-4 shadow-sm lg:static lg:px-6">
    <div class="flex items-center gap-3">
        <button type="button" class="inline-flex items-center justify-center rounded-lg border border-gray-200 bg-white p-2 text-gray-600 transition hover:bg-gray-100 hover:text-gray-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 lg:hidden" data-sidebar-open aria-controls="sidebar" aria-expanded="false">
            <span class="sr-only">展开导航</span>
            <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M5 7h14M5 12h14M5 17h14" stroke-linecap="round"></path></svg>
        </button>
        <div>
            <p class="text-sm font-medium uppercase tracking-wide text-indigo-500">运营后台</p>
            <h1 class="text-xl font-semibold text-gray-900"><?= html_attr($title) ?></h1>
        </div>
    </div>
    <div class="flex items-center gap-4">
        <div class="hidden items-center gap-2 rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-sm text-gray-500 shadow-sm sm:flex">
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="m19 19-3.5-3.5m1-4.5a5.5 5.5 0 1 1-11 0 5.5 5.5 0 0 1 11 0Z" stroke-linecap="round"></path></svg>
            <span>搜索功能即将上线</span>
        </div>
        <div class="flex items-center gap-3 rounded-full bg-indigo-50 px-3 py-1.5">
            <div class="h-9 w-9 rounded-full bg-indigo-500 text-center text-sm font-semibold leading-9 text-white">LY</div>
            <div class="hidden text-right sm:block">
                <p class="text-sm font-semibold text-gray-900">李云</p>
                <p class="text-xs text-gray-500">产品运营</p>
            </div>
        </div>
    </div>
</header>
