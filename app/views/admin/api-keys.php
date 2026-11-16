<?php
/** @var list<array<string, mixed>> $keys */
/** @var array<string, string> $scopes */
/** @var array<string, mixed>|null $newKey */
?>
<div class="page-head">
    <div>
        <p class="eyebrow"><?= e(t('admin.api.eyebrow')) ?></p>
        <h2><?= e(t('admin.api.heading')) ?></h2>
        <p class="muted"><?= e(t('admin.api.lead')) ?></p>
    </div>
    <div class="page-actions">
        <a class="btn btn-secondary btn-sm" href="<?= e(url('/admin/docs')) ?>"><?= e(t('admin.api.docs')) ?></a>
    </div>
</div>

<?php if (is_array($newKey) && !empty($newKey['key'])): ?>
    <section class="card new-key-card">
        <h3 class="card-title"><?= e(t('admin.api.new_key_title')) ?></h3>
        <p class="alert alert-warning"><?= e(t('admin.api.new_key_warning')) ?></p>
        <div class="copy-row">
            <code class="api-key-value" id="new-api-key"><?= e((string) $newKey['key']) ?></code>
            <button type="button" class="btn btn-secondary btn-sm" data-copy="<?= e((string) $newKey['key']) ?>" data-copied-label="<?= e(t('common.copied')) ?>"><?= e(t('common.copy')) ?></button>
        </div>
        <p class="muted small"><?= e(t('admin.api.new_key_label', [':label' => (string) ($newKey['label'] ?? '')])) ?></p>
        <?php $keyScopes = json_decode((string) ($newKey['scopes'] ?? '[]'), true); ?>
        <?php if (is_array($keyScopes)): ?>
            <div class="chips"><?php foreach ($keyScopes as $scope): ?><span class="chip"><?= e((string) $scope) ?></span><?php endforeach; ?></div>
        <?php endif; ?>
    </section>
<?php endif; ?>

<div class="grid-2">
    <section class="card">
        <h3 class="card-title"><?= e(t('admin.api.create')) ?></h3>
        <form method="post" action="<?= e(url('/admin/api-keys')) ?>" class="form">
            <?= csrf_field() ?>
            <div class="field">
                <label for="label"><?= e(t('admin.api.label')) ?></label>
                <input type="text" id="label" name="label" maxlength="100" placeholder="<?= e(t('admin.api.label_placeholder')) ?>" required>
            </div>
            <div class="field">
                <label><?= e(t('admin.api.scopes')) ?></label>
                <div class="check-grid">
                    <?php foreach ($scopes as $scope => $description): ?>
                        <label class="check">
                            <input type="checkbox" name="scopes[]" value="<?= e((string) $scope) ?>" <?= $scope === 'content:read' ? 'checked' : '' ?>>
                            <span><code><?= e((string) $scope) ?></code><span class="muted small"><?= e($description) ?></span></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="field">
                <label for="expires_days"><?= e(t('admin.api.expires')) ?></label>
                <select id="expires_days" name="expires_days">
                    <option value="0"><?= e(t('admin.api.expires_never')) ?></option>
                    <option value="30"><?= e(t('admin.api.expires_30')) ?></option>
                    <option value="90"><?= e(t('admin.api.expires_90')) ?></option>
                    <option value="365"><?= e(t('admin.api.expires_365')) ?></option>
                </select>
            </div>
            <button type="submit" class="btn btn-primary"><?= e(t('admin.api.create_button')) ?></button>
        </form>
    </section>

    <section class="card">
        <h3 class="card-title"><?= e(t('admin.api.usage')) ?></h3>
        <p class="muted"><?= e(t('admin.api.usage_text')) ?></p>
        <pre class="code-block"><code>curl -H "Authorization: Bearer fortress_…" \
  <?= e(absolute_url('/api/v1/content')) ?></code></pre>
        <p class="muted small"><?= e(t('admin.api.usage_scope')) ?></p>
    </section>
</div>

<section class="card card-flush">
    <div class="card-head card-head-pad">
        <h2><?= e(t('admin.api.existing')) ?></h2>
        <span class="badge badge-neutral"><?= (string) count($keys) ?></span>
    </div>
    <?php if ($keys === []): ?>
        <div class="empty-state">
            <p class="empty-icon" aria-hidden="true">⚿</p>
            <h3><?= e(t('admin.api.empty')) ?></h3>
            <p class="muted"><?= e(t('admin.api.empty_hint')) ?></p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                <tr>
                    <th><?= e(t('admin.api.table_label')) ?></th>
                    <th><?= e(t('admin.api.table_scopes')) ?></th>
                    <th><?= e(t('admin.api.table_created')) ?></th>
                    <th><?= e(t('admin.api.table_last_used')) ?></th>
                    <th><?= e(t('admin.api.table_status')) ?></th>
                    <th class="th-actions"><?= e(t('common.actions')) ?></th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($keys as $key): ?>
                    <?php
                    $keyScopes = json_decode((string) $key['scopes'], true);
                    $keyScopes = is_array($keyScopes) ? $keyScopes : [];
                    $revoked = $key['revoked_at'] !== null;
                    $expired = $key['expires_at'] !== null && strtotime((string) $key['expires_at']) < time();
                    ?>
                    <tr>
                        <td>
                            <strong><?= e((string) $key['label']) ?></strong>
                            <span class="table-sub"><code><?= e((string) $key['prefix']) ?></code></span>
                        </td>
                        <td>
                            <?php foreach ($keyScopes as $scope): ?><span class="chip"><?= e((string) $scope) ?></span><?php endforeach; ?>
                        </td>
                        <td class="muted small nowrap"><?= e(\Fortress\Core\I18n::date((string) $key['created_at'])) ?></td>
                        <td class="muted small nowrap"><?= e($key['last_used_at'] !== null ? \Fortress\Core\I18n::date((string) $key['last_used_at']) : t('common.never')) ?></td>
                        <td>
                            <?php if ($revoked): ?>
                                <span class="badge badge-error"><?= e(t('admin.api.revoked')) ?></span>
                            <?php elseif ($expired): ?>
                                <span class="badge badge-warning"><?= e(t('admin.api.expired')) ?></span>
                            <?php else: ?>
                                <span class="badge badge-success"><?= e(t('admin.api.active')) ?></span>
                            <?php endif; ?>
                            <?php if ($key['expires_at'] !== null): ?>
                                <span class="muted small nowrap"><?= e(t('admin.api.expires_on', [':date' => \Fortress\Core\I18n::date((string) $key['expires_at'])])) ?></span>
                            <?php endif; ?>
                        </td>
                        <td class="td-actions">
                            <?php if (!$revoked): ?>
                                <form method="post" action="<?= e(url('/admin/api-keys/' . (int) $key['id'] . '/revoke')) ?>" data-confirm="<?= e(t('admin.api.confirm_revoke')) ?>">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-danger btn-sm"><?= e(t('admin.api.revoke')) ?></button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
