<?php
/** @var string $content */
/** @var array<string, mixed> $seo */
/** @var array<string, string> $languageLinks */
/** @var list<array<string, mixed>> $navPages */
/** @var array<int, array<string, mixed>> $jsonLd */
/** @var string $locale */
/** @var string $siteName */
/** @var string $siteTagline */
/** @var string $footerText */
/** @var string $contactEmail */
/** @var string $bodyClass */
$currentPath = \Fortress\Core\Request::current()->path;
$enabledLocales = array_values(array_intersect(\Fortress\Core\Settings::enabledLocales(), array_keys(\Fortress\Core\I18n::available())));
/* A theme that ships dark renders the public site dark: that is what picking
   "Photo" or "Slate" means. The landing page and the admin keep their own
   chrome — the landing page is the marketing page, it is always on the light
   scheme. */
$publicScheme = str_contains($bodyClass, 'landing-page')
    ? 'light'
    : \Fortress\Core\Theme::scheme(\Fortress\Core\Theme::current());
?>
<!doctype html>
<html lang="<?= e($locale) ?>" data-scheme="<?= e($publicScheme) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e((string) $seo['title']) ?></title>
    <meta name="description" content="<?= e((string) $seo['description']) ?>">
    <meta name="robots" content="<?= e((string) $seo['robots']) ?>">
    <link rel="canonical" href="<?= e((string) $seo['canonical']) ?>">
    <?php foreach (($seo['alternates'] ?? []) as $altLocale => $href): ?>
        <link rel="alternate" hreflang="<?= e((string) $altLocale) ?>" href="<?= e((string) $href) ?>">
    <?php endforeach; ?>
    <?php if (!empty($seo['x_default'])): ?>
        <link rel="alternate" hreflang="x-default" href="<?= e((string) $seo['x_default']) ?>">
    <?php endif; ?>
    <meta property="og:site_name" content="<?= e($siteName) ?>">
    <meta property="og:title" content="<?= e((string) $seo['title']) ?>">
    <meta property="og:description" content="<?= e((string) $seo['description']) ?>">
    <meta property="og:type" content="<?= e((string) $seo['type']) ?>">
    <meta property="og:url" content="<?= e((string) $seo['canonical']) ?>">
    <meta property="og:locale" content="<?= e($locale) ?>">
    <?php if (!empty($seo['image'])): ?>
        <meta property="og:image" content="<?= e((string) $seo['image']) ?>">
        <meta name="twitter:card" content="summary_large_image">
        <meta name="twitter:image" content="<?= e((string) $seo['image']) ?>">
    <?php else: ?>
        <meta name="twitter:card" content="summary">
    <?php endif; ?>
    <meta name="twitter:title" content="<?= e((string) $seo['title']) ?>">
    <meta name="twitter:description" content="<?= e((string) $seo['description']) ?>">
    <?php if (!empty($seo['published_at'])): ?>
        <meta property="article:published_time" content="<?= e((string) $seo['published_at']) ?>">
    <?php endif; ?>
    <?php if (!empty($seo['modified_at'])): ?>
        <meta property="article:modified_time" content="<?= e((string) $seo['modified_at']) ?>">
    <?php endif; ?>
    <meta name="theme-color" content="#ffffff">
    <?php include FORTRESS_APP . '/views/_icons.php'; ?>
    <link rel="stylesheet" href="<?= e(asset('fonts.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('site.css')) ?>">
    <link rel="stylesheet" href="<?= e(url('/theme.css')) ?>?v=<?= e(is_file(FORTRESS_APP . '/themes/' . \Fortress\Core\Theme::current() . '/theme.css') ? (string) filemtime(FORTRESS_APP . '/themes/' . \Fortress\Core\Theme::current() . '/theme.css') : FORTRESS_VERSION) ?>">
    <?php if ($bodyClass === 'landing-page' || $bodyClass === 'themes-page'): ?>
        <link rel="stylesheet" href="<?= e(asset('landing.css')) ?>">
    <?php endif; ?>
    <?php if ($bodyClass === 'landing-page'): ?>
        <script src="<?= e(asset('cube.js')) ?>" defer></script>
        <script src="<?= e(asset('showcase.js')) ?>" defer></script>
    <?php endif; ?>
    <?= \Fortress\Core\Llms::linkTags($contentItem ?? null) ?>
    <script src="<?= e(asset('app.js')) ?>" defer></script>
    <?php if (\Fortress\Core\Consent::enabled()): ?>
        <script src="<?= e(asset('consent.js')) ?>" defer></script>
    <?php endif; ?>
    <?php if (is_file(FORTRESS_APP . '/themes/' . \Fortress\Core\Theme::current() . '/theme.js')): ?>
        <script src="<?= e(url('/theme.js')) ?>?v=<?= e((string) filemtime(FORTRESS_APP . '/themes/' . \Fortress\Core\Theme::current() . '/theme.js')) ?>" defer></script>
    <?php endif; ?>
    <?php foreach ($jsonLd as $schema): ?>
        <script type="application/ld+json" nonce="<?= e(csp_nonce()) ?>"><?= json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
    <?php endforeach; ?>
    <?= \Fortress\Core\Hooks::applyFilters('site.head', '', $seo, $content ?? '') ?>
</head>
<body class="<?= e(trim($bodyClass . ' tint-' . \Fortress\Core\Theme::tint() . (\Fortress\Core\Consent::enabled() && !\Fortress\Core\Consent::decided() ? ' consent-pending' : ''))) ?>">
<a class="skip-link" href="#main"><?= e(t('nav.skip')) ?></a>
<header class="site-header">
    <div class="container header-inner">
        <a class="brand" href="<?= e(url('/')) ?>" aria-label="<?= e($siteName) ?>">
            <span class="brand-mark" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="miter"><path d="M4 9V4.5h4.5V7h7V4.5H20V9"/><path d="M4 9v10.5h16V9"/><path d="M9.5 19.5v-4.5h5v4.5"/></svg>
            </span>
            <span class="brand-text"><?= e($siteName) ?></span>
        </a>
        <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="site-nav" data-nav-toggle>
            <span class="sr-only"><?= e(t('nav.menu')) ?></span>
            <svg viewBox="0 0 24 24" aria-hidden="true" fill="currentColor">
                <rect x="3" y="5.5" width="18" height="2" rx="1"/>
                <rect x="3" y="11" width="13" height="2" rx="1"/>
                <rect x="3" y="16.5" width="18" height="2" rx="1"/>
            </svg>
        </button>
        <nav class="site-nav" id="site-nav" aria-label="<?= e(t('nav.primary')) ?>">
            <a href="<?= e(url('/')) ?>" class="<?= $currentPath === '/' ? 'is-active' : '' ?>"><?= e(t('nav.home')) ?></a>
            <?php foreach ($navPages as $page): ?>
                <?php
                $pagePath = (string) (parse_url((string) $page['url'], PHP_URL_PATH) ?? '');
                $basePath = fortress_base_path();
                if ($basePath !== '' && str_starts_with($pagePath, $basePath)) {
                    $pagePath = substr($pagePath, strlen($basePath));
                }
                $pagePath = '/' . ltrim($pagePath, '/');
                ?>
                <a href="<?= e($page['url']) ?>" class="<?= $currentPath === $pagePath ? 'is-active' : '' ?>"><?= e($page['title']) ?></a>
            <?php endforeach; ?>
            <a href="<?= e(url('/blog')) ?>" class="<?= str_starts_with($currentPath, '/blog') ? 'is-active' : '' ?>"><?= e(t('nav.blog')) ?></a>
            <a href="<?= e(url('/themes')) ?>" class="<?= $currentPath === '/themes' ? 'is-active' : '' ?>"><?= e(t('nav.themes')) ?></a>
            <a href="<?= e(url('/extensions')) ?>" class="<?= $currentPath === '/extensions' ? 'is-active' : '' ?>"><?= e(t('nav.plugins')) ?></a>
            <a href="<?= e(url('/documentation')) ?>" class="<?= str_starts_with($currentPath, '/documentation') ? 'is-active' : '' ?>"><?= e(t('nav.docs')) ?></a>
            <?php /* The desktop header keeps the language dropdown in the tools;
                     in the mobile drawer it has to live here instead. */ ?>
            <div class="nav-lang">
                <span class="nav-lang-label"><?= e(t('language.label')) ?></span>
                <?php foreach ($enabledLocales as $code): ?>
                    <a href="<?= e($languageLinks[$code] ?? url('/' . $code)) ?>"
                       lang="<?= e($code) ?>" hreflang="<?= e($code) ?>"
                       class="<?= $code === $locale ? 'is-active' : '' ?>"
                       <?= $code === $locale ? 'aria-current="true"' : '' ?>><?= e(strtoupper($code)) ?></a>
                <?php endforeach; ?>
            </div>
        </nav>
        <div class="header-tools">
            <a class="nav-search" href="<?= e(url('/search')) ?>" aria-label="<?= e(t('nav.search')) ?>" title="<?= e(t('nav.search')) ?>">
                <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" aria-hidden="true" focusable="false">
                    <circle cx="11" cy="11" r="6.2"/>
                    <path d="m15.6 15.6 4 4"/>
                </svg>
            </a>
            <details class="lang-menu">
                <summary>
                    <span aria-hidden="true"><?= e(strtoupper($locale)) ?></span>
                    <span class="sr-only"><?= e(t('language.label')) ?></span>
                </summary>
                <ul>
                    <?php foreach ($enabledLocales as $code): ?>
                        <li>
                            <a href="<?= e($languageLinks[$code] ?? url('/' . $code)) ?>"
                               lang="<?= e($code) ?>" hreflang="<?= e($code) ?>"
                               class="<?= $code === $locale ? 'is-active' : '' ?>"
                               <?= $code === $locale ? 'aria-current="true"' : '' ?>>
                                <?= e(\Fortress\Core\I18n::nativeName($code)) ?><span><?= e(strtoupper($code)) ?></span>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </details>
            <a class="btn btn-primary btn-nav" href="<?= e(url('/download')) ?>"><?= e(t('nav.download')) ?></a>
        </div>
    </div>
</header>
<main id="main">
<?= $content ?>
</main>
<footer class="site-footer">
    <div class="container footer-grid">
        <div>
            <a class="brand brand-footer" href="<?= e(url('/')) ?>">
                <span class="brand-mark" aria-hidden="true">
                    <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="miter"><path d="M4 9V4.5h4.5V7h7V4.5H20V9"/><path d="M4 9v10.5h16V9"/><path d="M9.5 19.5v-4.5h5v4.5"/></svg>
                </span>
                <span class="brand-text"><?= e($siteName) ?></span>
            </a>
            <p class="muted"><?= e($siteTagline) ?></p>
            <?php if ($footerText !== ''): ?><p class="muted small"><?= e($footerText) ?></p><?php endif; ?>
        </div>
        <div>
            <h2 class="footer-title"><?= e(t('footer.explore')) ?></h2>
            <ul class="footer-links">
                <li><a href="<?= e(url('/themes')) ?>"><?= e(t('nav.themes')) ?></a></li>
                <li><a href="<?= e(url('/extensions')) ?>"><?= e(t('nav.plugins')) ?></a></li>
                <li><a href="<?= e(url('/documentation')) ?>"><?= e(t('nav.docs')) ?></a></li>
                <li><a href="<?= e(url('/download')) ?>"><?= e(t('nav.download')) ?></a></li>
            </ul>
        </div>
        <div>
            <h2 class="footer-title"><?= e(t('footer.trust')) ?></h2>
            <ul class="footer-links">
                <li><a href="<?= e(url('/security.txt')) ?>"><?= e(t('footer.security')) ?></a></li>
                <li><a href="<?= e(url('/.well-known/security.txt')) ?>">security.txt</a></li>
                <li><a href="<?= e(url('/sitemap.xml')) ?>"><?= e(t('footer.sitemap')) ?></a></li>
            </ul>
        </div>
        <div>
            <h2 class="footer-title"><?= e(t('footer.languages')) ?></h2>
            <ul class="footer-links footer-langs">
                <?php foreach ($enabledLocales as $code): ?>
                    <li><a href="<?= e($languageLinks[$code] ?? url('/' . $code)) ?>" lang="<?= e($code) ?>" hreflang="<?= e($code) ?>"><?= e(\Fortress\Core\I18n::nativeName($code)) ?></a></li>
                <?php endforeach; ?>
            </ul>
            <?php if ($contactEmail !== ''): ?>
                <p class="small"><a href="mailto:<?= e($contactEmail) ?>"><?= e($contactEmail) ?></a></p>
            <?php endif; ?>
        </div>
    </div>
    <div class="container footer-disclosure">
        <?php if (\Fortress\Core\Settings::get('ai_disclosure', 'badge') !== 'off'): ?>
            <?php $aiSummary = \Fortress\Core\Content::aiSummary(); ?>
            <p class="ai-line">
                <span class="ai-star" aria-hidden="true">✦</span>
                <?php if ($aiSummary['ai'] === 0): ?>
                    <?= e(t('ai.footer_none')) ?>
                <?php else: ?>
                    <?= e(t('ai.footer_some', [':count' => (string) $aiSummary['ai'], ':total' => (string) $aiSummary['published'], ':percent' => (string) $aiSummary['percent']])) ?>
                <?php endif; ?>
                <a href="<?= e(url('/ai')) ?>"><?= e(t('ai.footer_link')) ?></a>
            </p>
        <?php endif; ?>
    </div>
    <div class="container footer-bottom">
        <p class="small muted">© <?= e(date('Y')) ?> <?= e($siteName) ?>. <?= e(t('footer.rights')) ?></p>
        <p class="small muted footer-meta">
            <?= e(t('footer.publisher')) ?>
            <span class="footer-credit">2.13</span>
            <span class="footer-sep" aria-hidden="true">·</span>
            <span class="footer-credit">zigmoon</span>
            <span class="footer-sep" aria-hidden="true">·</span>
            <span><?= e($siteName) ?> v<?= e(FORTRESS_VERSION) ?></span>
            <span class="footer-sep" aria-hidden="true">·</span>
            <span>PHP <?= e(PHP_VERSION) ?></span>
            <?php if (\Fortress\Core\Consent::enabled()): ?>
                <span class="footer-sep" aria-hidden="true">·</span>
                <button class="linklike" type="button" data-consent-open><?= e(t('consent.reopen')) ?></button>
            <?php endif; ?>
        </p>
    </div>
</footer>
<?= \Fortress\Core\Consent::render() ?>
<?= \Fortress\Core\Hooks::applyFilters('site.footer', '', $seo ?? [], $content ?? '') ?>
</body>
</html>
