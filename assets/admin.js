/* Fortress CMS — admin scripts */
(() => {
    'use strict';

    /* Mobile sidebar */
    const menuButton = document.querySelector('[data-admin-menu]');
    const sidebar = document.getElementById('admin-sidebar');
    if (menuButton && sidebar) {
        menuButton.addEventListener('click', () => {
            const open = sidebar.classList.toggle('is-open');
            menuButton.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
        document.addEventListener('click', (event) => {
            if (!sidebar.classList.contains('is-open')) return;
            if (sidebar.contains(event.target) || menuButton.contains(event.target)) return;
            sidebar.classList.remove('is-open');
            menuButton.setAttribute('aria-expanded', 'false');
        });
    }

    /* Demo bar height is measured, not assumed: on a narrow screen the notice
       wraps onto three lines, and every sticky element below it (sidebar, top
       bar) is offset by this variable. */
    const demoBar = document.querySelector('.demo-bar');
    if (demoBar) {
        const sync = () => {
            document.body.style.setProperty('--demo-bar', Math.round(demoBar.getBoundingClientRect().height) + 'px');
        };
        sync();
        window.addEventListener('resize', sync, { passive: true });
        if ('ResizeObserver' in window) new ResizeObserver(sync).observe(demoBar);
    }

    /* File picker: show the chosen name, and refuse an oversized file before the
       upload starts (the server enforces the same limits). */
    document.querySelectorAll('[data-file-input]').forEach((input) => {
        const picker = input.closest('.file-picker');
        const label = picker ? picker.querySelector('[data-file-name]') : null;
        const fileMax = parseInt(input.getAttribute('data-file-max') || '10', 10);
        const videoMax = parseInt(input.getAttribute('data-video-max') || '50', 10);
        const tooBig = input.getAttribute('data-file-too-big') || 'File too large.';

        input.addEventListener('change', () => {
            const file = input.files && input.files[0];
            if (!file) {
                if (label) label.textContent = '';
                if (picker) picker.classList.remove('is-selected', 'is-invalid');
                return;
            }

            const limit = (file.type || '').startsWith('video/') ? videoMax : fileMax;
            const size = file.size / (1024 * 1024);
            const over = size > limit;

            if (label) {
                label.textContent = over
                    ? tooBig.replace(':max', String(limit))
                    : file.name + ' · ' + size.toFixed(size < 10 ? 1 : 0) + ' MB';
            }
            if (picker) {
                picker.classList.toggle('is-invalid', over);
                picker.classList.toggle('is-selected', !over);
            }
            if (over) {
                input.setCustomValidity(tooBig.replace(':max', String(limit)));
                input.reportValidity();
            } else {
                input.setCustomValidity('');
            }
        });
    });

    /* A <details> menu closes when you click anywhere else or press Escape:
       without this, the language picker stays open after a selection. */
    const detailsMenus = document.querySelectorAll('details.lang-menu');
    if (detailsMenus.length > 0) {
        document.addEventListener('click', (event) => {
            detailsMenus.forEach((menu) => {
                if (menu.open && !menu.contains(event.target)) {
                    menu.open = false;
                }
            });
        });
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                detailsMenus.forEach((menu) => { menu.open = false; });
            }
        });
    }

    /* Clipboard */
    const copyText = async (text) => {
        try {
            if (navigator.clipboard && window.isSecureContext) {
                await navigator.clipboard.writeText(text);
                return true;
            }
        } catch (error) { /* fall through */ }
        const area = document.createElement('textarea');
        area.value = text;
        area.setAttribute('readonly', '');
        area.style.position = 'fixed';
        area.style.opacity = '0';
        document.body.appendChild(area);
        area.select();
        let ok = false;
        try { ok = document.execCommand('copy'); } catch (error) { ok = false; }
        area.remove();
        return ok;
    };

    document.addEventListener('click', async (event) => {
        const button = event.target.closest('[data-copy]');
        if (!button) return;
        if (await copyText(button.getAttribute('data-copy') || '')) {
            const original = button.textContent;
            button.textContent = button.dataset.copiedLabel || 'Copied';
            window.setTimeout(() => { button.textContent = original; }, 1500);
        }
    });

    /* Show / hide password fields */
    document.querySelectorAll('[data-toggle-password]').forEach((button) => {
        button.addEventListener('click', () => {
            const input = document.getElementById(button.getAttribute('data-toggle-password'));
            if (!input) return;
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            button.textContent = show ? (button.dataset.hideLabel || 'Hide') : (button.dataset.showLabel || 'Show');
        });
    });

    /* Generic tabs */
    const activateTab = (name) => {
        document.querySelectorAll('[data-admin-tab]').forEach((tab) => {
            const active = tab.getAttribute('data-admin-tab') === name;
            tab.classList.toggle('is-active', active);
            tab.setAttribute('aria-selected', active ? 'true' : 'false');
        });
        document.querySelectorAll('[data-admin-panel]').forEach((panel) => {
            const active = panel.getAttribute('data-admin-panel') === name;
            panel.classList.toggle('is-active', active);
            panel.hidden = !active;
        });
    };
    document.querySelectorAll('[data-admin-tab]').forEach((tab) => {
        tab.addEventListener('click', () => activateTab(tab.getAttribute('data-admin-tab') || ''));
    });
    if (window.location.hash === '#security') {
        activateTab('security');
    }

    /* Locale tabs */
    const activateLocale = (locale) => {
        document.querySelectorAll('[data-locale-tab]').forEach((tab) => {
            const active = tab.getAttribute('data-locale-tab') === locale;
            tab.classList.toggle('is-active', active);
            tab.setAttribute('aria-selected', active ? 'true' : 'false');
        });
        document.querySelectorAll('[data-locale-panel]').forEach((panel) => {
            const active = panel.getAttribute('data-locale-panel') === locale;
            panel.classList.toggle('is-active', active);
            panel.hidden = !active;
        });
    };
    document.querySelectorAll('[data-locale-tab]').forEach((tab) => {
        tab.addEventListener('click', () => activateLocale(tab.getAttribute('data-locale-tab') || ''));
    });

    /* Slug generation */
    const slugify = (value) => value
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .toLowerCase()
        .replace(/[^a-z0-9]+/g, '-')
        .replace(/^-+|-+$/g, '')
        .slice(0, 120);

    document.querySelectorAll('[data-locale-panel]').forEach((panel) => {
        const title = panel.querySelector('[data-title-input]');
        const slug = panel.querySelector('[data-slug-input]');
        if (!title || !slug) return;
        title.addEventListener('blur', () => {
            if (slug.value.trim() === '' && title.value.trim() !== '') {
                slug.value = slugify(title.value);
            }
        });
        title.addEventListener('input', () => {
            if (!slug.dataset.touched) {
                slug.value = slugify(title.value);
            }
        });
        slug.addEventListener('input', () => {
            slug.dataset.touched = '1';
        });
    });

    /* Confirm destructive actions */
    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (!window.confirm(form.getAttribute('data-confirm') || 'Are you sure?')) {
                event.preventDefault();
            }
        });
    });

    /* The public demo runs on a read-only database: intercept the writes so a
       visitor reads an explanation instead of a 405 page. Without JavaScript
       the server still refuses the request, so nothing depends on this. */
    if (document.body.hasAttribute('data-demo-readonly')) {
        const refusal = document.querySelector('[data-demo-refusal]');
        let refusalTimer = 0;
        document.querySelectorAll('form').forEach((form) => {
            if ((form.getAttribute('method') || 'get').toLowerCase() !== 'post') return;
            form.addEventListener('submit', (event) => {
                event.preventDefault();
                event.stopImmediatePropagation();
                if (!refusal) return;
                refusal.hidden = false;
                window.clearTimeout(refusalTimer);
                refusalTimer = window.setTimeout(() => { refusal.hidden = true; }, 4000);
            }, true);
        });
    }

    /* Password strength */
    const score = (value) => {
        let points = 0;
        if (value.length >= 8) points++;
        if (value.length >= 12) points++;
        if (value.length >= 16) points++;
        if (/[a-z]/.test(value) && /[A-Z]/.test(value)) points++;
        if (/\d/.test(value) && /[^A-Za-z0-9]/.test(value)) points++;
        return Math.min(4, points);
    };
    document.querySelectorAll('[data-password-strength]').forEach((input) => {
        const meter = input.closest('.field')?.querySelector('.strength');
        const bar = meter?.querySelector('[data-strength-bar]');
        if (!meter || !bar) return;
        const update = () => {
            const value = score(input.value);
            meter.setAttribute('data-score', String(value));
            bar.style.width = `${value * 25}%`;
        };
        input.addEventListener('input', update);
        update();
    });
})();
