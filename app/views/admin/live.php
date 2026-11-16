<?php
/** @var bool $enabled */
/** @var list<string> $kinds */
/** @var array{items: list<array<string, mixed>>, total: int, page: int, pages: int} $result */
/** @var list<array<string, mixed>> $posts */
/** @var int $maxMinutes */
/** @var int $maxMb */
$hasVideo = in_array('video', $kinds, true);
$hasAudio = in_array('audio', $kinds, true);
/* Both caps are shown, plus what they mean in minutes: at ~10 MB/min of video a
   size limit alone would stop the take well before the clock does. */
$primaryKind = $hasVideo ? 'video' : 'audio';
$mbPerMinute = \Fortress\Core\Live::mbPerMinute($primaryKind);
$effectiveMinutes = \Fortress\Core\Live::effectiveMinutes($primaryKind);
?>
<div class="page-head">
    <div>
        <p class="eyebrow"><?= e(t('admin.live.eyebrow')) ?></p>
        <h2><?= e(t('admin.live.heading')) ?></h2>
        <p class="muted"><?= e(t('admin.live.lead')) ?></p>
    </div>
    <div class="page-actions">
        <?php if ($enabled && $kinds !== []): ?>
            <span class="status-pill is-ready"><span class="status-dot" aria-hidden="true"></span><?= e(t('admin.live.state_on')) ?></span>
        <?php endif; ?>
        <a class="btn btn-secondary btn-sm" href="<?= e(url('/admin/settings#live')) ?>"><?= e(t('admin.live.configure')) ?></a>
    </div>
</div>

<?php if (!$enabled): ?>
    <div class="alert alert-warning"><?= e(\Fortress\Core\Demo::enabled() ? t('admin.live.demo_hint') : t('admin.live.disabled_hint')) ?></div>
<?php elseif ($kinds === []): ?>
    <div class="alert alert-warning"><?= e(t('admin.live.no_kind')) ?></div>
<?php else: ?>
    <section class="card studio-card"
             data-studio
             data-start-url="<?= e(url('/admin/live/start')) ?>"
             data-max-minutes="<?= (int) $maxMinutes ?>"<?php include FORTRESS_APP . '/views/admin/_studio-strings.php'; ?>>
        <div class="card-head">
            <h2><?= e(t('admin.live.recorder')) ?></h2>
            <span class="badge badge-neutral"><?= e(t('admin.live.limits', [':minutes' => (string) $maxMinutes, ':mb' => (string) $maxMb])) ?></span>
        </div>

        <div class="studio-grid">
            <div class="studio-stage">
                <video class="studio-preview" data-studio-preview playsinline muted hidden></video>
                <div class="studio-placeholder" data-studio-placeholder>
                    <span class="studio-icon" aria-hidden="true">◉</span>
                    <p><?= e(t('admin.live.permission_hint')) ?></p>
                </div>
                <div class="studio-meter"><span data-studio-level></span></div>
            </div>

            <div class="studio-controls">
                <div class="field">
                    <label for="live-kind"><?= e(t('admin.live.kind')) ?></label>
                    <select id="live-kind" data-studio-kind>
                        <?php if ($hasVideo): ?><option value="video"><?= e(t('admin.live.kind_video')) ?></option><?php endif; ?>
                        <?php if ($hasAudio): ?><option value="audio"><?= e(t('admin.live.kind_audio')) ?></option><?php endif; ?>
                    </select>
                </div>
                <div class="field">
                    <label for="live-title"><?= e(t('admin.live.title_field')) ?></label>
                    <input type="text" id="live-title" data-studio-title maxlength="200" placeholder="<?= e(t('admin.live.title_placeholder')) ?>">
                </div>
                <div class="field">
                    <label for="live-content"><?= e(t('admin.live.attach')) ?></label>
                    <select id="live-content" data-studio-content>
                        <option value="0"><?= e(t('admin.live.attach_none')) ?></option>
                        <?php foreach ($posts as $post): ?>
                            <option value="<?= (int) $post['id'] ?>"><?= e((string) $post['title']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="studio-timer" data-studio-timer>00:00</div>

                <div class="studio-buttons">
                    <button type="button" class="btn btn-primary" data-studio-start><?= e(t('admin.live.start')) ?></button>
                    <button type="button" class="btn btn-danger" data-studio-stop hidden><?= e(t('admin.live.stop')) ?></button>
                </div>
                <label class="check">
                    <input type="checkbox" data-studio-publish>
                    <span><?= e(t('admin.live.publish_now')) ?></span>
                </label>
                <p class="hint" data-studio-status aria-live="polite"></p>
                <p class="hint"><?= e(t('admin.live.limit_hint', [
                    ':mb' => (string) $mbPerMinute,
                    ':minutes' => (string) $effectiveMinutes,
                    ':max_mb' => (string) $maxMb,
                ])) ?></p>
                <p class="hint"><?= e(t('admin.live.security_hint')) ?></p>
            </div>
        </div>
    </section>
<?php endif; ?>

<section class="card card-flush">
    <div class="card-head card-head-pad">
        <h2><?= e(t('admin.live.sessions')) ?></h2>
        <span class="badge badge-neutral"><?= (int) $result['total'] ?></span>
    </div>
    <?php if ($result['items'] === []): ?>
        <div class="empty-state">
            <p class="empty-icon" aria-hidden="true">◉</p>
            <h3><?= e(t('admin.live.empty')) ?></h3>
            <p class="muted"><?= e(\Fortress\Core\Demo::enabled() && !$enabled ? t('admin.live.demo_empty') : t('admin.live.empty_hint')) ?></p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                <tr>
                    <th><?= e(t('admin.live.table_title')) ?></th>
                    <th><?= e(t('admin.live.table_kind')) ?></th>
                    <th><?= e(t('admin.live.table_duration')) ?></th>
                    <th><?= e(t('admin.live.table_size')) ?></th>
                    <th><?= e(t('admin.live.table_status')) ?></th>
                    <th class="th-actions"><?= e(t('common.actions')) ?></th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($result['items'] as $session): ?>
                    <?php
                    $isPublished = $session['status'] === 'published';
                    $duration = (int) $session['duration_seconds'];
                    ?>
                    <tr>
                        <td>
                            <strong><?= e((string) $session['title']) ?></strong>
                            <span class="table-sub"><?= e(\Fortress\Core\I18n::date((string) $session['created_at'])) ?></span>
                        </td>
                        <td><span class="badge badge-neutral"><?= e(t('admin.live.kind_' . (string) $session['kind'])) ?></span></td>
                        <td class="small nowrap"><?= $duration > 0 ? e(sprintf('%d:%02d', intdiv($duration, 60), $duration % 60)) : '—' ?></td>
                        <td class="small nowrap"><?= e(human_size((int) $session['size'])) ?></td>
                        <td>
                            <span class="badge <?= $isPublished ? 'badge-success' : 'badge-warning' ?>">
                                <?= e($isPublished ? t('admin.live.status_published') : t('admin.live.status_' . (string) $session['status'])) ?>
                            </span>
                        </td>
                        <td class="td-actions">
                            <?php if ($session['status'] !== 'recording'): ?>
                                <a class="icon-btn" href="<?= e(url('/live/' . (int) $session['id'])) ?>" target="_blank" rel="noopener"
                                   title="<?= e(t('common.view')) ?>" aria-label="<?= e(t('common.view')) ?>">
                                    <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12Z"/><circle cx="12" cy="12" r="2.8"/></svg>
                                </a>
                                <form method="post" action="<?= e(url('/admin/live/' . (int) $session['id'] . '/status')) ?>">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="status" value="<?= $isPublished ? 'draft' : 'published' ?>">
                                    <button type="submit" class="btn btn-secondary btn-sm"><?= e($isPublished ? t('admin.live.unpublish') : t('admin.live.publish')) ?></button>
                                </form>
                            <?php endif; ?>
                            <form method="post" action="<?= e(url('/admin/live/' . (int) $session['id'] . '/delete')) ?>" data-confirm="<?= e(t('admin.live.confirm_delete')) ?>">
                                <?= csrf_field() ?>
                                <button type="submit" class="icon-btn icon-btn-danger"
                                        title="<?= e(t('common.delete')) ?>" aria-label="<?= e(t('common.delete')) ?>">
                                    <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 7h16"/><path d="M9.5 7V5.2A1.2 1.2 0 0 1 10.7 4h2.6a1.2 1.2 0 0 1 1.2 1.2V7"/><path d="M6.5 7l.8 12a1.5 1.5 0 0 0 1.5 1.4h5.4a1.5 1.5 0 0 0 1.5-1.4l.8-12"/><path d="M10.5 10.5v6M13.5 10.5v6"/></svg>
                                </button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
