/* Fortress CMS — AI studio and editor assistant */
(() => {
    'use strict';

    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const csrfField = document.querySelector('input[name="_token"]')?.value || '';
    const authToken = token || csrfField;

    const post = async (url, payload) => {
        const response = await fetch(url, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-Token': authToken,
            },
            body: JSON.stringify(payload ?? {}),
        });
        let data = null;
        try {
            data = await response.json();
        } catch (error) {
            data = { ok: false, error: i18n('net_failed', 'Unexpected server response.') };
        }
        if (!response.ok && data && data.error) {
            return data;
        }
        return data || { ok: false, error: i18n('empty_response', 'Empty response.') };
    };

    /* Shared UI strings live in the markup so the panel never speaks English
       at a French admin. :scope attributes win over the shared block. */
    const strings = document.querySelector('[data-ai-strings]');
    const i18n = (name, fallback, scope) => (scope && scope.getAttribute('data-ai-msg-' + name))
        || (strings && strings.getAttribute('data-ai-msg-' + name))
        || fallback;

    const setBusy = (button, busy, label) => {
        if (!button) return;
        if (busy) {
            button.dataset.originalLabel = button.textContent;
            button.disabled = true;
            button.textContent = label || '…';
        } else {
            button.disabled = false;
            if (button.dataset.originalLabel) button.textContent = button.dataset.originalLabel;
        }
    };

    /* ------------------------------------------------------------------ */
    /* AI Studio                                                          */
    /* ------------------------------------------------------------------ */
    const studioForm = document.querySelector('[data-ai-generate]');
    const resultPanel = document.querySelector('[data-ai-result]');

    if (studioForm && resultPanel) {
        const status = studioForm.querySelector('[data-ai-status]');
        const submit = studioForm.querySelector('[data-ai-submit]');
        let currentArticle = null;

        const field = (name) => resultPanel.querySelector(`[data-ai-field="${name}"]`);

        const paint = (article, meta) => {
            currentArticle = article;
            ['title', 'slug', 'excerpt', 'body_md', 'seo_title', 'seo_description'].forEach((key) => {
                const input = field(key);
                if (input) input.value = article[key] ?? '';
            });
            const metaBadge = resultPanel.querySelector('[data-ai-meta]');
            if (metaBadge) {
                const parts = [];
                if (meta?.provider) parts.push(meta.provider);
                if (meta?.model) parts.push(meta.model);
                if (meta?.duration_ms) parts.push((meta.duration_ms / 1000).toFixed(1) + ' s');
                metaBadge.textContent = parts.join(' · ');
            }
            resultPanel.hidden = false;
            resultPanel.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        };

        studioForm.addEventListener('submit', async (event) => {
            event.preventDefault();
            if (status) status.textContent = '';
            setBusy(submit, true, '…');

            const formData = new FormData(studioForm);
            const payload = Object.fromEntries(formData.entries());
            const response = await post(studioForm.action, payload);
            setBusy(submit, false);

            if (!response.ok) {
                if (status) status.textContent = response.error || i18n('generation_failed', 'Generation failed.');
                return;
            }
            paint(response.article, response.meta || {});
            if (status) status.textContent = '';
        });

        const saveButton = resultPanel.querySelector('[data-ai-save]');
        const saveStatus = resultPanel.querySelector('[data-ai-save-status]');
        if (saveButton) {
            saveButton.addEventListener('click', async () => {
                if (!currentArticle) return;
                setBusy(saveButton, true, '…');
                const article = { ...currentArticle };
                ['title', 'slug', 'excerpt', 'body_md', 'seo_title', 'seo_description'].forEach((key) => {
                    const input = field(key);
                    if (input) article[key] = input.value;
                });
                const response = await post('/admin/ai/save', { article });
                setBusy(saveButton, false);
                if (response.ok && response.edit_url) {
                    if (saveStatus) saveStatus.textContent = i18n('saved', '✓');
                    window.location.assign(response.edit_url);
                    return;
                }
                if (saveStatus) saveStatus.textContent = response.error || i18n('save_failed', 'Save failed.');
            });
        }

        const copyButton = resultPanel.querySelector('[data-ai-copy]');
        if (copyButton) {
            copyButton.addEventListener('click', async () => {
                const body = field('body_md')?.value || '';
                try {
                    await navigator.clipboard.writeText(body);
                    const original = copyButton.textContent;
                    copyButton.textContent = i18n('copied', '✓');
                    window.setTimeout(() => { copyButton.textContent = original; }, 1400);
                } catch (error) {
                    /* clipboard unavailable */
                }
            });
        }
    }

    /* ------------------------------------------------------------------ */
    /* Provider test / autopilot                                          */
    /* ------------------------------------------------------------------ */
    document.querySelectorAll('[data-ai-test]').forEach((button) => {
        button.addEventListener('click', async () => {
            const status = document.querySelector('[data-ai-status]');
            setBusy(button, true, '…');
            const response = await post('/admin/ai/test', {});
            setBusy(button, false);
            if (status) {
                status.textContent = response.ok
                    ? `✓ ${response.provider} · ${response.model} · ${response.duration_ms} ms`
                    : (response.error || i18n('test_failed', 'Test failed.'));
                status.classList.toggle('is-error', !response.ok);
            }
        });
    });

    document.querySelectorAll('[data-ai-autopilot]').forEach((button) => {
        button.addEventListener('click', async () => {
            const status = document.querySelector('[data-ai-autopilot-status]');
            setBusy(button, true, '…');
            const response = await post('/admin/ai/autopilot', {});
            setBusy(button, false);
            if (!status) return;
            if (response.ok) {
                const parts = [];
                if (response.generated) parts.push(i18n('autopilot_generated', ':count draft(s)').replace(':count', String(response.generated)));
                if (response.published) parts.push(i18n('autopilot_published', ':count published').replace(':count', String(response.published)));
                if (Array.isArray(response.messages) && response.messages.length) parts.push(response.messages.join(' '));
                if (Array.isArray(response.errors) && response.errors.length) parts.push(response.errors.join(' '));
                status.textContent = parts.join(' · ') || i18n('autopilot_nothing', 'Nothing to do.');
                status.classList.toggle('is-error', Array.isArray(response.errors) && response.errors.length > 0);
            } else {
                status.textContent = response.error || i18n('autopilot_failed', 'Autopilot failed.');
                status.classList.add('is-error');
            }
        });
    });

    /* ------------------------------------------------------------------ */
    /* Editor assistant                                                   */
    /* ------------------------------------------------------------------ */
    const editor = document.querySelector('[data-ai-editor]');
    if (editor) {
        const status = editor.querySelector('[data-ai-editor-status]');
        const suggestions = editor.querySelector('[data-ai-titles]');
        const msg = (name, fallback) => i18n(name, fallback, editor);

        const activePanel = () => {
            const visible = Array.from(editor.querySelectorAll('[data-locale-panel]'))
                .find((panel) => !panel.hidden && panel.classList.contains('is-active'));
            return visible || editor.querySelector('[data-locale-panel]');
        };

        const readField = (panel, name) => {
            /* The body lives in the rich editor; the textarea is its mirror and
               can be a few hundred milliseconds behind while the user types. */
            if (name === 'body_md' && panel.dataset.localePanel && window.FortressEditor?.has(panel.dataset.localePanel)) {
                const live = window.FortressEditor.read(panel.dataset.localePanel);
                if (typeof live === 'string') return live;
            }
            const input = panel?.querySelector(`[name="translations[${panel.dataset.localePanel}][${name}]"]`);
            return input ? input.value : '';
        };
        const writeField = (panel, name, value) => {
            const input = panel?.querySelector(`[name="translations[${panel.dataset.localePanel}][${name}]"]`);
            if (!input) return;
            input.value = value;
            input.dispatchEvent(new Event('input', { bubbles: true }));
            if (name === 'body_md' && panel.dataset.localePanel && window.FortressEditor?.has(panel.dataset.localePanel)) {
                window.FortressEditor.apply(panel.dataset.localePanel, value);
            }
        };
        const panelFor = (locale) => editor.querySelector(`[data-locale-panel="${locale}"]`);

        /* AI transparency: any assisted rewrite flags the article and keeps the
           watermark on, so the front end can label it. Both stay user-editable. */
        const flag = editor.querySelector('[data-ai-flag]');
        const watermark = editor.querySelector('[data-ai-watermark]');
        const syncWatermark = () => {
            if (!flag || !watermark) return;
            watermark.disabled = !flag.checked;
            watermark.closest('.check')?.classList.toggle('is-muted', !flag.checked);
        };
        const markAsAssisted = () => {
            if (flag && !flag.checked) {
                flag.checked = true;
            }
            if (watermark && !watermark.checked) {
                watermark.checked = true;
            }
            syncWatermark();
        };
        flag?.addEventListener('change', syncWatermark);
        syncWatermark();

        const say = (message, isError) => {
            if (!status) return;
            status.textContent = message;
            status.classList.toggle('is-error', Boolean(isError));
        };

        const run = async (button, action) => {
            const panel = activePanel();
            if (!panel) return;
            const locale = panel.dataset.localePanel;
            const body = readField(panel, 'body_md');
            const title = readField(panel, 'title');

            if (!body.trim() && action !== 'outline') {
                say(msg('need_text', 'Write a few words first.'), true);
                return;
            }

            const payload = { action, text: body, title, locale };
            if (action === 'translate') {
                const target = editor.querySelector('#ai-translate-target');
                payload.target = target ? target.value : 'en';
            }

            setBusy(button, true, '…');
            say('…');
            const response = await post('/admin/ai/assist', payload);
            setBusy(button, false);

            if (!response.ok) {
                say(response.error || msg('failed', 'The AI request failed.'), true);
                return;
            }

            markAsAssisted();

            switch (action) {
                case 'improve':
                case 'outline':
                    writeField(panel, 'body_md', response.text);
                    say(msg('applied', 'Applied.'));
                    break;
                case 'continue':
                    writeField(panel, 'body_md', `${body.replace(/\s+$/, '')}\n\n${response.text}`);
                    say(msg('applied', 'Applied.'));
                    break;
                case 'excerpt':
                    writeField(panel, 'excerpt', response.text.replace(/^["“]|["”]$/g, '').trim());
                    say(msg('applied', 'Applied.'));
                    break;
                case 'seo':
                    writeField(panel, 'seo_title', response.seo_title || '');
                    writeField(panel, 'seo_description', response.seo_description || '');
                    say(msg('applied', 'Applied.'));
                    break;
                case 'titles':
                    if (suggestions) {
                        suggestions.innerHTML = '';
                        (response.titles || []).forEach((candidate) => {
                            const item = document.createElement('li');
                            const buttonEl = document.createElement('button');
                            buttonEl.type = 'button';
                            buttonEl.className = 'btn btn-ghost btn-xs';
                            buttonEl.textContent = candidate;
                            buttonEl.addEventListener('click', () => {
                                writeField(panel, 'title', candidate);
                                say(msg('applied', 'Applied.'));
                            });
                            item.appendChild(buttonEl);
                            suggestions.appendChild(item);
                        });
                        suggestions.hidden = (response.titles || []).length === 0;
                    }
                    say(msg('applied', 'Applied.'));
                    break;
                case 'translate': {
                    const targetLocale = payload.target;
                    const targetPanel = panelFor(targetLocale);
                    if (!targetPanel) {
                        say(msg('locale_disabled', 'That language is not enabled.'), true);
                        break;
                    }
                    writeField(targetPanel, 'title', title);
                    writeField(targetPanel, 'body_md', response.text);
                    const tab = editor.querySelector(`[data-locale-tab="${targetLocale}"]`);
                    if (tab) tab.click();
                    say(msg('applied', 'Applied.'));
                    break;
                }
                default:
                    say(msg('applied', 'Applied.'));
            }
        };

        editor.querySelectorAll('[data-ai-editor-action]').forEach((button) => {
            button.addEventListener('click', () => run(button, button.getAttribute('data-ai-editor-action') || ''));
        });
    }
})();
