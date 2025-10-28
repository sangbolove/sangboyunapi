document.addEventListener("DOMContentLoaded", () => {
    const totalCallsEl = document.querySelector('[data-stat="total-calls"]');
    const successRateEl = document.querySelector('[data-stat="success-rate"]');
    const errorCountEl = document.querySelector('[data-stat="error-count"]');
    const avgLatencyEl = document.querySelector('[data-stat="average-latency"]');
    const lastUpdatedEl = document.querySelector('[data-stat="last-updated"]');

    const trendChartContainer = document.getElementById("trend-chart");
    const statusChartContainer = document.getElementById("status-chart");

    const formatPercent = (value) => `${(value * 100).toFixed(1)}%`;
    const formatNumber = (value) => value.toLocaleString();

    const renderCards = (payload) => {
        if (!payload || !payload.summary) {
            return;
        }

        const summary = payload.summary;

        totalCallsEl.textContent = formatNumber(summary.total_calls);
        successRateEl.textContent = formatPercent(summary.success_rate);
        errorCountEl.textContent = formatNumber(summary.error_count);
        avgLatencyEl.textContent = `${summary.average_latency.toFixed(0)} ms`;
        lastUpdatedEl.textContent = summary.last_updated;
    };

    const initCharts = (payload) => {
        if (!window.echarts || !payload || !payload.trend || !payload.summary) {
            return;
        }

        if (!trendChartContainer || !statusChartContainer) {
            return;
        }

        const trendChart = echarts.init(trendChartContainer);
        const statusChart = echarts.init(statusChartContainer);

        const trendOption = {
            tooltip: {
                trigger: "axis",
            },
            legend: {
                data: ["成功调用", "错误调用"],
            },
            grid: {
                left: "3%",
                right: "4%",
                bottom: "3%",
                containLabel: true,
            },
            xAxis: {
                type: "category",
                boundaryGap: false,
                data: payload.trend.labels,
            },
            yAxis: {
                type: "value",
            },
            series: [
                {
                    name: "成功调用",
                    type: "line",
                    smooth: true,
                    data: payload.trend.success,
                    areaStyle: {
                        color: "rgba(59, 130, 246, 0.15)",
                    },
                    lineStyle: {
                        color: "#2563eb",
                    },
                },
                {
                    name: "错误调用",
                    type: "line",
                    smooth: true,
                    data: payload.trend.errors,
                    areaStyle: {
                        color: "rgba(239, 68, 68, 0.1)",
                    },
                    lineStyle: {
                        color: "#ef4444",
                    },
                },
            ],
        };

        const statusOption = {
            tooltip: {
                trigger: "item",
                formatter: "{b}: {c} ({d}%)",
            },
            legend: {
                orient: "vertical",
                left: "left",
            },
            series: [
                {
                    name: "调用状态",
                    type: "pie",
                    radius: ["40%", "70%"],
                    avoidLabelOverlap: false,
                    data: [
                        { value: payload.summary.success_calls, name: "成功" },
                        { value: payload.summary.error_count, name: "错误" },
                        { value: payload.summary.timeout_count, name: "超时" },
                    ],
                },
            ],
        };

        trendChart.setOption(trendOption);
        statusChart.setOption(statusOption);

        window.addEventListener("resize", () => {
            trendChart.resize();
            statusChart.resize();
        });
    };

    const render = (payload) => {
        renderCards(payload);
        initCharts(payload);
    };

    const showErrorState = () => {
        totalCallsEl.textContent = "--";
        successRateEl.textContent = "--";
        errorCountEl.textContent = "--";
        avgLatencyEl.textContent = "--";
        lastUpdatedEl.textContent = "数据加载失败";
    };

    fetch("dashboard-data.php")
        .then((response) => {
            if (!response.ok) {
                throw new Error("网络响应异常");
            }
            return response.json();
        })
        .then(render)
        .catch(showErrorState);
});
