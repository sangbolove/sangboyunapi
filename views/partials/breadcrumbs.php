<?php if (!empty($breadcrumbs)): ?>
<nav class="flex" aria-label="当前路径">
    <ol class="flex flex-wrap items-center gap-2 text-sm text-gray-500">
        <?php foreach ($breadcrumbs as $index => $crumb): ?>
            <?php $isLast = $index === array_key_last($breadcrumbs); ?>
            <li class="flex items-center gap-2">
                <?php if ($index !== 0): ?>
                    <svg class="h-3 w-3 text-gray-400" viewBox="0 0 12 12" fill="currentColor" aria-hidden="true">
                        <path d="m4.5 2.5 3 3-3 3" fill-rule="evenodd" clip-rule="evenodd"></path>
                    </svg>
                <?php endif; ?>
                <?php if (!$isLast && !empty($crumb['href'])): ?>
                    <a href="<?= html_attr($crumb['href']) ?>" class="transition hover:text-gray-700">
                        <?= html_attr($crumb['label']) ?>
                    </a>
                <?php else: ?>
                    <span class="font-medium text-gray-700">
                        <?= html_attr($crumb['label']) ?>
                    </span>
                <?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ol>
</nav>
<?php endif; ?>
