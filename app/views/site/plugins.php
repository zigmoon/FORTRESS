<?php
/**
 * The plugin catalogue. Neither plugin is a "feature you must buy": they are the
 * two examples that ship with the archive, shown with what they actually do, so
 * an integrator can read the API contract before writing their own.
 *
 * @var list<array{name: string, title: string, description: string, version: string, author: string, enabled: bool, capabilities: list<string>}> $plugins
 * @var array<string, int> $hooks
 */
?>
<header class="page-hero">
    <div class="container">
        <p class="eyebrow"><?= e(t('plugins.eyebrow')) ?></p>
        <h1><?= e(t('plugins.title')) ?></h1>
        <p class="section-lead"><?= e(t('plugins.lead')) ?></p>
    </div>
</header>

<div class="container section">
    <div class="cat-grid cat-grid-plugins">
        <?php foreach ($plugins as $plugin): ?>
            <article class="cat-card cat-card-plugin">
                <div class="plugin-mark" aria-hidden="true">
                    <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M9 4V2.5M15 4V2.5"/><path d="M9 4h6a2 2 0 0 1 2 2v1h1.5a1.5 1.5 0 0 1 0 3H17v3h1.5a1.5 1.5 0 0 1 0 3H17v1a2 2 0 0 1-2 2H9a2 2 0 0 1-2-2v-1H5.5a1.5 1.5 0 0 1 0-3H7v-3H5.5a1.5 1.5 0 0 1 0-3H7V6a2 2 0 0 1 2-2Z"/>
                    </svg>
                </div>
                <div class="cat-body">
                    <div class="cat-head">
                        <h2><?= e($plugin['title']) ?></h2>
                        <span class="tp-chip"><?= e($plugin['enabled'] ? t('plugins.enabled') : t('plugins.bundled')) ?></span>
                    </div>
                    <p><?= e($plugin['description']) ?></p>
                    <p class="cat-meta">
                        <span><code><?= e($plugin['name']) ?></code></span>
                        <span>·</span>
                        <span>v<?= e($plugin['version']) ?></span>
                        <?php if ($plugin['author'] !== ''): ?><span>·</span><span><?= e($plugin['author']) ?></span><?php endif; ?>
                    </p>
                    <?php if ($plugin['capabilities'] !== []): ?>
                        <ul class="cat-caps">
                            <?php foreach ($plugin['capabilities'] as $capability): ?>
                                <li><code><?= e($capability) ?></code></li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            </article>
        <?php endforeach; ?>
    </div>

    <section class="cat-note">
        <h2><?= e(t('plugins.api_t')) ?></h2>
        <p><?= e(t('plugins.api_b')) ?></p>
        <ul class="cat-hooks">
            <?php foreach ($hooks as $hook => $count): ?>
                <li><code><?= e($hook) ?></code><span><?= (int) $count ?></span></li>
            <?php endforeach; ?>
        </ul>
        <p class="dl-more">
            <a href="<?= e(url('/documentation/plugin-api')) ?>"><?= e(t('plugins.docs_link')) ?> →</a>
        </p>
    </section>

    <section class="cat-cta">
        <div>
            <h2><?= e(t('plugins.build_t')) ?></h2>
            <p><?= e(t('plugins.build_b')) ?></p>
        </div>
        <a class="btn btn-secondary" href="<?= e(url('/documentation')) ?>"><?= e(t('docs.link')) ?> →</a>
    </section>
</div>
