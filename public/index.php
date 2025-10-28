<?php

declare(strict_types=1);

?><!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>D2 数据仪表盘</title>
    <link rel="stylesheet" href="css/styles.css">
    <script src="https://cdn.jsdelivr.net/npm/echarts@5/dist/echarts.min.js" defer></script>
    <script src="js/dashboard.js" defer></script>
</head>
<body>
    <header>
        <h1>D2 平台概览</h1>
        <p>实时掌握 API 健康度与调用趋势。数据更新时间：<strong data-stat="last-updated">--</strong></p>
    </header>
    <main class="main-container">
        <section class="metrics-grid" aria-label="关键指标">
            <article class="metric-card">
                <h3>API 调用数</h3>
                <p class="metric-value" data-stat="total-calls">--</p>
                <p class="metric-subtext">近 7 日累计调用量</p>
            </article>
            <article class="metric-card">
                <h3>成功率</h3>
                <p class="metric-value" data-stat="success-rate">--</p>
                <p class="metric-subtext">成功调用占比</p>
            </article>
            <article class="metric-card">
                <h3>错误数</h3>
                <p class="metric-value" data-stat="error-count">--</p>
                <p class="metric-subtext">近 7 日累计错误</p>
            </article>
            <article class="metric-card">
                <h3>平均响应时间</h3>
                <p class="metric-value" data-stat="average-latency">--</p>
                <p class="metric-subtext">近 24 小时平均值</p>
            </article>
        </section>

        <section class="charts-container" aria-label="数据图表">
            <article class="chart-card">
                <h2>调用趋势</h2>
                <div id="trend-chart" class="chart" role="img" aria-label="近 7 日调用趋势"></div>
            </article>
            <article class="chart-card">
                <h2>调用状态分布</h2>
                <div id="status-chart" class="chart" role="img" aria-label="调用状态占比"></div>
            </article>
        </section>
    </main>
</body>
</html>
