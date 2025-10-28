'use strict';

document.addEventListener('DOMContentLoaded', () => {
    const body = document.body;
    const endpoint = body.dataset.apiEndpoint || '/api/apis.php';

    const listEl = document.querySelector('#api-list');
    const loaderEl = document.querySelector('#list-loader');
    const emptyEl = document.querySelector('#empty-state');
    const errorEl = document.querySelector('#error-message');
    const sentinelEl = document.querySelector('#scroll-sentinel');
    const searchInput = document.querySelector('#search-input');
    const sortSelect = document.querySelector('[data-sort-select]');

    if (!listEl) {
        return;
    }

    const state = {
        nextPage: 1,
        pageSize: 12,
        hasNext: true,
        loading: false,
        categories: new Set(),
        methods: new Set(),
        auths: new Set(),
        protocols: new Set(),
        sort: sortSelect ? sortSelect.value : 'popularity_desc',
        search: '',
        pendingReset: false,
        requestToken: 0,
    };

    function escapeHtml(value) {
        if (value === null || value === undefined) {
            return '';
        }
        return String(value).replace(/[&<>"']/g, (char) => {
            switch (char) {
                case '&':
                    return '&amp;';
                case '<':
                    return '&lt;';
                case '>':
                    return '&gt;';
                case '"':
                    return '&quot;';
                case "'":
                    return '&#39;';
                default:
                    return char;
            }
        });
    }

    function formatLatency(latency) {
        const value = Number(latency);
        if (!Number.isFinite(value) || value <= 0) {
            return '—';
        }
        if (value >= 1000) {
            return `${(value / 1000).toFixed(1)} s`;
        }
        return `${Math.round(value)} ms`;
    }

    function setLoading(isLoading) {
        if (!loaderEl) {
            return;
        }
        loaderEl.classList.toggle('hidden', !isLoading);
    }

    function clearError() {
        if (!errorEl) {
            return;
        }
        errorEl.textContent = '';
        errorEl.classList.add('hidden');
    }

    function showError(message) {
        if (!errorEl) {
            return;
        }
        errorEl.textContent = message;
        errorEl.classList.remove('hidden');
    }

    function showEmptyState() {
        if (emptyEl) {
            emptyEl.classList.remove('hidden');
        }
    }

    function hideEmptyState() {
        if (emptyEl) {
            emptyEl.classList.add('hidden');
        }
    }

    function buildQuery(page) {
        const params = new URLSearchParams();
        params.set('page', String(page));
        params.set('pageSize', String(state.pageSize));

        if (state.categories.size > 0) {
            params.set('categories', Array.from(state.categories).join(','));
        }
        if (state.methods.size > 0) {
            params.set('methods', Array.from(state.methods).join(','));
        }
        if (state.auths.size > 0) {
            params.set('auths', Array.from(state.auths).join(','));
        }
        if (state.protocols.size > 0) {
            params.set('protocols', Array.from(state.protocols).join(','));
        }
        if (state.search.trim() !== '') {
            params.set('search', state.search.trim());
        }
        if (state.sort) {
            params.set('sort', state.sort);
        }

        return params.toString();
    }

    function createCard(item) {
        const card = document.createElement('article');
        card.className = 'flex h-full flex-col justify-between rounded-2xl border border-slate-200 bg-white p-6 shadow-sm transition hover:-translate-y-0.5 hover:shadow-lg';

        const chips = [
            ['分类', item.category],
            ['请求', item.method],
            ['认证', item.auth],
            ['协议', item.protocol],
            ['延迟', formatLatency(item.latency_ms)],
        ];

        const chipsHtml = chips
            .filter(([, value]) => value !== undefined && value !== null && value !== '')
            .map(([label, value]) => `
                <span class="inline-flex items-center gap-1 rounded-full bg-indigo-50 px-2.5 py-1 text-xs font-medium text-indigo-600">
                    <span class="text-[11px] font-semibold text-indigo-500">${escapeHtml(label)}</span>
                    ${escapeHtml(value)}
                </span>
            `)
            .join('');

        const tagsHtml = Array.isArray(item.tags) && item.tags.length > 0
            ? `
                <div class="mt-4 flex flex-wrap gap-2">
                    ${item.tags.map((tag) => `
                        <span class="inline-flex items-center gap-1 rounded-full bg-slate-100 px-2 py-1 text-[11px] font-medium text-slate-500">
                            <span class="text-slate-400">#</span>${escapeHtml(tag)}
                        </span>
                    `).join('')}
                </div>
            `
            : '';

        card.innerHTML = `
            <div class="space-y-3">
                <div class="flex items-start justify-between gap-4">
                    <div class="space-y-2">
                        <p class="text-[11px] font-semibold uppercase tracking-wide text-indigo-500/80">${escapeHtml(item.group)}</p>
                        <h3 class="text-lg font-semibold text-slate-900">${escapeHtml(item.name)}</h3>
                        <p class="text-sm leading-6 text-slate-600">${escapeHtml(item.description)}</p>
                    </div>
                    <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600">${escapeHtml(item.version)}</span>
                </div>
                <div class="flex flex-wrap gap-2">
                    ${chipsHtml}
                </div>
                ${tagsHtml}
            </div>
            <div class="mt-6 flex items-center justify-between text-xs text-slate-400">
                <span>最近更新 ${escapeHtml(item.updated_at)}</span>
                <span class="inline-flex items-center gap-1 text-slate-500">
                    <span aria-hidden="true">🔥</span>
                    人气 ${escapeHtml(item.popularity)}
                </span>
            </div>
        `;

        return card;
    }

    async function fetchPage(page) {
        if (state.loading) {
            return;
        }

        const requestToken = ++state.requestToken;
        state.loading = true;
        setLoading(true);
        clearError();

        if (page === 1) {
            listEl.innerHTML = '';
        }

        try {
            const response = await fetch(`${endpoint}?${buildQuery(page)}`);

            if (!response.ok) {
                throw new Error(`接口返回异常（${response.status}）`);
            }

            const payload = await response.json();
            if (state.requestToken !== requestToken) {
                return;
            }

            const data = Array.isArray(payload.data) ? payload.data : [];
            const meta = payload.meta || {};

            if (page === 1) {
                listEl.innerHTML = '';
            }

            if (data.length === 0 && (meta.total ?? 0) === 0) {
                showEmptyState();
            } else {
                hideEmptyState();
                const fragment = document.createDocumentFragment();
                data.forEach((item) => {
                    fragment.appendChild(createCard(item));
                });
                listEl.appendChild(fragment);
            }

            state.hasNext = Boolean(meta.hasNext);
            state.nextPage = (typeof meta.page === 'number' ? meta.page : page) + 1;
        } catch (error) {
            if (state.requestToken === requestToken) {
                showError(error instanceof Error ? error.message : '加载失败，请稍后再试');
            }
        } finally {
            if (state.requestToken === requestToken) {
                state.loading = false;
                setLoading(false);
                if (state.pendingReset) {
                    state.pendingReset = false;
                    requestNewSearch();
                }
            }
        }
    }

    function requestNewSearch() {
        hideEmptyState();
        if (state.loading) {
            state.pendingReset = true;
            return;
        }
        state.pendingReset = false;
        state.hasNext = true;
        state.nextPage = 1;
        fetchPage(1);
    }

    function bindCheckboxGroup(selector, targetSet) {
        document.querySelectorAll(selector).forEach((checkbox) => {
            checkbox.addEventListener('change', (event) => {
                const input = event.currentTarget;
                if (!(input instanceof HTMLInputElement)) {
                    return;
                }
                if (input.checked) {
                    targetSet.add(input.value);
                } else {
                    targetSet.delete(input.value);
                }
                requestNewSearch();
            });
        });
    }

    function debounce(callback, delay) {
        let timer = null;
        return (...args) => {
            if (timer !== null) {
                window.clearTimeout(timer);
            }
            timer = window.setTimeout(() => {
                timer = null;
                callback(...args);
            }, delay);
        };
    }

    bindCheckboxGroup('.js-category-filter', state.categories);
    bindCheckboxGroup('.js-method-filter', state.methods);
    bindCheckboxGroup('.js-auth-filter', state.auths);
    bindCheckboxGroup('.js-protocol-filter', state.protocols);

    if (searchInput) {
        searchInput.addEventListener('input', debounce((event) => {
            const target = event.target instanceof HTMLInputElement ? event.target : searchInput;
            state.search = target ? target.value : '';
            requestNewSearch();
        }, 300));
    }

    if (sortSelect) {
        sortSelect.addEventListener('change', (event) => {
            const target = event.target instanceof HTMLSelectElement ? event.target : sortSelect;
            state.sort = target ? target.value : 'popularity_desc';
            requestNewSearch();
        });
    }

    if (sentinelEl && 'IntersectionObserver' in window) {
        const observer = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting && !state.loading && state.hasNext) {
                    fetchPage(state.nextPage);
                }
            });
        }, {
            root: null,
            rootMargin: '0px 0px 240px 0px',
        });

        observer.observe(sentinelEl);
    } else {
        window.addEventListener('scroll', () => {
            if (state.loading || !state.hasNext) {
                return;
            }
            const nearBottom = window.innerHeight + window.scrollY >= document.body.offsetHeight - 200;
            if (nearBottom) {
                fetchPage(state.nextPage);
            }
        });
    }

    requestNewSearch();
});
