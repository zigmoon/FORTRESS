/* Fortress CMS — theme showcase.
   Drives every [data-demo-shell]: theme tabs, a real device width, a light/dark
   toggle, and the lightbox. No dependency, no build step; the frames are plain
   same-origin iframes pointing at /demo/{theme}.

   Both the theme and the scheme are part of the URL, so a frame is always
   reproducible: /demo/slate?lang=fr&scheme=dark is a shareable state. The
   static export sets [data-demo-static] and gets the same behaviour from
   pre-rendered files instead of the route. */
(() => {
    'use strict';

    const shells = [...document.querySelectorAll('[data-demo-shell]')];
    if (!shells.length) {
        return;
    }

    const base = (shell) => (shell.dataset.demoBase || '').replace(/\/$/, '');

    /* The static landing export (tools/export-landing.php) has no router: it
       ships one file per theme, locale and scheme. `data-demo-static` switches
       the URL builder to those files; without it nothing changes. */
    const themeUrl = (shell, theme, scheme) => {
        const chosen = scheme || shell.dataset.demoScheme || 'light';
        if (shell.dataset.demoStatic) {
            const lang = shell.dataset.demoLang || document.documentElement.lang || 'en';
            return `${base(shell)}/demo/${encodeURIComponent(theme)}-${encodeURIComponent(lang)}-${encodeURIComponent(chosen)}.html`;
        }
        const query = [];
        if (shell.dataset.demoLang) {
            query.push('lang=' + encodeURIComponent(shell.dataset.demoLang));
        }
        query.push('scheme=' + encodeURIComponent(chosen));
        return `${base(shell)}/demo/${encodeURIComponent(theme)}?${query.join('&')}`;
    };

    /** Load a frame lazily: the lightbox must not fetch a demo before opening. */
    const ensureLoaded = (shell, theme, scheme) => {
        const frame = shell.querySelector('[data-demo-frame]');
        if (!frame) {
            return;
        }
        const src = themeUrl(shell, theme, scheme);
        if (frame.getAttribute('src') !== src) {
            frame.setAttribute('src', src);
        }
        frame.removeAttribute('data-src');
    };

    const syncLink = (shell) => {
        const link = shell.querySelector('[data-demo-link]');
        if (link) {
            link.setAttribute('href', themeUrl(shell, shell.dataset.demoActive, shell.dataset.demoScheme));
        }
    };

    const applyScheme = (shell, scheme, load) => {
        const dark = scheme === 'dark';
        shell.dataset.demoScheme = dark ? 'dark' : 'light';
        const toggle = shell.querySelector('[data-demo-scheme-toggle]');
        if (toggle) {
            toggle.setAttribute('aria-pressed', dark ? 'true' : 'false');
            toggle.classList.toggle('is-dark', dark);
            const label = dark ? toggle.dataset.labelLight : toggle.dataset.labelDark;
            toggle.setAttribute('title', label);
            const text = toggle.querySelector('.sr-only');
            if (text) {
                text.textContent = label;
            }
        }
        if (load) {
            ensureLoaded(shell, shell.dataset.demoActive, scheme);
        }
    };

    const selectTheme = (shell, theme, load) => {
        shell.dataset.demoActive = theme;
        let scheme = 'light';
        shell.querySelectorAll('[data-demo-theme]').forEach((tab) => {
            const on = tab.dataset.demoTheme === theme;
            tab.setAttribute('aria-selected', on ? 'true' : 'false');
            tab.classList.toggle('is-on', on);
            if (on && tab.dataset.demoThemeScheme === 'dark') {
                scheme = 'dark';
            }
        });
        applyScheme(shell, scheme, false);
        syncLink(shell);
        if (load) {
            ensureLoaded(shell, theme, scheme);
        }
    };

    const selectWidth = (shell, width) => {
        shell.querySelectorAll('[data-demo-width]').forEach((button) => {
            const on = button.dataset.demoWidth === width;
            button.classList.toggle('is-on', on);
            button.setAttribute('aria-pressed', on ? 'true' : 'false');
        });
        /* Width lives in CSS, on the shell: the strict CSP rejects inline style
           attributes, so never touch element.style here. The frame renders at a
           real width — a 390px frame gets the phone breakpoints, an 834px frame
           the tablet ones. */
        shell.dataset.demoSize = width;
    };

    shells.forEach((shell) => {
        const active = shell.dataset.demoActive || 'aurora';
        selectTheme(shell, active, false);
        selectWidth(shell, 'all');

        shell.addEventListener('click', (event) => {
            const tab = event.target.closest('[data-demo-theme]');
            if (tab) {
                selectTheme(shell, tab.dataset.demoTheme, true);
                return;
            }
            const device = event.target.closest('[data-demo-width]');
            if (device) {
                selectWidth(shell, device.dataset.demoWidth);
                return;
            }
            const toggle = event.target.closest('[data-demo-scheme-toggle]');
            if (toggle) {
                applyScheme(shell, shell.dataset.demoScheme === 'dark' ? 'light' : 'dark', true);
                syncLink(shell);
            }
        });
    });

    /* ------------------------------------------------------------ lightbox */

    const dialog = document.querySelector('[data-demo-dialog]');
    if (!dialog || typeof dialog.showModal !== 'function') {
        /* No <dialog> support: the buttons simply open the demo in a new tab. */
        document.querySelectorAll('[data-demo-shot]').forEach((button) => {
            button.addEventListener('click', () => {
                window.open(themeUrl(shells[0], button.dataset.demoShot, 'light'), '_blank', 'noopener');
            });
        });
        return;
    }

    const dialogShell = dialog.querySelector('[data-demo-shell]');
    const inlineShell = shells.find((shell) => shell !== dialogShell);

    const open = (theme) => {
        if (dialogShell) {
            selectTheme(dialogShell, theme, true);
            selectWidth(dialogShell, 'all');
        }
        dialog.showModal();
        document.documentElement.classList.add('demo-scroll-lock');
    };

    document.querySelectorAll('[data-demo-shot]').forEach((button) => {
        button.addEventListener('click', () => open(button.dataset.demoShot));
    });

    /* "Try this theme" loads it into the inline frame and scrolls to it: no
       dialog, no new tab, the point is to land on the real thing. */
    document.querySelectorAll('[data-demo-try]').forEach((button) => {
        button.addEventListener('click', () => {
            const theme = button.dataset.demoTry;
            if (!inlineShell) {
                window.location.href = themeUrl(shells[0], theme, 'light');
                return;
            }
            selectTheme(inlineShell, theme, true);
            selectWidth(inlineShell, 'all');
            const section = document.getElementById('try');
            if (section) {
                section.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
            const tab = inlineShell.querySelector(`[data-demo-theme="${theme}"]`);
            if (tab) {
                tab.focus({ preventScroll: true });
            }
        });
    });

    const close = () => {
        dialog.close();
        document.documentElement.classList.remove('demo-scroll-lock');
    };

    dialog.querySelectorAll('[data-demo-close]').forEach((button) => {
        button.addEventListener('click', close);
    });

    /* Click on the backdrop (outside the inner panel) closes it. */
    dialog.addEventListener('click', (event) => {
        if (event.target === dialog) {
            close();
        }
    });

    dialog.addEventListener('cancel', (event) => {
        event.preventDefault();
        close();
    });

    /* Escape must work even when the focus sits inside the framed demo: the
       frame is same-origin, so it can report the key back to us. */
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && dialog.open) {
            event.preventDefault();
            close();
        }
    });

    const frameWatch = (frame) => {
        const attach = () => {
            try {
                const doc = frame.contentDocument;
                if (!doc || doc.dataset.demoEsc === '1') {
                    return;
                }
                doc.dataset.demoEsc = '1';
                doc.addEventListener('keydown', (event) => {
                    if (event.key === 'Escape' && dialog.open) {
                        close();
                    }
                });
            } catch (error) {
                /* Cross-origin frame (a proxied install): the close button and
                   the backdrop still work. */
            }
        };
        frame.addEventListener('load', attach);
        attach();
    };

    if (dialogShell) {
        dialogShell.querySelectorAll('[data-demo-frame]').forEach(frameWatch);
    }

    dialog.addEventListener('close', () => {
        document.documentElement.classList.remove('demo-lock');
        document.documentElement.classList.remove('demo-scroll-lock');
    });
})();
