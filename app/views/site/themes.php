<?php
/**
 * The theme catalogue. One card per installed theme, with the real demo links:
 * the point is that a visitor can see a theme rather than read about it.
 *
 * @var list<array{name: string, title: string, version: string, author: string, description: string, scheme: string, demo: string, demoLight: string, demoDark: string}> $themes
 * @var string $current
 * @var list<array{name: string, hex: string, label: string}> $tints
 */
?>
<header class="page-hero">
    <div class="container">
        <p class="eyebrow"><?= e(t('themes.eyebrow')) ?></p>
        <h1><?= e(t('themes.title')) ?></h1>
        <p class="section-lead"><?= e(t('themes.lead')) ?></p>
    </div>
</header>

<div class="container section">
    <div class="cat-grid">
        <?php foreach ($themes as $item): ?>
            <article class="cat-card">
                <?php $theme = $item['name']; include FORTRESS_APP . '/views/site/_theme-preview.php'; ?>
                <div class="cat-body">
                    <div class="cat-head">
                        <h2><?= e($item['title']) ?></h2>
                        <span class="tp-chip"><?= e($item['scheme'] === 'dark' ? t('land.th_scheme_dark') : t('land.th_scheme_light')) ?></span>
                    </div>
                    <p><?= e($item['description']) ?></p>
                    <p class="cat-meta">
                        <span>v<?= e($item['version']) ?></span>
                        <?php if ($item['author'] !== ''): ?><span>·</span><span><?= e($item['author']) ?></span><?php endif; ?>
                        <?php if ($item['name'] === $current): ?><span class="cat-active"><?= e(t('themes.active')) ?></span><?php endif; ?>
                    </p>
                    <div class="cat-actions">
                        <a class="btn btn-secondary btn-sm" href="<?= e($item['demo']) ?>"><?= e(t('themes.try')) ?></a>
                        <a class="btn btn-ghost btn-sm" href="<?= e($item['demoLight']) ?>"><?= e(t('land.th_scheme_light')) ?></a>
                        <a class="btn btn-ghost btn-sm" href="<?= e($item['demoDark']) ?>"><?= e(t('land.th_scheme_dark')) ?></a>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
    </div>

    <section class="cat-note">
        <h2><?= e(t('themes.tint_t')) ?></h2>
        <p><?= e(t('themes.tint_b')) ?></p>
        <ul class="cat-tints">
            <?php foreach ($tints as $tint): ?>
                <li><i class="tint-dot tint-<?= e($tint['name']) ?>" aria-hidden="true"></i><?= e($tint['label']) ?></li>
            <?php endforeach; ?>
        </ul>
    </section>

    <section class="cat-cta">
        <div>
            <h2><?= e(t('themes.next_t')) ?></h2>
            <p><?= e(t('themes.next_b')) ?></p>
        </div>
        <a class="btn btn-secondary" href="<?= e(url('/extensions')) ?>"><?= e(t('plugins.link')) ?> →</a>
    </section>
</div>
