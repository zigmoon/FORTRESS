<?php
/**
 * A theme demo frame. Included twice: inline on the landing page, and inside
 * the lightbox. Every shell is driven by the same behaviour in showcase.js.
 *
 * @var string $shellId
 * @var bool   $lazy      true = no src until the frame is opened (lightbox)
 * @var list<array{name: string, title: string, scheme: string}> $demoTabs
 * @var string $active
 */
$active = $active ?? ($demoTabs[0]['name'] ?? 'aurora');
$lazy = $lazy ?? false;
/* The demo has no locale prefix of its own: carry the reader's language so a
   page read in French never frames a demo written in English. */
$demoLocale = \Fortress\Core\I18n::locale();
$demoDefault = \Fortress\Core\Settings::get('default_locale', FORTRESS_DEFAULT_LOCALE);
$demoLang = $demoLocale === $demoDefault ? '' : $demoLocale;
$demoBase = rtrim(url('/'), '/');

$activeScheme = 'light';
foreach ($demoTabs as $tab) {
    if ($tab['name'] === $active) {
        $activeScheme = $tab['scheme'] ?? 'light';
    }
}

$demoQuery = [];
if ($demoLang !== '') {
    $demoQuery[] = 'lang=' . rawurlencode($demoLang);
}
$demoQuery[] = 'scheme=' . $activeScheme;
$startUrl = url('/demo/' . $active) . '?' . implode('&', $demoQuery);
$nextLabel = $activeScheme === 'dark' ? t('land.th_scheme_light') : t('land.th_scheme_dark');
?>
<div class="demo-shell" id="<?= e($shellId) ?>" data-demo-shell
     data-demo-active="<?= e($active) ?>"
     data-demo-scheme="<?= e($activeScheme) ?>"
     data-demo-lang="<?= e($demoLang) ?>"
     data-demo-base="<?= e($demoBase) ?>">
    <div class="demo-chrome">
        <span class="demo-dots" aria-hidden="true"><i></i><i></i><i></i></span>
        <div class="demo-tabs" role="tablist" aria-label="<?= e(t('land.th_eyebrow')) ?>">
            <?php foreach ($demoTabs as $tab): ?>
                <button type="button" role="tab" class="demo-tab"
                        data-demo-theme="<?= e($tab['name']) ?>"
                        data-demo-theme-scheme="<?= e($tab['scheme'] ?? 'light') ?>"
                        aria-selected="<?= $tab['name'] === $active ? 'true' : 'false' ?>"><?= e($tab['title']) ?></button>
            <?php endforeach; ?>
        </div>
        <div class="demo-devices" role="group" aria-label="<?= e(t('land.th_demo_h')) ?>">
            <?php
            /* Drawn, not written: three device silhouettes read faster than
               three words, and they survive translation. The label is kept for
               screen readers only. */
            $devices = [
                'all' => ['land.th_device_d', 'M1.5 2.5h13v8h-13z M5.5 13h5 M8 10.5v2.5'],
                '834' => ['land.th_device_t', 'M3.5 1.5h9v13h-9z M6.5 12.5h3'],
                '390' => ['land.th_device_m', 'M5 1.5h6v13H5z M7 12.7h2'],
            ];
            $first = true;
            foreach ($devices as $width => [$key, $path]): ?>
                <button type="button" class="demo-device<?= $first ? ' is-on' : '' ?>"
                        data-demo-width="<?= e((string) $width) ?>"
                        title="<?= e(t($key)) ?>"
                        aria-pressed="<?= $first ? 'true' : 'false' ?>">
                    <svg viewBox="0 0 16 16" width="16" height="16" aria-hidden="true" focusable="false">
                        <path d="<?= e($path) ?>" fill="none" stroke="currentColor" stroke-width="1.2" stroke-linejoin="round" stroke-linecap="round"/>
                    </svg>
                    <span class="sr-only"><?= e(t($key)) ?></span>
                </button>
            <?php $first = false; endforeach; ?>
        </div>
        <?php
        /* One button, two icons: the label names what pressing it gives you, so
           the control reads the same to a screen reader and to the eye. */
        ?>
        <button type="button" class="demo-scheme<?= $activeScheme === 'dark' ? ' is-dark' : '' ?>"
                data-demo-scheme-toggle
                data-label-light="<?= e(t('land.th_scheme_light')) ?>"
                data-label-dark="<?= e(t('land.th_scheme_dark')) ?>"
                title="<?= e($nextLabel) ?>"
                aria-pressed="<?= $activeScheme === 'dark' ? 'true' : 'false' ?>">
            <svg class="i-sun" viewBox="0 0 16 16" width="16" height="16" aria-hidden="true" focusable="false">
                <circle cx="8" cy="8" r="3" fill="none" stroke="currentColor" stroke-width="1.2"/>
                <path d="M8 1v2M8 13v2M1 8h2M13 8h2M3.1 3.1l1.4 1.4M11.5 11.5l1.4 1.4M12.9 3.1l-1.4 1.4M4.5 11.5l-1.4 1.4"
                      fill="none" stroke="currentColor" stroke-width="1.2" stroke-linecap="round"/>
            </svg>
            <svg class="i-moon" viewBox="0 0 16 16" width="16" height="16" aria-hidden="true" focusable="false">
                <path d="M13.2 9.6A5.6 5.6 0 0 1 6.4 2.8a5.6 5.6 0 1 0 6.8 6.8z"
                      fill="none" stroke="currentColor" stroke-width="1.2" stroke-linejoin="round"/>
            </svg>
            <span class="sr-only"><?= e($nextLabel) ?></span>
        </button>
        <a class="demo-open" data-demo-link href="<?= e($startUrl) ?>" target="_blank" rel="noopener noreferrer">
            <?= e(t('land.th_demo_open')) ?><span aria-hidden="true"> ↗</span>
        </a>
    </div>
    <div class="demo-stage" data-demo-stage>
        <iframe class="demo-frame" data-demo-frame
                title="<?= e(t('land.th_demo_h')) ?>"
                loading="lazy"
                <?= $lazy ? 'data-src="' . e($startUrl) . '"' : 'src="' . e($startUrl) . '"' ?>></iframe>
    </div>
</div>
