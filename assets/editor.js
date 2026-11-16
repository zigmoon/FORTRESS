/* Fortress CMS — visual editor.
 *
 * The body is edited in its published form. The block you type in is the
 * rendered Markdown, made editable (`contenteditable`), so arriving on a page
 * means editing formatted text — not reading a preview, not writing syntax.
 *
 * Markdown stays the storage format. On submit (and shortly after typing) the
 * formatted block is converted back to Markdown and written into the hidden
 * textarea that is actually posted, so nothing else in the CMS changes:
 * `llms.txt`, the public renderer, exports and the REST API all keep reading
 * Markdown.
 *
 * The **Markdown** mode still exists for the cases where the source matters
 * (a table, a tricky link). It is a second view of the same field, never a
 * separate document.
 */
(() => {
    'use strict';

    const shells = document.querySelectorAll('[data-editor]');
    if (!shells.length) return;

    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const BLOCK_TAGS = new Set([
        'P', 'DIV', 'SECTION', 'ARTICLE', 'FIGURE', 'HEADER', 'FOOTER',
        'H1', 'H2', 'H3', 'H4', 'H5', 'H6', 'UL', 'OL', 'LI', 'BLOCKQUOTE', 'PRE', 'HR', 'TABLE',
    ]);

    /* ------------------------------------------------------------------ text */

    /* Only the two characters that would start or break a code span need an
       escape; the renderer has no backslash syntax, so over-escaping would
       show up literally. */
    const escapeInline = (text) => text.replace(/\\/g, '\\\\').replace(/`/g, '\\`');

    /* Wrap a span in Markdown markers without swallowing the whitespace that
       surrounds it: `**bold** next` must stay `**bold** next`, not
       `**bold**next`. */
    const wrap = (inner, mark) => {
        const core = inner.trim();
        if (core === '') return inner;
        const lead = inner.slice(0, inner.indexOf(core));
        const trail = inner.slice(lead.length + core.length);
        return lead + mark + core + mark + trail;
    };

    const inlineOf = (node) => {
        let out = '';
        node.childNodes.forEach((child) => {
            if (child.nodeType === 3) {
                out += escapeInline((child.nodeValue || '').replace(/\s+/g, ' '));
                return;
            }
            if (child.nodeType !== 1) return;

            const tag = child.tagName;
            if (tag === 'BR') {
                out += '\n';
                return;
            }
            if (BLOCK_TAGS.has(tag)) {
                out += ' ' + inlineOf(child).trim() + ' ';
                return;
            }

            const inner = inlineOf(child);
            const trimmed = inner.trim();
            switch (tag) {
                case 'STRONG':
                case 'B':
                    out += wrap(inner, '**');
                    break;
                case 'EM':
                case 'I':
                    out += wrap(inner, '_');
                    break;
                case 'DEL':
                case 'S':
                case 'STRIKE':
                    out += wrap(inner, '~~');
                    break;
                case 'CODE':
                    out += '`' + (child.textContent || '').replace(/`/g, '\\`') + '`';
                    break;
                case 'A': {
                    const href = (child.getAttribute('href') || '').trim();
                    const label = trimmed === '' ? href : trimmed;
                    out += href === '' ? label : '[' + label + '](' + href + ')';
                    break;
                }
                case 'IMG': {
                    const src = (child.getAttribute('src') || '').trim();
                    const alt = (child.getAttribute('alt') || '').trim();
                    out += src === '' ? '' : '![' + alt + '](' + src + ')';
                    break;
                }
                default:
                    out += inner;
            }
        });
        return out;
    };

    /* A list item's own text, without the nested list that follows it. */
    const itemText = (li) => {
        const clone = li.cloneNode(true);
        [...clone.children].forEach((child) => {
            if (child.tagName === 'UL' || child.tagName === 'OL') child.remove();
        });
        return inlineOf(clone).trim().replace(/\n+/g, ' ');
    };

    /* The Markdown renderer does not nest lists: a nested item becomes a
       sibling. Flattening here produces the same list the renderer can read
       back, instead of indentation it would silently drop. */
    const listOf = (list, ordered) => {
        const lines = [];
        const walk = (node) => {
            [...node.children].forEach((child) => {
                if (child.tagName !== 'LI') return;
                const text = itemText(child);
                if (text !== '') lines.push((ordered ? lines.length + 1 + '.' : '-') + ' ' + text);
                [...child.children].forEach((sub) => {
                    if (sub.tagName === 'UL' || sub.tagName === 'OL') walk(sub);
                });
            });
        };
        walk(list);
        return lines.join('\n');
    };

    const cellText = (cell) => inlineOf(cell).trim().replace(/\|/g, '\\|').replace(/\n+/g, ' ');
    const tableOf = (table) => {
        const rows = [...table.querySelectorAll('tr')]
            .map((tr) => [...tr.children].filter((c) => c.tagName === 'TH' || c.tagName === 'TD').map(cellText))
            .filter((cells) => cells.length > 0);
        if (rows.length === 0) return '';
        const width = Math.max(...rows.map((r) => r.length));
        const pad = (cells) => cells.concat(Array(Math.max(0, width - cells.length)).fill(''));
        const line = (cells) => '| ' + pad(cells).join(' | ') + ' |';
        const header = pad(rows[0]);
        return [line(header), line(header.map(() => '---')), ...rows.slice(1).map(line)].join('\n');
    };

    /* Document order walk: block elements become blocks, everything else is
       accumulated as inline text for the paragraph it belongs to. */
    const blocksOf = (root) => {
        const out = [];
        let buffer = '';

        const flush = () => {
            const text = buffer.trim();
            if (text !== '') out.push(text);
            buffer = '';
        };

        const walk = (parent) => {
            parent.childNodes.forEach((child) => {
                if (child.nodeType === 3) {
                    const text = escapeInline((child.nodeValue || '').replace(/\s+/g, ' '));
                    if (text.trim() !== '') buffer += text;
                    else if (buffer !== '') buffer += ' ';
                    return;
                }
                if (child.nodeType !== 1) return;

                const tag = child.tagName;
                if (!BLOCK_TAGS.has(tag)) {
                    buffer += inlineOf(child);
                    return;
                }

                flush();
                switch (tag) {
                    case 'P':
                    case 'DIV':
                    case 'SECTION':
                    case 'ARTICLE':
                    case 'FIGURE':
                    case 'HEADER':
                    case 'FOOTER': {
                        const hasBlock = [...child.children].some((c) => BLOCK_TAGS.has(c.tagName));
                        if (hasBlock) {
                            walk(child);
                        } else {
                            const text = inlineOf(child).trim();
                            if (text !== '') out.push(text);
                        }
                        break;
                    }
                    case 'H1':
                    case 'H2':
                    case 'H3':
                    case 'H4':
                    case 'H5':
                    case 'H6': {
                        const level = Number(tag.charAt(1));
                        const text = inlineOf(child).trim();
                        if (text !== '') out.push('#'.repeat(level) + ' ' + text);
                        break;
                    }
                    case 'HR':
                        out.push('---');
                        break;
                    case 'UL':
                        out.push(listOf(child, false));
                        break;
                    case 'OL':
                        out.push(listOf(child, true));
                        break;
                    case 'BLOCKQUOTE': {
                        /* A quote can hold a list in the DOM, but the renderer
                           cannot nest one inside a quote: keep the quoted text
                           quoted and let the list follow as its own block. */
                        const parts = blocksOf(child);
                        const quoted = [];
                        const loose = [];
                        parts.forEach((block) => {
                            if (/^(?:[-*+] |\d+[.)] )/.test(block)) loose.push(block);
                            else quoted.push(block);
                        });
                        if (quoted.length > 0) {
                            out.push(quoted.join('\n\n').split('\n').map((line) => (line === '' ? '>' : '> ' + line)).join('\n'));
                        }
                        loose.forEach((block) => out.push(block));
                        break;
                    }
                    case 'PRE': {
                        const code = (child.textContent || '').replace(/\n+$/, '');
                        const codeEl = child.querySelector('code');
                        const match = codeEl ? (codeEl.className || '').match(/language-([a-z0-9_+.-]+)/i) : null;
                        out.push('```' + (match ? match[1].toLowerCase() : '') + '\n' + code + '\n```');
                        break;
                    }
                    case 'TABLE':
                        out.push(tableOf(child));
                        break;
                    default:
                        walk(child);
                }
            });
        };

        walk(root);
        flush();
        return out.filter((block) => block.trim() !== '');
    };

    const toMarkdown = (rich) => blocksOf(rich).join('\n\n');

    /* ---------------------------------------------------------------- editor */

    const editors = new Map();
    const localeEditors = new Map();

    shells.forEach((shell) => {
        const rich = shell.querySelector('[data-editor-rich]');
        const textarea = shell.querySelector('[data-editor-input]');
        const linkbar = shell.querySelector('[data-editor-linkbar]');
        const count = shell.querySelector('[data-editor-count]');
        const modeButtons = shell.querySelectorAll('[data-mode]');
        const hint = shell.parentElement?.querySelector('[data-editor-hint]');
        if (!rich || !textarea) return;

        const attr = (name, fallback) => shell.getAttribute('data-' + name) || fallback;
        const labels = {
            hintEdit: attr('hint-edit', ''),
            hintMarkdown: attr('hint-markdown', ''),
            words: attr('count-words', 'words'),
            chars: attr('count-chars', 'characters'),
            error: attr('preview-error', ''),
            previewUrl: attr('preview-url', ''),
            code: attr('insert-code', 'code'),
        };

        const state = { mode: 'edit', markdownDirty: false, timer: 0 };

        /* The placeholder is a CSS variable because ::before cannot read an
           attribute; the text itself stays in the markup, translated. */
        const placeholder = shell.getAttribute('data-placeholder') || rich.getAttribute('data-placeholder') || '';
        if (placeholder !== '') {
            rich.style.setProperty('--placeholder', '"' + placeholder.replace(/\\/g, '\\\\').replace(/"/g, '\\"') + '"');
        }

        const trimEmpty = () => {
            /* Chrome leaves a lone <br> behind after deleting everything; an
               empty editor must be truly empty for the placeholder to show. */
            if (rich.textContent.trim() === '' && !rich.querySelector('img, hr, table, pre')) {
                if (rich.innerHTML !== '') {
                    rich.innerHTML = '';
                    rich.focus();
                }
            }
        };

        const sync = () => {
            textarea.value = toMarkdown(rich);
            state.markdownDirty = false;
        };

        const updateCount = () => {
            if (!count) return;
            const text = (state.mode === 'edit' ? rich.textContent : textarea.value).trim();
            const words = text === '' ? 0 : text.split(/\s+/).length;
            count.textContent = words.toLocaleString() + ' ' + labels.words + ' · '
                + text.length.toLocaleString() + ' ' + labels.chars;
        };

        const isBlock = (name) => {
            try {
                return document.queryCommandValue('formatBlock').toUpperCase() === name;
            } catch (error) {
                return false;
            }
        };

        const updateToolbarState = () => {
            if (state.mode !== 'edit') return;
            const anchor = document.getSelection()?.anchorNode || null;
            const inRich = anchor !== null && rich.contains(anchor);
            shell.querySelectorAll('[data-format]').forEach((button) => {
                const format = button.getAttribute('data-format');
                let active = false;
                if (inRich) {
                    try {
                        if (format === 'bold') active = document.queryCommandState('bold');
                        else if (format === 'italic') active = document.queryCommandState('italic');
                        else if (format === 'list') active = document.queryCommandState('insertUnorderedList');
                        else if (format === 'olist') active = document.queryCommandState('insertOrderedList');
                        else if (format === 'quote') active = isBlock('BLOCKQUOTE');
                        else if (format === 'h2') active = isBlock('H2');
                        else if (format === 'h3') active = isBlock('H3');
                    } catch (error) {
                        active = false;
                    }
                }
                button.classList.toggle('is-active', Boolean(active));
                button.setAttribute('aria-pressed', active ? 'true' : 'false');
            });
        };

        /* ------------------------------------------------------------- modes */

        const renderMarkdown = async (markdown) => {
            if (labels.previewUrl === '') return null;
            try {
                const response = await fetch(labels.previewUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8',
                        'Accept': 'application/json',
                    },
                    body: new URLSearchParams({ _token: token, body: markdown }),
                    credentials: 'same-origin',
                });
                if (!response.ok) throw new Error(String(response.status));
                const data = await response.json();
                /* The server escapes the Markdown before generating its own tags,
                   so this HTML holds no author-supplied markup. */
                return typeof data.html === 'string' ? data.html : null;
            } catch (error) {
                if (hint) hint.textContent = labels.error;
                return null;
            }
        };

        const setMode = async (mode, syncFirst = true) => {
            if (mode === 'markdown') {
                if (syncFirst && state.mode === 'edit') sync();
                state.mode = 'markdown';
                rich.hidden = true;
                rich.setAttribute('contenteditable', 'false');
                textarea.hidden = false;
                if (hint && labels.hintMarkdown !== '') hint.textContent = labels.hintMarkdown;
                textarea.focus();
            } else {
                /* Coming back from the source: re-render what it now says, with
                   the server engine, so the block matches the published page. */
                if (state.mode === 'markdown' && state.markdownDirty) {
                    const rendered = await renderMarkdown(textarea.value);
                    if (rendered === null) {
                        textarea.focus();
                        return;
                    }
                    rich.innerHTML = rendered;
                }
                state.mode = 'edit';
                textarea.hidden = true;
                rich.hidden = false;
                rich.setAttribute('contenteditable', 'true');
                if (hint && labels.hintEdit !== '') hint.textContent = labels.hintEdit;
                rich.focus();
            }

            modeButtons.forEach((button) => {
                const active = button.getAttribute('data-mode') === mode;
                button.classList.toggle('is-active', active);
                button.setAttribute('aria-pressed', active ? 'true' : 'false');
            });
            updateCount();
        };

        modeButtons.forEach((button) => {
            button.addEventListener('click', () => {
                setMode(button.getAttribute('data-mode') === 'markdown' ? 'markdown' : 'edit');
            });
        });

        /* Other scripts (the AI assistant) produce Markdown, never HTML: they
           hand it over here so the rich block is re-rendered by the server
           engine instead of silently diverging from the textarea. */
        const applyMarkdown = async (markdown) => {
            const md = typeof markdown === 'string' ? markdown : '';
            textarea.value = md;
            if (state.mode === 'markdown') {
                /* Coming back to the editor must re-render this text, so the
                   block cannot stay on the previous wording. */
                state.markdownDirty = true;
                updateCount();
                return true;
            }
            const rendered = await renderMarkdown(md);
            if (rendered === null) {
                /* The renderer is unreachable; the source view at least shows
                   the new text. syncFirst is off so the old block cannot be
                   written back over it. */
                state.markdownDirty = true;
                await setMode('markdown', false);
                return false;
            }
            rich.innerHTML = rendered;
            state.markdownDirty = false;
            updateCount();
            return true;
        };

        /* ------------------------------------------------------- rich input */

        rich.addEventListener('input', () => {
            trimEmpty();
            updateCount();
            window.clearTimeout(state.timer);
            state.timer = window.setTimeout(sync, 400);
        });

        rich.addEventListener('blur', sync);

        /* Paste as plain text: the editor's own vocabulary is small, and unknown
           markup would be flattened on save anyway. Predictable beats clever. */
        rich.addEventListener('paste', (event) => {
            const text = event.clipboardData?.getData('text/plain');
            if (text === undefined || text === null) return;
            event.preventDefault();
            document.execCommand('insertText', false, text);
        });

        document.addEventListener('selectionchange', () => {
            if (state.mode === 'edit' && document.activeElement === rich) updateToolbarState();
        });

        /* --------------------------------------------------------- toolbar */

        const toggleBlock = (name) => {
            document.execCommand('formatBlock', false, isBlock(name) ? 'P' : name);
            rich.focus();
        };

        const wrapCode = () => {
            const selection = document.getSelection();
            if (!selection || selection.rangeCount === 0) return;
            const range = selection.getRangeAt(0);
            if (!rich.contains(range.commonAncestorContainer)) return;

            const startEl = range.startContainer.nodeType === 1
                ? range.startContainer
                : range.startContainer.parentElement;
            const existing = startEl?.closest('code');
            if (existing && rich.contains(existing)) {
                existing.replaceWith(document.createTextNode(existing.textContent || ''));
                return;
            }

            const code = document.createElement('code');
            code.textContent = range.toString() || labels.code;
            range.deleteContents();
            range.insertNode(code);
            selection.removeAllRanges();
            const after = document.createRange();
            after.selectNodeContents(code);
            selection.addRange(after);
            rich.focus();
        };

        const openLinkBar = () => {
            if (!linkbar) return;
            const selection = document.getSelection();
            const selected = selection && rich.contains(selection.anchorNode) ? selection.toString() : '';
            const urlField = linkbar.querySelector('[data-link-url]');
            const textField = linkbar.querySelector('[data-link-text]');
            if (textField) textField.value = selected;
            linkbar.hidden = false;
            (selected === '' ? textField : urlField)?.focus();
        };

        const closeLinkBar = () => {
            if (!linkbar) return;
            linkbar.hidden = true;
            rich.focus();
        };

        const insertLink = () => {
            const urlField = linkbar?.querySelector('[data-link-url]');
            const textField = linkbar?.querySelector('[data-link-text]');
            let url = (urlField?.value || '').trim();
            if (url === '') return;
            if (!/^(?:https?:|mailto:|tel:|\/|#|\.)/i.test(url)) url = 'https://' + url;
            const label = (textField?.value || '').trim() || url;

            const anchor = document.createElement('a');
            anchor.setAttribute('href', url);
            anchor.textContent = label;

            const selection = document.getSelection();
            if (selection && selection.rangeCount > 0 && rich.contains(selection.anchorNode)) {
                const range = selection.getRangeAt(0);
                range.deleteContents();
                range.insertNode(anchor);
            } else {
                rich.appendChild(anchor);
            }

            if (urlField) urlField.value = '';
            if (textField) textField.value = '';
            closeLinkBar();
            sync();
            updateCount();
        };

        linkbar?.querySelector('[data-link-ok]')?.addEventListener('click', insertLink);
        linkbar?.querySelector('[data-link-cancel]')?.addEventListener('click', closeLinkBar);
        linkbar?.querySelectorAll('input').forEach((field) => {
            field.addEventListener('keydown', (event) => {
                if (event.key === 'Enter') {
                    event.preventDefault();
                    insertLink();
                }
                if (event.key === 'Escape') {
                    event.preventDefault();
                    closeLinkBar();
                }
            });
        });

        shell.querySelectorAll('[data-format]').forEach((button) => {
            button.addEventListener('mousedown', (event) => {
                /* Keep the caret in the text while clicking the toolbar. */
                event.preventDefault();
            });
            button.addEventListener('click', () => {
                if (state.mode !== 'edit') {
                    setMode('edit');
                    return;
                }
                switch (button.getAttribute('data-format')) {
                    case 'bold':
                        document.execCommand('bold');
                        break;
                    case 'italic':
                        document.execCommand('italic');
                        break;
                    case 'h2':
                        toggleBlock('H2');
                        break;
                    case 'h3':
                        toggleBlock('H3');
                        break;
                    case 'list':
                        document.execCommand('insertUnorderedList');
                        break;
                    case 'olist':
                        document.execCommand('insertOrderedList');
                        break;
                    case 'quote':
                        toggleBlock('BLOCKQUOTE');
                        break;
                    case 'code':
                        wrapCode();
                        break;
                    case 'link':
                        openLinkBar();
                        return;
                    default:
                        break;
                }
                rich.focus();
                updateToolbarState();
                sync();
                updateCount();
            });
        });

        rich.addEventListener('keydown', (event) => {
            if (!(event.ctrlKey || event.metaKey) || event.altKey) return;
            /* Ctrl+B and Ctrl+I are handled natively by contenteditable. */
            if (event.key.toLowerCase() === 'k') {
                event.preventDefault();
                openLinkBar();
            }
        });

        textarea.addEventListener('input', () => {
            state.markdownDirty = true;
            updateCount();
        });

        editors.set(shell, { sync, isMarkdown: () => state.mode === 'markdown' });

        const locale = shell.closest('[data-locale-panel]')?.getAttribute('data-locale-panel')
            || shell.getAttribute('data-locale')
            || '';
        localeEditors.set(locale, {
            apply: applyMarkdown,
            read: () => {
                if (state.mode === 'edit') sync();
                return textarea.value;
            },
        });

        /* An empty document should start as an empty editor, not as a stray
           paragraph produced by the renderer. */
        if (rich.textContent.trim() === '' && !rich.querySelector('img, hr, table, pre')) {
            rich.innerHTML = '';
        }
        updateCount();
        updateToolbarState();
    });

    /* Everything leaves through the textarea: sync on submit (captured on the
       document so it runs before any other handler, including the demo guard),
       and once more when the page is hidden — a closed tab must not lose the
       last paragraph. */
    const syncAll = () => editors.forEach((editor) => editor.sync());

    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (form instanceof HTMLFormElement && form.querySelector('[data-editor]')) syncAll();
    }, true);

    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'hidden') syncAll();
    });

    /* -------------------------------------------------------------- permalink */

    /* Public hook for the other admin scripts: the rich block, not the hidden
       textarea, is the truth while the editor runs. */
    window.FortressEditor = {
        has: (locale) => localeEditors.has(String(locale || '')),
        read: (locale) => {
            const editor = localeEditors.get(String(locale || ''));
            return editor ? editor.read() : null;
        },
        apply: (locale, markdown) => {
            const editor = localeEditors.get(String(locale || ''));
            return editor ? editor.apply(markdown) : Promise.resolve(false);
        },
    };

    const typeSelect = document.getElementById('type');
    const permalinkBases = document.querySelectorAll('[data-permalink-base]');

    const syncBases = () => {
        const base = typeSelect && typeSelect.value === 'post' ? '/blog/' : '/';
        permalinkBases.forEach((node) => { node.textContent = base; });
    };
    typeSelect?.addEventListener('change', syncBases);
    syncBases();

    document.querySelectorAll('[data-slug-input]').forEach((slug) => {
        const open = slug.closest('.doc-head')?.querySelector('[data-slug-open]');
        if (!open) return;
        slug.addEventListener('input', () => {
            if (slug.value.trim() === '') open.hidden = true;
        });
    });
})();
