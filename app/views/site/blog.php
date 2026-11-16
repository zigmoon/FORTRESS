<?php
/** @var array{items: list<array<string, mixed>>, total: int, page: int, pages: int} $result */
$defaultLocale = \Fortress\Core\Settings::get('default_locale', FORTRESS_DEFAULT_LOCALE);
$langSuffix = locale() !== $defaultLocale ? '?lang=' . rawurlencode(locale()) : '';
?>
<header class="page-hero">
    <div class="container">
        <p class="eyebrow"><?= e(t('blog.eyebrow')) ?></p>
        <h1><?= e(t('blog.title')) ?></h1>
        <p class="section-lead"><?= e(t('blog.lead')) ?></p>
    </div>
</header>

<div class="container section">
    <?php if ($result['items'] === []): ?>
        <div class="empty-state card">
            <p class="empty-icon" aria-hidden="true">✎</p>
            <h2><?= e(t('blog.empty')) ?></h2>
            <p class="muted"><?= e(t('blog.empty_hint')) ?></p>
            <a class="btn btn-primary" href="<?= e(url('/')) ?>"><?= e(t('nav.home')) ?></a>
        </div>
    <?php else: ?>
        <div class="post-grid">
            <?php foreach ($result['items'] as $item): ?>
                <?php
                $translation = $item['translation'] ?? [];
                $title = (string) ($translation['title'] ?? t('admin.content.untitled'));
                $excerpt = (string) ($translation['excerpt'] ?? '');
                $featured = null;
                if (!empty($item['featured_image'])) {
                    $featured = \Fortress\Core\Media::find((int) $item['featured_image']);
                }
                $url = \Fortress\Core\Content::url($item) . $langSuffix;
                $aiMarked = \Fortress\Core\Content::aiDisclosed($item);
                ?>
                <article class="post-card">
                    <?php if ($featured !== null): ?>
                        <a class="post-cover" href="<?= e($url) ?>" tabindex="-1" aria-hidden="true">
                            <img src="<?= e(\Fortress\Core\Media::url($featured)) ?>" alt="" loading="lazy" width="640" height="360">
                        </a>
                    <?php endif; ?>
                    <div class="post-card-body">
                        <p class="post-meta">
                            <time datetime="<?= e((string) ($item['published_at'] ?? '')) ?>"><?= e(\Fortress\Core\I18n::date((string) ($item['published_at'] ?? $item['created_at'] ?? ''))) ?></time>
                            <span>· <?= e(t('content.reading_time', [':minutes' => (string) \Fortress\Core\Str::readingTime((string) ($translation['body_md'] ?? ''))])) ?></span>
                            <?php if ($aiMarked): ?>
                                <span class="ai-mark" title="<?= e(t('ai.badge_title')) ?>"><span aria-hidden="true">✦</span> <?= e(t('ai.badge')) ?></span>
                            <?php endif; ?>
                        </p>
                        <h2><a href="<?= e($url) ?>"><?= e($title) ?></a></h2>
                        <?php if ($excerpt !== ''): ?><p class="muted"><?= e($excerpt) ?></p><?php endif; ?>
                        <a class="read-more" href="<?= e($url) ?>"><?= e(t('blog.read_more')) ?> →</a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>

        <?php if ($result['pages'] > 1): ?>
            <nav class="pagination" aria-label="<?= e(t('common.pagination')) ?>">
                <?php if ($result['page'] > 1): ?>
                    <a class="btn btn-secondary btn-sm" href="<?= e(url('/blog?page=' . ($result['page'] - 1))) ?>" rel="prev">← <?= e(t('common.previous')) ?></a>
                <?php endif; ?>
                <span class="muted small"><?= e(t('common.page_of', [':page' => (string) $result['page'], ':pages' => (string) $result['pages']])) ?></span>
                <?php if ($result['page'] < $result['pages']): ?>
                    <a class="btn btn-secondary btn-sm" href="<?= e(url('/blog?page=' . ($result['page'] + 1))) ?>" rel="next"><?= e(t('common.next')) ?> →</a>
                <?php endif; ?>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</div>
