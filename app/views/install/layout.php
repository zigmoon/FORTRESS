<?php
/** @var string $content */
/** @var string $step */
$flashes = \Fortress\Core\Session::flashes();
$steps = [
    'requirements' => t('install.steps.requirements'),
    'database' => t('install.steps.database'),
    'site' => t('install.steps.site'),
    'admin' => t('install.steps.admin'),
    'success' => t('install.steps.success'),
];
$order = array_keys($steps);
$index = array_search($step, $order, true);
if ($index === false) {
    $index = 0;
}
$enabledLocales = \Fortress\Core\Settings::enabledLocales();
$currentStep = $step;
$langLinks = [];
foreach (FORTRESS_LOCALES as $code) {
    $langLinks[$code] = url('/install.php') . '?step=' . rawurlencode($currentStep) . '&lang=' . $code;
}
?>
<!doctype html>
<html lang="<?= e(locale()) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow,noarchive">
    <title><?= e(t('install.title')) ?> — Fortress CMS</title>
    <?php include FORTRESS_APP . '/views/_icons.php'; ?>
    <link rel="stylesheet" href="<?= e(asset('fonts.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('setup.css')) ?>">
    <script src="<?= e(asset('setup.js')) ?>" defer></script>
</head>
<body class="setup-body">
<div class="setup-shell">
    <header class="setup-header">
        <a class="brand" href="<?= e(url('/install.php')) ?>">
            <span class="brand-mark" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="miter"><path d="M4 9V4.5h4.5V7h7V4.5H20V9"/><path d="M4 9v10.5h16V9"/><path d="M9.5 19.5v-4.5h5v4.5"/></svg>
            </span>
            <span>
                <span class="brand-text">Fortress CMS</span>
                <span class="brand-sub"><?= e(t('install.version', [':version' => FORTRESS_VERSION, ':php' => PHP_VERSION])) ?></span>
            </span>
        </a>
        <div class="lang-switch" role="group" aria-label="<?= e(t('language.label')) ?>">
            <?php foreach (FORTRESS_LOCALES as $code): ?>
                <a href="<?= e($langLinks[$code]) ?>" class="<?= $code === locale() ? 'is-active' : '' ?>" lang="<?= e($code) ?>" hreflang="<?= e($code) ?>"><?= e(strtoupper($code)) ?></a>
            <?php endforeach; ?>
        </div>
    </header>

    <?php if (in_array($step, ['requirements', 'database', 'site', 'admin', 'success'], true)): ?>
        <ol class="setup-progress" aria-label="<?= e(t('install.progress')) ?>">
            <?php foreach ($order as $position => $key): ?>
                <?php if ($key === 'success' && $step !== 'success') { continue; } ?>
                <li class="<?= $position < $index ? 'is-done' : ($position === $index ? 'is-current' : '') ?>">
                    <span class="setup-progress-dot" aria-hidden="true"><?= $position < $index ? '✓' : (string) ($position + 1) ?></span>
                    <span><?= e($steps[$key]) ?></span>
                </li>
            <?php endforeach; ?>
        </ol>
    <?php endif; ?>

    <main class="setup-card">
        <?php foreach ($flashes as $flash): ?>
            <div class="alert alert-<?= e(in_array($flash['type'], ['success', 'error', 'warning', 'info'], true) ? $flash['type'] : 'info') ?>" role="status"><?= e($flash['message']) ?></div>
        <?php endforeach; ?>
        <?= $content ?>
    </main>
    <footer class="setup-footer">
        <span><?= e(t('install.footer')) ?></span>
        <a href="<?= e(url('/')) ?>"><?= e(t('nav.back_to_site')) ?></a>
    </footer>
</div>
</body>
</html>
