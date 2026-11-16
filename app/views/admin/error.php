<?php
/** @var int $status */
/** @var string $message */
?>
<div class="card error-card">
    <p class="eyebrow">HTTP <?= (int) $status ?></p>
    <h2><?= e(\Fortress\Core\HttpException::reason((int) $status)) ?></h2>
    <p class="muted"><?= e($message) ?></p>
    <div class="page-actions">
        <a class="btn btn-primary" href="<?= e(url('/admin')) ?>"><?= e(t('admin.nav.dashboard')) ?></a>
        <a class="btn btn-secondary" href="<?= e(url('/')) ?>"><?= e(t('nav.back_to_site')) ?></a>
    </div>
</div>
