/* Fortress CMS — GDPR consent banner.
   The decision is stored in a signed, HttpOnly cookie: the server is the only
   reader, so this script never parses it. State comes from the markup. Scripts
   gated with <script type="text/plain" data-consent="analytics"> only run once
   the matching category is granted. */
(() => {
    'use strict';

    const root = document.querySelector('[data-consent]');
    if (!root) {
        return;
    }

    const bar = root.querySelector('[data-consent-bar]');
    const dialog = root.querySelector('[data-consent-dialog]');
    const endpoint = root.getAttribute('data-endpoint') || '/consent';
    const parse = (value) => (value || '').split(',').map((item) => item.trim()).filter(Boolean);

    let granted = root.getAttribute('data-decided') === '1'
        ? parse(root.getAttribute('data-choices'))
        : null;

    const activate = (list) => {
        document.querySelectorAll('script[type="text/plain"][data-consent]').forEach((node) => {
            const needed = (node.getAttribute('data-consent') || '').split(/[\s,]+/).filter(Boolean);
            const allowed = needed.every((category) => category === 'necessary' || list.includes(category));
            if (!allowed) {
                return;
            }
            const script = document.createElement('script');
            Array.from(node.attributes).forEach((attribute) => {
                if (attribute.name === 'type' || attribute.name === 'data-consent') {
                    return;
                }
                script.setAttribute(attribute.name, attribute.value);
            });
            script.text = node.textContent || '';
            node.replaceWith(script);
        });
        window.dispatchEvent(new CustomEvent('fortress:consent', { detail: { categories: list } }));
    };

    const sync = (list) => {
        granted = list;
        const decided = Array.isArray(list);
        if (bar) {
            bar.classList.toggle('is-hidden', decided);
            bar.setAttribute('aria-hidden', decided ? 'true' : 'false');
        }
        if (dialog && decided) {
            dialog.querySelectorAll('input[name="categories[]"]').forEach((input) => {
                input.checked = list.includes(input.value);
            });
        }
        document.documentElement.setAttribute('data-consent-state', decided ? list.join(' ') : 'pending');
        document.body.classList.toggle('consent-pending', !decided);
        activate(decided ? list : ['necessary']);
    };

    const openDialog = () => {
        if (!dialog) {
            return;
        }
        if (!dialog.open && typeof dialog.showModal === 'function') {
            dialog.showModal();
        } else if (!dialog.open) {
            dialog.setAttribute('open', 'open');
        }
    };

    const closeDialog = () => {
        if (!dialog) {
            return;
        }
        if (dialog.open && typeof dialog.close === 'function') {
            dialog.close();
        } else {
            dialog.removeAttribute('open');
        }
    };

    document.querySelectorAll('[data-consent-open]').forEach((button) => {
        button.addEventListener('click', openDialog);
    });
    document.querySelectorAll('[data-consent-close]').forEach((button) => {
        button.addEventListener('click', closeDialog);
    });
    if (dialog) {
        dialog.addEventListener('click', (event) => {
            if (event.target === dialog) {
                closeDialog();
            }
        });
    }

    root.querySelectorAll('form[data-consent-form]').forEach((form) => {
        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            const button = form.querySelector('button[type="submit"]');
            if (button) {
                button.disabled = true;
            }
            try {
                const response = await fetch(endpoint, {
                    method: 'POST',
                    body: new FormData(form),
                    credentials: 'same-origin',
                    headers: { 'X-Requested-With': 'fetch', Accept: 'application/json' },
                });
                if (!response.ok) {
                    throw new Error('consent_failed');
                }
                const payload = await response.json();
                closeDialog();
                sync(Array.isArray(payload.categories) ? payload.categories : ['necessary']);
            } catch (error) {
                HTMLFormElement.prototype.submit.call(form);
            } finally {
                if (button) {
                    button.disabled = false;
                }
            }
        });
    });

    sync(granted);

    window.FortressConsent = {
        allows: (category) => category === 'necessary' || (Array.isArray(granted) && granted.includes(category)),
        categories: () => (Array.isArray(granted) ? granted.slice() : null),
        open: openDialog,
    };
})();
