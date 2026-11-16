/* Fortress CMS — public scripts (no inline code, CSP friendly) */
(() => {
    'use strict';

    const copyText = async (text) => {
        try {
            if (navigator.clipboard && window.isSecureContext) {
                await navigator.clipboard.writeText(text);
                return true;
            }
        } catch (error) {
            /* fall through */
        }
        const area = document.createElement('textarea');
        area.value = text;
        area.setAttribute('readonly', '');
        area.style.position = 'fixed';
        area.style.opacity = '0';
        document.body.appendChild(area);
        area.select();
        let ok = false;
        try {
            ok = document.execCommand('copy');
        } catch (error) {
            ok = false;
        }
        area.remove();
        return ok;
    };

    const flash = (button) => {
        const original = button.dataset.originalLabel || button.textContent;
        button.dataset.originalLabel = original;
        button.textContent = button.dataset.copiedLabel || 'Copied';
        window.setTimeout(() => {
            button.textContent = original;
        }, 1600);
    };

    document.addEventListener('click', async (event) => {
        const direct = event.target.closest('[data-copy]');
        if (direct) {
            const value = direct.getAttribute('data-copy') || '';
            if (await copyText(value)) {
                flash(direct);
            }
            return;
        }

        const codeButton = event.target.closest('[data-copy-code]');
        if (codeButton) {
            const container = codeButton.closest('.code-card, .terminal-card, figure, section') || document;
            const code = container.querySelector('pre code');
            if (code && await copyText(code.textContent || '')) {
                flash(codeButton);
            }
        }
    });

    const toggle = document.querySelector('[data-nav-toggle]');
    const nav = document.getElementById('site-nav');
    if (toggle && nav) {
        toggle.addEventListener('click', () => {
            const open = nav.classList.toggle('is-open');
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
        nav.addEventListener('click', (event) => {
            if (event.target.closest('a')) {
                nav.classList.remove('is-open');
                toggle.setAttribute('aria-expanded', 'false');
            }
        });
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                nav.classList.remove('is-open');
                toggle.setAttribute('aria-expanded', 'false');
            }
        });
    }

    /* Language submenu: close on outside click and on Escape. */
    const langMenus = Array.from(document.querySelectorAll('details.lang-menu'));
    if (langMenus.length > 0) {
        document.addEventListener('click', (event) => {
            for (const menu of langMenus) {
                if (menu.open && !menu.contains(event.target)) {
                    menu.open = false;
                }
            }
        });
        document.addEventListener('keydown', (event) => {
            if (event.key !== 'Escape') {
                return;
            }
            for (const menu of langMenus) {
                if (menu.open) {
                    menu.open = false;
                    menu.querySelector('summary')?.focus();
                }
            }
        });
    }

    /* Hero headline rotator: swaps the accent line, keeps the width stable. */
    const rotator = document.querySelector('[data-rotator]');
    if (rotator) {
        const words = (rotator.getAttribute('data-words') || '').split('|').map((w) => w.trim()).filter(Boolean);
        const still = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        if (words.length > 1 && !still) {
            let index = 0;
            rotator.setAttribute('aria-live', 'off');
            window.setInterval(() => {
                index = (index + 1) % words.length;
                rotator.classList.add('is-swapping');
                window.setTimeout(() => {
                    rotator.textContent = words[index];
                    rotator.classList.remove('is-swapping');
                }, 320);
            }, 4200);
        }
    }
})();
