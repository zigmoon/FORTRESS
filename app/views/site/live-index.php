<?php
/** @var array{items: list<array<string, mixed>>, page: int, pages: int} $result */
?>
<header class="page-hero">
    <div class="container">
        <p class="eyebrow"><?= e(t('live.eyebrow')) ?></p>
        <h1><?= e(t('live.public_title')) ?></h1>
        <p class="section-lead"><?= e(t('live.public_lead')) ?></p>
    </div>
</header>

<div class="container section">
    <?php if ($result['items'] === []): ?>
        <div class="empty-state card">
            <p class="empty-icon" aria-hidden="true">◉</p>
            <h2><?= e(t('live.empty')) ?></h2>
            <p class="muted"><?= e(t('live.empty_hint')) ?></p>
        </div>
    <?php else: ?>
        <div class="live-grid">
            <?php foreach ($result['items'] as $session): ?>
                <?php $duration = (int) $session['duration_seconds']; ?>
                <article class="live-card">
                    <a class="live-card-media" href="<?= e(\Fortress\Core\Live::url($session)) ?>">
                        <span class="live-badge"><?= e(t('admin.live.kind_' . (string) $session['kind'])) ?></span>
                        <?php if ($session['kind'] === 'video'): ?>
                            <video src="<?= e(\Fortress\Core\Live::mediaUrl($session)) ?>#t=0.5" preload="metadata" muted playsinline aria-hidden="true"></video>
                        <?php else: ?>
                            <span class="live-audio-mark" aria-hidden="true">♪</span>
                        <?php endif; ?>
                        <?php if ($duration > 0): ?>
                            <span class="live-duration"><?= e(sprintf('%d:%02d', intdiv($duration, 60), $duration % 60)) ?></span>
                        <?php endif; ?>
                    </a>
                    <div class="live-card-body">
                        <h2><a href="<?= e(\Fortress\Core\Live::url($session)) ?>"><?= e((string) $session['title']) ?></a></h2>
                        <p class="post-meta"><?= e(\Fortress\Core\I18n::date((string) ($session['published_at'] ?? $session['created_at']))) ?></p>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
