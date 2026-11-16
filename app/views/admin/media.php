<?php
/**
 * The media library: one card per file, with the three things an editor actually
 * needs — what it looks like, what it is called, and its alt text. Upload is a
 * styled label over the hidden native input, so the browser's "Choose File"
 * never appears.
 *
 * @var array{items: list<array<string, mixed>>, total: int, page: int, pages: int} $result
 * @var int $maxMb
 * @var int $videoMaxMb
 */
$totalBytes = 0;
foreach ($result['items'] as $row) {
    $totalBytes += (int) $row['size'];
}
/* The panel demo runs the real view on a read-only database: the controls stay
   visible (that is the point of a demo) but inert, and a note says why. */
$demo = \Fortress\Core\Demo::enabled();
$ro = $demo ? ' disabled' : '';
$kinds = [
    'image' => t('admin.media.kind_image'),
    'video' => t('admin.media.kind_video'),
    'document' => t('admin.media.kind_document'),
];
?>
<div class="page-head">
    <div>
        <p class="eyebrow"><?= e(t('admin.media.eyebrow')) ?></p>
        <h2><?= e(t('admin.media.heading')) ?></h2>
        <p class="muted">
            <?= e(t('admin.media.total', [':count' => (string) $result['total']])) ?>
            · <?= e(human_size($totalBytes)) ?> <?= e(t('admin.media.on_page')) ?>
        </p>
    </div>
</div>

<section class="card upload-card">
    <div class="upload-head">
        <h3 class="card-title"><?= e(t('admin.media.upload')) ?></h3>
        <span class="badge badge-neutral"><?= e(t('admin.media.limits_short', [':image' => (string) $maxMb, ':video' => (string) $videoMaxMb])) ?></span>
    </div>

    <form method="post" action="<?= e(url('/admin/media/upload')) ?>" enctype="multipart/form-data" class="upload-form">
        <?= csrf_field() ?>
        <label class="file-picker" for="file">
            <span class="file-picker-button"><?= e(t('admin.media.choose')) ?></span>
            <span class="file-picker-name" data-file-name><?= e(t('admin.media.no_file')) ?></span>
            <input type="file" id="file" name="file" required<?= $ro ?>
                   accept=".jpg,.jpeg,.png,.webp,.gif,.pdf,.mp4,.webm,image/jpeg,image/png,image/webp,image/gif,application/pdf,video/mp4,video/webm"
                   data-file-input
                   data-file-max="<?= (int) $maxMb ?>"
                   data-video-max="<?= (int) $videoMaxMb ?>"
                   data-file-too-big="<?= e(t('admin.media.too_big_client')) ?>">
        </label>
        <button type="submit" class="btn btn-primary"<?= $ro ?>><?= e(t('admin.media.upload_button')) ?></button>
    </form>

    <div class="upload-notes">
        <?php if ($demo): ?><p class="hint hint-strong"><?= e(t('admin.demo.readonly_hint')) ?></p><?php endif; ?>
        <p class="hint"><?= e(t('admin.media.upload_hint', [':max' => (string) $maxMb, ':video' => (string) $videoMaxMb])) ?></p>
        <p class="hint hint-strong"><?= e(t('admin.media.compression_note')) ?></p>
        <p class="hint"><?= e(t('admin.media.security_hint')) ?></p>
    </div>
</section>

<?php if ($result['items'] === []): ?>
    <section class="card empty-state">
        <p class="empty-icon" aria-hidden="true">▣</p>
        <h3><?= e(t('admin.media.empty')) ?></h3>
        <p class="muted"><?= e(t('admin.media.empty_hint')) ?></p>
    </section>
<?php else: ?>
    <div class="media-grid">
        <?php foreach ($result['items'] as $item): ?>
            <?php
            $id = (int) $item['id'];
            $mime = (string) $item['mime'];
            $kind = \Fortress\Core\Media::kind($mime);
            $url = \Fortress\Core\Media::url($item);
            $ext = strtoupper((string) pathinfo((string) $item['filename'], PATHINFO_EXTENSION));
            ?>
            <article class="media-card media-card-<?= e($kind) ?>">
                <a class="media-preview" href="<?= e($url) ?>" target="_blank" rel="noopener">
                    <?php if ($kind === 'image'): ?>
                        <img src="<?= e($url) ?>" alt="<?= e((string) ($item['alt'] ?: $item['original_name'])) ?>" loading="lazy" width="320" height="200">
                    <?php elseif ($kind === 'video'): ?>
                        <video src="<?= e($url) ?>#t=0.4" preload="metadata" muted playsinline aria-hidden="true"></video>
                        <span class="media-play" aria-hidden="true">
                            <svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor"><path d="M8 5.5v13l11-6.5z"/></svg>
                        </span>
                    <?php else: ?>
                        <span class="media-file" aria-hidden="true"><span class="media-ext"><?= e($ext) ?></span></span>
                    <?php endif; ?>
                    <span class="media-kind"><?= e($kinds[$kind]) ?></span>
                </a>

                <div class="media-meta">
                    <strong class="media-name" title="<?= e((string) $item['original_name']) ?>"><?= e((string) $item['original_name']) ?></strong>
                    <span class="media-facts">
                        <?= e($ext) ?>
                        · <?= e(human_size((int) $item['size'])) ?>
                        <?php if ($kind === 'image' && !empty($item['width'])): ?>· <?= (int) $item['width'] ?>×<?= (int) $item['height'] ?><?php endif; ?>
                    </span>
                </div>

                <form method="post" action="<?= e(url('/admin/media/' . $id . '/alt')) ?>" class="media-alt">
                    <?= csrf_field() ?>
                    <label class="media-alt-label" for="alt-<?= $id ?>"><?= e(t('admin.media.alt')) ?></label>
                    <div class="media-alt-row">
                        <input type="text" id="alt-<?= $id ?>" name="alt" value="<?= e((string) $item['alt']) ?>" maxlength="500" placeholder="<?= e(t('admin.media.alt_placeholder')) ?>"<?= $ro ?>>
                        <button type="submit" class="icon-btn" title="<?= e(t('common.save')) ?>" aria-label="<?= e(t('common.save')) ?>"<?= $ro ?>>
                            <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m4.5 12.5 5 5 10-11"/></svg>
                        </button>
                    </div>
                </form>

                <div class="media-actions">
                    <button type="button" class="icon-btn" data-copy="<?= e($url) ?>" data-copied-label="<?= e(t('common.copied')) ?>" title="<?= e(t('common.copy')) ?>" aria-label="<?= e(t('common.copy')) ?>">
                        <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="9" y="9" width="11" height="11" rx="1.5"/><path d="M15 9V5.5A1.5 1.5 0 0 0 13.5 4h-9A1.5 1.5 0 0 0 3 5.5v9A1.5 1.5 0 0 0 4.5 16H8"/></svg>
                    </button>
                    <a class="icon-btn" href="<?= e($url) ?>" target="_blank" rel="noopener" title="<?= e(t('admin.media.open')) ?>" aria-label="<?= e(t('admin.media.open')) ?>">
                        <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 4h6v6"/><path d="M20 4 11 13"/><path d="M18 14v4.5A1.5 1.5 0 0 1 16.5 20h-11A1.5 1.5 0 0 1 4 18.5v-11A1.5 1.5 0 0 1 5.5 6H10"/></svg>
                    </a>
                    <form method="post" action="<?= e(url('/admin/media/' . $id . '/delete')) ?>" data-confirm="<?= e(t('admin.media.confirm_delete')) ?>" class="media-delete">
                        <?= csrf_field() ?>
                        <button type="submit" class="icon-btn icon-btn-danger" title="<?= e(t('common.delete')) ?>" aria-label="<?= e(t('common.delete')) ?>"<?= $ro ?>>
                            <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 7h16"/><path d="M9.5 7V5.2A1.2 1.2 0 0 1 10.7 4h2.6a1.2 1.2 0 0 1 1.2 1.2V7"/><path d="M6.5 7l.8 12a1.5 1.5 0 0 0 1.5 1.4h5.4a1.5 1.5 0 0 0 1.5-1.4l.8-12"/><path d="M10.5 10.5v6M13.5 10.5v6"/></svg>
                        </button>
                    </form>
                </div>
            </article>
        <?php endforeach; ?>
    </div>

    <?php if ($result['pages'] > 1): ?>
        <nav class="pagination" aria-label="<?= e(t('common.pagination')) ?>">
            <?php if ($result['page'] > 1): ?>
                <a class="btn btn-ghost btn-sm" href="<?= e(url('/admin/media?page=' . ($result['page'] - 1))) ?>" rel="prev">← <?= e(t('common.previous')) ?></a>
            <?php endif; ?>
            <span class="muted small"><?= e(t('common.page_of', [':page' => (string) $result['page'], ':pages' => (string) $result['pages']])) ?></span>
            <?php if ($result['page'] < $result['pages']): ?>
                <a class="btn btn-ghost btn-sm" href="<?= e(url('/admin/media?page=' . ($result['page'] + 1))) ?>" rel="next"><?= e(t('common.next')) ?> →</a>
            <?php endif; ?>
        </nav>
    <?php endif; ?>
<?php endif; ?>
