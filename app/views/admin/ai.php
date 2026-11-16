<?php
/** @var bool $ready */
/** @var bool $enabled */
/** @var bool $transport */
/** @var list<array<string, mixed>> $providers */
/** @var string|null $activeProvider */
/** @var string $model */
/** @var list<string> $modes */
/** @var string $mode */
/** @var array<string, int> $stats */
/** @var list<array<string, mixed>> $jobs */
/** @var list<string> $topics */
/** @var int $queueTotal */
/** @var list<string> $locales */
/** @var string $defaultLocale */
/** @var string $cronToken */
$stateClass = $ready ? 'is-ready' : ($enabled ? 'is-warn' : 'is-off');
$stateLabel = $ready ? t('admin.ai.state_ready') : ($enabled ? t('admin.ai.state_missing_key') : t('admin.ai.state_off'));
?>
<div hidden data-ai-strings
     data-ai-msg-generation_failed="<?= e(t('admin.ai.generation_failed')) ?>"
     data-ai-msg-save_failed="<?= e(t('admin.ai.save_failed')) ?>"
     data-ai-msg-test_failed="<?= e(t('admin.ai.test_failed')) ?>"
     data-ai-msg-autopilot_failed="<?= e(t('admin.ai.autopilot_failed')) ?>"
     data-ai-msg-autopilot_nothing="<?= e(t('admin.ai.autopilot_nothing')) ?>"
     data-ai-msg-autopilot_generated="<?= e(t('admin.ai.autopilot_generated')) ?>"
     data-ai-msg-autopilot_published="<?= e(t('admin.ai.autopilot_published')) ?>"
     data-ai-msg-saved="<?= e(t('admin.ai.saved')) ?>"
     data-ai-msg-net_failed="<?= e(t('admin.ai.net_failed')) ?>"
     data-ai-msg-empty_response="<?= e(t('admin.ai.empty_response')) ?>"
     data-ai-msg-copied="<?= e(t('common.copied')) ?>"></div>

<div class="page-head">
    <div>
        <p class="eyebrow"><?= e(t('admin.ai.eyebrow')) ?></p>
        <h2><?= e(t('admin.ai.heading')) ?></h2>
        <p class="muted"><?= e(t('admin.ai.lead')) ?></p>
    </div>
    <div class="page-actions">
        <span class="status-pill <?= e($stateClass) ?>"><span class="status-dot" aria-hidden="true"></span><?= e($stateLabel) ?></span>
        <a class="btn btn-secondary btn-sm" href="<?= e(url('/admin/settings#ai')) ?>"><?= e(t('admin.ai.configure')) ?></a>
    </div>
</div>

<?php if (!$transport): ?>
    <div class="alert alert-warning"><?= e(t('admin.ai.no_transport')) ?></div>
<?php endif; ?>
<?php if ($enabled && !$ready): ?>
    <div class="alert alert-info"><?= e(t('admin.ai.add_key_hint')) ?></div>
<?php endif; ?>

<div class="stat-grid stat-grid-4">
    <div class="stat-card">
        <span class="stat-label"><?= e(t('admin.ai.stat_runs')) ?></span>
        <strong class="stat-value"><?= (int) $stats['jobs_today'] ?></strong>
    </div>
    <div class="stat-card">
        <span class="stat-label"><?= e(t('admin.ai.stat_scheduled')) ?></span>
        <strong class="stat-value"><?= (int) $stats['scheduled'] ?></strong>
    </div>
    <div class="stat-card">
        <span class="stat-label"><?= e(t('admin.ai.stat_tokens')) ?></span>
        <strong class="stat-value small-value"><?= number_format((int) $stats['tokens_prompt'] + (int) $stats['tokens_completion']) ?></strong>
    </div>
    <div class="stat-card">
        <span class="stat-label"><?= e(t('admin.ai.stat_queue')) ?></span>
        <strong class="stat-value"><?= (int) count($topics) ?></strong>
    </div>
</div>

<div class="ai-layout">
    <section class="card">
        <div class="card-head">
            <h2><?= e(t('admin.ai.brief')) ?></h2>
            <span class="badge badge-neutral"><?= e($model !== '' ? $model : t('admin.ai.no_model')) ?></span>
        </div>

        <form class="form" data-ai-generate action="<?= e(url('/admin/ai/generate')) ?>">
            <div class="field">
                <label for="ai-topic"><?= e(t('admin.ai.topic')) ?> <span class="req">*</span></label>
                <input type="text" id="ai-topic" name="topic" maxlength="300" required placeholder="<?= e(t('admin.ai.topic_placeholder')) ?>" autocomplete="off">
            </div>
            <div class="grid-2">
                <div class="field">
                    <label for="ai-locale"><?= e(t('admin.ai.language')) ?></label>
                    <select id="ai-locale" name="locale">
                        <?php foreach ($locales as $code): ?>
                            <option value="<?= e($code) ?>" <?= $code === $defaultLocale ? 'selected' : '' ?>><?= e(\Fortress\Core\I18n::nativeName($code)) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label for="ai-length"><?= e(t('admin.ai.length')) ?></label>
                    <select id="ai-length" name="length">
                        <option value="600"><?= e(t('admin.ai.length_short')) ?></option>
                        <option value="900" selected><?= e(t('admin.ai.length_medium')) ?></option>
                        <option value="1400"><?= e(t('admin.ai.length_long')) ?></option>
                    </select>
                </div>
            </div>
            <div class="grid-2">
                <div class="field">
                    <label for="ai-audience"><?= e(t('admin.ai.audience')) ?></label>
                    <input type="text" id="ai-audience" name="audience" maxlength="200" placeholder="<?= e(t('admin.ai.audience_placeholder')) ?>" autocomplete="off">
                </div>
                <div class="field">
                    <label for="ai-tone"><?= e(t('admin.ai.tone')) ?></label>
                    <input type="text" id="ai-tone" name="tone" maxlength="120" value="<?= e(\Fortress\Core\Settings::get('ai_tone')) ?>" placeholder="<?= e(t('admin.ai.tone_placeholder')) ?>" autocomplete="off">
                </div>
            </div>
            <div class="field">
                <label for="ai-keywords"><?= e(t('admin.ai.keywords')) ?></label>
                <input type="text" id="ai-keywords" name="keywords" maxlength="200" placeholder="<?= e(t('admin.ai.keywords_placeholder')) ?>" autocomplete="off">
            </div>
            <div class="ai-actions">
                <button type="submit" class="btn btn-primary" data-ai-submit <?= $ready ? '' : 'disabled' ?>><?= e(t('admin.ai.generate')) ?></button>
                <button type="button" class="btn btn-ghost btn-sm" data-ai-test><?= e(t('admin.ai.test')) ?></button>
                <span class="hint" data-ai-status aria-live="polite"></span>
            </div>
        </form>
    </section>

    <section class="card ai-result" data-ai-result hidden>
        <div class="card-head">
            <h2><?= e(t('admin.ai.result')) ?></h2>
            <span class="badge badge-neutral" data-ai-meta></span>
        </div>
        <div class="field">
            <label for="ai-out-title"><?= e(t('admin.content.title_field')) ?></label>
            <input type="text" id="ai-out-title" data-ai-field="title" maxlength="200">
        </div>
        <div class="grid-2">
            <div class="field">
                <label for="ai-out-slug"><?= e(t('admin.content.slug')) ?></label>
                <input type="text" id="ai-out-slug" data-ai-field="slug" maxlength="120">
            </div>
            <div class="field">
                <label for="ai-out-excerpt"><?= e(t('admin.content.excerpt')) ?></label>
                <input type="text" id="ai-out-excerpt" data-ai-field="excerpt" maxlength="500">
            </div>
        </div>
        <div class="field">
            <label for="ai-out-body"><?= e(t('admin.content.body')) ?></label>
            <textarea id="ai-out-body" data-ai-field="body_md" rows="16" class="editor-textarea"></textarea>
            <p class="hint"><?= e(t('admin.ai.body_hint')) ?></p>
        </div>
        <details class="field-group">
            <summary><?= e(t('admin.content.seo')) ?></summary>
            <div class="field">
                <label for="ai-out-seo-title"><?= e(t('admin.content.seo_title')) ?></label>
                <input type="text" id="ai-out-seo-title" data-ai-field="seo_title" maxlength="255">
            </div>
            <div class="field">
                <label for="ai-out-seo-desc"><?= e(t('admin.content.seo_description')) ?></label>
                <textarea id="ai-out-seo-desc" data-ai-field="seo_description" rows="2" maxlength="500"></textarea>
            </div>
        </details>
        <div class="ai-actions">
            <button type="button" class="btn btn-primary" data-ai-save><?= e(t('admin.ai.save_draft')) ?></button>
            <button type="button" class="btn btn-secondary" data-ai-copy><?= e(t('common.copy')) ?></button>
            <span class="hint" data-ai-save-status aria-live="polite"></span>
        </div>
        <p class="hint"><?= e(t('admin.ai.review_hint')) ?></p>
    </section>

    <aside class="ai-side">
        <section class="card">
            <div class="card-head">
                <h2><?= e(t('admin.ai.providers')) ?></h2>
            </div>
            <ul class="provider-list">
                <?php foreach ($providers as $provider): ?>
                    <li class="<?= $provider['active'] ? 'is-active' : '' ?>">
                        <span class="provider-name"><?= e((string) $provider['label']) ?></span>
                        <span class="provider-model"><?= e((string) $provider['model']) ?></span>
                        <span class="status-pill <?= $provider['configured'] ? 'is-ready' : 'is-off' ?>">
                            <span class="status-dot" aria-hidden="true"></span><?= e($provider['configured'] ? t('admin.ai.connected') : t('admin.ai.not_connected')) ?>
                        </span>
                    </li>
                <?php endforeach; ?>
            </ul>
            <p class="hint"><?= e(t('admin.ai.key_storage')) ?></p>
        </section>

        <section class="card">
            <div class="card-head">
                <h2><?= e(t('admin.ai.mode_title')) ?></h2>
                <span class="badge badge-neutral"><?= e(t('admin.ai.mode_' . $mode)) ?></span>
            </div>
            <p class="hint"><?= e(t('admin.ai.mode_hint')) ?></p>
            <ul class="mode-list">
                <?php foreach ($modes as $option): ?>
                    <li class="<?= $option === $mode ? 'is-active' : '' ?>">
                        <strong><?= e(t('admin.ai.mode_' . $option)) ?></strong>
                        <span><?= e(t('admin.ai.mode_' . $option . '_desc')) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>
    </aside>
</div>

<section class="card">
    <div class="card-head">
        <h2><?= e(t('admin.ai.autopilot')) ?></h2>
        <button type="button" class="btn btn-primary btn-sm" data-ai-autopilot <?= $ready ? '' : 'disabled' ?>><?= e(t('admin.ai.run_now')) ?></button>
    </div>
    <div class="grid-2">
        <div>
            <p class="hint"><?= e(t('admin.ai.autopilot_hint')) ?></p>
            <?php if ($topics === []): ?>
                <p class="muted small"><?= e(t('admin.ai.queue_empty')) ?></p>
            <?php else: ?>
                <ul class="queue-list">
                    <?php foreach (array_slice($topics, 0, 6) as $topic): ?>
                        <li><?= e($topic) ?></li>
                    <?php endforeach; ?>
                </ul>
                <?php if (count($topics) > 6): ?>
                    <p class="muted small"><?= e(t('admin.ai.queue_more', [':count' => (string) (count($topics) - 6)])) ?></p>
                <?php endif; ?>
            <?php endif; ?>
        </div>
        <div>
            <div class="field">
                <label><?= e(t('admin.ai.cron_url')) ?></label>
                <div class="copy-row">
                    <code class="api-key-value"><?= e(absolute_url('/cron/ai?token=' . $cronToken)) ?></code>
                    <button type="button" class="btn btn-secondary btn-sm" data-copy="<?= e(absolute_url('/cron/ai?token=' . $cronToken)) ?>" data-copied-label="<?= e(t('common.copied')) ?>"><?= e(t('common.copy')) ?></button>
                </div>
                <p class="hint"><?= e(t('admin.ai.cron_hint')) ?></p>
            </div>
            <p class="hint" data-ai-autopilot-status aria-live="polite"></p>
        </div>
    </div>
</section>

<section class="card card-flush">
    <div class="card-head card-head-pad">
        <h2><?= e(t('admin.ai.jobs')) ?></h2>
        <span class="badge badge-neutral"><?= e(t('admin.ai.jobs_count', [':count' => (string) count($jobs)])) ?></span>
    </div>
    <?php if ($jobs === []): ?>
        <div class="empty-state">
            <p class="empty-icon" aria-hidden="true">✦</p>
            <h3><?= e(t('admin.ai.jobs_empty')) ?></h3>
            <p class="muted"><?= e(t('admin.ai.jobs_empty_hint')) ?></p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                <tr>
                    <th><?= e(t('admin.ai.table_time')) ?></th>
                    <th><?= e(t('admin.ai.table_action')) ?></th>
                    <th><?= e(t('admin.ai.table_model')) ?></th>
                    <th><?= e(t('admin.ai.table_tokens')) ?></th>
                    <th><?= e(t('admin.ai.table_duration')) ?></th>
                    <th><?= e(t('admin.ai.table_status')) ?></th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($jobs as $job): ?>
                    <tr>
                        <td class="muted small nowrap"><?= e(\Fortress\Core\I18n::date((string) $job['created_at'])) ?></td>
                        <td><code><?= e((string) $job['action']) ?></code></td>
                        <td class="small"><?= e((string) $job['provider']) ?><?php if (!empty($job['model'])): ?><span class="table-sub"><?= e((string) $job['model']) ?></span><?php endif; ?></td>
                        <td class="small nowrap"><?= number_format((int) $job['prompt_tokens'] + (int) $job['completion_tokens']) ?></td>
                        <td class="small nowrap"><?= number_format(((int) $job['duration_ms']) / 1000, 1) ?> s</td>
                        <td>
                            <?php if ($job['status'] === 'ok'): ?>
                                <span class="badge badge-success"><?= e(t('admin.ai.status_ok')) ?></span>
                            <?php else: ?>
                                <span class="badge badge-error" title="<?= e((string) ($job['error'] ?? '')) ?>"><?= e(t('admin.ai.status_error')) ?></span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<p class="hint ai-disclaimer"><?= e(t('admin.ai.disclaimer')) ?></p>
