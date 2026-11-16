<?php
/** @var string $query */
/** @var array{items: list<array<string, mixed>>, total: int, page: int, pages: int} $result */
$defaultLocale = \Fortress\Core\Settings::get('default_locale', FORTRESS_DEFAULT_LOCALE);
$langSuffix = locale() !== $defaultLocale ? '?lang=' . rawurlencode(locale()) : '';
?>
<header class="page-hero">
    <div class="container">
        <p class="eyebrow"><?= e(t('search.eyebrow')) ?></p>
        <h1><?= e(t('search.title')) ?></h1>
        <form class="search-form" method="get" action="<?= e(url('/search')) ?>" role="search">
            <label class="sr-only" for="q"><?= e(t('search.placeholder')) ?></label>
            <input type="search" id="q" name="q" value="<?= e($query) ?>" maxlength="100" placeholder="<?= e(t('search.placeholder')) ?>" autofocus>
            <button type="submit" class="btn btn-primary"><?= e(t('nav.search')) ?></button>
        </form>
    </div>
</header>

<div class="container section">
    <?php if (mb_strlen($query) < 2): ?>
        <p class="muted"><?= e(t('search.min_chars')) ?></p>
    <?php elseif ($result['items'] === []): ?>
        <div class="empty-state card">
            <p class="empty-icon" aria-hidden="true">⌕</p>
            <h2><?= e(t('search.no_results')) ?></h2>
            <p class="muted"><?= e(t('search.no_results_hint', [':query' => $query])) ?></p>
        </div>
    <?php else: ?>
        <p class="muted"><?= e(t('search.results_count', [':count' => (string) $result['total'], ':query' => $query])) ?></p>
        <div class="search-results">
            <?php foreach ($result['items'] as $item): ?>
                <?php
                $translation = $item['translation'] ?? [];
                $url = \Fortress\Core\Content::url($item) . $langSuffix;
                ?>
                <article class="search-result">
                    <p class="post-meta"><span class="badge badge-neutral"><?= e(t('content.type_' . (string) $item['type'])) ?></span></p>
                    <h2><a href="<?= e($url) ?>"><?= e((string) ($translation['title'] ?? '')) ?></a></h2>
                    <p class="muted"><?= e((string) ($translation['excerpt'] ?? '')) ?></p>
                </article>
            <?php endforeach; ?>
        </div>
        <?php if ($result['pages'] > 1): ?>
            <nav class="pagination" aria-label="<?= e(t('common.pagination')) ?>">
                <?php if ($result['page'] > 1): ?>
                    <a class="btn btn-secondary btn-sm" href="<?= e(url('/search?q=' . rawurlencode($query) . '&page=' . ($result['page'] - 1))) ?>" rel="prev">← <?= e(t('common.previous')) ?></a>
                <?php endif; ?>
                <span class="muted small"><?= e(t('common.page_of', [':page' => (string) $result['page'], ':pages' => (string) $result['pages']])) ?></span>
                <?php if ($result['page'] < $result['pages']): ?>
                    <a class="btn btn-secondary btn-sm" href="<?= e(url('/search?q=' . rawurlencode($query) . '&page=' . ($result['page'] + 1))) ?>" rel="next"><?= e(t('common.next')) ?> →</a>
                <?php endif; ?>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</div>
