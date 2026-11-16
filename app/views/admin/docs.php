<?php
/** @var list<array{title: string, html: string}> $sections */
?>
<div class="page-head">
    <div>
        <p class="eyebrow"><?= e(t('admin.docs.eyebrow')) ?></p>
        <h2><?= e(t('admin.docs.heading')) ?></h2>
        <p class="muted"><?= e(t('admin.docs.lead')) ?></p>
    </div>
</div>

<?php if ($sections === []): ?>
    <div class="alert alert-warning"><?= e(t('admin.docs.missing')) ?></div>
<?php endif; ?>

<?php foreach ($sections as $section): ?>
    <section class="card doc-section">
        <h2><?= e($section['title']) ?></h2>
        <div class="prose"><?= $section['html'] ?></div>
    </section>
<?php endforeach; ?>
