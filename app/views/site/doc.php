<?php
/**
 * One documentation chapter, at /documentation/{slug}. Same Markdown, no table
 * of contents: the reader arrived from the index and wants the page.
 *
 * @var string $title
 * @var string $lead
 * @var string $html
 * @var int $words
 * @var string $slug
 */
?>
<header class="page-hero">
    <div class="container">
        <p class="eyebrow"><a href="<?= e(url('/documentation')) ?>">← <?= e(t('docs.title')) ?></a></p>
        <h1><?= e($title) ?></h1>
        <p class="section-lead"><?= e($lead) ?></p>
        <p class="docs-meta"><?= e(t('docs.minutes', [':minutes' => (string) max(1, (int) ceil($words / 200))])) ?></p>
    </div>
</header>

<div class="container section">
    <article class="prose docs-chapter-standalone">
        <?= $html ?>
    </article>
</div>
