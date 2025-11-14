const state = {
    page: 1,
    perPage: 10,
    totalPages: 1,
    filters: {
        start_date: '',
        end_date: '',
        user: '',
        status: '',
    },
};

const elements = {
    filterForm: document.getElementById('filterForm'),
    startDate: document.getElementById('startDate'),
    endDate: document.getElementById('endDate'),
    userSelect: document.getElementById('userSelect'),
    statusSelect: document.getElementById('statusSelect'),
    resetFilters: document.getElementById('resetFilters'),
    exportCsv: document.getElementById('exportCsv'),
    logsTableBody: document.querySelector('#logsTable tbody'),
    pageInfo: document.getElementById('pageInfo'),
    prevPage: document.getElementById('prevPage'),
    nextPage: document.getElementById('nextPage'),
    detailModal: document.getElementById('detailModal'),
    modalBody: document.getElementById('modalBody'),
    closeModalBtn: document.getElementById('closeModal'),
    modalBackdrop: document.getElementById('modalBackdrop'),
};

document.addEventListener('DOMContentLoaded', () => {
    setupEventListeners();
    loadLogs();
});

function setupEventListeners() {
    elements.filterForm.addEventListener('submit', (event) => {
        event.preventDefault();
        state.page = 1;
        state.filters.start_date = elements.startDate.value;
        state.filters.end_date = elements.endDate.value;
        state.filters.user = elements.userSelect.value;
        state.filters.status = elements.statusSelect.value;
        loadLogs();
    });

    elements.resetFilters.addEventListener('click', () => {
        elements.filterForm.reset();
        state.page = 1;
        state.filters = {
            start_date: '',
            end_date: '',
            user: '',
            status: '',
        };
        loadLogs();
    });

    elements.exportCsv.addEventListener('click', () => {
        const params = buildQueryParams({ ...state.filters });
        const url = `api/export_csv.php?${params.toString()}`;
        window.location.href = url;
    });

    elements.prevPage.addEventListener('click', () => {
        if (state.page > 1) {
            state.page -= 1;
            loadLogs();
        }
    });

    elements.nextPage.addEventListener('click', () => {
        if (state.page < state.totalPages) {
            state.page += 1;
            loadLogs();
        }
    });

    elements.logsTableBody.addEventListener('click', (event) => {
        const button = event.target.closest('[data-action="show-detail"]');
        if (!button) {
            return;
        }

        const logId = Number.parseInt(button.dataset.logId, 10);
        if (Number.isNaN(logId)) {
            return;
        }

        fetchLogDetail(logId);
    });

    elements.closeModalBtn.addEventListener('click', closeModal);
    elements.modalBackdrop.addEventListener('click', closeModal);

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            closeModal();
        }
    });
}

function loadLogs() {
    renderLoadingRow();
    const params = buildQueryParams({
        ...state.filters,
        page: state.page,
        per_page: state.perPage,
    });

    fetch(`api/logs.php?${params.toString()}`)
        .then(checkResponse)
        .then((data) => {
            updateFilterOptions(data.availableFilters);
            renderTable(data.data);
            updatePagination(data.pagination);
        })
        .catch((error) => {
            console.error('加载日志失败', error);
            renderErrorRow('加载日志时出现问题，请稍后重试。');
        });
}

function fetchLogDetail(logId) {
    openModalWithContent('<p class="text-muted">加载详情中...</p>');

    fetch(`api/log_detail.php?id=${logId}`)
        .then(checkResponse)
        .then((data) => {
            if (!data || !data.log) {
                throw new Error('日志不存在');
            }
            renderDetail(data.log);
        })
        .catch((error) => {
            console.error('加载日志详情失败', error);
            openModalWithContent('<p class="text-muted">未能获取日志详情，请稍后重试。</p>');
        });
}

function buildQueryParams(params) {
    const query = new URLSearchParams();
    Object.entries(params).forEach(([key, value]) => {
        if (value !== undefined && value !== null && value !== '') {
            query.set(key, value);
        }
    });
    return query;
}

function checkResponse(response) {
    if (!response.ok) {
        throw new Error(`请求失败：${response.status}`);
    }
    return response.json();
}

function renderLoadingRow() {
    elements.logsTableBody.innerHTML = `
        <tr>
            <td class="table__empty" colspan="9">数据加载中...</td>
        </tr>
    `;
}

function renderErrorRow(message) {
    elements.logsTableBody.innerHTML = `
        <tr>
            <td class="table__empty" colspan="9">${escapeHtml(message)}</td>
        </tr>
    `;
}

function renderTable(rows) {
    if (!rows || rows.length === 0) {
        renderErrorRow('没有匹配的日志记录。');
        return;
    }

    const html = rows
        .map((row) => `
            <tr>
                <td>${escapeHtml(row.occurred_at)}</td>
                <td>${escapeHtml(row.user)}</td>
                <td>${renderStatus(row.status)}</td>
                <td>${escapeHtml(row.method)}</td>
                <td>${escapeHtml(row.endpoint)}</td>
                <td>${escapeHtml(String(row.response_status))}</td>
                <td>${escapeHtml(String(row.duration_ms))}</td>
                <td>${escapeHtml(row.ip_address)}</td>
                <td>
                    <button type="button" class="button button--link" data-action="show-detail" data-log-id="${row.id}">查看</button>
                </td>
            </tr>
        `)
        .join('');

    elements.logsTableBody.innerHTML = html;
}

function updatePagination(pagination) {
    state.totalPages = Math.max(1, pagination.total_pages || 1);
    state.page = Math.min(Math.max(1, pagination.current_page || 1), state.totalPages);

    elements.pageInfo.textContent = `第 ${state.page} / ${state.totalPages} 页（共 ${pagination.total ?? 0} 条）`;
    elements.prevPage.disabled = state.page <= 1;
    elements.nextPage.disabled = state.page >= state.totalPages;
}

function updateFilterOptions(available) {
    if (!available) {
        return;
    }

    if (Array.isArray(available.users)) {
        const current = state.filters.user;
        const options = ['<option value="">全部</option>']
            .concat(
                available.users.map((user) => `
                    <option value="${escapeHtml(user)}">${escapeHtml(user)}</option>
                `)
            )
            .join('');
        elements.userSelect.innerHTML = options;
        elements.userSelect.value = current;
    }

    if (Array.isArray(available.statuses)) {
        const currentStatus = state.filters.status;
        const options = ['<option value="">全部</option>']
            .concat(
                available.statuses.map((status) => `
                    <option value="${escapeHtml(status)}">${escapeHtml(status)}</option>
                `)
            )
            .join('');
        elements.statusSelect.innerHTML = options;
        elements.statusSelect.value = currentStatus;
    }

    elements.startDate.value = state.filters.start_date;
    elements.endDate.value = state.filters.end_date;
}

function renderStatus(status) {
    const map = {
        success: 'status-pill status-pill--success',
        error: 'status-pill status-pill--error',
        warning: 'status-pill status-pill--warning',
    };
    const className = map[status] || 'status-pill';
    return `<span class="${className}">${escapeHtml(status)}</span>`;
}

function renderDetail(log) {
    const basicInfo = `
        <div class="modal-section">
            <h4>基础信息</h4>
            <p><strong>时间：</strong>${escapeHtml(log.occurred_at)}</p>
            <p><strong>用户：</strong>${escapeHtml(log.user)}</p>
            <p><strong>状态：</strong>${renderStatus(log.status)}</p>
            <p><strong>方法：</strong>${escapeHtml(log.method)} <strong>接口：</strong>${escapeHtml(log.endpoint)}</p>
            <p><strong>响应码：</strong>${escapeHtml(String(log.response_status))} <strong>耗时：</strong>${escapeHtml(String(log.duration_ms))} ms</p>
            <p><strong>IP 地址：</strong>${escapeHtml(log.ip_address)}</p>
        </div>
    `;

    const requestHeaders = renderJsonSection('请求头', log.request_headers);
    const requestBody = renderJsonSection('请求体', log.request_body);
    const responseBody = renderJsonSection('响应体', log.response_body);
    const metadata = renderJsonSection('元数据', log.metadata);

    openModalWithContent(basicInfo + requestHeaders + requestBody + responseBody + metadata);
}

function renderJsonSection(title, payload) {
    let content = '<span class="text-muted">无数据</span>';

    if (typeof payload === 'string') {
        content = `<pre>${escapeHtml(payload)}</pre>`;
    } else if (payload && typeof payload === 'object') {
        content = `<pre>${escapeHtml(JSON.stringify(payload, null, 2))}</pre>`;
    }

    return `
        <div class="modal-section">
            <h4>${escapeHtml(title)}</h4>
            ${content}
        </div>
    `;
}

function openModalWithContent(content) {
    elements.modalBody.innerHTML = content;
    elements.detailModal.classList.remove('hidden');
    elements.modalBackdrop.classList.remove('hidden');
}

function closeModal() {
    elements.detailModal.classList.add('hidden');
    elements.modalBackdrop.classList.add('hidden');
}

function escapeHtml(value) {
    if (value === null || value === undefined) {
        return '';
    }
    return String(value)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}
