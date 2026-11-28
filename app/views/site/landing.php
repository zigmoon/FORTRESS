<?php
/** @var string $locale */
/** @var array<string, string> $languageLinks */

try {
    $release = \Fortress\Core\Release::ensure();
} catch (\Throwable) {
    $release = \Fortress\Core\Release::info();
}
$archiveName = (string) ($release['name'] ?? 'fortress-cms.zip');
$archiveSize = (string) ($release['size_label'] ?? '');
/* Two destinations, on purpose: the hero hands you the file in one click, the
   version page (header, footer, installation block) explains what you get. */
$downloadUrl = url('/download/' . rawurlencode($archiveName));
$downloadPageUrl = url('/download');
/* The admin behind this CTA is a real, read-only instance with fictional data —
   never the live panel, and never a screenshot of one. */
$adminDemoUrl = url('/demo-admin') . '?lang=' . rawurlencode($locale);

$compare = [
    ['r1', 'yes', 'no', 'no', 'part'],
    ['r2', 'yes', 'part', 'part', 'part'],
    ['r3', 'yes', 'no', 'no', 'part'],
    ['r4', 'yes', 'part', 'no', 'yes'],
    ['r5', 'yes', 'part', 'part', 'part'],
    ['r6', 'yes', 'part', 'no', 'no'],
    ['r7', 'yes', 'no', 'no', 'part'],
    ['r8', 'yes', 'no', 'no', 'part'],
];
$markClass = static fn (string $type): string => match ($type) {
    'yes' => 'mark-yes',
    'part' => 'mark-part',
    default => 'mark-no',
};
$markGlyph = static fn (string $type): string => match ($type) {
    'yes' => '✓',
    'part' => '◐',
    default => '✕',
};
$shield = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M12 3 19 6v5.5c0 4.5-3 7.4-7 8.5-4-1.1-7-4-7-8.5V6l7-3Z"/><path d="m8.8 12 2.2 2.2 4.2-4.4"/></svg>';

/* European flag for the hero label, shown before the French one: a blue disc
   and the twelve gold stars of the official emblem. The star is drawn once at
   the top of the circle, then rotated by 30° steps, so the geometry stays
   exact and the markup stays small. Official colours: #003399 / #ffcc00. */
$euStar = 'M12 2.67 L12.3 3.59 L13.27 3.59 L12.48 4.16 L12.78 5.08'
    . ' L12 4.51 L11.22 5.08 L11.52 4.16 L10.73 3.59 L11.7 3.59 Z';
$euStars = '';
for ($i = 0; $i < 12; $i++) {
    $euStars .= '<path d="' . $euStar . '" fill="#ffcc00" transform="rotate(' . ($i * 30) . ' 12 12)"/>';
}
$euFlag = '<svg class="flag-pill eu-flag" viewBox="0 0 24 24" aria-hidden="true">'
    . '<defs><clipPath id="eu-clip"><circle cx="12" cy="12" r="11.6"/></clipPath></defs>'
    . '<g clip-path="url(#eu-clip)">'
    . '<rect x="0.4" y="0.4" width="23.2" height="23.2" fill="#003399"/>'
    . $euStars
    . '</g>'
    . '<circle cx="12" cy="12" r="11.6" fill="none" stroke="#0b0d10" stroke-opacity="0.18" stroke-width=".8"/>'
    . '</svg>';

/* French flag for the hero label: three bands, a hairline ring so it stays
   crisp on white, drawn inline — no image request. */
$frFlag = '<svg class="flag-pill fr-flag" viewBox="0 0 24 24" aria-hidden="true">'
    . '<defs><clipPath id="fr-clip"><circle cx="12" cy="12" r="11.6"/></clipPath></defs>'
    . '<g clip-path="url(#fr-clip)">'
    . '<rect x="0.4" y="0.4" width="7.74" height="23.2" fill="#002395"/>'
    . '<rect x="8.14" y="0.4" width="7.74" height="23.2" fill="#ffffff"/>'
    . '<rect x="15.88" y="0.4" width="7.74" height="23.2" fill="#ed2939"/>'
    . '</g>'
    . '<circle cx="12" cy="12" r="11.6" fill="none" stroke="#0b0d10" stroke-opacity="0.18" stroke-width=".8"/>'
    . '</svg>';

$rotateWords = [];
foreach (['rot_1', 'rot_2', 'rot_3', 'rot_4'] as $key) {
    $word = t('land.' . $key);
    if ($word !== '' && $word !== 'land.' . $key) {
        $rotateWords[] = $word;
    }
}
if ($rotateWords === []) {
    $rotateWords[] = t('land.h1_b');
}

/* Every installed theme, in a deliberate order, guarded: a theme that is not
   installed must not produce a dead tab or a dead demo frame. */
$themeTabs = [
    'aurora' => 'land.th_a_t',
    'editorial' => 'land.th_e_t',
    'studio' => 'land.th_s_t',
    'photo' => 'land.th_p_t',
    'fortress' => 'land.th_f_t',
    'slate' => 'land.th_l_t',
];
$demoTabs = [];
foreach ($themeTabs as $themeName => $themeKey) {
    if (\Fortress\Core\Theme::exists($themeName)) {
        $demoTabs[] = [
            'name' => $themeName,
            'title' => t($themeKey),
            'scheme' => \Fortress\Core\Theme::scheme($themeName),
        ];
    }
}
?>
<section class="hero">
    <div class="container hero-inner">
        <div class="hero-copy">
            <p class="hero-eyebrow"><?= $euFlag ?><?= $frFlag ?><span><?= e(t('land.eyebrow')) ?></span></p>
            <h1>
                <span><?= e(t('land.h1_a')) ?></span>
                <em data-rotator data-words="<?= e(implode('|', $rotateWords)) ?>"><?= e($rotateWords[0]) ?></em>
            </h1>
            <p class="hero-lead"><?= e(t('land.lead')) ?></p>
            <div class="hero-ctas">
                <a class="btn btn-accent btn-lg" href="<?= e($downloadUrl) ?>"><?= e(t('land.cta_download')) ?></a>
                <a class="btn btn-secondary btn-lg" href="<?= e($adminDemoUrl) ?>"><?= e(t('land.cta_admin')) ?></a>
            </div>
            <p class="hero-meta">
                <span>v<?= e(FORTRESS_VERSION) ?></span>
                <span><?= e(t('land.meta_php')) ?></span>
                <span><?= e(t('land.meta_db')) ?></span>
                <span><?= e(t('land.meta_deps')) ?></span>
                <span><?= e(t('land.meta_telemetry')) ?></span>
            </p>
        </div>

        <div class="hero-visual">
            <div class="stage">
                <span class="stage-tag"><b>●</b> <?= e(t('land.stage_tag')) ?></span>
                <div class="stage-visual">
                    <span class="cube-shadow" data-cube-shadow aria-hidden="true" hidden></span>
                    <canvas class="stage-cube" data-cube width="640" height="640" aria-hidden="true" hidden></canvas>
                    <img class="stage-logo" data-cube-fallback src="<?= e(asset('logo-3d.svg')) ?>" alt="" width="320" height="380" aria-hidden="true">
                </div>
            </div>
        </div>
    </div>
</section>

<div class="container">
    <div class="trust">
        <?php foreach (['trust_1', 'trust_2', 'trust_3', 'trust_4'] as $item): ?>
            <div><?= $shield ?><span><?= e(t('land.' . $item)) ?></span></div>
        <?php endforeach; ?>
    </div>
</div>

<section class="section section-news" id="databases">
    <div class="container">
        <div class="section-head">
            <p class="eyebrow"><span class="news-chip"><?= e(t('land.db_new')) ?></span><?= e(t('land.db_eyebrow')) ?></p>
            <h2><?= e(t('land.db_h')) ?></h2>
            <p class="section-lead"><?= e(t('land.db_lead')) ?></p>
        </div>
        <div class="gen-grid">
            <?php foreach (['sqlite', 'mysql', 'pgsql'] as $index => $engine): ?>
                <article class="gen-item">
                    <span class="gen-num" aria-hidden="true"><?= e(str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT)) ?></span>
                    <h3><?= e(t('land.db_' . $engine . '_t')) ?></h3>
                    <p><?= e(t('land.db_' . $engine . '_b')) ?></p>
                </article>
            <?php endforeach; ?>
        </div>
        <p class="compare-note"><?= e(t('land.db_note')) ?></p>
    </div>
</section>

<?php if ($demoTabs !== []): ?>
<section class="section" id="try">
    <div class="container">
        <div class="section-head">
            <p class="eyebrow"><?= e(t('land.th_live')) ?></p>
            <h2><?= e(t('land.th_demo_h')) ?></h2>
            <p class="section-lead"><?= e(t('land.th_demo_lead')) ?></p>
        </div>

        <?php $shellId = 'theme-demo'; $lazy = false; $active = $demoTabs[0]['name']; ?>
        <?php include FORTRESS_APP . '/views/site/_theme-demo.php'; ?>

        <p class="demo-caption"><?= e(t('land.th_demo_note')) ?></p>
    </div>
</section>
<?php endif; ?>

<section class="section section-alt" id="compare">
    <div class="container">
        <div class="section-head">
            <p class="eyebrow"><?= e(t('land.cmp_eyebrow')) ?></p>
            <h2><?= e(t('land.cmp_h')) ?></h2>
            <p class="section-lead"><?= e(t('land.cmp_lead')) ?></p>
        </div>

        <div class="compare" role="table">            <div class="compare-row head" role="row">
                <div role="columnheader"><?= e(t('land.cmp_col_l')) ?></div>
                <div class="col-fortress" role="columnheader"><?= e(t('land.cmp_col_a')) ?></div>
                <div role="columnheader"><?= e(t('land.cmp_col_b')) ?></div>
                <div role="columnheader"><?= e(t('land.cmp_col_c')) ?></div>
                <div role="columnheader"><?= e(t('land.cmp_col_d')) ?></div>
            </div>
            <?php foreach ($compare as [$row, $a, $b, $c, $d]): ?>
                <div class="compare-row" role="row">
                    <div role="rowheader"><?= e(t('land.cmp_' . $row . '_l')) ?></div>
                    <div class="col-fortress" role="cell">
                        <span class="mark <?= e($markClass($a)) ?>" aria-hidden="true"><?= e($markGlyph($a)) ?></span>
                        <?= e(t('land.cmp_' . $row . '_a')) ?>
                    </div>
                    <div role="cell">
                        <span class="mark <?= e($markClass($b)) ?>" aria-hidden="true"><?= e($markGlyph($b)) ?></span>
                        <?= e(t('land.cmp_' . $row . '_b')) ?>
                    </div>
                    <div role="cell">
                        <span class="mark <?= e($markClass($c)) ?>" aria-hidden="true"><?= e($markGlyph($c)) ?></span>
                        <?= e(t('land.cmp_' . $row . '_c')) ?>
                    </div>
                    <div role="cell">
                        <span class="mark <?= e($markClass($d)) ?>" aria-hidden="true"><?= e($markGlyph($d)) ?></span>
                        <?= e(t('land.cmp_' . $row . '_d')) ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <p class="compare-note"><?= e(t('land.cmp_note')) ?></p>
    </div>
</section>

<section class="section" id="generation">
    <div class="container">
        <div class="section-head">
            <p class="eyebrow"><?= e(t('land.gen_eyebrow')) ?></p>
            <h2><?= e(t('land.gen_h')) ?></h2>
            <p class="section-lead"><?= e(t('land.gen_lead')) ?></p>
        </div>
        <div class="gen-grid">
            <?php foreach (['1', '2', '3'] as $item): ?>
                <article class="gen-item">
                    <span class="gen-num" aria-hidden="true"><?= e($item) ?></span>
                    <h3><?= e(t('land.gen_' . $item . '_t')) ?></h3>
                    <p><?= e(t('land.gen_' . $item . '_b')) ?></p>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section section-alt" id="security">
    <div class="container">
        <div class="section-head">
            <p class="eyebrow"><?= e(t('land.sec_eyebrow')) ?></p>
            <h2><?= e(t('land.sec_h')) ?></h2>
        </div>
        <div class="sec-grid">
            <?php foreach (['1', '2', '3', '4'] as $index => $item): ?>
                <article class="sec-card">
                    <span class="sec-num" aria-hidden="true"><?= e(str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT)) ?></span>
                    <h3><?= e(t('land.sec_' . $item . '_t')) ?></h3>
                    <p><?= e(t('land.sec_' . $item . '_b')) ?></p>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section" id="souverainete">
    <div class="container">
        <div class="section-head">
            <p class="eyebrow"><?= e(t('land.eu_eyebrow')) ?></p>
            <h2><?= e(t('land.eu_h')) ?></h2>
        </div>
        <div class="sov-row">
            <?php foreach (['1', '2', '3'] as $item): ?>
                <article class="sov-item">
                    <span class="sov-tag">FR</span>
                    <h3><?= e(t('land.eu_' . $item . '_t')) ?></h3>
                    <p><?= e(t('land.eu_' . $item . '_b')) ?></p>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section section-alt" id="modules">
    <div class="container">
        <div class="section-head">
            <p class="eyebrow"><?= e(t('land.mod_eyebrow')) ?></p>
            <h2><?= e(t('land.mod_h')) ?></h2>
        </div>
        <div class="mod-grid">
            <article class="mod-card">
                <div class="mod-visual" aria-hidden="true">
                    <div class="mod-row"><span class="mod-pill on">AI</span><span class="sk blue w70"></span></div>
                    <div class="mod-row"><span class="sk w40"></span><span class="sk w85"></span></div>
                    <div class="sk w85"></div>
                    <div class="sk w55"></div>
                    <div class="mod-row"><span class="mod-pill">draft</span><span class="sk dark w40"></span></div>
                </div>
                <div class="mod-body">
                    <h3><?= e(t('land.mod_ai_t')) ?></h3>
                    <p><?= e(t('land.mod_ai_b')) ?></p>
                </div>
            </article>

            <article class="mod-card">
                <div class="mod-visual" aria-hidden="true">
                    <div class="mod-file">
                        <span><b># <?= e(t('land.mod_llms_file')) ?></b></span>
                        <span>- [About](/about)</span>
                        <span>- [Blog](/blog) <i>· 12</i></span>
                        <span><b>## <?= e(t('land.mod_llms_section')) ?></b></span>
                    </div>
                    <div class="mod-row"><span class="mod-pill on">llms.txt</span><span class="sk w40"></span></div>
                </div>
                <div class="mod-body">
                    <h3><?= e(t('land.mod_llms_t')) ?></h3>
                    <p><?= e(t('land.mod_llms_b')) ?></p>
                </div>
            </article>

            <article class="mod-card">
                <div class="mod-visual" aria-hidden="true">
                    <div class="mod-rec">
                        <span class="mod-rec-dot rec">● 00:42</span>
                        <span class="mod-rec-lines">
                            <span class="sk w85"></span>
                            <span class="sk w55"></span>
                        </span>
                    </div>
                    <div class="mod-row"><span class="mod-pill">video</span><span class="sk w40"></span></div>
                    <div class="sk line"></div>
                    <div class="mod-row"><span class="mod-pill on">podcast</span><span class="sk w55"></span></div>
                </div>
                <div class="mod-body">
                    <h3><?= e(t('land.mod_live_t')) ?></h3>
                    <p><?= e(t('land.mod_live_b')) ?></p>
                </div>
            </article>
        </div>
    </div>
</section>

<section class="section" id="themes">
    <div class="container">
        <div class="section-head">
            <p class="eyebrow"><?= e(t('land.th_eyebrow')) ?></p>
            <h2><?= e(t('land.th_h')) ?></h2>
            <p class="section-lead"><?= e(t('land.th_lead')) ?></p>
        </div>

        <div class="theme-showcase">
            <?php
            /* Card copy lives in the language files, one triple per theme, so a
               theme can be added without touching the markup. */
            $cards = [
                'aurora' => ['land.th_a_t', 'land.th_a_b', 'land.th_a_tag'],
                'editorial' => ['land.th_e_t', 'land.th_e_b', 'land.th_e_tag'],
                'studio' => ['land.th_s_t', 'land.th_s_b', 'land.th_s_tag'],
                'photo' => ['land.th_p_t', 'land.th_p_b', 'land.th_p_tag'],
                'fortress' => ['land.th_f_t', 'land.th_f_b', 'land.th_f_tag'],
                'slate' => ['land.th_l_t', 'land.th_l_b', 'land.th_l_tag'],
            ];
            ?>
            <?php foreach ($cards as $themeName => [$titleKey, $bodyKey, $tagKey]): ?>
                <?php if (!\Fortress\Core\Theme::exists($themeName)) { continue; } ?>
                <article class="tp">
                    <?php $theme = $themeName; include FORTRESS_APP . '/views/site/_theme-preview.php'; ?>
                    <div class="tp-info">
                        <div class="tp-head">
                            <h3><?= e(t($titleKey)) ?></h3>
                            <span class="tp-chip"><?= e(t($tagKey)) ?></span>
                        </div>
                        <p><?= e(t($bodyKey)) ?></p>
                        <div class="tp-actions">
                            <button type="button" class="tp-btn" data-demo-shot="<?= e($themeName) ?>"><?= e(t('land.th_shot')) ?></button>
                            <button type="button" class="tp-btn tp-btn-ghost" data-demo-try="<?= e($themeName) ?>"><?= e(t('land.th_try')) ?></button>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>

        <p class="tp-note">
            <span class="tp-tints">
                <i class="t-azure" title="Azure"></i>
                <i class="t-ink" title="Ink"></i>
                <i class="t-emerald" title="Emerald"></i>
                <i class="t-violet" title="Violet"></i>
            </span>
            <span><?= e(t('land.th_note')) ?></span>
            <a href="<?= e(url('/themes')) ?>"><?= e(t('land.th_all')) ?> ↗</a>
        </p>
    </div>
</section>

<?php if ($demoTabs !== []): ?>
<dialog class="demo-dialog" data-demo-dialog aria-labelledby="demo-dialog-title">
    <div class="demo-dialog-inner">
        <div class="demo-dialog-head">
            <h2 id="demo-dialog-title"><?= e(t('land.th_demo_h')) ?></h2>
            <button type="button" class="demo-dialog-close" data-demo-close>
                <span aria-hidden="true">✕</span> <?= e(t('land.th_close')) ?>
            </button>
        </div>
        <?php $shellId = 'theme-demo-lightbox'; $lazy = true; $active = $demoTabs[0]['name']; ?>
        <?php include FORTRESS_APP . '/views/site/_theme-demo.php'; ?>
    </div>
</dialog>
<?php endif; ?>

<section class="section section-alt" id="i18n">
    <div class="container">
        <div class="section-head">
            <p class="eyebrow"><?= e(t('land.i18n_eyebrow')) ?></p>
            <h2><?= e(t('land.i18n_h')) ?></h2>
        </div>
        <div class="locale-row">
            <?php foreach (\Fortress\Core\Settings::enabledLocales() as $code): ?>
                <a href="<?= e($languageLinks[$code] ?? url('/' . $code)) ?>" hreflang="<?= e($code) ?>" lang="<?= e($code) ?>">
                    <span class="locale-code"><?= e(strtoupper($code)) ?></span>
                    <strong><?= e(\Fortress\Core\I18n::nativeName($code)) ?></strong>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section" id="install">
    <div class="container">
        <div class="section-head">
            <p class="eyebrow"><?= e(t('land.inst_eyebrow')) ?></p>
            <h2><?= e(t('land.inst_h')) ?></h2>
            <p class="section-lead"><?= e(t('land.inst_lead')) ?></p>
        </div>

        <div class="inst">
            <ol class="inst-steps">
                <?php foreach (['1', '2', '3', '4', '5', '6'] as $step): ?>
                    <li class="inst-step">
                        <span class="inst-num" aria-hidden="true"><?= e(str_pad($step, 2, '0', STR_PAD_LEFT)) ?></span>
                        <div class="inst-body">
                            <h3><?= e(t('land.inst_' . $step . '_t')) ?></h3>
                            <p><?= e(t('land.inst_' . $step . '_b')) ?></p>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ol>

            <aside class="inst-card">
                <p class="inst-card-title"><?= e(t('land.inst_req_t')) ?></p>
                <ul class="inst-req">
                    <?php foreach (['1', '2', '3', '4'] as $req): ?>
                        <li><?= e(t('land.inst_r' . $req)) ?></li>
                    <?php endforeach; ?>
                </ul>
                <pre class="inst-code"><code>chown -R www-data:www-data storage
chmod 750 storage storage/*/
chmod 640 storage/config.php storage/app.db</code></pre>
                <p class="inst-note"><?= e(t('land.inst_note')) ?></p>
                <a class="btn btn-secondary btn-sm" href="<?= e($downloadPageUrl) ?>"><?= e(t('download.versions_t')) ?> · <?= e($archiveSize) ?></a>
            </aside>
        </div>
    </div>
</section>

<section class="cta-band">
    <div class="container cta-inner">
        <div>
            <h2><?= e(t('land.cta_h')) ?></h2>
            <p><?= e(t('land.cta_b')) ?></p>
        </div>
        <div class="cta-actions">
            <a class="btn btn-accent btn-lg" href="<?= e($downloadUrl) ?>"><?= e(t('land.cta_download')) ?></a>
            <a class="btn btn-secondary btn-lg" href="<?= e($adminDemoUrl) ?>"><?= e(t('land.cta_admin')) ?></a>
        </div>
        <p class="cta-meta">
            <?= e((string) $archiveName) ?> · <?= e($archiveSize) ?> · v<?= e(FORTRESS_VERSION) ?>
            <a class="cta-meta-link" href="<?= e($downloadPageUrl) ?>"><?= e(t('land.cta_versions')) ?> →</a>
        </p>
    </div>
</section>
