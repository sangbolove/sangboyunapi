<?php

declare(strict_types=1);

require_once __DIR__ . '/../src/bootstrap.php';

// Initialize service to ensure seed runs before rendering the page.
getLogService();
?><!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>D6 日志中心</title>
    <link rel="stylesheet" href="assets/css/styles.css">
</head>
<body>
    <header class="page-header">
        <h1>D6 日志中心</h1>
        <p class="page-subtitle">API 调用 / 操作日志 - 筛选 | 导出 | 详情</p>
    </header>

    <main class="container">
        <section class="panel">
            <h2 class="panel__title">筛选条件</h2>
            <form id="filterForm" class="filters">
                <div class="filter-field">
                    <label for="startDate">开始日期</label>
                    <input type="date" id="startDate" name="start_date">
                </div>
                <div class="filter-field">
                    <label for="endDate">结束日期</label>
                    <input type="date" id="endDate" name="end_date">
                </div>
                <div class="filter-field">
                    <label for="userSelect">用户</label>
                    <select id="userSelect" name="user">
                        <option value="">全部</option>
                    </select>
                </div>
                <div class="filter-field">
                    <label for="statusSelect">状态</label>
                    <select id="statusSelect" name="status">
                        <option value="">全部</option>
                    </select>
                </div>
                <div class="filter-actions">
                    <button type="submit" class="button button--primary">应用筛选</button>
                    <button type="button" id="resetFilters" class="button">重置</button>
                    <button type="button" id="exportCsv" class="button button--secondary">导出 CSV</button>
                </div>
            </form>
        </section>

        <section class="panel">
            <div class="panel__header">
                <h2 class="panel__title">日志列表</h2>
                <div class="pagination" id="pagination">
                    <button type="button" id="prevPage" class="button" disabled>上一页</button>
                    <span id="pageInfo" class="pagination__info">第 1 / 1 页</span>
                    <button type="button" id="nextPage" class="button" disabled>下一页</button>
                </div>
            </div>
            <div class="table-wrapper">
                <table id="logsTable" class="table">
                    <thead>
                        <tr>
                            <th>时间</th>
                            <th>用户</th>
                            <th>状态</th>
                            <th>方法</th>
                            <th>接口</th>
                            <th>响应码</th>
                            <th>耗时 (ms)</th>
                            <th>来源 IP</th>
                            <th>操作</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td colspan="9" class="table__empty">加载中...</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
    </main>

    <div id="detailModal" class="modal hidden" role="dialog" aria-modal="true" aria-labelledby="modalTitle">
        <div class="modal__content">
            <button type="button" id="closeModal" class="modal__close" aria-label="关闭">×</button>
            <h3 id="modalTitle" class="modal__title">日志详情</h3>
            <div id="modalBody" class="modal__body">
                <p class="text-muted">请选择日志查看详情。</p>
            </div>
        </div>
    </div>
    <div id="modalBackdrop" class="modal__backdrop hidden"></div>

    <script src="assets/js/app.js" defer></script>
</body>
</html>
