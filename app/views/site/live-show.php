<?php
/** @var array<string, mixed> $session */
/** @var array<string, mixed>|null $content */
$duration = (int) $session['duration_seconds'];
$isVideo = $session['kind'] === 'video';
$isDraft = $session['status'] !== 'published';
?>
<article class="content-article live-article">
    <div class="container article-inner">
        <header class="article-head">
            <p class="eyebrow">
                <a href="<?= e(url('/live')) ?>">← <?= e(t('live.public_title')) ?></a>
                · <?= e(t('admin.live.kind_' . (string) $session['kind'])) ?>
            </p>
            <h1><?= e((string) $session['title']) ?></h1>
            <p class="article-meta">
                <span><?= e(\Fortress\Core\I18n::date((string) ($session['published_at'] ?? $session['created_at']))) ?></span>
                <?php if ($duration > 0): ?>
                    <span>·</span><span><?= e(sprintf('%d:%02d', intdiv($duration, 60), $duration % 60)) ?></span>
                <?php endif; ?>
                <?php if ($isDraft): ?>
                    <span>·</span><span class="badge badge-warning"><?= e(t('admin.live.preview')) ?></span>
                <?php endif; ?>
            </p>
        </header>

        <div class="live-player">
            <?php if ($isVideo): ?>
                <video controls preload="metadata" playsinline poster="" src="<?= e(\Fortress\Core\Live::mediaUrl($session)) ?>"></video>
            <?php else: ?>
                <div class="podcast-shell">
                    <span class="podcast-art" aria-hidden="true">♪</span>
                    <audio controls preload="metadata" src="<?= e(\Fortress\Core\Live::mediaUrl($session)) ?>"></audio>
                </div>
            <?php endif; ?>
        </div>

        <?php if ($content !== null): ?>
            <?php
            $translation = $content['translation'] ?? [];
            $contentUrl = \Fortress\Core\Content::url($content);
            ?>
            <aside class="live-linked card">
                <p class="eyebrow"><?= e(t('live.read_article')) ?></p>
                <h2><a href="<?= e($contentUrl) ?>"><?= e((string) ($translation['title'] ?? '')) ?></a></h2>
                <?php if (!empty($translation['excerpt'])): ?>
                    <p class="muted"><?= e((string) $translation['excerpt']) ?></p>
                <?php endif; ?>
                <a class="btn btn-secondary btn-sm" href="<?= e($contentUrl) ?>"><?= e(t('blog.read_more')) ?> →</a>
            </aside>
        <?php endif; ?>
    </div>
</article>
