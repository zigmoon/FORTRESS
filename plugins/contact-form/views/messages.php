<?php
/** @var \Fortress\Plugin\PluginApi $api */
/** @var list<array<string, mixed>> $rows */
?>
<div class="page-head">
    <div>
        <h2><?= e($api->t('inbox')) ?></h2>
        <p class="muted"><?= e($api->t('inbox_lead')) ?></p>
    </div>
    <span class="badge badge-neutral"><?= e($api->t('count', [':count' => (string) count($rows)])) ?></span>
</div>

<?php if ($rows === []): ?>
    <div class="empty-state">
        <p class="empty-icon" aria-hidden="true">✉</p>
        <h3><?= e($api->t('empty')) ?></h3>
        <p class="muted"><?= e($api->t('empty_hint')) ?></p>
    </div>
<?php else: ?>
    <div class="table-wrap">
        <table class="table">
            <thead>
            <tr>
                <th><?= e($api->t('from')) ?></th>
                <th><?= e($api->t('message')) ?></th>
                <th><?= e($api->t('received')) ?></th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($rows as $row): ?>
                <tr>
                    <td>
                        <strong><?= e((string) $row['name']) ?></strong>
                        <span class="table-sub"><a href="mailto:<?= e((string) $row['email']) ?>"><?= e((string) $row['email']) ?></a></span>
                    </td>
                    <td class="small"><?= nl2br(e((string) $row['message'])) ?></td>
                    <td class="muted small nowrap"><?= e(\Fortress\Core\I18n::date((string) $row['created_at'])) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
