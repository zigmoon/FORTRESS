<?php
/** @var array{items: list<array<string, mixed>>, total: int} $result */
/** @var string $action */
/** @var list<string> $actions */
$link = static function (int $page) use ($action): string {
    $query = array_filter(['action' => $action, 'page' => $page], static fn ($v): bool => $v !== '' && $v !== 1);
    return url('/admin/audit') . ($query === [] ? '' : '?' . http_build_query($query));
};
$pages = max(1, (int) ceil($result['total'] / 30));
$currentPage = max(1, \Fortress\Core\Request::current()->integer('page', 1));
?>
<div class="page-head">
    <div>
        <p class="eyebrow"><?= e(t('admin.audit.eyebrow')) ?></p>
        <h2><?= e(t('admin.audit.heading')) ?></h2>
        <p class="muted"><?= e(t('admin.audit.lead')) ?></p>
    </div>
</div>

<form class="filters card" method="get" action="<?= e(url('/admin/audit')) ?>">
    <div class="field field-inline">
        <label for="action"><?= e(t('admin.audit.action')) ?></label>
        <select id="action" name="action">
            <option value=""><?= e(t('common.all')) ?></option>
            <?php foreach ($actions as $item): ?>
                <?php $itemLabel = t('audit.' . (string) $item); ?>
                <option value="<?= e($item) ?>" <?= $item === $action ? 'selected' : '' ?>><?= e($itemLabel === 'audit.' . $item ? (string) $item : $itemLabel) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="filters-actions">
        <button type="submit" class="btn btn-secondary"><?= e(t('common.filter')) ?></button>
        <a class="btn btn-ghost" href="<?= e(url('/admin/audit')) ?>"><?= e(t('common.reset')) ?></a>
    </div>
</form>

<section class="card card-flush">
    <?php if ($result['items'] === []): ?>
        <div class="empty-state">
            <p class="empty-icon" aria-hidden="true">☰</p>
            <h3><?= e(t('admin.audit.empty')) ?></h3>
            <p class="muted"><?= e(t('admin.audit.empty_hint')) ?></p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                <tr>
                    <th><?= e(t('admin.audit.table_time')) ?></th>
                    <th><?= e(t('admin.audit.table_action')) ?></th>
                    <th><?= e(t('admin.audit.table_actor')) ?></th>
                    <th><?= e(t('admin.audit.table_target')) ?></th>
                    <th><?= e(t('admin.audit.table_ip')) ?></th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($result['items'] as $entry): ?>
                    <?php
                    $label = t('audit.' . (string) $entry['action']);
                    $label = $label === 'audit.' . $entry['action'] ? (string) $entry['action'] : $label;
                    ?>
                    <tr>
                        <td class="muted small nowrap"><?= e(\Fortress\Core\I18n::date((string) $entry['at'])) ?><br><span class="muted"><?= e(gmdate('H:i:s', (int) strtotime((string) $entry['at']))) ?> UTC</span></td>
                        <td><code><?= e($label) ?></code></td>
                        <td class="small"><?= e((string) ($entry['actor_email'] ?? $entry['actor_id'] ?? t('common.system'))) ?></td>
                        <td class="small"><?= e((string) ($entry['target'] ?? '')) ?></td>
                        <td class="small"><code><?= e((string) $entry['ip']) ?></code></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="pagination pagination-pad">
            <?php if ($currentPage > 1): ?>
                <a class="btn btn-ghost btn-sm" href="<?= e($link($currentPage - 1)) ?>" rel="prev">← <?= e(t('common.previous')) ?></a>
            <?php endif; ?>
            <span class="muted small"><?= e(t('common.page_of', [':page' => (string) $currentPage, ':pages' => (string) $pages])) ?></span>
            <?php if ($currentPage < $pages): ?>
                <a class="btn btn-ghost btn-sm" href="<?= e($link($currentPage + 1)) ?>" rel="next"><?= e(t('common.next')) ?> →</a>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</section>
