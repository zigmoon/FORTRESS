<?php
/** @var array{items: list<array<string, mixed>>, total: int, page: int, pages: int, per_page: int} $result */
/** @var array{type: string, status: string, q: string} $filters */
$queryBase = array_filter([
    'type' => $filters['type'],
    'status' => $filters['status'],
    'q' => $filters['q'],
], static fn (string $v): bool => $v !== '');
?>
<div class="page-head">
    <div>
        <p class="eyebrow"><?= e(t('admin.content.eyebrow')) ?></p>
        <h2><?= e(t('admin.content.heading')) ?></h2>
        <p class="muted"><?= e(t('admin.content.total', [':count' => (string) $result['total']])) ?></p>
    </div>
    <div class="page-actions">
        <a class="btn btn-primary" href="<?= e(url('/admin/content/new')) ?>"><?= e(t('admin.content.new')) ?></a>
    </div>
</div>

<form class="filters card" method="get" action="<?= e(url('/admin/content')) ?>">
    <div class="field field-inline">
        <label for="q"><?= e(t('common.search')) ?></label>
        <input type="search" id="q" name="q" value="<?= e($filters['q']) ?>" maxlength="100" placeholder="<?= e(t('admin.content.search_placeholder')) ?>">
    </div>
    <div class="field field-inline">
        <label for="type"><?= e(t('admin.content.table_type')) ?></label>
        <select id="type" name="type">
            <option value=""><?= e(t('common.all')) ?></option>
            <option value="page" <?= $filters['type'] === 'page' ? 'selected' : '' ?>><?= e(t('content.type_page')) ?></option>
            <option value="post" <?= $filters['type'] === 'post' ? 'selected' : '' ?>><?= e(t('content.type_post')) ?></option>
        </select>
    </div>
    <div class="field field-inline">
        <label for="status"><?= e(t('admin.content.table_status')) ?></label>
        <select id="status" name="status">
            <option value=""><?= e(t('common.all')) ?></option>
            <option value="published" <?= $filters['status'] === 'published' ? 'selected' : '' ?>><?= e(t('content.status_published')) ?></option>
            <option value="draft" <?= $filters['status'] === 'draft' ? 'selected' : '' ?>><?= e(t('content.status_draft')) ?></option>
        </select>
    </div>
    <div class="filters-actions">
        <button type="submit" class="btn btn-secondary"><?= e(t('common.filter')) ?></button>
        <a class="btn btn-ghost" href="<?= e(url('/admin/content')) ?>"><?= e(t('common.reset')) ?></a>
    </div>
</form>

<section class="card card-flush">
    <?php if ($result['items'] === []): ?>
        <div class="empty-state">
            <p class="empty-icon" aria-hidden="true">✎</p>
            <h3><?= e(t('admin.content.empty')) ?></h3>
            <p class="muted"><?= e(t('admin.content.empty_hint')) ?></p>
            <a class="btn btn-primary" href="<?= e(url('/admin/content/new')) ?>"><?= e(t('admin.content.new')) ?></a>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                <tr>
                    <th><?= e(t('admin.content.table_title')) ?></th>
                    <th><?= e(t('admin.content.table_type')) ?></th>
                    <th><?= e(t('admin.content.table_locales')) ?></th>
                    <th><?= e(t('admin.content.table_status')) ?></th>
                    <th><?= e(t('admin.content.table_updated')) ?></th>
                    <th class="th-actions"><?= e(t('common.actions')) ?></th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($result['items'] as $item): ?>
                    <?php
                    $translation = $item['translation'] ?? [];
                    $title = (string) ($translation['title'] ?? t('admin.content.untitled'));
                    $rows = is_array($item['translations'] ?? null) ? $item['translations'] : [];
                    $available = array_keys($rows);
                    ?>
                    <tr>
                        <td>
                            <a class="table-title" href="<?= e(url('/admin/content/' . (int) $item['id'] . '/edit')) ?>"><?= e($title) ?></a>
                            <?php if (!empty($translation['slug'])): ?>
                                <span class="table-sub">/<?= e((string) $translation['slug']) ?></span>
                            <?php endif; ?>
                        </td>
                        <td><span class="badge badge-neutral"><?= e(t('content.type_' . (string) $item['type'])) ?></span></td>
                        <td>
                            <?php foreach ($available as $localeCode): ?>
                                <?php
                                /* A language row can exist and still be empty: what
                                   matters in the list is whether there is text. */
                                $row = is_array($rows[$localeCode] ?? null) ? $rows[$localeCode] : [];
                                $hasText = trim((string) ($row['title'] ?? '')) !== ''
                                    || trim((string) ($row['body_md'] ?? '')) !== '';
                                ?>
                                <span class="badge badge-lang <?= $hasText ? 'is-filled' : 'is-empty' ?>"
                                      lang="<?= e($localeCode) ?>"
                                      title="<?= e(strtoupper($localeCode) . ' — ' . t($hasText ? 'admin.content.locale_state_filled' : 'admin.content.locale_state_empty')) ?>">
                                    <?= e(strtoupper($localeCode)) ?>
                                </span>
                            <?php endforeach; ?>
                        </td>
                        <td><span class="badge <?= $item['status'] === 'published' ? 'badge-success' : 'badge-warning' ?>"><?= e(t('content.status_' . (string) $item['status'])) ?></span></td>
                        <td class="muted small nowrap"><?= e(\Fortress\Core\I18n::date((string) $item['updated_at'])) ?></td>
                        <td class="td-actions">
                            <?php if ($item['status'] === 'published'): ?>
                                <a class="icon-btn" href="<?= e(\Fortress\Core\Content::url($item)) ?>" target="_blank" rel="noopener"
                                   title="<?= e(t('common.view')) ?>" aria-label="<?= e(t('common.view')) ?>">
                                    <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12Z"/><circle cx="12" cy="12" r="2.8"/></svg>
                                </a>
                            <?php endif; ?>
                            <a class="icon-btn" href="<?= e(url('/admin/content/' . (int) $item['id'] . '/edit')) ?>"
                               title="<?= e(t('common.edit')) ?>" aria-label="<?= e(t('common.edit')) ?>">
                                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16.5 3.9a2 2 0 0 1 2.9 2.9L8 18.2l-3.9.9.9-3.9Z"/><path d="m15.2 5.2 2.9 2.9"/></svg>
                            </a>
                            <form method="post" action="<?= e(url('/admin/content/' . (int) $item['id'] . '/delete')) ?>" data-confirm="<?= e(t('admin.content.confirm_delete')) ?>">
                                <?= csrf_field() ?>
                                <button type="submit" class="icon-btn icon-btn-danger"
                                        title="<?= e(t('common.delete')) ?>" aria-label="<?= e(t('common.delete')) ?>">
                                    <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 7h16"/><path d="M9.5 7V5.2A1.2 1.2 0 0 1 10.7 4h2.6a1.2 1.2 0 0 1 1.2 1.2V7"/><path d="M6.5 7l.8 12a1.5 1.5 0 0 0 1.5 1.4h5.4a1.5 1.5 0 0 0 1.5-1.4l.8-12"/><path d="M10.5 10.5v6M13.5 10.5v6"/></svg>
                                </button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php if ($result['pages'] > 1): ?>
            <nav class="pagination" aria-label="<?= e(t('common.pagination')) ?>">
                <?php
                $link = static function (int $page) use ($queryBase): string {
                    $query = http_build_query($queryBase + ['page' => $page]);
                    return url('/admin/content') . '?' . $query;
                };
                ?>
                <?php if ($result['page'] > 1): ?>
                    <a class="btn btn-ghost btn-sm" href="<?= e($link($result['page'] - 1)) ?>" rel="prev">← <?= e(t('common.previous')) ?></a>
                <?php endif; ?>
                <span class="muted small"><?= e(t('common.page_of', [':page' => (string) $result['page'], ':pages' => (string) $result['pages']])) ?></span>
                <?php if ($result['page'] < $result['pages']): ?>
                    <a class="btn btn-ghost btn-sm" href="<?= e($link($result['page'] + 1)) ?>" rel="next"><?= e(t('common.next')) ?> →</a>
                <?php endif; ?>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</section>
