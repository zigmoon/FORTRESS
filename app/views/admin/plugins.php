<?php
/** @var list<array<string, mixed>> $plugins */
/** @var array<string, int> $hooks */
/** @var list<array<string, mixed>> $pluginMenus */
/** @var bool $canUpload */
/** @var int $maxMb */
$activeCount = count(array_filter($plugins, static fn (array $p): bool => (bool) $p['enabled']));
?>
<div class="page-head">
    <div>
        <p class="eyebrow"><?= e(t('admin.plugins.eyebrow')) ?></p>
        <h2><?= e(t('admin.plugins.heading')) ?></h2>
        <p class="muted">
            <?= e(t('admin.plugins.lead')) ?>
            <?php if ($plugins !== []): ?>
                · <strong><?= (int) $activeCount ?></strong> <?= e(t('admin.plugins.active_of', [':total' => (string) count($plugins)])) ?>
            <?php endif; ?>
        </p>
    </div>
</div>

<div class="alert alert-warning">
    <strong><?= e(t('admin.plugins.trust_title')) ?></strong> <?= e(t('admin.plugins.trust_body')) ?>
</div>

<?php if ($canUpload): ?>
    <section class="card plugin-install">
        <div class="card-head">
            <h2><?= e(t('admin.plugins.upload.title')) ?></h2>
            <span class="badge badge-neutral"><?= e(t('admin.plugins.upload.limit', [':max' => (string) $maxMb])) ?></span>
        </div>
        <p class="muted small"><?= e(t('admin.plugins.upload.lead')) ?></p>

        <form method="post" action="<?= e(url('/admin/plugins/install')) ?>" enctype="multipart/form-data" class="plugin-install-form">
            <?= csrf_field() ?>
            <label class="file-picker" for="archive">
                <span class="file-picker-button"><?= e(t('admin.media.choose')) ?></span>
                <span class="file-picker-name" data-file-name><?= e(t('admin.plugins.upload.none')) ?></span>
                <input type="file" id="archive" name="archive" accept=".zip,application/zip" required
                       data-file-input
                       data-file-max="<?= (int) $maxMb ?>"
                       data-video-max="<?= (int) $maxMb ?>"
                       data-file-too-big="<?= e(t('admin.media.too_big_client')) ?>">
            </label>
            <button type="submit" class="btn btn-primary"><?= e(t('admin.plugins.upload.button')) ?></button>
        </form>

        <div class="plugin-install-notes">
            <p class="hint"><?= e(t('admin.plugins.upload.hint')) ?></p>
            <p class="hint hint-strong"><?= e(t('admin.plugins.upload.disabled_note')) ?></p>
        </div>
    </section>
<?php else: ?>
    <section class="card">
        <p class="hint"><?= e(t('admin.plugins.upload.disable_hint')) ?></p>
    </section>
<?php endif; ?>

<?php if ($plugins === []): ?>
    <section class="card empty-state">
        <p class="empty-icon" aria-hidden="true">⎔</p>
        <h3><?= e(t('admin.plugins.none')) ?></h3>
        <p class="muted"><?= e(t('admin.plugins.none_hint')) ?></p>
        <code class="code-inline">plugins/your-plugin/plugin.json</code>
    </section>
<?php else: ?>
    <div class="plugin-grid">
        <?php foreach ($plugins as $plugin): ?>
            <?php
            $menus = array_values(array_filter($pluginMenus, static fn (array $m): bool => $m['plugin'] === $plugin['name']));
            ?>
            <article class="card plugin-card <?= $plugin['enabled'] ? 'is-enabled' : '' ?>">
                <div class="plugin-head">
                    <div>
                        <h3><?= e((string) $plugin['title']) ?></h3>
                        <p class="muted small"><code><?= e((string) $plugin['name']) ?></code> · v<?= e((string) $plugin['version']) ?><?= $plugin['author'] !== '' ? ' · ' . e((string) $plugin['author']) : '' ?></p>
                    </div>
                    <?php /* One glance: filled accent = running, hollow dot = stopped. */ ?>
                    <span class="badge <?= $plugin['enabled'] ? 'badge-active' : 'badge-neutral' ?>">
                        <span class="badge-dot" aria-hidden="true"></span>
                        <?= $plugin['enabled'] ? e(t('admin.plugins.active')) : e(t('admin.plugins.inactive')) ?>
                    </span>
                </div>
                <?php if ($plugin['description'] !== ''): ?>
                    <p><?= e((string) $plugin['description']) ?></p>
                <?php endif; ?>
                <?php if (!empty($plugin['error'])): ?>
                    <div class="alert alert-error"><strong><?= e(t('admin.plugins.load_error')) ?></strong> <?= e((string) $plugin['error']) ?></div>
                <?php endif; ?>
                <?php if ($plugin['capabilities'] !== []): ?>
                    <div class="chips">
                        <?php foreach ($plugin['capabilities'] as $capability): ?>
                            <span class="chip"><?= e((string) $capability) ?></span>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                <?php if (!empty($plugin['requires'])): ?>
                    <p class="muted small">
                        <?= e(t('admin.plugins.requires')) ?>
                        <?php foreach ($plugin['requires'] as $key => $constraint): ?>
                            <span class="chip"><?= e((string) $key) ?> <?= e((string) $constraint) ?></span>
                        <?php endforeach; ?>
                    </p>
                <?php endif; ?>
                <div class="plugin-actions">
                    <?php foreach ($menus as $menu): ?>
                        <a class="btn btn-secondary btn-sm" href="<?= e($menu['url']) ?>"><?= e((string) $menu['label']) ?></a>
                    <?php endforeach; ?>
                    <form method="post" action="<?= e(url('/admin/plugins/' . $plugin['name'] . '/toggle')) ?>" <?= $plugin['enabled'] ? 'data-confirm="' . e(t('admin.plugins.confirm_disable')) . '"' : '' ?>>
                        <?= csrf_field() ?>
                        <input type="hidden" name="enabled" value="<?= $plugin['enabled'] ? '0' : '1' ?>">
                        <button type="submit" class="btn <?= $plugin['enabled'] ? 'btn-danger' : 'btn-primary' ?> btn-sm">
                            <?= $plugin['enabled'] ? e(t('admin.plugins.disable')) : e(t('admin.plugins.enable')) ?>
                        </button>
                    </form>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<section class="card">
    <div class="card-head">
        <h2><?= e(t('admin.plugins.hooks')) ?></h2>
        <span class="badge badge-neutral"><?= e(t('admin.plugins.hooks_count', [':count' => (string) count($hooks)])) ?></span>
    </div>
    <p class="muted"><?= e(t('admin.plugins.hooks_hint')) ?></p>
    <?php if ($hooks === []): ?>
        <p class="muted"><?= e(t('admin.plugins.hooks_empty')) ?></p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th><?= e(t('admin.plugins.hook_name')) ?></th><th><?= e(t('admin.plugins.hook_callbacks')) ?></th></tr></thead>
                <tbody>
                <?php foreach ($hooks as $hook => $count): ?>
                    <tr><td><code><?= e((string) $hook) ?></code></td><td><?= (int) $count ?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
