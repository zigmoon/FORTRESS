<?php
/** @var string $content */
/** @var list<array{type: string, message: string}> $flashes */
/** @var string $title */
$enabledLocales = \Fortress\Core\Settings::enabledLocales();
$currentPath = \Fortress\Core\Request::current()->path;
?>
<!doctype html>
<html lang="<?= e(locale()) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow,noarchive">
    <title><?= e($title) ?> — <?= e(\Fortress\Core\Settings::get('site_name', 'Fortress CMS')) ?></title>
    <?php include FORTRESS_APP . '/views/_icons.php'; ?>
    <link rel="stylesheet" href="<?= e(asset('fonts.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('admin.css')) ?>">
    <script src="<?= e(asset('admin.js')) ?>" defer></script>
</head>
<body class="auth-body">
<main class="auth-shell">
    <div class="auth-card">
        <div class="auth-head">
            <a class="brand" href="<?= e(url('/')) ?>">
                <span class="brand-mark" aria-hidden="true">
                    <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="miter"><path d="M4 9V4.5h4.5V7h7V4.5H20V9"/><path d="M4 9v10.5h16V9"/><path d="M9.5 19.5v-4.5h5v4.5"/></svg>
                </span>
                <span class="brand-text"><?= e(\Fortress\Core\Settings::get('site_name', 'Fortress CMS')) ?></span>
            </a>
            <div class="auth-tools">
                <?php if (count($enabledLocales) > 1): ?>
                    <details class="lang-menu">
                        <summary>
                            <span class="lang-code" aria-hidden="true"><?= e(strtoupper(locale())) ?></span>
                            <span class="lang-name"><?= e(\Fortress\Core\I18n::nativeName(locale())) ?></span>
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
                <?php endif; ?>
            </div>
        </div>
        <?php foreach ($flashes as $flash): ?>
            <div class="alert alert-<?= e(in_array($flash['type'], ['success', 'error', 'warning', 'info'], true) ? $flash['type'] : 'info') ?>" role="status"><?= e($flash['message']) ?></div>
        <?php endforeach; ?>
        <?= $content ?>
        <p class="auth-foot"><a href="<?= e(url('/')) ?>">← <?= e(t('nav.back_to_site')) ?></a></p>
    </div>
</main>
</body>
</html>
