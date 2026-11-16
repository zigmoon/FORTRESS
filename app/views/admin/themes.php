<?php
/** @var list<array{name: string, title: string, version: string, author: string, description: string}> $themes */
/** @var list<array{name: string, hex: string, label: string}> $tints */
/** @var string $currentTheme */
/** @var string $currentTint */
?>
<div class="page-head">
    <div>
        <p class="eyebrow"><?= e(t('admin.themes.eyebrow')) ?></p>
        <h2><?= e(t('admin.themes.heading')) ?></h2>
        <p class="muted"><?= e(t('admin.themes.lead')) ?></p>
    </div>
    <div class="page-actions">
        <a class="btn btn-secondary" href="<?= e(url('/')) ?>" target="_blank" rel="noopener"><?= e(t('admin.themes.view_site')) ?> ↗</a>
    </div>
</div>

<form method="post" action="<?= e(url('/admin/themes')) ?>" class="settings-form">
    <?= csrf_field() ?>

    <section class="card">
        <div class="card-head">
            <h2><?= e(t('admin.themes.themes')) ?></h2>
            <span class="badge badge-neutral"><?= count($themes) ?> <?= e(t('admin.themes.count')) ?></span>
        </div>
        <p class="hint"><?= e(t('admin.themes.themes_hint')) ?></p>

        <div class="theme-grid">
            <?php foreach ($themes as $theme): ?>
                <label class="theme-card <?= $currentTheme === $theme['name'] ? 'is-selected' : '' ?>">
                    <input type="radio" name="theme" value="<?= e($theme['name']) ?>" <?= $currentTheme === $theme['name'] ? 'checked' : '' ?>>
                    <span class="theme-preview theme-preview-<?= e($theme['name']) ?>" aria-hidden="true"></span>
                    <span class="theme-meta">
                        <span class="theme-name"><?= e($theme['title']) ?><?php if (($theme['scheme'] ?? 'light') === 'dark'): ?><span class="theme-flag"><?= e(t('land.th_scheme_dark')) ?></span><?php endif; ?></span>
                        <span class="muted small">v<?= e($theme['version']) ?><?= $theme['author'] !== '' ? ' · ' . e($theme['author']) : '' ?></span>
                    </span>
                    <span class="muted small"><?= e($theme['description']) ?></span>
                </label>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="card">
        <div class="card-head">
            <h2><?= e(t('admin.themes.tint')) ?></h2>
            <span class="badge badge-neutral"><?= e(t('theme.tint_' . $currentTint)) ?></span>
        </div>
        <p class="hint"><?= e(t('admin.themes.tint_hint')) ?></p>
        <div class="tint-row">
            <?php foreach ($tints as $tint): ?>
                <label class="tint-option tint-<?= e($tint['name']) ?>">
                    <input type="radio" name="theme_tint" value="<?= e($tint['name']) ?>" <?= $currentTint === $tint['name'] ? 'checked' : '' ?>>
                    <span class="tint-chip"><i aria-hidden="true"></i><?= e($tint['label']) ?></span>
                </label>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="card">
        <div class="card-head">
            <h2><?= e(t('admin.themes.preview')) ?></h2>
            <span class="badge badge-neutral"><?= e(t('admin.themes.preview_badge')) ?></span>
        </div>
        <div class="theme-stage">
            <div class="theme-shot">
                <div class="theme-shot-head">
                    <strong><?= e(t('admin.themes.shot_home')) ?></strong>
                    <span><?= e(t('admin.themes.shot_home_meta')) ?></span>
                </div>
                <div class="theme-shot-body">
                    <span class="bar dark w60"></span>
                    <span class="bar w80"></span>
                    <span class="bar blue w40"></span>
                    <div class="cols"><span></span><span></span><span></span></div>
                </div>
            </div>
            <div class="theme-shot">
                <div class="theme-shot-head">
                    <strong><?= e(t('admin.themes.shot_post')) ?></strong>
                    <span><?= e(t('admin.themes.shot_post_meta')) ?></span>
                </div>
                <div class="theme-shot-body">
                    <span class="bar dark w40"></span>
                    <span class="bar w80"></span>
                    <span class="bar w80"></span>
                    <span class="bar w60"></span>
                </div>
            </div>
            <div class="theme-shot">
                <div class="theme-shot-head">
                    <strong><?= e(t('admin.themes.shot_list')) ?></strong>
                    <span><?= e(t('admin.themes.shot_list_meta')) ?></span>
                </div>
                <div class="theme-shot-body">
                    <div class="cols"><span></span><span></span><span></span></div>
                    <span class="bar w80"></span>
                    <span class="bar blue w40"></span>
                </div>
            </div>
        </div>
        <p class="hint"><?= e(t('admin.themes.preview_hint')) ?></p>
    </section>

    <div class="form-actions">
        <button type="submit" class="btn btn-primary"><?= e(t('common.save_changes')) ?></button>
    </div>
</form>
