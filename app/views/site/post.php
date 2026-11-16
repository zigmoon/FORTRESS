<?php
/** @var array<string, mixed> $contentItem */
/** @var array<string, mixed> $translation */
/** @var array<string, mixed>|null $featured */
/** @var string $authorName */
/** @var int $readingTime */
/** @var list<array<string, mixed>> $liveSessions */
$title = (string) ($translation['title'] ?? '');
$excerpt = (string) ($translation['excerpt'] ?? '');
$body = (string) ($translation['body_html'] ?? '');
$publishedAt = (string) ($contentItem['published_at'] ?? $contentItem['created_at'] ?? '');
$liveSessions = $liveSessions ?? [];
$aiMarked = \Fortress\Core\Content::aiDisclosed($contentItem);
$aiMode = \Fortress\Core\Settings::get('ai_disclosure', 'badge');
?>
<article class="content-article">
    <div class="container article-inner">
        <header class="article-head">
            <p class="eyebrow"><a href="<?= e(url('/blog')) ?>">← <?= e(t('blog.title')) ?></a></p>
            <h1><?= e($title) ?></h1>
            <?php if ($excerpt !== ''): ?><p class="article-lead"><?= e($excerpt) ?></p><?php endif; ?>
            <p class="article-meta">
                <time datetime="<?= e($publishedAt) ?>"><?= e(\Fortress\Core\I18n::date($publishedAt)) ?></time>
                <span>·</span>
                <span><?= e(t('content.reading_time', [':minutes' => (string) $readingTime])) ?></span>
                <?php if ($authorName !== ''): ?><span>·</span><span><?= e(t('content.by', [':name' => $authorName])) ?></span><?php endif; ?>
                <?php if ($aiMarked): ?>
                    <span>·</span>
                    <span class="ai-mark" title="<?= e(t('ai.badge_title')) ?>"><span aria-hidden="true">✦</span> <?= e(t('ai.badge')) ?></span>
                <?php endif; ?>
            </p>
        </header>
        <?php if ($featured !== null): ?>
            <figure class="article-cover">
                <img src="<?= e(\Fortress\Core\Media::url($featured)) ?>" alt="<?= e((string) ($featured['alt'] ?: $title)) ?>" width="1200" height="675" fetchpriority="high">
            </figure>
        <?php endif; ?>
        <div class="prose article-body">
            <?= $body ?>
        </div>
        <?php if ($aiMarked && $aiMode === 'full'): ?>
            <aside class="ai-note">
                <p class="ai-note-title"><span class="ai-star" aria-hidden="true">✦</span> <?= e(t('ai.note_title')) ?></p>
                <p><?= e(t('ai.note_body')) ?></p>
                <p class="small"><a href="<?= e(url('/ai')) ?>"><?= e(t('ai.footer_link')) ?></a></p>
            </aside>
        <?php endif; ?>
        <?php if ($liveSessions !== []): ?>
            <?php foreach ($liveSessions as $session): ?>
                <aside class="live-embed">
                    <p class="eyebrow"><?= e($session['kind'] === 'video' ? t('live.video_label') : t('live.audio_label')) ?></p>
                    <?php if ($session['kind'] === 'video'): ?>
                        <video controls preload="metadata" playsinline src="<?= e(\Fortress\Core\Live::mediaUrl($session)) ?>"></video>
                    <?php else: ?>
                        <audio controls preload="metadata" src="<?= e(\Fortress\Core\Live::mediaUrl($session)) ?>"></audio>
                    <?php endif; ?>
                    <p class="small"><a href="<?= e(\Fortress\Core\Live::url($session)) ?>"><?= e((string) $session['title']) ?></a></p>
                </aside>
            <?php endforeach; ?>
        <?php endif; ?>
        <footer class="article-foot">
            <a class="btn btn-secondary" href="<?= e(url('/blog')) ?>">← <?= e(t('blog.back_to_blog')) ?></a>
        </footer>
    </div>
</article>
