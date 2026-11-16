<?php
/** @var int $status */
/** @var string $message */
?>
<section class="page-hero">
    <div class="container">
        <p class="eyebrow">HTTP <?= (int) $status ?></p>
        <h1><?= e(\Fortress\Core\HttpException::reason((int) $status)) ?></h1>
        <p class="section-lead"><?= e($message !== '' ? $message : t('error.generic')) ?></p>
        <div class="hero-actions">
            <a class="btn btn-primary" href="<?= e(url('/')) ?>"><?= e(t('error.back_home')) ?></a>
            <a class="btn btn-secondary" href="<?= e(url('/blog')) ?>"><?= e(t('nav.blog')) ?></a>
        </div>
    </div>
</section>
