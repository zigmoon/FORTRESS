<?php
/**
 * The download page: the archive, what it needs, what changed, and what is in
 * the box. `/download/{file}` is the file itself; this page exists so a visitor
 * can see the version, the size and the requirements before starting a 600 KB
 * transfer — and so the release history has somewhere to live.
 *
 * @var array{name: string, size: int, size_label: string, version: string} $archive
 * @var string $fileUrl
 * @var list<array{version: string, date: string, current: bool, available: bool, notes: list<string>}> $versions
 * @var list<string> $requirements
 */
$checksum = '';
$archivePath = \Fortress\Core\Release::path();
if (is_file($archivePath)) {
    $checksum = (string) hash_file('sha256', $archivePath);
}
?>
<header class="page-hero">
    <div class="container">
        <p class="eyebrow"><?= e(t('download.eyebrow')) ?></p>
        <h1><?= e(t('download.title')) ?></h1>
        <p class="section-lead"><?= e(t('download.lead')) ?></p>

        <div class="dl-hero">
            <a class="btn btn-primary btn-lg" href="<?= e($fileUrl) ?>" download>
                <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M12 3v12"/><path d="m7 11 5 5 5-5"/><path d="M4 20h16"/>
                </svg>
                <?= e(t('download.button')) ?>
            </a>
            <p class="dl-hero-meta">
                <code><?= e((string) $archive['name']) ?></code>
                <span>·</span>
                <span><?= e((string) $archive['size_label']) ?></span>
                <span>·</span>
                <span><?= e(t('download.version_line', [':version' => (string) $archive['version']])) ?></span>
            </p>
        </div>
    </div>
</header>

<div class="container section">
    <div class="dl-grid">
        <section class="dl-block">
            <h2><?= e(t('download.install_t')) ?></h2>
            <ol class="dl-steps">
                <li>
                    <strong><?= e(t('download.step_1_t')) ?></strong>
                    <p><?= e(t('download.step_1_b')) ?></p>
                </li>
                <li>
                    <strong><?= e(t('download.step_2_t')) ?></strong>
                    <p><?= e(t('download.step_2_b')) ?></p>
                </li>
                <li>
                    <strong><?= e(t('download.step_3_t')) ?></strong>
                    <p><?= e(t('download.step_3_b')) ?></p>
                </li>
                <li>
                    <strong><?= e(t('download.step_4_t')) ?></strong>
                    <p><?= e(t('download.step_4_b')) ?></p>
                </li>
            </ol>
            <p class="dl-more">
                <a href="<?= e(url('/documentation/deployment')) ?>"><?= e(t('download.full_guide')) ?> →</a>
            </p>
        </section>

        <aside class="dl-card">
            <h2><?= e(t('download.requires_t')) ?></h2>
            <ul class="dl-req">
                <?php foreach ($requirements as $requirement): ?>
                    <li><?= e($requirement) ?></li>
                <?php endforeach; ?>
            </ul>
            <h2><?= e(t('download.contents_t')) ?></h2>
            <ul class="dl-tree">
                <li><code>index.php</code> — <?= e(t('download.contents_index')) ?></li>
                <li><code>install.php</code> — <?= e(t('download.contents_install')) ?></li>
                <li><code>app/</code> — <?= e(t('download.contents_app')) ?></li>
                <li><code>assets/</code> — <?= e(t('download.contents_assets')) ?></li>
                <li><code>docs/</code> — <?= e(t('download.contents_docs')) ?></li>
                <li><code>storage/</code> — <?= e(t('download.contents_storage')) ?></li>
            </ul>
            <?php if ($checksum !== ''): ?>
                <h2><?= e(t('download.checksum_t')) ?></h2>
                <p class="dl-checksum"><code><?= e($checksum) ?></code></p>
                <p class="dl-note"><?= e(t('download.checksum_note')) ?></p>
            <?php endif; ?>
            <p class="dl-note"><?= e(t('download.license')) ?></p>
        </aside>
    </div>

    <section class="dl-versions">
        <h2><?= e(t('download.versions_t')) ?></h2>
        <p class="section-lead"><?= e(t('download.versions_lead')) ?></p>
        <ol class="dl-version-list">
            <?php foreach ($versions as $version): ?>
                <li class="dl-version<?= $version['current'] ? ' is-current' : '' ?>">
                    <div class="dl-version-head">
                        <span class="dl-version-num">v<?= e($version['version']) ?></span>
                        <time datetime="<?= e($version['date']) ?>"><?= e(\Fortress\Core\I18n::date($version['date'])) ?></time>
                        <?php if ($version['available']): ?>
                            <span class="dl-chip"><?= e(t('download.available')) ?></span>
                        <?php endif; ?>
                    </div>
                    <ul class="dl-version-notes">
                        <?php foreach ($version['notes'] as $note): ?>
                            <li><?= e($note) ?></li>
                        <?php endforeach; ?>
                    </ul>
                    <?php if ($version['available']): ?>
                        <a class="btn btn-secondary btn-sm" href="<?= e($fileUrl) ?>" download><?= e(t('download.button')) ?></a>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ol>
        <p class="dl-note"><?= e(t('download.versions_note')) ?></p>
    </section>
</div>
