<?php
/** @var list<array<string, mixed>> $themes */
/** @var list<string> $locales */
/** @var list<string> $errors */
$override = is_array($settingsOverride ?? null) ? $settingsOverride : [];
$val = static function (string $key) use ($override): string {
    return array_key_exists($key, $override) ? (string) $override[$key] : \Fortress\Core\Settings::get($key);
};
$boolVal = static function (string $key) use ($val): bool {
    return in_array($val($key), ['1', 'true', 'on', 'yes'], true);
};
$enabledLocales = json_decode($val('enabled_locales'), true);
if (!is_array($enabledLocales)) {
    $enabledLocales = \Fortress\Core\Settings::enabledLocales();
}
$aiProviderList = is_array($aiProviders ?? null) ? $aiProviders : [];
$aiTransportAvailable = $aiTransport ?? true;
$automationModes = ['manual', 'assist', 'auto'];
$autopilotLocales = json_decode($val('ai_autopilot_locales'), true);
if (!is_array($autopilotLocales)) {
    $autopilotLocales = [$val('default_locale')];
}
?>
<div class="page-head">
    <div>
        <p class="eyebrow"><?= e(t('admin.settings.eyebrow')) ?></p>
        <h2><?= e(t('admin.settings.heading')) ?></h2>
        <p class="muted"><?= e(t('admin.settings.lead')) ?></p>
    </div>
</div>

<?php if ($errors !== []): ?>
    <div class="alert alert-error" role="alert">
        <strong><?= e(t('admin.settings.fix_errors')) ?></strong>
        <ul class="alert-list"><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul>
    </div>
<?php endif; ?>

<form method="post" action="<?= e(url('/admin/settings')) ?>" class="settings-form">
    <?= csrf_field() ?>

    <section class="card">
        <h3 class="card-title"><?= e(t('admin.settings.general')) ?></h3>
        <div class="grid-2">
            <div class="field">
                <label for="site_name"><?= e(t('admin.settings.site_name')) ?> <span class="req">*</span></label>
                <input type="text" id="site_name" name="site_name" value="<?= e($val('site_name')) ?>" required maxlength="100">
            </div>
            <div class="field">
                <label for="contact_email"><?= e(t('admin.settings.contact_email')) ?></label>
                <input type="email" id="contact_email" name="contact_email" value="<?= e($val('contact_email')) ?>" maxlength="190">
                <p class="hint"><?= e(t('admin.settings.contact_email_hint')) ?></p>
            </div>
        </div>
        <div class="field">
            <label for="site_tagline"><?= e(t('admin.settings.tagline')) ?></label>
            <input type="text" id="site_tagline" name="site_tagline" value="<?= e($val('site_tagline')) ?>" maxlength="190">
        </div>
        <div class="field">
            <label for="site_description"><?= e(t('admin.settings.description')) ?></label>
            <textarea id="site_description" name="site_description" rows="2" maxlength="500"><?= e($val('site_description')) ?></textarea>
        </div>
        <div class="field">
            <label for="footer_text"><?= e(t('admin.settings.footer_text')) ?></label>
            <textarea id="footer_text" name="footer_text" rows="2" maxlength="500"><?= e($val('footer_text')) ?></textarea>
        </div>
        <div class="grid-2">
            <div class="field">
                <label class="check">
                    <input type="checkbox" name="seo_index" value="1" <?= $boolVal('seo_index') ? 'checked' : '' ?>>
                    <span><?= e(t('admin.settings.seo_index')) ?></span>
                </label>
                <p class="hint"><?= e(t('admin.settings.seo_index_hint')) ?></p>
            </div>
            <div class="field">
                <label for="security_contact"><?= e(t('admin.settings.security_contact')) ?></label>
                <input type="text" id="security_contact" name="security_contact" value="<?= e($val('security_contact')) ?>" maxlength="190" placeholder="mailto:security@example.com">
                <p class="hint"><?= e(t('admin.settings.security_contact_hint')) ?></p>
            </div>
        </div>
    </section>

    <section class="card">
        <h3 class="card-title"><?= e(t('admin.settings.localization')) ?></h3>
        <div class="grid-2">
            <div class="field">
                <label for="default_locale"><?= e(t('admin.settings.default_locale')) ?></label>
                <select id="default_locale" name="default_locale">
                    <?php foreach ($locales as $code): ?>
                        <option value="<?= e($code) ?>" <?= $val('default_locale') === $code ? 'selected' : '' ?>><?= e(\Fortress\Core\I18n::nativeName($code)) ?> (<?= e(strtoupper($code)) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label><?= e(t('admin.settings.enabled_locales')) ?></label>
                <div class="check-grid">
                    <?php foreach ($locales as $code): ?>
                        <label class="check">
                            <input type="checkbox" name="enabled_locales[]" value="<?= e($code) ?>" <?= in_array($code, $enabledLocales, true) ? 'checked' : '' ?>>
                            <span><?= e(\Fortress\Core\I18n::nativeName($code)) ?> <span class="muted small"><?= e(strtoupper($code)) ?></span></span>
                        </label>
                    <?php endforeach; ?>
                </div>
                <p class="hint"><?= e(t('admin.settings.locales_hint')) ?></p>
            </div>
        </div>
    </section>

    <section class="card">
        <div class="card-head">
            <h2><?= e(t('admin.settings.appearance')) ?></h2>
            <a class="btn btn-ghost btn-sm" href="<?= e(url('/admin/themes')) ?>"><?= e(t('admin.themes.open')) ?> →</a>
        </div>
        <div class="theme-grid">
            <?php foreach ($themes as $theme): ?>
                <label class="theme-card <?= $val('theme') === $theme['name'] ? 'is-selected' : '' ?>">
                    <input type="radio" name="theme" value="<?= e($theme['name']) ?>" <?= $val('theme') === $theme['name'] ? 'checked' : '' ?>>
                    <span class="theme-preview theme-preview-<?= e($theme['name']) ?>" aria-hidden="true"></span>
                    <span class="theme-meta">
                        <span class="theme-name"><?= e($theme['title']) ?></span>
                        <span class="muted small">v<?= e($theme['version']) ?><?= $theme['author'] !== '' ? ' · ' . e($theme['author']) : '' ?></span>
                    </span>
                    <span class="muted small"><?= e($theme['description']) ?></span>
                </label>
            <?php endforeach; ?>
        </div>
        <div class="field">
            <label><?= e(t('admin.themes.tint')) ?></label>
            <div class="tint-row">
                <?php foreach (\Fortress\Core\Theme::tints() as $tint): ?>
                    <label class="tint-option tint-<?= e($tint['name']) ?>">
                        <input type="radio" name="theme_tint" value="<?= e($tint['name']) ?>" <?= $val('theme_tint') === $tint['name'] ? 'checked' : '' ?>>
                        <span class="tint-chip"><i aria-hidden="true"></i><?= e($tint['label']) ?></span>
                    </label>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="grid-2">
            <div class="field">
                <label for="home_mode"><?= e(t('admin.settings.home_mode')) ?></label>
                <select id="home_mode" name="home_mode">
                    <option value="landing" <?= $val('home_mode') === 'landing' ? 'selected' : '' ?>><?= e(t('admin.settings.home_landing')) ?></option>
                    <option value="page" <?= $val('home_mode') === 'page' ? 'selected' : '' ?>><?= e(t('admin.settings.home_page')) ?></option>
                </select>
                <p class="hint"><?= e(t('admin.settings.home_mode_hint')) ?></p>
            </div>
            <div class="field">
                <label for="posts_per_page"><?= e(t('admin.settings.posts_per_page')) ?></label>
                <input type="number" id="posts_per_page" name="posts_per_page" value="<?= e($val('posts_per_page')) ?>" min="1" max="50">
            </div>
        </div>
        <label class="check">
            <input type="checkbox" name="landing_enabled" value="1" <?= $boolVal('landing_enabled') ? 'checked' : '' ?>>
            <span><?= e(t('admin.settings.landing_enabled')) ?></span>
        </label>
        <p class="hint"><?= e(t('admin.settings.landing_hint')) ?></p>
    </section>

    <section class="card">
        <h3 class="card-title"><?= e(t('admin.settings.security')) ?></h3>
        <div class="grid-2">
            <div class="field">
                <label class="check">
                    <input type="checkbox" name="force_https" value="1" <?= $boolVal('force_https') ? 'checked' : '' ?>>
                    <span><?= e(t('admin.settings.force_https')) ?></span>
                </label>
                <p class="hint"><?= e(t('admin.settings.force_https_hint')) ?></p>
                <label class="check">
                    <input type="checkbox" name="require_2fa" value="1" <?= $boolVal('require_2fa') ? 'checked' : '' ?>>
                    <span><?= e(t('admin.settings.require_2fa')) ?></span>
                </label>
                <p class="hint"><?= e(t('admin.settings.require_2fa_hint')) ?></p>
            </div>
            <div class="field">
                <label for="session_idle_minutes"><?= e(t('admin.settings.session_idle')) ?></label>
                <input type="number" id="session_idle_minutes" name="session_idle_minutes" value="<?= e($val('session_idle_minutes')) ?>" min="5" max="1440">
                <p class="hint"><?= e(t('admin.settings.session_idle_hint')) ?></p>
                <label for="upload_max_mb"><?= e(t('admin.settings.upload_max')) ?></label>
                <input type="number" id="upload_max_mb" name="upload_max_mb" value="<?= e($val('upload_max_mb')) ?>" min="1" max="10">
                <p class="hint"><?= e(t('admin.settings.upload_max_hint')) ?></p>
                <label for="video_max_mb"><?= e(t('admin.settings.video_max')) ?></label>
                <input type="number" id="video_max_mb" name="video_max_mb" value="<?= e($val('video_max_mb')) ?>" min="8" max="50">
                <p class="hint"><?= e(t('admin.settings.video_max_hint')) ?></p>
            </div>
        </div>
        <div class="alert alert-info">
            <?= e(t('admin.settings.advanced_security')) ?>
        </div>
    </section>

    <section class="card">
        <h3 class="card-title"><?= e(t('admin.settings.api')) ?></h3>
        <div class="grid-2">
            <div class="field">
                <label for="api_rate_limit"><?= e(t('admin.settings.api_rate')) ?></label>
                <input type="number" id="api_rate_limit" name="api_rate_limit" value="<?= e($val('api_rate_limit')) ?>" min="10" max="10000">
                <p class="hint"><?= e(t('admin.settings.api_rate_hint')) ?></p>
            </div>
            <div class="field">
                <label for="api_cors_origins"><?= e(t('admin.settings.cors')) ?></label>
                <textarea id="api_cors_origins" name="api_cors_origins" rows="4" placeholder="https://app.example.com"><?php
                    $origins = json_decode($val('api_cors_origins'), true);
                    echo e(is_array($origins) ? implode("\n", $origins) : '');
                ?></textarea>
                <p class="hint"><?= e(t('admin.settings.cors_hint')) ?></p>
            </div>
        </div>
    </section>

    <section class="card" id="ai">
        <div class="card-head">
            <h2>✦ <?= e(t('admin.settings.ai')) ?></h2>
            <span class="badge <?= $boolVal('ai_enabled') ? 'badge-success' : 'badge-neutral' ?>"><?= e($boolVal('ai_enabled') ? t('common.enabled') : t('common.disabled')) ?></span>
        </div>
        <label class="check">
            <input type="checkbox" name="ai_enabled" value="1" <?= $boolVal('ai_enabled') ? 'checked' : '' ?>>
            <span><?= e(t('admin.settings.ai_enabled')) ?></span>
        </label>
        <p class="hint"><?= e(t('admin.settings.ai_enabled_hint')) ?></p>

        <?php if (!$aiTransportAvailable): ?>
            <div class="alert alert-warning"><?= e(t('admin.ai.no_transport')) ?></div>
        <?php endif; ?>

        <div class="grid-2">
            <div class="field">
                <label for="ai_provider"><?= e(t('admin.settings.ai_provider')) ?></label>
                <select id="ai_provider" name="ai_provider">
                    <?php foreach ($aiProviderList as $provider): ?>
                        <option value="<?= e((string) $provider['name']) ?>" <?= $val('ai_provider') === $provider['name'] ? 'selected' : '' ?>><?= e((string) $provider['label']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label for="ai_automation"><?= e(t('admin.settings.ai_automation')) ?></label>
                <select id="ai_automation" name="ai_automation">
                    <?php foreach ($automationModes as $automationMode): ?>
                        <option value="<?= e($automationMode) ?>" <?= $val('ai_automation') === $automationMode ? 'selected' : '' ?>><?= e(t('admin.ai.mode_' . $automationMode)) ?></option>
                    <?php endforeach; ?>
                </select>
                <p class="hint"><?= e(t('admin.ai.mode_hint')) ?></p>
            </div>
        </div>

        <div class="provider-grid">
            <?php foreach ($aiProviderList as $provider): ?>
                <?php $providerName = (string) $provider['name']; ?>
                <div class="provider-card <?= $provider['configured'] ? 'is-configured' : '' ?>">
                    <div class="provider-head">
                        <strong><?= e((string) $provider['label']) ?></strong>
                        <span class="status-pill <?= $provider['configured'] ? 'is-ready' : 'is-off' ?>">
                            <span class="status-dot" aria-hidden="true"></span><?= e($provider['configured'] ? t('admin.ai.connected') : t('admin.ai.not_connected')) ?>
                        </span>
                    </div>
                    <div class="field">
                        <label for="ai_model_<?= e($providerName) ?>"><?= e(t('admin.settings.ai_model')) ?></label>
                        <input type="text" id="ai_model_<?= e($providerName) ?>" name="ai_model_<?= e($providerName) ?>" value="<?= e($val('ai_model_' . $providerName)) ?>" maxlength="120" autocomplete="off" spellcheck="false">
                    </div>
                    <div class="field">
                        <label for="ai_key_<?= e($providerName) ?>"><?= e(t('admin.settings.ai_key')) ?></label>
                        <input type="password" id="ai_key_<?= e($providerName) ?>" name="ai_key_<?= e($providerName) ?>" value="" maxlength="400" autocomplete="new-password" placeholder="<?= e($provider['configured'] ? t('admin.settings.ai_key_keep') : t('admin.settings.ai_key_placeholder')) ?>">
                    </div>
                    <div class="provider-foot">
                        <?php if ($provider['configured']): ?>
                            <label class="check">
                                <input type="checkbox" name="ai_clear_key_<?= e($providerName) ?>" value="1">
                                <span><?= e(t('admin.settings.ai_key_clear')) ?></span>
                            </label>
                        <?php endif; ?>
                        <a href="<?= e((string) $provider['docs']) ?>" target="_blank" rel="noopener noreferrer" class="link-small"><?= e(t('admin.settings.ai_key_get')) ?> ↗</a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="grid-2">
            <div class="field">
                <label for="ai_temperature"><?= e(t('admin.settings.ai_temperature')) ?></label>
                <input type="number" id="ai_temperature" name="ai_temperature" value="<?= e($val('ai_temperature')) ?>" min="0" max="1.5" step="0.05">
                <p class="hint"><?= e(t('admin.settings.ai_temperature_hint')) ?></p>
            </div>
            <div class="field">
                <label for="ai_max_tokens"><?= e(t('admin.settings.ai_max_tokens')) ?></label>
                <input type="number" id="ai_max_tokens" name="ai_max_tokens" value="<?= e($val('ai_max_tokens')) ?>" min="256" max="8000" step="64">
            </div>
        </div>
        <div class="grid-2">
            <div class="field">
                <label for="ai_tone"><?= e(t('admin.settings.ai_tone')) ?></label>
                <input type="text" id="ai_tone" name="ai_tone" value="<?= e($val('ai_tone')) ?>" maxlength="120" placeholder="<?= e(t('admin.ai.tone_placeholder')) ?>">
            </div>
            <div class="field">
                <label for="ai_max_per_day"><?= e(t('admin.settings.ai_max_per_day')) ?></label>
                <input type="number" id="ai_max_per_day" name="ai_max_per_day" value="<?= e($val('ai_max_per_day')) ?>" min="1" max="50">
                <p class="hint"><?= e(t('admin.settings.ai_max_per_day_hint')) ?></p>
            </div>
        </div>
        <div class="alert alert-info"><?= e(t('admin.settings.ai_keys_note')) ?></div>
    </section>

    <section class="card" id="autopilot">
        <div class="card-head">
            <h2>◈ <?= e(t('admin.settings.autopilot')) ?></h2>
            <span class="badge badge-neutral"><?= e(t('admin.ai.mode_' . $val('ai_automation'))) ?></span>
        </div>
        <p class="hint"><?= e(t('admin.settings.autopilot_hint')) ?></p>
        <div class="field">
            <label for="ai_autopilot_topics"><?= e(t('admin.settings.autopilot_topics')) ?></label>
            <textarea id="ai_autopilot_topics" name="ai_autopilot_topics" rows="6" placeholder="<?= e(t('admin.settings.autopilot_topics_placeholder')) ?>"><?= e($val('ai_autopilot_topics')) ?></textarea>
            <p class="hint"><?= e(t('admin.settings.autopilot_topics_hint')) ?></p>
        </div>
        <div class="grid-2">
            <div class="field">
                <label><?= e(t('admin.settings.autopilot_locales')) ?></label>
                <div class="check-grid">
                    <?php foreach ($locales as $code): ?>
                        <label class="check">
                            <input type="checkbox" name="ai_autopilot_locales[]" value="<?= e($code) ?>" <?= in_array($code, $autopilotLocales, true) ? 'checked' : '' ?>>
                            <span><?= e(\Fortress\Core\I18n::nativeName($code)) ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="field">
                <label for="ai_autopilot_per_run"><?= e(t('admin.settings.autopilot_per_run')) ?></label>
                <input type="number" id="ai_autopilot_per_run" name="ai_autopilot_per_run" value="<?= e($val('ai_autopilot_per_run')) ?>" min="1" max="5">
                <label for="ai_autopilot_lead_days"><?= e(t('admin.settings.autopilot_lead_days')) ?></label>
                <input type="number" id="ai_autopilot_lead_days" name="ai_autopilot_lead_days" value="<?= e($val('ai_autopilot_lead_days')) ?>" min="0" max="90">
                <p class="hint"><?= e(t('admin.settings.autopilot_lead_days_hint')) ?></p>
            </div>
        </div>
        <label class="check">
            <input type="checkbox" name="ai_autopilot_publish" value="1" <?= $boolVal('ai_autopilot_publish') ? 'checked' : '' ?>>
            <span><?= e(t('admin.settings.autopilot_publish')) ?></span>
        </label>
        <p class="hint"><?= e(t('admin.settings.autopilot_publish_hint')) ?></p>
        <div class="field">
            <label><?= e(t('admin.ai.cron_url')) ?></label>
            <div class="copy-row">
                <code class="api-key-value"><?= e(absolute_url('/cron/ai?token=' . ($cronToken ?? ''))) ?></code>
                <button type="button" class="btn btn-secondary btn-sm" data-copy="<?= e(absolute_url('/cron/ai?token=' . ($cronToken ?? ''))) ?>" data-copied-label="<?= e(t('common.copied')) ?>"><?= e(t('common.copy')) ?></button>
            </div>
            <p class="hint"><?= e(t('admin.ai.cron_hint')) ?></p>
        </div>
    </section>

    <section class="card" id="llms">
        <div class="card-head">
            <h2>⌘ <?= e(t('admin.settings.llms')) ?></h2>
            <span class="badge <?= $boolVal('llms_enabled') ? 'badge-success' : 'badge-neutral' ?>">llms.txt</span>
        </div>
        <p class="hint"><?= e(t('admin.settings.llms_hint')) ?></p>
        <label class="check">
            <input type="checkbox" name="llms_enabled" value="1" <?= $boolVal('llms_enabled') ? 'checked' : '' ?>>
            <span><?= e(t('admin.settings.llms_enabled')) ?></span>
        </label>
        <label class="check">
            <input type="checkbox" name="llms_full" value="1" <?= $boolVal('llms_full') ? 'checked' : '' ?>>
            <span><?= e(t('admin.settings.llms_full')) ?></span>
        </label>
        <label class="check">
            <input type="checkbox" name="llms_article_links" value="1" <?= $boolVal('llms_article_links') ? 'checked' : '' ?>>
            <span><?= e(t('admin.settings.llms_links')) ?></span>
        </label>
        <div class="inline-links">
            <a href="<?= e(url('/llms.txt')) ?>" target="_blank" rel="noopener">llms.txt ↗</a>
            <a href="<?= e(url('/llms-full.txt')) ?>" target="_blank" rel="noopener">llms-full.txt ↗</a>
        </div>
    </section>

    <section class="card" id="privacy">
        <div class="card-head">
            <h2>◎ <?= e(t('admin.settings.privacy')) ?></h2>
            <span class="badge <?= $boolVal('consent_enabled') ? 'badge-success' : 'badge-neutral' ?>"><?= e($boolVal('consent_enabled') ? t('common.enabled') : t('common.disabled')) ?></span>
        </div>
        <p class="hint"><?= e(t('admin.settings.privacy_hint')) ?></p>
        <label class="check">
            <input type="checkbox" name="consent_enabled" value="1" <?= $boolVal('consent_enabled') ? 'checked' : '' ?>>
            <span><?= e(t('admin.settings.consent_enabled')) ?></span>
        </label>
        <div class="grid-2">
            <div class="field">
                <label for="consent_version"><?= e(t('admin.settings.consent_version')) ?></label>
                <input type="text" id="consent_version" name="consent_version" value="<?= e($val('consent_version')) ?>" maxlength="20">
                <p class="hint"><?= e(t('admin.settings.consent_version_hint')) ?></p>
            </div>
            <div class="field">
                <label for="consent_policy_slug"><?= e(t('admin.settings.consent_policy')) ?></label>
                <input type="text" id="consent_policy_slug" name="consent_policy_slug" value="<?= e($val('consent_policy_slug')) ?>" maxlength="120" placeholder="privacy">
                <p class="hint"><?= e(t('admin.settings.consent_policy_hint')) ?></p>
            </div>
        </div>
        <div class="field">
            <label><?= e(t('admin.settings.consent_categories')) ?></label>
            <?php $offeredCategories = json_decode($val('consent_categories'), true); $offeredCategories = is_array($offeredCategories) ? $offeredCategories : []; ?>
            <label class="check">
                <input type="checkbox" checked disabled>
                <span><?= e(t('consent.cat_necessary_t')) ?> — <?= e(t('consent.always_on')) ?></span>
            </label>
            <?php foreach (['preferences', 'analytics', 'marketing'] as $category): ?>
                <label class="check">
                    <input type="checkbox" name="consent_categories[]" value="<?= e($category) ?>" <?= in_array($category, $offeredCategories, true) ? 'checked' : '' ?>>
                    <span><?= e(t('consent.cat_' . $category . '_t')) ?></span>
                </label>
            <?php endforeach; ?>
            <p class="hint"><?= e(t('admin.settings.consent_categories_hint')) ?></p>
        </div>
        <div class="field">
            <label for="ai_disclosure"><?= e(t('admin.settings.ai_disclosure')) ?></label>
            <select id="ai_disclosure" name="ai_disclosure">
                <?php foreach (['off', 'badge', 'full'] as $disclosureMode): ?>
                    <option value="<?= e($disclosureMode) ?>" <?= $val('ai_disclosure') === $disclosureMode ? 'selected' : '' ?>><?= e(t('admin.settings.ai_disclosure_' . $disclosureMode)) ?></option>
                <?php endforeach; ?>
            </select>
            <p class="hint"><?= e(t('admin.settings.ai_disclosure_hint')) ?></p>
            <p class="hint"><a href="<?= e(url('/ai')) ?>" target="_blank" rel="noopener"><?= e(t('admin.settings.ai_disclosure_page')) ?> ↗</a></p>
        </div>
        <?php $consentStats = \Fortress\Core\Consent::stats(); ?>
        <div class="stat-inline">
            <div><span class="stat-value"><?= e((string) $consentStats['total']) ?></span><span class="stat-label"><?= e(t('admin.settings.consent_stat_total')) ?></span></div>
            <div><span class="stat-value"><?= e((string) $consentStats['full']) ?></span><span class="stat-label"><?= e(t('admin.settings.consent_stat_full')) ?></span></div>
            <div><span class="stat-value"><?= e((string) $consentStats['essential']) ?></span><span class="stat-label"><?= e(t('admin.settings.consent_stat_essential')) ?></span></div>
            <div><span class="stat-value small"><?= e($consentStats['last'] !== '' ? \Fortress\Core\I18n::date($consentStats['last']) : '—') ?></span><span class="stat-label"><?= e(t('admin.settings.consent_stat_last')) ?></span></div>
        </div>
    </section>

    <section class="card" id="live">
        <div class="card-head">
            <h2>◉ <?= e(t('admin.settings.live')) ?></h2>
            <span class="badge <?= $boolVal('live_enabled') ? 'badge-success' : 'badge-neutral' ?>"><?= e($boolVal('live_enabled') ? t('common.enabled') : t('common.disabled')) ?></span>
        </div>
        <label class="check">
            <input type="checkbox" name="live_enabled" value="1" <?= $boolVal('live_enabled') ? 'checked' : '' ?>>
            <span><?= e(t('admin.settings.live_enabled')) ?></span>
        </label>
        <p class="hint"><?= e(t('admin.settings.live_enabled_hint')) ?></p>
        <div class="grid-2">
            <div class="field">
                <label><?= e(t('admin.settings.live_kinds')) ?></label>
                <label class="check">
                    <input type="checkbox" name="live_video" value="1" <?= $boolVal('live_video') ? 'checked' : '' ?>>
                    <span><?= e(t('admin.live.kind_video')) ?></span>
                </label>
                <label class="check">
                    <input type="checkbox" name="live_audio" value="1" <?= $boolVal('live_audio') ? 'checked' : '' ?>>
                    <span><?= e(t('admin.live.kind_audio')) ?></span>
                </label>
            </div>
            <div class="field">
                <?php
                /* The size cap can stop a take long before the clock does: at the
                   encoder's bitrate, 20 min of video weigh ~200 MB, so a 96 MB
                   cap would cut the user off at 9 min without saying why. */
                $livePerMinute = \Fortress\Core\Live::mbPerMinute('video');
                $liveMinutes = max(1, (int) $val('live_max_minutes'));
                $liveMb = max(8, (int) $val('live_max_mb'));
                $liveBySize = max(1, (int) floor($liveMb / $livePerMinute));
                ?>
                <label for="live_max_minutes"><?= e(t('admin.settings.live_max_minutes')) ?></label>
                <input type="number" id="live_max_minutes" name="live_max_minutes" value="<?= e($val('live_max_minutes')) ?>" min="1" max="120">
                <label for="live_max_mb"><?= e(t('admin.settings.live_max_mb')) ?></label>
                <input type="number" id="live_max_mb" name="live_max_mb" value="<?= e($val('live_max_mb')) ?>" min="8" max="512">
                <p class="hint"><?= e(t('admin.settings.live_caps_hint', [
                    ':mb' => (string) $livePerMinute,
                    ':audio_mb' => (string) \Fortress\Core\Live::mbPerMinute('audio'),
                ])) ?></p>
                <?php if ($liveBySize < $liveMinutes): ?>
                    <p class="hint is-error"><?= e(t('admin.settings.live_caps_mismatch', [
                        ':mb' => (string) $livePerMinute,
                        ':size_minutes' => (string) $liveBySize,
                        ':minutes' => (string) $liveMinutes,
                        ':max_mb' => (string) $liveMb,
                    ])) ?></p>
                <?php endif; ?>
                <label for="live_retention_days"><?= e(t('admin.settings.live_retention')) ?></label>
                <input type="number" id="live_retention_days" name="live_retention_days" value="<?= e($val('live_retention_days')) ?>" min="0" max="3650">
                <p class="hint"><?= e(t('admin.settings.live_retention_hint')) ?></p>
            </div>
        </div>
        <div class="alert alert-warning"><?= e(t('admin.settings.live_note')) ?></div>
    </section>

    <div class="form-actions">
        <button type="submit" class="btn btn-primary"><?= e(t('common.save_changes')) ?></button>
    </div>
</form>