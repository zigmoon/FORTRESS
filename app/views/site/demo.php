<?php
/**
 * Theme demo — a standalone page, rendered with the real theme stylesheet and
 * fake content. It is deliberately NOT wrapped in the site layout: the visitor
 * is looking at a theme, not at this site.
 *
 * @var string $theme        machine name (aurora, editorial, studio)
 * @var string $themeTitle   human name
 * @var string $themeTagline one-line description
 * @var string $scheme       'light' or 'dark', the scheme actually rendered
 * @var string $schemeDefault the scheme the theme ships
 * @var string $tint         current accent tint
 * @var string $locale
 * @var list<array{title: string, lead: string, meta: string}> $posts
 * @var string $articleTitle
 * @var string $articleLead
 * @var list<string> $articleBody
 */
$scheme = ($scheme ?? 'light') === 'dark' ? 'dark' : 'light';
$schemeDefault = ($schemeDefault ?? 'light') === 'dark' ? 'dark' : 'light';
$tintHex = \Fortress\Core\Theme::TINTS[$tint]['hex'] ?? '#0a66ff';
/* Cache-buster for the demo stylesheet: a theme edit must show up on reload,
   exactly like the active theme's own link in layout.php. */
$themeFile = FORTRESS_APP . '/themes/' . $theme . '/theme.css';
$themeStamp = is_file($themeFile) ? (string) filemtime($themeFile) : FORTRESS_VERSION;
$nav = [
    ['label' => t('nav.home'), 'active' => true],
    ['label' => t('nav.blog'), 'active' => false],
    ['label' => t('demo.nav_about'), 'active' => false],
    ['label' => t('nav.search'), 'active' => false],
];
?>
<!doctype html>
<html lang="<?= e($locale) ?>" data-scheme="<?= e($scheme) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($themeTitle) ?> — <?= e(t('demo.meta_title')) ?></title>
    <meta name="robots" content="noindex,nofollow">
    <meta name="color-scheme" content="<?= e($scheme) ?>">
    <link rel="stylesheet" href="<?= e(asset('fonts.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('site.css')) ?>">
    <link rel="stylesheet" href="<?= e(url('/demo/' . $theme . '/theme.css')) ?>?v=<?= e($themeStamp) ?>">
    <link rel="stylesheet" href="<?= e(asset('demo.css')) ?>">
    <style nonce="<?= e(\Fortress\Core\App::$nonce) ?>">
        /* One value only: the derived tints come from site.css, per scheme. */
        :root { --accent: <?= e($tintHex) ?>; }
    </style>
</head>
<body class="demo-page">
<a class="skip-link" href="#demo-main"><?= e(t('nav.skip')) ?></a>

<p class="demo-ribbon">
    <strong><?= e($themeTitle) ?></strong>
    <span><?= e(t('demo.ribbon')) ?></span>
</p>

<header class="site-header">
    <div class="container header-inner">
        <span class="demo-brand">
            <svg viewBox="0 0 64 64" aria-hidden="true" width="22" height="22"><g fill="none" stroke="currentColor" stroke-width="4.4" stroke-linejoin="miter" stroke-linecap="square"><path d="M13 26V14h10v6h18v-6h10v12"/><path d="M13 26v24h38V26"/><path d="M27 50V38h10v12"/></g></svg>
            <?= e(t('demo.brand')) ?>
        </span>
        <nav class="site-nav" aria-label="<?= e(t('nav.primary')) ?>">
            <?php foreach ($nav as $item): ?>
                <a href="#demo-main"<?= $item['active'] ? ' class="is-active"' : '' ?>><?= e($item['label']) ?></a>
            <?php endforeach; ?>
        </nav>
    </div>
</header>

<main id="demo-main">
    <div class="page-hero">
        <div class="container">
            <p class="eyebrow"><?= e(t('blog.eyebrow')) ?></p>
            <h1><?= e(t('demo.h1')) ?></h1>
            <p><?= e(t('demo.lead')) ?></p>
        </div>
    </div>

    <div class="container demo-band">
        <div class="post-grid">
            <?php foreach ($posts as $index => $post): ?>
                <article class="post-card">
                    <div class="post-cover demo-cover demo-cover-<?= e((string) (($index % 4) + 1)) ?>" aria-hidden="true"></div>
                    <div class="post-card-body">
                        <p class="post-meta"><?= e($post['meta']) ?></p>
                        <h2><a href="#demo-main"><?= e($post['title']) ?></a></h2>
                        <p><?= e($post['lead']) ?></p>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="section-alt">
        <article class="article-inner">
            <div class="article-head">
                <p class="eyebrow"><?= e(t('demo.article_eyebrow')) ?></p>
                <h1><?= e($articleTitle) ?></h1>
                <p class="article-lead"><?= e($articleLead) ?></p>
                <p class="article-meta"><?= e(t('demo.meta_line')) ?></p>
            </div>
            <div class="prose article-body">
                <?php foreach ($articleBody as $paragraph): ?>
                    <p><?= e($paragraph) ?></p>
                <?php endforeach; ?>
                <h2><?= e(t('demo.article_sub')) ?></h2>
                <p><?= e(t('demo.article_p2')) ?></p>
                <blockquote><?= e(t('demo.article_quote')) ?></blockquote>
                <p><?= e(t('demo.article_p3')) ?></p>
            </div>
        </article>
    </div>
</main>

<footer class="site-footer">
    <div class="container footer-grid">
        <div>
            <p class="footer-title"><?= e(t('demo.brand')) ?></p>
            <p class="demo-foot-text"><?= e(t('demo.footer')) ?></p>
        </div>
        <div>
            <p class="footer-title"><?= e(t('demo.col_pages')) ?></p>
            <ul class="footer-links">
                <li><a href="#demo-main"><?= e(t('nav.home')) ?></a></li>
                <li><a href="#demo-main"><?= e(t('nav.blog')) ?></a></li>
                <li><a href="#demo-main"><?= e(t('demo.nav_about')) ?></a></li>
            </ul>
        </div>
        <div>
            <p class="footer-title"><?= e(t('demo.col_more')) ?></p>
            <ul class="footer-links">
                <li><a href="#demo-main"><?= e(t('nav.search')) ?></a></li>
                <li><a href="#demo-main"><?= e(t('demo.nav_feed')) ?></a></li>
            </ul>
        </div>
        <div>
            <p class="footer-title"><?= e(t('demo.col_legal')) ?></p>
            <ul class="footer-links">
                <li><a href="#demo-main"><?= e(t('demo.nav_privacy')) ?></a></li>
                <li><a href="#demo-main"><?= e(t('demo.nav_terms')) ?></a></li>
            </ul>
        </div>
    </div>
    <div class="footer-bottom container">
        <p><?= e(t('demo.copyright')) ?></p>
    </div>
</footer>
</body>
</html>
