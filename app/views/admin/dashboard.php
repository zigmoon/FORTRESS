<?php
/** @var array<string, int> $counts */
/** @var list<array<string, mixed>> $recentContent */
/** @var list<array<string, mixed>> $recentAudit */
/** @var list<array<string, mixed>> $checklist */
/** @var list<array<string, mixed>> $plugins */
/** @var array<string, mixed> $aiStats */
/** @var array<string, int> $liveStats */
$okCount = count(array_filter($checklist, static fn (array $item): bool => (bool) $item['ok']));
$totalCount = count($checklist);
?>
<div class="page-head">
    <div>
        <p class="eyebrow"><?= e(t('admin.dashboard.eyebrow')) ?></p>
        <h2><?= e(t('admin.dashboard.welcome', [':name' => (string) ((current_user()['name'] ?? ''))])) ?></h2>
        <p class="muted"><?= e(t('admin.dashboard.lead')) ?></p>
    </div>
    <div class="page-actions">
        <?php /* Upload first, in the accent: adding a file is the fastest way to
                 get something on the page, and it is the action most days start
                 with. New content stays one click away, in ink. */ ?>
        <a class="btn btn-accent" href="<?= e(url('/admin/media')) ?>"><?= e(t('admin.media.upload')) ?></a>
        <a class="btn btn-primary" href="<?= e(url('/admin/content/new')) ?>"><?= e(t('admin.content.new')) ?></a>
    </div>
</div>

<div class="stat-grid">
    <a class="stat-card" href="<?= e(url('/admin/content?type=page')) ?>">
        <span class="stat-label"><?= e(t('admin.dashboard.pages')) ?></span>
        <strong class="stat-value"><?= (int) $counts['pages'] ?></strong>
    </a>
    <a class="stat-card" href="<?= e(url('/admin/content?type=post')) ?>">
        <span class="stat-label"><?= e(t('admin.dashboard.posts')) ?></span>
        <strong class="stat-value"><?= (int) $counts['posts'] ?></strong>
    </a>
    <a class="stat-card" href="<?= e(url('/admin/content?status=draft')) ?>">
        <span class="stat-label"><?= e(t('admin.dashboard.drafts')) ?></span>
        <strong class="stat-value"><?= (int) $counts['drafts'] ?></strong>
    </a>
    <a class="stat-card" href="<?= e(url('/admin/media')) ?>">
        <span class="stat-label"><?= e(t('admin.dashboard.media')) ?></span>
        <strong class="stat-value"><?= (int) $counts['media'] ?></strong>
    </a>
    <a class="stat-card" href="<?= e(url('/admin/plugins')) ?>">
        <span class="stat-label"><?= e(t('admin.dashboard.plugins')) ?></span>
        <strong class="stat-value"><?= (int) $counts['plugins'] ?></strong>
    </a>
</div>

<section class="card card-flush">
    <div class="card-head card-head-pad">
        <h2><?= e(t('admin.dashboard.modules')) ?></h2>
        <span class="badge"><?= e(t('admin.dashboard.modules_hint')) ?></span>
    </div>
    <ul class="module-list">
        <li>
            <span class="module-name">✦ <?= e(t('admin.dashboard.ai_title')) ?></span>
            <span class="status-pill <?= $aiReady ? 'is-ready' : ($aiEnabled ? 'is-warn' : '') ?>">
                <span class="status-dot" aria-hidden="true"></span><?= e($aiReady ? t('admin.ai.state_ready') : ($aiEnabled ? t('admin.ai.state_missing_key') : t('admin.ai.state_off'))) ?>
            </span>
            <span class="module-meta"><?= e(t('admin.ai.mode_' . $aiMode . '_desc')) ?></span>
            <span class="module-facts">
                <span><b><?= (int) $aiStats['jobs_today'] ?></b> <?= e(t('admin.ai.stat_runs')) ?></span>
                <span><b><?= (int) $aiStats['scheduled'] ?></b> <?= e(t('admin.ai.stat_scheduled')) ?></span>
                <span><b><?= (int) $aiStats['ai_content'] ?></b> <?= e(t('admin.dashboard.ai_generated')) ?></span>
            </span>
            <a class="btn btn-ghost btn-sm" href="<?= e(url('/admin/ai')) ?>"><?= e(t('admin.ai.open_studio')) ?></a>
        </li>
        <li>
            <span class="module-name">⌘ <?= e(t('admin.dashboard.llms_title')) ?></span>
            <span class="status-pill <?= $llmsEnabled ? 'is-ready' : '' ?>">
                <span class="status-dot" aria-hidden="true"></span><?= e($llmsEnabled ? t('common.enabled') : t('common.disabled')) ?>
            </span>
            <span class="module-meta"><?= e(t('admin.dashboard.llms_hint')) ?></span>
            <span class="module-facts">
                <a href="<?= e(url('/llms.txt')) ?>" target="_blank" rel="noopener">/llms.txt ↗</a>
                <a href="<?= e(url('/llms-full.txt')) ?>" target="_blank" rel="noopener">/llms-full.txt ↗</a>
            </span>
            <a class="btn btn-ghost btn-sm" href="<?= e(url('/admin/settings#llms')) ?>"><?= e(t('admin.dashboard.configure')) ?></a>
        </li>
        <li>
            <span class="module-name">◉ <?= e(t('admin.dashboard.live_title')) ?></span>
            <span class="status-pill <?= $liveEnabled ? 'is-ready' : '' ?>">
                <span class="status-dot" aria-hidden="true"></span><?= e($liveEnabled ? t('common.enabled') : t('common.disabled')) ?>
            </span>
            <span class="module-meta"><?= e(t('admin.dashboard.live_hint')) ?></span>
            <span class="module-facts">
                <span><b><?= (int) $liveStats['total'] ?></b> <?= e(t('admin.live.sessions')) ?></span>
                <span><b><?= (int) $liveStats['published'] ?></b> <?= e(t('admin.live.status_published')) ?></span>
            </span>
            <a class="btn btn-ghost btn-sm" href="<?= e(url('/admin/live')) ?>"><?= e(t('admin.live.open')) ?></a>
        </li>
    </ul>
</section>

<div class="grid-2">
    <section class="card">
        <div class="card-head">
            <h2><?= e(t('admin.security.title')) ?></h2>
            <span class="badge <?= $okCount === $totalCount ? 'badge-success' : 'badge-warning' ?>"><?= (int) $okCount ?>/<?= (int) $totalCount ?></span>
        </div>
        <ul class="checklist">
            <?php foreach ($checklist as $item): ?>
                <li class="<?= $item['ok'] ? 'is-ok' : 'is-todo' ?>">
                    <span class="checklist-mark" aria-hidden="true"><?= $item['ok'] ? '✓' : '!' ?></span>
                    <span class="checklist-body">
                        <strong><?= e($item['label']) ?></strong>
                        <span class="muted small"><?= e($item['hint']) ?></span>
                    </span>
                    <?php if (!$item['ok'] && !empty($item['url'])): ?>
                        <a class="btn btn-ghost btn-sm" href="<?= e($item['url']) ?>"><?= e(t('common.fix')) ?></a>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>

    <section class="card">
        <div class="card-head">
            <h2><?= e(t('admin.dashboard.recent_activity')) ?></h2>
            <a class="btn btn-ghost btn-sm" href="<?= e(url('/admin/audit')) ?>"><?= e(t('common.view_all')) ?></a>
        </div>
        <?php if ($recentAudit === []): ?>
            <p class="muted"><?= e(t('admin.audit.empty')) ?></p>
        <?php else: ?>
            <ul class="timeline">
                <?php foreach ($recentAudit as $entry): ?>
                    <li>
                        <span class="timeline-dot" aria-hidden="true"></span>
                        <div>
                            <?php $auditLabel = t('audit.' . (string) $entry['action']); ?>
                            <strong><?= e($auditLabel === 'audit.' . $entry['action'] ? (string) $entry['action'] : $auditLabel) ?></strong>
                            <?php if (!empty($entry['target'])): ?><span class="muted small"> · <?= e((string) $entry['target']) ?></span><?php endif; ?>
                            <div class="muted small"><?= e(\Fortress\Core\I18n::date((string) $entry['at'])) ?> · <?= e((string) $entry['ip']) ?></div>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
</div>

<section class="card card-flush">
    <div class="card-head card-head-pad">
        <h2><?= e(t('admin.dashboard.recent_content')) ?></h2>
        <a class="btn btn-ghost btn-sm" href="<?= e(url('/admin/content')) ?>"><?= e(t('common.view_all')) ?></a>
    </div>
    <?php if ($recentContent === []): ?>
        <p class="muted card-body"><?= e(t('admin.content.empty')) ?></p>
    <?php else: ?>
        <div class="table-wrap table-wrap-flush">
            <table class="table">
                <thead>
                <tr>
                    <th><?= e(t('admin.content.table_title')) ?></th>
                    <th><?= e(t('admin.content.table_type')) ?></th>
                    <th><?= e(t('admin.content.table_status')) ?></th>
                    <th><?= e(t('admin.content.table_updated')) ?></th>
                    <th class="th-actions"><?= e(t('admin.content.table_actions')) ?></th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($recentContent as $item): ?>
                    <tr>
                        <td><a class="table-title" href="<?= e(url('/admin/content/' . (int) $item['id'] . '/edit')) ?>"><?= e((string) ($item['translation']['title'] ?? t('admin.content.untitled'))) ?></a></td>
                        <td><span class="badge"><?= e(t('content.type_' . (string) $item['type'])) ?></span></td>
                        <td><span class="badge <?= $item['status'] === 'published' ? 'badge-success' : 'badge-warning' ?>"><?= e(t('content.status_' . (string) $item['status'])) ?></span></td>
                        <td class="muted small nowrap"><?= e(\Fortress\Core\I18n::date((string) $item['updated_at'])) ?></td>
                        <td class="td-actions"><a class="btn btn-ghost btn-sm" href="<?= e(url('/admin/content/' . (int) $item['id'] . '/edit')) ?>"><?= e(t('common.edit')) ?></a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<section class="card card-flush">
    <div class="card-head card-head-pad">
        <h2><?= e(t('admin.dashboard.plugin_status')) ?></h2>
        <a class="btn btn-ghost btn-sm" href="<?= e(url('/admin/plugins')) ?>"><?= e(t('admin.plugins.manage')) ?></a>
    </div>
    <?php if ($plugins === []): ?>
        <p class="muted card-body"><?= e(t('admin.plugins.none')) ?></p>
    <?php else: ?>
        <ul class="plugin-status">
            <?php foreach ($plugins as $plugin): ?>
                <li>
                    <span class="badge <?= $plugin['enabled'] ? 'badge-success' : '' ?>"><?= $plugin['enabled'] ? e(t('common.enabled')) : e(t('common.disabled')) ?></span>
                    <span class="plugin-name">
                        <span><?= e((string) $plugin['title']) ?></span>
                        <?php if (!empty($plugin['error'])): ?><span class="badge badge-error"><?= e(t('admin.plugins.load_error')) ?></span><?php endif; ?>
                    </span>
                    <span class="plugin-version">v<?= e((string) $plugin['version']) ?></span>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>
