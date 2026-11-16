<?php
/** @var string $content */
/** @var array<string, mixed>|null $user */
/** @var bool $isAdmin */
/** @var list<array{type: string, message: string}> $flashes */
/** @var list<array<string, mixed>> $pluginMenus */
/** @var string $currentPath */
/** @var string $siteName */
/** @var string $version */
/** @var bool $require2fa */
$nav = [
    ['path' => '/admin', 'label' => t('admin.nav.dashboard'), 'icon' => '▦', 'admin' => false, 'exact' => true, 'group' => 'admin.nav.group_content'],
    ['path' => '/admin/content', 'label' => t('admin.nav.content'), 'icon' => '✎', 'admin' => false, 'exact' => false, 'group' => 'admin.nav.group_content'],
    ['path' => '/admin/media', 'label' => t('admin.nav.media'), 'icon' => '▣', 'admin' => false, 'exact' => false, 'group' => 'admin.nav.group_content'],
    ['path' => '/admin/themes', 'label' => t('admin.nav.themes'), 'icon' => '◧', 'admin' => true, 'exact' => false, 'group' => 'admin.nav.group_design'],
    ['path' => '/admin/ai', 'label' => t('admin.nav.ai'), 'icon' => '✦', 'admin' => false, 'exact' => false, 'group' => 'admin.nav.group_ai'],
    ['path' => '/admin/live', 'label' => t('admin.nav.live'), 'icon' => '◉', 'admin' => false, 'exact' => false, 'group' => 'admin.nav.group_ai'],
    ['path' => '/admin/plugins', 'label' => t('admin.nav.plugins'), 'icon' => '⎔', 'admin' => true, 'exact' => false, 'group' => 'admin.nav.group_system'],
    ['path' => '/admin/api-keys', 'label' => t('admin.nav.api'), 'icon' => '⚿', 'admin' => true, 'exact' => false, 'group' => 'admin.nav.group_system'],
    ['path' => '/admin/audit', 'label' => t('admin.nav.audit'), 'icon' => '☰', 'admin' => true, 'exact' => false, 'group' => 'admin.nav.group_system'],
    ['path' => '/admin/settings', 'label' => t('admin.nav.settings'), 'icon' => '⚙', 'admin' => true, 'exact' => false, 'group' => 'admin.nav.group_system'],
    ['path' => '/admin/docs', 'label' => t('admin.nav.docs'), 'icon' => '⌘', 'admin' => false, 'exact' => false, 'group' => 'admin.nav.group_system'],
    ['path' => '/admin/account', 'label' => t('admin.nav.account'), 'icon' => '☺', 'admin' => false, 'exact' => false, 'group' => 'admin.nav.group_system'],
];
$isActive = static function (string $path, bool $exact) use ($currentPath): bool {
    return $exact ? $currentPath === $path : ($currentPath === $path || str_starts_with($currentPath, $path . '/'));
};
$enabledLocales = \Fortress\Core\Settings::enabledLocales();
$themeTint = \Fortress\Core\Theme::tint();
?>
<!doctype html>
<html lang="<?= e(locale()) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow,noarchive">
    <title><?= e($title) ?> — <?= e($siteName) ?></title>
    <?php include FORTRESS_APP . '/views/_icons.php'; ?>
    <link rel="stylesheet" href="<?= e(asset('fonts.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('admin.css')) ?>">
    <script src="<?= e(asset('admin.js')) ?>" defer></script>
    <script src="<?= e(asset('editor.js')) ?>" defer></script>
    <script src="<?= e(asset('ai.js')) ?>" defer></script>
    <script src="<?= e(asset('studio.js')) ?>" defer></script>
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <?= \Fortress\Core\Hooks::applyFilters('admin.head', '') ?>
</head>
<body class="admin-body tint-<?= e($themeTint) ?><?= \Fortress\Core\Demo::enabled() ? ' demo-admin' : '' ?>"<?= \Fortress\Core\Demo::enabled() ? ' data-demo-readonly' : '' ?>>
<a class="skip-link" href="#admin-main"><?= e(t('nav.skip')) ?></a>
<?php if (\Fortress\Core\Demo::enabled()): ?>
    <div class="demo-bar" role="status">
        <p class="demo-bar-text">
            <strong><?= e(t('admin.demo.title')) ?></strong>
            <span><?= e(t('admin.demo.body')) ?></span>
        </p>
        <a class="demo-bar-link" href="<?= e(url('/')) ?>"><?= e(t('admin.demo.exit')) ?> ↗</a>
        <p class="demo-bar-refusal" data-demo-refusal hidden><?= e(t('admin.demo.readonly')) ?></p>
    </div>
<?php endif; ?>
<div class="admin-shell">
    <aside class="admin-sidebar" id="admin-sidebar">
        <div class="admin-brand">
            <a class="brand" href="<?= e(url('/admin')) ?>">
                <span class="brand-mark" aria-hidden="true">
                    <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="miter"><path d="M4 9V4.5h4.5V7h7V4.5H20V9"/><path d="M4 9v10.5h16V9"/><path d="M9.5 19.5v-4.5h5v4.5"/></svg>
                </span>
                <span class="brand-text"><?= e($siteName) ?></span>
            </a>
        </div>
        <nav class="admin-nav" aria-label="<?= e(t('admin.nav.label')) ?>">
            <?php $group = ''; ?>
            <?php foreach ($nav as $item): ?>
                <?php if ($item['admin'] && !$isAdmin) { continue; } ?>
                <?php if ($item['group'] !== $group): $group = $item['group']; ?>
                    <p class="admin-nav-heading"><?= e(t($group)) ?></p>
                <?php endif; ?>
                <a href="<?= e(url($item['path'])) ?>" class="admin-nav-link <?= $isActive($item['path'], $item['exact']) ? 'is-active' : '' ?>">
                    <span class="admin-nav-icon" aria-hidden="true"><?= e($item['icon']) ?></span>
                    <span><?= e($item['label']) ?></span>
                </a>
            <?php endforeach; ?>
            <?php if ($pluginMenus !== []): ?>
                <p class="admin-nav-heading"><?= e(t('admin.nav.extensions')) ?></p>
                <?php foreach ($pluginMenus as $menu): ?>
                    <?php
                    $menuPath = (string) (parse_url($menu['url'], PHP_URL_PATH) ?? '');
                    $basePath = fortress_base_path();
                    if ($basePath !== '' && str_starts_with($menuPath, $basePath)) {
                        $menuPath = substr($menuPath, strlen($basePath));
                    }
                    ?>
                    <a href="<?= e($menu['url']) ?>" class="admin-nav-link <?= $currentPath === '/' . ltrim($menuPath, '/') ? 'is-active' : '' ?>">
                        <span class="admin-nav-icon" aria-hidden="true">◇</span>
                        <span><?= e($menu['label']) ?><span class="admin-nav-plugin"><?= e($menu['title']) ?></span></span>
                    </a>
                <?php endforeach; ?>
            <?php endif; ?>
        </nav>
        <div class="admin-sidebar-footer">
            <a class="admin-nav-link" href="<?= e(url('/')) ?>" target="_blank" rel="noopener">
                <span class="admin-nav-icon" aria-hidden="true">↗</span><span><?= e(t('admin.nav.view_site')) ?></span>
            </a>
            <form method="post" action="<?= e(url('/admin/logout')) ?>">
                <?= csrf_field() ?>
                <?php if (!\Fortress\Core\Demo::enabled()): ?>
                    <button type="submit" class="admin-nav-link admin-logout">
                        <span class="admin-nav-icon" aria-hidden="true">⏻</span><span><?= e(t('auth.logout')) ?></span>
                    </button>
                <?php else: ?>
                    <a class="admin-nav-link" href="<?= e(url('/')) ?>">
                        <span class="admin-nav-icon" aria-hidden="true">⏻</span><span><?= e(t('admin.demo.exit')) ?></span>
                    </a>
                <?php endif; ?>
            </form>
        </div>
    </aside>
    <div class="admin-main-wrap">
        <header class="admin-topbar">
            <button class="admin-menu-btn" type="button" data-admin-menu aria-controls="admin-sidebar" aria-expanded="false">
                <span class="sr-only"><?= e(t('nav.menu')) ?></span>
                <svg viewBox="0 0 24 24" aria-hidden="true" fill="currentColor">
                    <rect x="3" y="5.5" width="18" height="2" rx="1"/>
                    <rect x="3" y="11" width="13" height="2" rx="1"/>
                    <rect x="3" y="16.5" width="18" height="2" rx="1"/>
                </svg>
            </button>
            <h1 class="admin-page-title"><?= e($title) ?></h1>
            <div class="admin-topbar-tools">
                <details class="admin-lang">
                    <summary>
                        <span aria-hidden="true"><?= e(strtoupper(locale())) ?></span>
                        <span class="sr-only"><?= e(t('language.label')) ?></span>
                    </summary>
                    <ul>
                        <?php foreach ($enabledLocales as $code): ?>
                            <li>
                                <a href="<?= e(url($currentPath) . '?lang=' . $code) ?>"
                                   lang="<?= e($code) ?>" hreflang="<?= e($code) ?>"
                                   class="<?= $code === locale() ? 'is-active' : '' ?>"
                                   <?= $code === locale() ? 'aria-current="true"' : '' ?>>
                                    <?= e(\Fortress\Core\I18n::nativeName($code)) ?><span><?= e(strtoupper($code)) ?></span>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </details>
                <span class="admin-user" title="<?= e((string) ($user['email'] ?? '')) ?>">
                    <span class="avatar" aria-hidden="true"><?= e(mb_strtoupper(mb_substr((string) ($user['name'] ?? 'A'), 0, 1))) ?></span>
                    <span class="admin-user-name"><?= e((string) ($user['name'] ?? '')) ?></span>
                </span>
            </div>
        </header>
        <main id="admin-main" class="admin-content">
            <?php if ($require2fa): ?>
                <div class="alert alert-warning">
                    <?= e(t('auth.2fa_required_notice')) ?> <a href="<?= e(url('/admin/account#security')) ?>"><?= e(t('admin.account.enable_now')) ?></a>
                </div>
            <?php endif; ?>
            <?php foreach ($flashes as $flash): ?>
                <div class="alert alert-<?= e(in_array($flash['type'], ['success', 'error', 'warning', 'info'], true) ? $flash['type'] : 'info') ?>" role="status">
                    <?= e($flash['message']) ?>
                </div>
            <?php endforeach; ?>
            <?= $content ?>
            <footer class="admin-footer">
                <span>Fortress CMS v<?= e($version) ?></span>
                <span><?= e(t('admin.footer.security')) ?></span>
            </footer>
            <?= \Fortress\Core\Hooks::applyFilters('admin.footer', '') ?>
        </main>
    </div>
</div>
</body>
</html>
