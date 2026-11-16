<?php
/**
 * The miniature of one theme, drawn in HTML and CSS rather than screenshotted.
 * A preview has to look like the theme at 300px wide, so each one keeps only what
 * makes it recognisable: its ground, its rules, its type scale, its grid.
 *
 * @var string $theme
 */
$view = 'tp-view';
?>
<div class="tp-frame<?= in_array($theme, ['photo', 'slate'], true) ? ' is-dark' : '' ?>">
    <div class="tp-bar" aria-hidden="true"><i></i><i></i><i></i><b><?= e($theme) ?></b></div>
    <div class="<?= e($view) ?>" aria-hidden="true">
        <?php if ($theme === 'aurora'): ?>
            <div class="tp-nav"><span class="tp-mark"></span><span class="tp-links"><i></i><i></i><i></i></span></div>
            <div class="tp-canvas tp-aurora">
                <p class="tp-kicker"><?= e(t('blog.eyebrow')) ?></p>
                <p class="tp-title"><?= e(t('blog.title')) ?></p>
                <p class="tp-lead"><?= e(t('blog.lead')) ?></p>
                <ul>
                    <li><em>01</em><span><?= e(t('land.th_demo_1')) ?></span></li>
                    <li><em>02</em><span><?= e(t('land.th_demo_2')) ?></span></li>
                    <li><em>03</em><span><?= e(t('land.th_demo_3')) ?></span></li>
                </ul>
            </div>
        <?php elseif ($theme === 'editorial'): ?>
            <div class="tp-nav tp-nav-heavy"><span class="tp-mark"></span><span class="tp-links"><i></i><i></i><i></i></span></div>
            <div class="tp-canvas tp-editorial">
                <p class="tp-title"><?= e(t('land.th_demo_1')) ?></p>
                <p class="tp-meta"><?= e(t('land.th_demo_meta')) ?></p>
                <p class="tp-lede"><?= e(t('land.th_demo_lede')) ?></p>
                <p class="tp-drop"><?= e(t('land.th_demo_para')) ?></p>
            </div>
        <?php elseif ($theme === 'studio'): ?>
            <div class="tp-nav tp-nav-sticky"><span class="tp-mark"></span><span class="tp-links"><i></i><i></i><i></i></span></div>
            <div class="tp-canvas tp-studio">
                <div class="tp-tile tp-tile-hero">
                    <span class="tp-tag"><?= e(t('land.th_demo_feat')) ?></span>
                    <b><?= e(t('land.th_demo_2')) ?></b>
                </div>
                <div class="tp-tile"><span class="tp-sk w80"></span><span class="tp-sk w55"></span></div>
                <div class="tp-tile"><span class="tp-sk dark w70"></span><span class="tp-sk w45"></span></div>
                <div class="tp-tile tp-tile-wide"><span class="tp-sk w85"></span><span class="tp-sk w60"></span></div>
            </div>
        <?php elseif ($theme === 'photo'): ?>
            <div class="tp-nav tp-nav-dark"><span class="tp-mark"></span><span class="tp-links"><i></i><i></i><i></i></span></div>
            <div class="tp-canvas tp-photo">
                <span class="tp-ph-frame"></span>
                <span class="tp-ph-caption"><?= e(t('land.th_demo_meta')) ?></span>
                <div class="tp-ph-row">
                    <span class="tp-ph-half"></span>
                    <span class="tp-ph-half"></span>
                </div>
            </div>
        <?php elseif ($theme === 'fortress'): ?>
            <div class="tp-nav"><span class="tp-mark"></span><span class="tp-links"><i></i><i></i><i></i></span></div>
            <div class="tp-canvas tp-fortress">
                <p class="tp-kicker"><?= e(t('land.th_demo_meta')) ?></p>
                <p class="tp-title"><?= e(t('blog.title')) ?></p>
                <div class="tp-fs-rule"></div>
                <div class="tp-fs-row"><em>01</em><span><?= e(t('land.th_demo_1')) ?></span></div>
                <div class="tp-fs-row"><em>02</em><span><?= e(t('land.th_demo_2')) ?></span></div>
            </div>
        <?php else: ?>
            <div class="tp-nav tp-nav-dark"><span class="tp-mark"></span><span class="tp-links"><i></i><i></i><i></i></span></div>
            <div class="tp-canvas tp-slate">
                <div class="tp-sl-row"><span class="tp-sk dark w80"></span><em>read</em></div>
                <div class="tp-sl-row"><span class="tp-sk w70"></span><em>read</em></div>
                <div class="tp-sl-row"><span class="tp-sk w85"></span><em>read</em></div>
                <div class="tp-sl-row"><span class="tp-sk w60"></span><em>read</em></div>
            </div>
        <?php endif; ?>
    </div>
</div>
