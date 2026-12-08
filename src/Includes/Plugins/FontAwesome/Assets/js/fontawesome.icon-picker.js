(() => {
    'use strict';

    const cfg = window.modpress_fa_picker || {};
    let active = null;
    let selected = null;
    let state = {
        search: '',
        pack: 'classic',
        style: 'solid',
        page: 1,
    };

    const $ = (selector, root = document) => root.querySelector(selector);
    const $$ = (selector, root = document) => Array.from(root.querySelectorAll(selector));

    const modal = $('#modpress-fa-picker-modal');
    if (!modal) {
        return;
    }

    const results = $('.modpress-fa-results', modal);
    const status = $('.modpress-fa-status', modal);
    const count = $('.modpress-fa-count', modal);
    const pager = $('.modpress-fa-pagination', modal);
    const pagerWrap = $('.modpress-fa-pagination-wrap', modal);
    const selectBtn = $('.modpress-fa-select', modal);
    const searchInput = $('.modpress-fa-search', modal);
    const styleSelect = $('.modpress-fa-style', modal);

    const esc = (value) => String(value ?? '').replace(/[&<>'"]/g, (character) => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        "'": '&#39;',
        '"': '&quot;',
    }[character]));

    const post = async (data) => {
        const body = new URLSearchParams({
            action: 'modpress_fontawesome_search_icons',
            nonce: cfg.nonce || '',
            ...data,
        });

        const response = await fetch(cfg.ajax_url, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
            },
            body,
        });

        if (!response.ok) {
            throw new Error('HTTP ' + response.status);
        }

        const json = await response.json();
        if (!json.success) {
            throw new Error(
                json.data?.message
                || cfg.strings?.request_failed
                || 'Request failed',
            );
        }

        return json.data;
    };

    function loading() {
        status.innerHTML = `
            <div class="text-center py-4">
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden">${esc(cfg.strings?.loading || 'Loading icons...')}</span>
                </div>
                <div class="mt-2 text-body-secondary">
                    ${esc(cfg.strings?.loading || 'Loading icons...')}
                </div>
            </div>
        `;
        results.innerHTML = '';
        pagerWrap.classList.add('d-none');
    }

    async function load() {
        loading();

        try {
            const data = await post({
                search: state.search,
                pack: state.pack,
                style: state.style,
                page: String(state.page),
                per_page: String(cfg.per_page || 48),
            });
            render(data);
        } catch (error) {
            status.innerHTML = `
                <div class="alert alert-danger mb-0">
                    ${esc(cfg.strings?.request_failed || error.message)}
                </div>
            `;
            results.innerHTML = '';
        }
    }

    function render(data) {
        if (data.metadata_mode === 'local-fallback') {
            status.innerHTML = `
                <div class="alert alert-warning py-2">
                    ${esc(cfg.strings?.fallback || 'Showing fallback icons.')}
                </div>
            `;
        } else {
            status.innerHTML = '';
        }

        count.textContent = String(data.total || 0);
        results.innerHTML = '';

        if (!data.icons?.length) {
            results.innerHTML = `
                <div class="text-center text-body-secondary py-5">
                    ${esc(cfg.strings?.no_icons_found || 'No icons found.')}
                </div>
            `;
        } else {
            const grid = document.createElement('div');
            grid.className = 'modpress-fa-icon-grid';

            data.icons.forEach((icon) => {
                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'btn btn-outline-secondary modpress-fa-icon-card';
                button.setAttribute('role', 'option');
                button.dataset.icon = JSON.stringify(icon);
                button.innerHTML = `
                    <i class="${esc(icon.class || `${icon.prefix} fa-${icon.name}`)}" aria-hidden="true"></i>
                    <span>${esc(icon.label || icon.name)}</span>
                    <small>${esc(icon.prefix || '')}</small>
                `;
                button.addEventListener('click', () => {
                    choose(icon, button);
                });
                grid.appendChild(button);
            });

            results.appendChild(grid);
        }

        renderPager(
            Number(data.page || 1),
            Number(data.total_pages || 1),
        );
    }

    function choose(icon, button) {
        selected = {
            ...icon,
            class: icon.class || `${icon.prefix} fa-${icon.name}`,
        };

        $$('.modpress-fa-icon-card', results).forEach((card) => {
            card.classList.remove('btn-primary');
            card.classList.add('btn-outline-secondary');
            card.setAttribute('aria-selected', 'false');
        });

        button.classList.remove('btn-outline-secondary');
        button.classList.add('btn-primary');
        button.setAttribute('aria-selected', 'true');

        $('.modpress-fa-selection-preview', modal).innerHTML = `
            <i class="${esc(selected.class)} fa-xl" aria-hidden="true"></i>
        `;
        $('.modpress-fa-selection-text', modal).textContent =
            `${selected.label || selected.name} (${selected.class})`;
        selectBtn.disabled = false;
    }

    function renderPager(page, total) {
        pager.innerHTML = '';

        if (total <= 1) {
            pagerWrap.classList.add('d-none');
            return;
        }

        pagerWrap.classList.remove('d-none');

        const add = (label, target, disabled = false, current = false) => {
            const listItem = document.createElement('li');
            listItem.className =
                'page-item'
                + (disabled ? ' disabled' : '')
                + (current ? ' active' : '');

            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'page-link';
            button.textContent = label;
            button.disabled = disabled;

            if (current) {
                button.setAttribute('aria-current', 'page');
            }

            button.addEventListener('click', () => {
                state.page = target;
                load();
            });

            listItem.appendChild(button);
            pager.appendChild(listItem);
        };

        add(
            cfg.strings?.previous || 'Previous',
            page - 1,
            page === 1,
        );

        let start = Math.max(1, page - 2);
        let end = Math.min(total, start + 4);
        start = Math.max(1, end - 4);

        for (let pageNumber = start; pageNumber <= end; pageNumber++) {
            add(
                String(pageNumber),
                pageNumber,
                false,
                pageNumber === page,
            );
        }

        add(
            cfg.strings?.next || 'Next',
            page + 1,
            page === total,
        );
    }

    function openFor(button) {
        active = document.getElementById(button.dataset.pickerId);
        selected = null;
        selectBtn.disabled = true;
        $('.modpress-fa-selection-preview', modal).innerHTML = '';
        $('.modpress-fa-selection-text', modal).textContent = 'No icon selected';
        state.page = 1;
        load();
    }

    document.addEventListener('click', (event) => {
        const open = event.target.closest('.modpress-fa-picker-open');
        if (open) {
            openFor(open);
        }

        const clear = event.target.closest('.modpress-fa-picker-clear');
        if (clear) {
            const root = clear.closest('.modpress-fa-picker');
            $('.modpress-fa-picker-input', root).value = '';
            $('.modpress-fa-picker-display', root).value = '';
            $('.modpress-fa-picker-preview', root).innerHTML =
                '<i class="fa-regular fa-square"></i>';
        }
    });

    $$('.modpress-fa-packs button', modal).forEach((button) => {
        button.addEventListener('click', () => {
            $$('.modpress-fa-packs button', modal).forEach((packButton) => {
                packButton.classList.remove('active');
                packButton.removeAttribute('aria-current');
            });

            button.classList.add('active');
            button.setAttribute('aria-current', 'true');
            state.pack = button.dataset.pack;
            state.page = 1;

            if (state.pack === 'brands') {
                styleSelect.value = 'solid';
                styleSelect.disabled = true;
            } else {
                styleSelect.disabled = false;
            }

            state.style = styleSelect.value;
            load();
        });
    });

    styleSelect.addEventListener('change', () => {
        state.style = styleSelect.value;
        state.page = 1;
        load();
    });

    $('.modpress-fa-search-button', modal).addEventListener('click', () => {
        state.search = searchInput.value.trim();
        state.page = 1;
        load();
    });

    let timer;
    searchInput.addEventListener('input', () => {
        clearTimeout(timer);
        timer = setTimeout(() => {
            state.search = searchInput.value.trim();
            state.page = 1;
            load();
        }, 300);
    });

    searchInput.addEventListener('keydown', (event) => {
        if (event.key === 'Enter') {
            event.preventDefault();
            state.search = searchInput.value.trim();
            state.page = 1;
            load();
        }
    });

    selectBtn.addEventListener('click', () => {
        if (!active || !selected) {
            return;
        }

        $('.modpress-fa-picker-input', active).value = selected.class;
        $('.modpress-fa-picker-display', active).value = selected.class;
        $('.modpress-fa-picker-preview', active).innerHTML =
            `<i class="${esc(selected.class)}" aria-hidden="true"></i>`;
        $('.modpress-fa-picker-input', active).dispatchEvent(
            new Event('change', { bubbles: true }),
        );

        window.bootstrap?.Modal.getOrCreateInstance(modal).hide();
    });

    modal.addEventListener('shown.bs.modal', () => {
        searchInput.focus();
    });
})();
