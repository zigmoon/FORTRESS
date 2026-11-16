<?php
/** @var string $pluginBody */
/** @var string $pluginName */
/** @var string $pluginTitle */
?>
<div class="page-head">
    <div>
        <p class="eyebrow"><a href="<?= e(url('/admin/plugins')) ?>">← <?= e(t('admin.plugins.back')) ?></a></p>
        <h2><?= e($pluginTitle) ?></h2>
        <p class="muted small"><code><?= e($pluginName) ?></code></p>
    </div>
</div>
<section class="card plugin-page">
    <?= $pluginBody ?>
</section>
