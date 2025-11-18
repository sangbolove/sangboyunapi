<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>E2 全局搜索与联想</title>
    <style>
        :root {
            color-scheme: light;
            --primary: #2563eb;
            --primary-light: #dbeafe;
            --border: #e5e7eb;
            --text: #111827;
            --text-secondary: #6b7280;
            --background: #f9fafb;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: "Segoe UI", "PingFang SC", "Hiragino Sans GB", "Microsoft Yahei", sans-serif;
            background: var(--background);
            color: var(--text);
            line-height: 1.5;
        }

        header {
            padding: 48px 16px 24px;
            text-align: center;
        }

        header h1 {
            margin: 0 0 12px;
            font-weight: 600;
            font-size: 2rem;
        }

        header p {
            margin: 0;
            color: var(--text-secondary);
            font-size: 0.95rem;
        }

        main {
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 0 16px 64px;
        }

        .search-box {
            position: relative;
            width: min(640px, 100%);
            margin-top: 32px;
        }

        .search-box label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--text-secondary);
        }

        .search-box input[type="search"] {
            width: 100%;
            padding: 14px 16px;
            border-radius: 12px;
            border: 1px solid var(--border);
            font-size: 1rem;
            transition: border 0.2s ease, box-shadow 0.2s ease;
            background: #fff;
        }

        .search-box input[type="search"]:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 4px rgba(37, 99, 235, 0.12);
            outline: none;
        }

        .search-hint {
            margin-top: 8px;
            color: var(--text-secondary);
            font-size: 0.9rem;
        }

        .suggestion-panel {
            position: absolute;
            inset: auto 0 0;
            transform: translateY(12px);
            background: #fff;
            border: 1px solid var(--border);
            border-radius: 12px;
            box-shadow: 0 20px 45px rgba(15, 23, 42, 0.1);
            overflow: hidden;
            z-index: 20;
        }

        .suggestion-panel.is-hidden {
            display: none;
        }

        .suggestion-panel ul {
            list-style: none;
            margin: 0;
            padding: 8px 0;
            max-height: 360px;
            overflow-y: auto;
        }

        .suggestion-item {
            padding: 12px 18px;
            cursor: pointer;
            display: flex;
            flex-direction: column;
            gap: 4px;
            transition: background 0.15s ease;
        }

        .suggestion-item:hover,
        .suggestion-item.is-active {
            background: var(--primary-light);
        }

        .suggestion-title {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 1rem;
            color: var(--text);
            font-weight: 600;
        }

        .suggestion-type {
            font-size: 0.75rem;
            font-weight: 600;
            color: var(--primary);
            text-transform: uppercase;
            letter-spacing: 0.05em;
            padding: 2px 8px;
            border-radius: 999px;
            background: rgba(37, 99, 235, 0.12);
        }

        .suggestion-desc {
            margin: 0;
            font-size: 0.85rem;
            color: var(--text-secondary);
        }

        .suggestion-meta {
            font-size: 0.75rem;
            color: var(--text-secondary);
        }

        .suggestion-empty,
        .suggestion-error {
            padding: 16px 18px;
            color: var(--text-secondary);
            font-size: 0.9rem;
        }

        .knowledge-section {
            margin-top: 64px;
            width: min(720px, 100%);
            background: #fff;
            border-radius: 16px;
            padding: 24px;
            border: 1px solid var(--border);
            box-shadow: 0 12px 32px rgba(15, 23, 42, 0.08);
        }

        .knowledge-section h2 {
            margin-top: 0;
            font-size: 1.25rem;
        }

        .knowledge-section ul {
            list-style: none;
            margin: 16px 0 0;
            padding: 0;
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 12px;
        }

        .knowledge-section li {
            padding: 12px 14px;
            background: var(--primary-light);
            border-radius: 12px;
            font-size: 0.9rem;
            color: var(--primary);
        }

        @media (max-width: 480px) {
            header h1 {
                font-size: 1.5rem;
            }

            .search-box input[type="search"] {
                font-size: 0.95rem;
            }
        }
    </style>
</head>
<body>
<header>
    <h1>E2 全局搜索与联想</h1>
    <p>输入关键字，快速检索分类与 API，支持实时联想提示。</p>
</header>
<main>
    <section class="search-box" data-role="search-box">
        <label for="global-search">搜索接口或分类</label>
        <input
            id="global-search"
            type="search"
            inputmode="search"
            autocomplete="off"
            placeholder="例如：登录、支付、内容审核"
            aria-autocomplete="list"
            aria-controls="search-suggestions"
            aria-expanded="false"
            data-role="search-input"
        >
        <div class="search-hint">输入时将自动请求 <code>/api/suggest</code> 获取联想结果。</div>
        <div class="suggestion-panel is-hidden" data-role="suggestion-panel">
            <ul id="search-suggestions" role="listbox" data-role="suggestion-list"></ul>
        </div>
    </section>

    <section class="knowledge-section">
        <h2>常用搜索示例</h2>
        <ul>
            <li>用户登录 API</li>
            <li>内容审核</li>
            <li>支付下单</li>
            <li>实时统计</li>
            <li>用户权限</li>
            <li>对账报表</li>
        </ul>
    </section>
</main>
<script src="/js/search.js" defer></script>
</body>
</html>
