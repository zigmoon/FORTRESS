<?php
/** @var array<string, mixed> $form */
/** @var list<string> $errors */
/** @var list<string> $locales */
/** @var string $defaultLocale */
/** @var list<array<string, mixed>> $mediaImages */
/** @var list<array<string, mixed>> $liveSessions */
/** @var bool $liveEnabled */
/** @var list<string> $liveKinds */
/** @var bool $aiReady */
/** @var bool $aiEnabled */
/** @var string $aiMode */
/** @var string $aiDisclosure */
/** @var bool $isNew */
$formTranslations = is_array($form['translations'] ?? null) ? $form['translations'] : [];
$previewSlug = (string) ($formTranslations[$defaultLocale]['slug'] ?? '');
$previewPath = $form['type'] === 'post' ? '/blog/' . $previewSlug : '/' . $previewSlug;
$previewUrl = $previewSlug !== '' ? url($previewPath) : '';
$selectedImage = null;
foreach ($mediaImages as $image) {
    if ((int) $image['id'] === (int) $form['featured_image']) {
        $selectedImage = $image;
        break;
    }
}
$targetLocales = array_values(array_filter($locales, static fn (string $code): bool => $code !== $defaultLocale));
?>
<div class="page-head">
    <div>
        <p class="eyebrow"><a href="<?= e(url('/admin/content')) ?>">← <?= e(t('admin.content.back_to_list')) ?></a></p>
        <h2><?= e($isNew ? t('admin.content.new_title') : t('admin.content.edit_title')) ?></h2>
        <p class="muted small">
            <?php if (!$isNew && !empty($form['updated_at'])): ?><?= e(t('admin.content.last_updated', [':date' => \Fortress\Core\I18n::date((string) $form['updated_at'])])) ?><?php endif; ?>
            <?php if (!empty($form['ai_generated'])): ?> · <span class="badge badge-ai">✦ <?= e(t('admin.content.ai_generated')) ?></span><?php endif; ?>
            <?php if (!empty($form['auto_publish']) && ($form['status'] ?? '') === 'draft'): ?> · <span class="badge badge-warning"><?= e(t('admin.content.scheduled')) ?></span><?php endif; ?>
        </p>
    </div>
    <div class="page-actions">
        <?php if ($previewUrl !== '' && $form['status'] === 'published'): ?>
            <a class="btn btn-secondary" href="<?= e($previewUrl) ?>" target="_blank" rel="noopener"><?= e(t('common.view')) ?> ↗</a>
        <?php endif; ?>
        <?php /* Saving is the primary action of this screen: accent, not ink. */ ?>
        <button type="submit" form="content-form" class="btn btn-accent"><?= e(t('common.save')) ?></button>
    </div>
</div>

<?php if ($errors !== []): ?>
    <div class="alert alert-error" role="alert">
        <strong><?= e(t('admin.content.fix_errors')) ?></strong>
        <ul class="alert-list">
            <?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<form method="post" action="<?= e(url('/admin/content/save')) ?>" class="editor-layout" id="content-form" data-ai-editor data-locale="<?= e($defaultLocale) ?>"
      data-ai-msg-need_text="<?= e(t('admin.ai.need_text')) ?>"
      data-ai-msg-failed="<?= e(t('admin.ai.request_failed')) ?>"
      data-ai-msg-applied="<?= e(t('admin.ai.applied')) ?>"
      data-ai-msg-locale_disabled="<?= e(t('admin.ai.locale_disabled')) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int) $form['id'] ?>">
    <input type="hidden" name="auto_publish" value="0">

    <div class="editor-main">
        <?php
        /* A locale row can exist and still be empty. Compute the state once so
           the tabs, the legend and the panel all say the same thing. */
        $localeState = static function (array $row): string {
            $title = trim((string) ($row['title'] ?? ''));
            $body = trim((string) ($row['body_md'] ?? ''));
            if ($title === '' && $body === '') {
                return 'empty';
            }
            return ($title !== '' && $body !== '') ? 'filled' : 'partial';
        };
        $states = [];
        foreach ($locales as $localeCode) {
            $states[$localeCode] = $localeState(is_array($formTranslations[$localeCode] ?? null) ? $formTranslations[$localeCode] : []);
        }
        ?>
        <div class="locale-bar">
            <div class="locale-tabs" role="tablist" aria-label="<?= e(t('admin.content.locales')) ?>">
                <?php foreach ($locales as $index => $localeCode): ?>
                    <?php $state = $states[$localeCode]; ?>
                    <button type="button"
                            class="locale-tab locale-<?= e($state) ?> <?= $index === 0 ? 'is-active' : '' ?>"
                            role="tab"
                            title="<?= e(t('admin.content.locale_state_' . $state)) ?>"
                            aria-label="<?= e(\Fortress\Core\I18n::nativeName($localeCode) . ' (' . strtoupper($localeCode) . ') — ' . t('admin.content.locale_state_' . $state)) ?>"
                            data-locale-tab="<?= e($localeCode) ?>"
                            data-locale-state="<?= e($state) ?>"
                            aria-controls="locale-panel-<?= e($localeCode) ?>"
                            aria-selected="<?= $index === 0 ? 'true' : 'false' ?>">
                        <span class="locale-tab-code"><?= e(strtoupper($localeCode)) ?></span>
                        <span class="locale-tab-name"><?= e(\Fortress\Core\I18n::nativeName($localeCode)) ?></span>
                        <?php if ($localeCode === $defaultLocale): ?><span class="locale-tab-default" title="<?= e(t('admin.content.default_locale')) ?>"><?= e(t('admin.content.default_short')) ?></span><?php endif; ?>
                        <span class="locale-state" aria-hidden="true"></span>
                    </button>
                <?php endforeach; ?>
            </div>
            <p class="locale-legend" aria-hidden="true">
                <span class="locale-legend-item locale-filled"><i class="locale-state"></i><?= e(t('admin.content.locale_state_filled')) ?></span>
                <span class="locale-legend-item locale-partial"><i class="locale-state"></i><?= e(t('admin.content.locale_state_partial')) ?></span>
                <span class="locale-legend-item locale-empty"><i class="locale-state"></i><?= e(t('admin.content.locale_state_empty')) ?></span>
            </p>
        </div>

        <?php foreach ($locales as $index => $localeCode): ?>
            <?php
            $translation = is_array($formTranslations[$localeCode] ?? null) ? $formTranslations[$localeCode] : [];
            $isDefault = $localeCode === $defaultLocale;
            $fieldSlug = (string) ($translation['slug'] ?? '');
            $fieldExcerpt = (string) ($translation['excerpt'] ?? '');
            $localePreviewUrl = $fieldSlug === ''
                ? ''
                : url(($form['type'] === 'post' ? '/blog/' : '/') . $fieldSlug);
            $seoFilled = trim((string) ($translation['seo_title'] ?? '') . (string) ($translation['seo_description'] ?? '')) !== '';
            /* The permalink reads as a URL, so the prefix follows the content type:
               an article lives under /blog/, a page at the root. */
            $permalinkBase = $form['type'] === 'post' ? '/blog/' : '/';
            ?>
            <section class="locale-panel <?= $index === 0 ? 'is-active' : '' ?>" id="locale-panel-<?= e($localeCode) ?>" role="tabpanel" data-locale-panel="<?= e($localeCode) ?>" <?= $index === 0 ? '' : 'hidden' ?>>
                <div class="card doc-head">
                    <div class="doc-title-wrap">
                        <label class="sr-only" for="title-<?= e($localeCode) ?>"><?= e(t('admin.content.title_field')) ?></label>
                        <input type="text"
                               class="doc-title"
                               id="title-<?= e($localeCode) ?>"
                               name="translations[<?= e($localeCode) ?>][title]"
                               value="<?= e((string) ($translation['title'] ?? '')) ?>"
                               maxlength="200"
                               placeholder="<?= e(t('admin.content.title_placeholder')) ?>"
                               autocomplete="off"
                               <?= $isDefault ? 'required' : '' ?>
                               data-title-input>
                    </div>
                    <div class="doc-permalink">
                        <div class="doc-permalink-field">
                            <label class="sr-only" for="slug-<?= e($localeCode) ?>"><?= e(t('admin.content.slug')) ?></label>
                            <span class="doc-permalink-base" data-permalink-base><?= e($permalinkBase) ?></span>
                            <input type="text"
                                   class="doc-slug"
                                   id="slug-<?= e($localeCode) ?>"
                                   name="translations[<?= e($localeCode) ?>][slug]"
                                   value="<?= e($fieldSlug) ?>"
                                   maxlength="120"
                                   pattern="[a-z0-9]+(?:-[a-z0-9]+)*"
                                   placeholder="<?= e(t('admin.content.slug_placeholder')) ?>"
                                   autocomplete="off"
                                   spellcheck="false"
                                   data-slug-input>
                        </div>
                        <p class="doc-permalink-note">
                            <span data-slug-note><?= e(t('admin.content.slug_hint')) ?></span>
                            <a class="doc-permalink-open" href="<?= e($localePreviewUrl) ?>" target="_blank" rel="noopener" data-slug-open <?= ($localePreviewUrl === '' || $form['status'] !== 'published') ? 'hidden' : '' ?>><?= e(t('common.view')) ?> ↗</a>
                        </p>
                    </div>
                </div>

                <div class="card editor-card">
                    <?php
                    /* The document is edited in its published form: the block below
                       is the rendered Markdown, made editable. The textarea stays as
                       the submitted field and holds the Markdown source, written back
                       on submit — so the stored format never changes. */
                    $bodyMd = (string) ($translation['body_md'] ?? '');
                    ?>
                    <div class="editor-shell"
                         data-editor
                         data-preview-url="<?= e(url('/admin/content/preview')) ?>"
                         data-count-words="<?= e(t('admin.editor.words')) ?>"
                         data-count-chars="<?= e(t('admin.editor.characters')) ?>"
                         data-preview-empty="<?= e(t('admin.editor.preview_empty')) ?>"
                         data-preview-error="<?= e(t('admin.editor.preview_error')) ?>"
                         data-insert-bold="<?= e(t('admin.editor.insert_bold')) ?>"
                         data-insert-italic="<?= e(t('admin.editor.insert_italic')) ?>"
                         data-insert-code="<?= e(t('admin.editor.insert_code')) ?>"
                         data-hint-edit="<?= e(t('admin.editor.hint_edit')) ?>"
                         data-hint-markdown="<?= e(t('admin.editor.hint_markdown')) ?>"
                         data-placeholder="<?= e(t('admin.editor.placeholder')) ?>">
                        <div class="editor-toolbar" role="toolbar" aria-label="<?= e(t('admin.editor.formatting')) ?>" aria-controls="rich-<?= e($localeCode) ?>">
                            <button type="button" class="editor-btn" data-format="bold" title="<?= e(t('admin.editor.bold')) ?>" aria-label="<?= e(t('admin.editor.bold')) ?>"><strong>B</strong></button>
                            <button type="button" class="editor-btn" data-format="italic" title="<?= e(t('admin.editor.italic')) ?>" aria-label="<?= e(t('admin.editor.italic')) ?>"><em>I</em></button>
                            <span class="editor-sep" aria-hidden="true"></span>
                            <button type="button" class="editor-btn" data-format="h2" title="<?= e(t('admin.editor.heading')) ?>" aria-label="<?= e(t('admin.editor.heading')) ?>">H2</button>
                            <button type="button" class="editor-btn" data-format="h3" title="<?= e(t('admin.editor.subheading')) ?>" aria-label="<?= e(t('admin.editor.subheading')) ?>">H3</button>
                            <button type="button" class="editor-btn" data-format="list" title="<?= e(t('admin.editor.list')) ?>" aria-label="<?= e(t('admin.editor.list')) ?>">
                                <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M9 6.5h11M9 12h11M9 17.5h11"/><circle cx="5" cy="6.5" r="1.1" fill="currentColor" stroke="none"/><circle cx="5" cy="12" r="1.1" fill="currentColor" stroke="none"/><circle cx="5" cy="17.5" r="1.1" fill="currentColor" stroke="none"/></svg>
                            </button>
                            <button type="button" class="editor-btn" data-format="olist" title="<?= e(t('admin.editor.ordered_list')) ?>" aria-label="<?= e(t('admin.editor.ordered_list')) ?>">
                                <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M10 6.5h10M10 12h10M10 17.5h10"/><path d="M4 5.2h1.2V8" stroke-width="1.4"/><path d="M3.6 11.4c0-.7.6-1.1 1.2-1.1.7 0 1.1.4 1.1 1 0 1-2.3 1.4-2.3 2.5h2.4" stroke-width="1.3"/><path d="M3.6 16.9h2.5l-1.4 1.4c.9 0 1.5.5 1.5 1.2 0 .8-.7 1.2-1.4 1.2-.5 0-1-.2-1.2-.5" stroke-width="1.3"/></svg>
                            </button>
                            <button type="button" class="editor-btn" data-format="quote" title="<?= e(t('admin.editor.quote')) ?>" aria-label="<?= e(t('admin.editor.quote')) ?>">
                                <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" aria-hidden="true"><path d="M4 5v14"/><path d="M8.5 8.5h11M8.5 12h11M8.5 15.5h7"/></svg>
                            </button>
                            <button type="button" class="editor-btn" data-format="code" title="<?= e(t('admin.editor.code')) ?>" aria-label="<?= e(t('admin.editor.code')) ?>">&lt;/&gt;</button>
                            <span class="editor-sep" aria-hidden="true"></span>
                            <button type="button" class="editor-btn editor-btn-link" data-format="link" title="<?= e(t('admin.editor.link')) ?>" aria-label="<?= e(t('admin.editor.link')) ?>">
                                <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 13.5a3.5 3.5 0 0 0 5 0l3-3a3.5 3.5 0 0 0-5-5l-1 1"/><path d="M14 10.5a3.5 3.5 0 0 0-5 0l-3 3a3.5 3.5 0 0 0 5 5l1-1"/></svg>
                            </button>
                            <span class="editor-toolbar-spacer"></span>
                            <span class="editor-count" data-editor-count></span>
                            <?php /* Two modes, both visible, the current one in ink. The
                                     default is the editor itself: what you see is what you
                                     type, as in any other CMS. */ ?>
                            <div class="editor-switch" role="group" aria-label="<?= e(t('admin.editor.mode')) ?>">
                                <button type="button" class="editor-switch-btn is-active" data-mode="edit" aria-pressed="true">
                                    <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16.5 3.9a2 2 0 0 1 2.9 2.9L8 18.2l-3.9.9.9-3.9Z"/><path d="m15.2 5.2 2.9 2.9"/></svg>
                                    <span><?= e(t('admin.editor.edit')) ?></span>
                                </button>
                                <button type="button" class="editor-switch-btn" data-mode="markdown" aria-pressed="false">
                                    <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 8-4.5 4L9 16"/><path d="m15 8 4.5 4L15 16"/></svg>
                                    <span><?= e(t('admin.editor.markdown')) ?></span>
                                </button>
                            </div>
                        </div>
                        <div class="editor-linkbar" data-editor-linkbar hidden>
                            <input type="url" class="editor-link-input" placeholder="https://exemple.fr" data-link-url aria-label="<?= e(t('admin.editor.link_url')) ?>">
                            <input type="text" class="editor-link-input" placeholder="<?= e(t('admin.editor.link_text')) ?>" data-link-text aria-label="<?= e(t('admin.editor.link_text')) ?>">
                            <button type="button" class="btn btn-primary btn-sm" data-link-ok><?= e(t('admin.editor.link_insert')) ?></button>
                            <button type="button" class="btn btn-ghost btn-sm" data-link-cancel><?= e(t('common.cancel')) ?></button>
                        </div>
                        <div class="editor-rich"
                             id="rich-<?= e($localeCode) ?>"
                             contenteditable="true"
                             role="textbox"
                             aria-multiline="true"
                             aria-label="<?= e(t('admin.content.body')) ?>"
                             spellcheck="true"
                             data-editor-rich
                             data-placeholder="<?= e(t('admin.editor.placeholder')) ?>"><?= \Fortress\Core\Markdown::render($bodyMd) ?></div>
                        <label class="sr-only" for="body-<?= e($localeCode) ?>"><?= e(t('admin.content.body')) ?></label>
                        <textarea id="body-<?= e($localeCode) ?>"
                                  class="editor-textarea"
                                  name="translations[<?= e($localeCode) ?>][body_md]"
                                  rows="20"
                                  spellcheck="true"
                                  data-editor-input
                                  hidden><?= e($bodyMd) ?></textarea>
                    </div>
                    <p class="hint" data-editor-hint><?= e(t('admin.editor.hint_edit')) ?></p>
                </div>

                <div class="card">
                    <div class="field">
                        <label for="excerpt-<?= e($localeCode) ?>"><?= e(t('admin.content.excerpt')) ?></label>
                        <textarea id="excerpt-<?= e($localeCode) ?>" name="translations[<?= e($localeCode) ?>][excerpt]" rows="2" maxlength="500" placeholder="<?= e(t('admin.content.excerpt_hint')) ?>"><?= e($fieldExcerpt) ?></textarea>
                    </div>
                    <details class="field-group field-group-tight" id="seo-<?= e($localeCode) ?>" <?= $seoFilled ? 'open' : '' ?>>
                        <summary><?= e(t('admin.content.seo')) ?></summary>
                        <div class="field">
                            <label for="seo-title-<?= e($localeCode) ?>"><?= e(t('admin.content.seo_title')) ?></label>
                            <input type="text" id="seo-title-<?= e($localeCode) ?>" name="translations[<?= e($localeCode) ?>][seo_title]" value="<?= e((string) ($translation['seo_title'] ?? '')) ?>" maxlength="255">
                        </div>
                        <div class="field">
                            <label for="seo-desc-<?= e($localeCode) ?>"><?= e(t('admin.content.seo_description')) ?></label>
                            <textarea id="seo-desc-<?= e($localeCode) ?>" name="translations[<?= e($localeCode) ?>][seo_description]" rows="2" maxlength="500"><?= e((string) ($translation['seo_description'] ?? '')) ?></textarea>
                        </div>
                    </details>
                </div>
            </section>
        <?php endforeach; ?>
    </div>

    <aside class="editor-side">
        <div class="side-tabs" role="tablist" aria-label="<?= e(t('admin.editor.panels')) ?>">
            <button type="button" class="tab is-active" role="tab" data-admin-tab="publish" aria-selected="true"><?= e(t('admin.content.publishing')) ?></button>
            <button type="button" class="tab" role="tab" data-admin-tab="ai" aria-selected="false">✦ <?= e(t('admin.ai.tab')) ?></button>
            <button type="button" class="tab" role="tab" data-admin-tab="live" aria-selected="false">◉ <?= e(t('admin.live.tab')) ?></button>
        </div>

        <div class="tab-panel is-active" data-admin-panel="publish">
            <div class="card">
                <h3 class="card-title"><?= e(t('admin.content.publishing')) ?></h3>
                <div class="field">
                    <label for="status"><?= e(t('admin.content.status')) ?></label>
                    <select id="status" name="status">
                        <option value="draft" <?= $form['status'] === 'draft' ? 'selected' : '' ?>><?= e(t('content.status_draft')) ?></option>
                        <option value="published" <?= $form['status'] === 'published' ? 'selected' : '' ?>><?= e(t('content.status_published')) ?></option>
                    </select>
                </div>
                <div class="field">
                    <label for="published_at"><?= e(t('admin.content.published_at')) ?></label>
                    <input type="datetime-local" id="published_at" name="published_at" value="<?= e((string) $form['published_at']) ?>">
                    <p class="hint"><?= e(t('admin.content.published_at_hint')) ?></p>
                </div>
                <label class="check">
                    <input type="checkbox" name="auto_publish" value="1" <?= !empty($form['auto_publish']) ? 'checked' : '' ?>>
                    <span><?= e(t('admin.content.auto_publish')) ?></span>
                </label>
                <p class="hint"><?= e(t('admin.content.auto_publish_hint')) ?></p>
                <button type="submit" class="btn btn-accent btn-block"><?= e(t('common.save')) ?></button>
            </div>

            <div class="card">
                <h3 class="card-title"><?= e(t('admin.content.details')) ?></h3>
                <div class="field">
                    <label for="type"><?= e(t('admin.content.type')) ?></label>
                    <select id="type" name="type">
                        <option value="page" <?= $form['type'] === 'page' ? 'selected' : '' ?>><?= e(t('content.type_page')) ?></option>
                        <option value="post" <?= $form['type'] === 'post' ? 'selected' : '' ?>><?= e(t('content.type_post')) ?></option>
                    </select>
                </div>
                <div class="field">
                    <label for="featured_image"><?= e(t('admin.content.featured_image')) ?></label>
                    <select id="featured_image" name="featured_image">
                        <option value="0"><?= e(t('common.none')) ?></option>
                        <?php foreach ($mediaImages as $image): ?>
                            <option value="<?= (int) $image['id'] ?>" <?= (int) $form['featured_image'] === (int) $image['id'] ? 'selected' : '' ?>><?= e((string) $image['original_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?php if ($selectedImage !== null): ?>
                        <img class="thumb" src="<?= e(\Fortress\Core\Media::url($selectedImage)) ?>" alt="" width="220" height="140" loading="lazy">
                    <?php endif; ?>
                </div>
                <div class="field">
                    <label class="check">
                        <input type="checkbox" name="in_menu" value="1" <?= !empty($form['in_menu']) ? 'checked' : '' ?>>
                        <span><?= e(t('admin.content.in_menu')) ?></span>
                    </label>
                    <label class="check">
                        <input type="checkbox" name="is_home" value="1" <?= !empty($form['is_home']) ? 'checked' : '' ?>>
                        <span><?= e(t('admin.content.is_home')) ?></span>
                    </label>
                </div>
                <div class="field">
                    <label for="menu_order"><?= e(t('admin.content.menu_order')) ?></label>
                    <input type="number" id="menu_order" name="menu_order" value="<?= (int) $form['menu_order'] ?>" min="0" max="999">
                </div>
            </div>
        </div>

        <div class="tab-panel" data-admin-panel="ai" hidden>
            <div class="card">
                <h3 class="card-title">✦ <?= e(t('admin.content.ai_marks')) ?></h3>
                <label class="check">
                    <input type="checkbox" name="ai_generated" value="1" data-ai-flag <?= !empty($form['ai_generated']) ? 'checked' : '' ?>>
                    <span><?= e(t('admin.content.ai_generated')) ?></span>
                </label>
                <label class="check">
                    <input type="checkbox" name="ai_watermark" value="1" data-ai-watermark <?= !empty($form['ai_watermark']) ? 'checked' : '' ?>>
                    <span><?= e(t('admin.content.ai_watermark')) ?></span>
                </label>
                <p class="hint"><?= e(t('admin.content.ai_watermark_hint')) ?></p>
                <p class="hint">
                    <?= e(t('admin.content.ai_site_mode', [':mode' => t('admin.settings.ai_disclosure_' . $aiDisclosure)])) ?>
                    <a href="<?= e(url('/admin/settings#privacy')) ?>"><?= e(t('admin.content.ai_site_mode_link')) ?></a>
                </p>
            </div>
            <div class="card">
                <h3 class="card-title">✦ <?= e(t('admin.ai.tab')) ?></h3>
                <?php if (!$aiEnabled): ?>
                    <p class="hint"><?= e(t('admin.ai.editor_disabled')) ?></p>
                    <a class="btn btn-secondary btn-sm" href="<?= e(url('/admin/settings#ai')) ?>"><?= e(t('admin.ai.configure')) ?></a>
                <?php elseif (!$aiReady): ?>
                    <p class="hint"><?= e(t('admin.ai.editor_missing_key')) ?></p>
                    <a class="btn btn-secondary btn-sm" href="<?= e(url('/admin/settings#ai')) ?>"><?= e(t('admin.ai.configure')) ?></a>
                <?php else: ?>
                    <p class="hint"><?= e(t('admin.ai.editor_hint')) ?></p>
                    <div class="ai-editor-actions">
                        <button type="button" class="btn btn-secondary btn-sm" data-ai-editor-action="improve"><?= e(t('admin.ai.action_improve')) ?></button>
                        <button type="button" class="btn btn-secondary btn-sm" data-ai-editor-action="continue"><?= e(t('admin.ai.action_continue')) ?></button>
                        <button type="button" class="btn btn-secondary btn-sm" data-ai-editor-action="outline"><?= e(t('admin.ai.action_outline')) ?></button>
                        <button type="button" class="btn btn-secondary btn-sm" data-ai-editor-action="excerpt"><?= e(t('admin.ai.action_excerpt')) ?></button>
                        <button type="button" class="btn btn-secondary btn-sm" data-ai-editor-action="seo"><?= e(t('admin.ai.action_seo')) ?></button>
                        <button type="button" class="btn btn-secondary btn-sm" data-ai-editor-action="titles"><?= e(t('admin.ai.action_titles')) ?></button>
                    </div>
                    <?php if ($targetLocales !== []): ?>
                        <div class="field">
                            <label for="ai-translate-target"><?= e(t('admin.ai.action_translate')) ?></label>
                            <div class="inline-form">
                                <select id="ai-translate-target">
                                    <?php foreach ($targetLocales as $code): ?>
                                        <option value="<?= e($code) ?>"><?= e(\Fortress\Core\I18n::nativeName($code)) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="button" class="btn btn-secondary btn-sm" data-ai-editor-action="translate"><?= e(t('admin.ai.translate_button')) ?></button>
                            </div>
                            <p class="hint"><?= e(t('admin.ai.translate_hint')) ?></p>
                        </div>
                    <?php endif; ?>
                    <p class="hint" data-ai-editor-status aria-live="polite"></p>
                    <ul class="title-suggestions" data-ai-titles hidden></ul>
                <?php endif; ?>
            </div>
            <div class="card">
                <h3 class="card-title"><?= e(t('admin.ai.mode_title')) ?></h3>
                <p class="hint"><?= e(t('admin.ai.mode_' . $aiMode . '_desc')) ?></p>
                <a class="btn btn-ghost btn-sm" href="<?= e(url('/admin/ai')) ?>">✦ <?= e(t('admin.ai.open_studio')) ?></a>
            </div>
        </div>

        <div class="tab-panel" data-admin-panel="live" hidden>
            <?php if (!$liveEnabled): ?>
                <div class="card">
                    <h3 class="card-title">◉ <?= e(t('admin.live.tab')) ?></h3>
                    <p class="hint"><?= e(t('admin.live.editor_disabled')) ?></p>
                    <a class="btn btn-secondary btn-sm" href="<?= e(url('/admin/settings#live')) ?>"><?= e(t('admin.live.configure')) ?></a>
                </div>
            <?php elseif ($liveKinds === []): ?>
                <div class="card"><p class="hint"><?= e(t('admin.live.no_kind')) ?></p></div>
            <?php else: ?>
                <div class="card studio-card"
                     data-studio
                     data-content-id="<?= (int) $form['id'] ?>"
                     data-start-url="<?= e(url('/admin/live/start')) ?>"
                     data-max-minutes="<?= (int) \Fortress\Core\Live::maxMinutes() ?>"<?php include FORTRESS_APP . '/views/admin/_studio-strings.php'; ?>>
                    <h3 class="card-title">◉ <?= e(t('admin.live.recorder')) ?></h3>
                    <video class="studio-preview compact" data-studio-preview playsinline muted hidden></video>
                    <div class="studio-placeholder compact" data-studio-placeholder>
                        <span class="studio-icon" aria-hidden="true">◉</span>
                    </div>
                    <div class="studio-meter"><span data-studio-level></span></div>
                    <div class="field">
                        <label for="live-kind-inline"><?= e(t('admin.live.kind')) ?></label>
                        <select id="live-kind-inline" data-studio-kind>
                            <?php foreach ($liveKinds as $kind): ?>
                                <option value="<?= e($kind) ?>"><?= e(t('admin.live.kind_' . $kind)) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="field">
                        <label for="live-title-inline"><?= e(t('admin.live.title_field')) ?></label>
                        <input type="text" id="live-title-inline" data-studio-title maxlength="200" placeholder="<?= e(t('admin.live.title_placeholder')) ?>">
                    </div>
                    <div class="studio-timer" data-studio-timer>00:00</div>
                    <div class="studio-buttons">
                        <button type="button" class="btn btn-primary btn-sm" data-studio-start><?= e(t('admin.live.start')) ?></button>
                        <button type="button" class="btn btn-danger btn-sm" data-studio-stop hidden><?= e(t('admin.live.stop')) ?></button>
                    </div>
                    <label class="check">
                        <input type="checkbox" data-studio-publish>
                        <span><?= e(t('admin.live.publish_now')) ?></span>
                    </label>
                    <p class="hint" data-studio-status aria-live="polite"></p>
                </div>

                <?php if ($liveSessions !== []): ?>
                    <div class="card">
                        <h3 class="card-title"><?= e(t('admin.live.attached')) ?></h3>
                        <ul class="attached-live">
                            <?php foreach ($liveSessions as $session): ?>
                                <li>
                                    <a href="<?= e(url('/live/' . (int) $session['id'])) ?>" target="_blank" rel="noopener"><?= e((string) $session['title']) ?></a>
                                    <span class="badge <?= $session['status'] === 'published' ? 'badge-success' : 'badge-warning' ?>"><?= e(t('admin.live.status_' . (string) $session['status'])) ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </aside>
</form>
