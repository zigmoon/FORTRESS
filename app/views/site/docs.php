<?php
/**
 * Documentation index. The chapters are the Markdown files shipped in docs/,
 * rendered with the same escaping Markdown engine the CMS uses for articles —
 * so what you read here is literally the file inside the archive.
 *
 * @var list<array{file: string, slug: string, title: string, summary: string, html: string, words: int}> $documents
 */
?>
<header class="page-hero">
    <div class="container">
        <p class="eyebrow"><?= e(t('docs.eyebrow')) ?></p>
        <h1><?= e(t('docs.title')) ?></h1>
        <p class="section-lead"><?= e(t('docs.lead')) ?></p>
    </div>
</header>

<div class="container section">
    <div class="docs-layout">
        <nav class="docs-toc" aria-label="<?= e(t('docs.toc')) ?>">
            <p class="docs-toc-title"><?= e(t('docs.toc')) ?></p>
            <ol>
                <?php foreach ($documents as $document): ?>
                    <li>
                        <a href="#doc-<?= e($document['slug']) ?>"><?= e($document['title']) ?></a>
                        <span class="docs-words"><?= e(t('docs.minutes', [':minutes' => (string) max(1, (int) ceil($document['words'] / 200))])) ?></span>
                    </li>
                <?php endforeach; ?>
            </ol>
        </nav>

        <div class="docs-body">
            <?php foreach ($documents as $document): ?>
                <article class="docs-chapter" id="doc-<?= e($document['slug']) ?>">
                    <header class="docs-chapter-head">
                        <p class="eyebrow"><?= e($document['file']) ?></p>
                        <h2><a href="<?= e(url('/documentation/' . $document['slug'])) ?>"><?= e($document['title']) ?><span class="docs-anchor" aria-hidden="true">#</span></a></h2>
                        <p class="docs-summary"><?= e($document['summary']) ?></p>
                    </header>
                    <div class="prose">
                        <?= $document['html'] ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</div>
