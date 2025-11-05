<?php

declare(strict_types=1);

use App\Models\Category;

require __DIR__ . '/../bootstrap.php';

const PER_PAGE = 10;

$action = $_GET['action'] ?? 'index';

switch ($action) {
    case 'create':
        handle_create();
        break;
    case 'edit':
        handle_edit();
        break;
    case 'delete':
        handle_delete();
        break;
    default:
        handle_index();
        break;
}

function handle_index(): void
{
    $search = trim($_GET['search'] ?? '');
    $page = max((int)($_GET['page'] ?? 1), 1);

    $query = Category::query();

    if ($search !== '') {
        $query->where(function ($builder) use ($search) {
            $builder->where('name', 'like', '%' . $search . '%')
                ->orWhere('description', 'like', '%' . $search . '%');
        });
    }

    $total = (clone $query)->count();
    $totalPages = (int) max(1, ceil($total / PER_PAGE));
    $page = min($page, $totalPages);

    $categories = $query
        ->orderBy('created_at', 'desc')
        ->offset(($page - 1) * PER_PAGE)
        ->limit(PER_PAGE)
        ->get();

    render_layout_start('分类列表');

    $successMessage = get_flash('success');
    if ($successMessage !== null) {
        echo '<div class="mb-4 rounded bg-green-100 px-4 py-3 text-green-800">' . e($successMessage) . '</div>';
    }

    echo '<div class="mb-6 flex flex-col gap-4 md:flex-row md:items-center md:justify-between">';
    echo '<h1 class="text-2xl font-semibold text-gray-800">分类列表</h1>';
    echo '<a href="index.php?action=create" class="inline-flex items-center rounded-md bg-blue-600 px-4 py-2 text-white hover:bg-blue-700">新增分类</a>';
    echo '</div>';

    echo '<form method="get" class="mb-6 flex flex-col gap-2 md:flex-row">';
    echo '<input type="hidden" name="action" value="index">';
    echo '<input type="text" name="search" value="' . e($search) . '" placeholder="搜索名称或描述" class="w-full rounded border border-gray-300 px-4 py-2 focus:border-blue-500 focus:outline-none" />';
    echo '<button type="submit" class="rounded bg-gray-800 px-4 py-2 text-white hover:bg-gray-900">搜索</button>';
    echo '</form>';

    if ($categories->isEmpty()) {
        echo '<div class="rounded border border-dashed border-gray-300 bg-white p-6 text-center text-gray-600">暂无分类。</div>';
    } else {
        echo '<div class="overflow-hidden rounded-lg bg-white shadow">';
        echo '<table class="min-w-full divide-y divide-gray-200">';
        echo '<thead class="bg-gray-50">';
        echo '<tr>';
        echo '<th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">名称</th>';
        echo '<th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">描述</th>';
        echo '<th class="px-6 py-3 text-right text-xs font-medium uppercase tracking-wider text-gray-500">操作</th>';
        echo '</tr>';
        echo '</thead>';
        echo '<tbody class="divide-y divide-gray-200 bg-white">';

        foreach ($categories as $category) {
            echo '<tr>';
            echo '<td class="px-6 py-4 text-sm font-medium text-gray-900">' . e($category->name) . '</td>';
            echo '<td class="px-6 py-4 text-sm text-gray-600">' . nl2br(e((string) $category->description)) . '</td>';
            echo '<td class="px-6 py-4 text-right text-sm font-medium">';
            echo '<a href="index.php?action=edit&amp;id=' . (int)$category->id . '" class="text-blue-600 hover:text-blue-900">编辑</a>';
            echo '<form method="post" action="index.php?action=delete" class="inline-block" data-confirm="确认删除该分类吗？">';
            echo '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
            echo '<input type="hidden" name="id" value="' . (int)$category->id . '">';
            echo '<button type="submit" class="ml-3 text-red-600 hover:text-red-800">删除</button>';
            echo '</form>';
            echo '</td>';
            echo '</tr>';
        }

        echo '</tbody>';
        echo '</table>';
        echo '</div>';

        if ($totalPages > 1) {
            echo '<div class="mt-6 flex flex-wrap items-center justify-between gap-4">';
            echo '<p class="text-sm text-gray-600">共 ' . $total . ' 条记录</p>';
            echo '<div class="flex flex-wrap items-center gap-2">';

            for ($i = 1; $i <= $totalPages; $i++) {
                $query = ['page' => $i];
                if ($search !== '') {
                    $query['search'] = $search;
                }
                $href = 'index.php?' . http_build_query($query);
                $isActive = $i === $page;
                $classes = $isActive
                    ? 'inline-flex items-center rounded border border-blue-600 px-3 py-1 text-sm font-medium text-blue-600 bg-blue-50'
                    : 'inline-flex items-center rounded border border-gray-300 px-3 py-1 text-sm font-medium text-gray-700 hover:bg-gray-100';
                echo '<a class="' . $classes . '" href="' . e($href) . '">' . $i . '</a>';
            }

            echo '</div>';
            echo '</div>';
        }
    }

    render_layout_end();
}

function handle_create(): void
{
    $errors = [];
    $data = [
        'name' => '',
        'description' => '',
    ];

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $data['name'] = trim($_POST['name'] ?? '');
        $data['description'] = trim($_POST['description'] ?? '');

        validate_csrf($_POST['csrf_token'] ?? '');
        $errors = validate_category_data($data);

        if (empty($errors)) {
            Category::create($data);
            flash('success', '分类创建成功。');
            redirect('index.php');
        }
    }

    render_category_form('create', $data, $errors);
}

function handle_edit(): void
{
    $id = (int)($_GET['id'] ?? 0);
    $category = Category::find($id);

    if (!$category) {
        http_response_code(404);
        render_layout_start('分类不存在');
        echo '<div class="rounded border border-red-200 bg-red-50 p-6 text-red-700">未找到指定的分类。</div>';
        render_layout_end();
        return;
    }

    $errors = [];
    $data = [
        'name' => $category->name,
        'description' => $category->description ?? '',
    ];

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $data['name'] = trim($_POST['name'] ?? '');
        $data['description'] = trim($_POST['description'] ?? '');

        validate_csrf($_POST['csrf_token'] ?? '');
        $errors = validate_category_data($data, (int) $category->id);

        if (empty($errors)) {
            $category->update($data);
            flash('success', '分类更新成功。');
            redirect('index.php');
        }
    }

    render_category_form('edit', $data, $errors, (int) $category->id);
}

function handle_delete(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        redirect('index.php');
    }

    validate_csrf($_POST['csrf_token'] ?? '');

    $id = (int)($_POST['id'] ?? 0);
    $category = Category::find($id);

    if ($category) {
        $category->delete();
        flash('success', '分类已删除。');
    }

    redirect('index.php');
}

function validate_category_data(array $data, ?int $ignoreId = null): array
{
    $errors = [];

    if ($data['name'] === '') {
        $errors['name'] = '名称不能为空。';
    } elseif (mb_strlen($data['name']) > 255) {
        $errors['name'] = '名称长度不能超过 255 个字符。';
    }

    if (mb_strlen($data['description']) > 1000) {
        $errors['description'] = '描述长度不能超过 1000 个字符。';
    }

    $query = Category::where('name', $data['name']);
    if ($ignoreId !== null) {
        $query->where('id', '!=', $ignoreId);
    }

    if ($data['name'] !== '' && $query->exists()) {
        $errors['name'] = '名称已存在，请使用其他名称。';
    }

    return $errors;
}

function render_category_form(string $mode, array $data, array $errors, ?int $categoryId = null): void
{
    $isEdit = $mode === 'edit';
    $title = $isEdit ? '编辑分类' : '新增分类';

    render_layout_start($title);

    echo '<div class="mb-6">';
    echo '<h1 class="text-2xl font-semibold text-gray-800">' . e($title) . '</h1>';
    echo '</div>';

    if (!empty($errors)) {
        echo '<div class="mb-4 rounded border border-red-200 bg-red-50 px-4 py-3 text-red-700">';
        echo '<ul class="list-disc pl-5">';
        foreach ($errors as $error) {
            echo '<li>' . e($error) . '</li>';
        }
        echo '</ul>';
        echo '</div>';
    }

    $action = $isEdit ? 'index.php?action=edit&id=' . $categoryId : 'index.php?action=create';

    echo '<form method="post" action="' . e($action) . '" class="space-y-4">';
    echo '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';

    echo '<div>';
    echo '<label class="mb-1 block text-sm font-medium text-gray-700" for="name">名称</label>';
    echo '<input type="text" id="name" name="name" value="' . e($data['name']) . '" required maxlength="255" class="w-full rounded border border-gray-300 px-4 py-2 focus:border-blue-500 focus:outline-none" />';
    if (isset($errors['name'])) {
        echo '<p class="mt-1 text-sm text-red-600">' . e($errors['name']) . '</p>';
    }
    echo '</div>';

    echo '<div>';
    echo '<label class="mb-1 block text-sm font-medium text-gray-700" for="description">描述</label>';
    echo '<textarea id="description" name="description" rows="4" maxlength="1000" class="w-full rounded border border-gray-300 px-4 py-2 focus:border-blue-500 focus:outline-none">' . e($data['description']) . '</textarea>';
    if (isset($errors['description'])) {
        echo '<p class="mt-1 text-sm text-red-600">' . e($errors['description']) . '</p>';
    }
    echo '</div>';

    echo '<div class="flex items-center gap-3">';
    echo '<button type="submit" class="rounded bg-blue-600 px-4 py-2 text-white hover:bg-blue-700">保存</button>';
    echo '<a href="index.php" class="text-gray-600 hover:text-gray-900">返回列表</a>';
    echo '</div>';

    echo '</form>';

    render_layout_end();
}

function render_layout_start(string $title): void
{
    echo '<!DOCTYPE html>';
    echo '<html lang="zh-CN">';
    echo '<head>';
    echo '<meta charset="UTF-8">';
    echo '<meta name="viewport" content="width=device-width, initial-scale=1.0">';
    echo '<title>' . e($title) . ' - 分类管理</title>';
    echo '<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css">';
    echo '<script>
        document.addEventListener("DOMContentLoaded", function () {
            document.querySelectorAll("form[data-confirm]").forEach(function (form) {
                form.addEventListener("submit", function (event) {
                    if (!confirm(form.getAttribute("data-confirm"))) {
                        event.preventDefault();
                    }
                });
            });
        });
    </script>';
    echo '</head>';
    echo '<body class="min-h-screen bg-gray-100">';
    echo '<div class="mx-auto max-w-5xl px-4 py-8">';
}

function render_layout_end(): void
{
    echo '</div>';
    echo '</body>';
    echo '</html>';
}

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
