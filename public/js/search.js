(function () {
    'use strict';

    const searchBox = document.querySelector('[data-role="search-box"]');
    if (!searchBox) {
        return;
    }

    const input = searchBox.querySelector('[data-role="search-input"]');
    const panel = searchBox.querySelector('[data-role="suggestion-panel"]');
    const list = searchBox.querySelector('[data-role="suggestion-list"]');

    let debounceTimer = null;
    let activeIndex = -1;
    let suggestions = [];
    let controller = null;
    let fetchToken = 0;

    function escapeHtml(value) {
        if (typeof value !== 'string') {
            return '';
        }

        const map = {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#39;',
            '`': '&#96;',
        };

        return value.replace(/[&<>"'`]/g, function (char) {
            return map[char];
        });
    }

    function typeLabel(type) {
        if (type === 'category') {
            return '分类';
        }
        if (type === 'api') {
            return 'API';
        }
        return type.toUpperCase();
    }

    function setPanelVisibility(visible) {
        if (visible) {
            panel.classList.remove('is-hidden');
            input.setAttribute('aria-expanded', 'true');
        } else {
            panel.classList.add('is-hidden');
            input.setAttribute('aria-expanded', 'false');
            input.removeAttribute('aria-activedescendant');
        }
    }

    function clearSuggestions() {
        suggestions = [];
        activeIndex = -1;
        list.innerHTML = '';
    }

    function renderSuggestions(items) {
        list.innerHTML = '';
        activeIndex = -1;

        if (!items || items.length === 0) {
            const placeholder = document.createElement('li');
            placeholder.className = 'suggestion-empty';
            placeholder.textContent = '未找到匹配结果';
            placeholder.setAttribute('role', 'presentation');
            list.appendChild(placeholder);
            setPanelVisibility(true);
            return;
        }

        const fragment = document.createDocumentFragment();

        items.forEach(function (item, index) {
            const li = document.createElement('li');
            li.className = 'suggestion-item';
            li.dataset.index = String(index);
            li.id = 'suggestion-item-' + index;
            li.setAttribute('role', 'option');

            const title = document.createElement('div');
            title.className = 'suggestion-title';
            title.innerHTML = '<span>' + escapeHtml(item.label) + '</span>' +
                '<span class="suggestion-type">' + escapeHtml(typeLabel(item.type || '')) + '</span>';

            li.appendChild(title);

            if (item.description) {
                const desc = document.createElement('p');
                desc.className = 'suggestion-desc';
                desc.textContent = item.description;
                li.appendChild(desc);
            }

            if (item.category) {
                const meta = document.createElement('div');
                meta.className = 'suggestion-meta';
                meta.textContent = '所属：' + item.category;
                li.appendChild(meta);
            }

            fragment.appendChild(li);
        });

        list.appendChild(fragment);
        setPanelVisibility(true);
    }

    function highlight(index) {
        const items = list.querySelectorAll('.suggestion-item');

        items.forEach(function (item) {
            item.classList.remove('is-active');
        });

        if (index >= 0 && items[index]) {
            items[index].classList.add('is-active');
            input.setAttribute('aria-activedescendant', items[index].id);
            items[index].scrollIntoView({ block: 'nearest' });
        } else {
            input.removeAttribute('aria-activedescendant');
        }
    }

    function select(index) {
        if (index < 0 || index >= suggestions.length) {
            return;
        }

        const target = suggestions[index];
        if (target && target.url) {
            window.location.href = target.url;
        }
    }

    function handleInput() {
        const query = input.value;

        if (debounceTimer) {
            clearTimeout(debounceTimer);
        }

        if (!query.trim()) {
            if (controller) {
                controller.abort();
                controller = null;
            }
            clearSuggestions();
            setPanelVisibility(false);
            return;
        }

        debounceTimer = setTimeout(function () {
            fetchSuggestions(query.trim());
        }, 300);
    }

    function fetchSuggestions(query) {
        const currentToken = ++fetchToken;

        if (controller) {
            controller.abort();
        }

        controller = new AbortController();

        const url = '/api/suggest?q=' + encodeURIComponent(query);

        fetch(url, { signal: controller.signal })
            .then(function (response) {
                if (!response.ok) {
                    throw new Error('网络错误');
                }
                return response.json();
            })
            .then(function (data) {
                if (currentToken !== fetchToken) {
                    return;
                }
                if (!Array.isArray(data)) {
                    throw new Error('非法响应');
                }
                suggestions = data;
                renderSuggestions(data);
            })
            .catch(function (error) {
                if (error.name === 'AbortError') {
                    return;
                }
                suggestions = [];
                activeIndex = -1;
                input.removeAttribute('aria-activedescendant');
                list.innerHTML = '';
                const item = document.createElement('li');
                item.className = 'suggestion-error';
                item.textContent = '获取联想失败，请稍后再试';
                item.setAttribute('role', 'presentation');
                list.appendChild(item);
                setPanelVisibility(true);
            });
    }

    input.addEventListener('input', handleInput);

    input.addEventListener('keydown', function (event) {
        if (event.key === 'ArrowDown') {
            if (panel.classList.contains('is-hidden')) {
                if (suggestions.length > 0) {
                    event.preventDefault();
                    renderSuggestions(suggestions);
                    highlight(0);
                    activeIndex = 0;
                }
                return;
            }
            if (suggestions.length > 0) {
                event.preventDefault();
                activeIndex = (activeIndex + 1) % suggestions.length;
                highlight(activeIndex);
            }
            return;
        }

        if (event.key === 'ArrowUp') {
            if (panel.classList.contains('is-hidden')) {
                return;
            }
            if (suggestions.length > 0) {
                event.preventDefault();
                activeIndex = (activeIndex - 1 + suggestions.length) % suggestions.length;
                highlight(activeIndex);
            }
            return;
        }

        if (event.key === 'Enter') {
            if (!panel.classList.contains('is-hidden') && activeIndex >= 0) {
                event.preventDefault();
                select(activeIndex);
            }
            return;
        }

        if (event.key === 'Escape') {
            if (!panel.classList.contains('is-hidden')) {
                event.preventDefault();
                setPanelVisibility(false);
            }
            return;
        }
    });

    input.addEventListener('focus', function () {
        if (suggestions.length > 0) {
            setPanelVisibility(true);
        }
    });

    input.addEventListener('blur', function () {
        window.setTimeout(function () {
            setPanelVisibility(false);
        }, 120);
    });

    list.addEventListener('mousedown', function (event) {
        const target = event.target.closest('.suggestion-item');
        if (!target) {
            return;
        }
        event.preventDefault();
        const index = parseInt(target.dataset.index || '-1', 10);
        if (!Number.isNaN(index)) {
            select(index);
        }
    });

    list.addEventListener('mouseover', function (event) {
        const target = event.target.closest('.suggestion-item');
        if (!target) {
            return;
        }
        const index = parseInt(target.dataset.index || '-1', 10);
        if (!Number.isNaN(index)) {
            activeIndex = index;
            highlight(activeIndex);
        }
    });

    document.addEventListener('click', function (event) {
        if (!searchBox.contains(event.target)) {
            setPanelVisibility(false);
        }
    });
})();
