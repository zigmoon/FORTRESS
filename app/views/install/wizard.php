<?php
/** @var string $step */
/** @var list<string> $errors */
/** @var list<array<string, mixed>> $requirements */
/** @var bool $canInstall */
/** @var list<array{name: string, label: string, available: bool, stars: int, rating: string, summary: string, recommended: string, notes: list<array{type: string, text: string}>}> $drivers */
/** @var array<string, mixed> $db */
/** @var array<string, mixed> $site */
/** @var array<string, mixed> $admin */
/** @var array<string, mixed>|null $lock */
/** @var string $cmsVersion */
?>
<?php if ($errors !== []): ?>
    <div class="alert alert-error" role="alert">
        <strong><?= e(t('install.errors_title')) ?></strong>
        <ul class="alert-list"><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul>
    </div>
<?php endif; ?>

<?php if ($step === 'forbidden'): ?>
    <p class="eyebrow">403</p>
    <h1><?= e(t('install.forbidden.title')) ?></h1>
    <p class="muted"><?= e(t('install.forbidden.body')) ?></p>
    <div class="code-card small-code">
        <pre><code><?= e(absolute_url('/install.php')) ?>?token=VOTRE_JETON</code></pre>
    </div>
    <p class="hint"><?= e(t('install.forbidden.hint')) ?></p>

<?php elseif ($step === 'locked'): ?>
    <p class="eyebrow"><?= e(t('install.locked.eyebrow')) ?></p>
    <h1><?= e(t('install.locked.title')) ?></h1>
    <p class="muted"><?= e(t('install.locked.body')) ?></p>
    <?php if ($lock !== null): ?>
        <dl class="details-list">
            <div><dt><?= e(t('install.locked.installed_at')) ?></dt><dd><?= e(\Fortress\Core\I18n::date((string) ($lock['installed_at'] ?? ''))) ?></dd></div>
            <div><dt><?= e(t('install.locked.version')) ?></dt><dd><?= e((string) ($lock['version'] ?? $cmsVersion)) ?></dd></div>
            <div><dt><?= e(t('install.locked.php')) ?></dt><dd><?= e((string) ($lock['php'] ?? PHP_VERSION)) ?></dd></div>
        </dl>
    <?php endif; ?>
    <div class="wizard-actions">
        <a class="btn btn-primary" href="<?= e(url('/admin/login')) ?>"><?= e(t('install.locked.login')) ?></a>
        <a class="btn btn-secondary" href="<?= e(url('/')) ?>"><?= e(t('nav.back_to_site')) ?></a>
    </div>
    <div class="notice">
        <strong><?= e(t('install.locked.reinstall_title')) ?></strong>
        <p><?= e(t('install.locked.reinstall_body')) ?></p>
    </div>

<?php elseif ($step === 'success'): ?>
    <div class="success-mark" aria-hidden="true">✓</div>
    <p class="eyebrow"><?= e(t('install.success.eyebrow')) ?></p>
    <h1><?= e(t('install.success.title')) ?></h1>
    <p class="lede"><?= e(t('install.success.body')) ?></p>
    <ol class="next-steps">
        <li><?= e(t('install.success.step_login')) ?></li>
        <li><?= e(t('install.success.step_2fa')) ?></li>
        <li><?= e(t('install.success.step_https')) ?></li>
        <li><?= e(t('install.success.step_backup')) ?></li>
    </ol>
    <div class="wizard-actions">
        <a class="btn btn-primary btn-lg" href="<?= e(url('/admin/login')) ?>"><?= e(t('install.success.open_admin')) ?></a>
        <a class="btn btn-secondary btn-lg" href="<?= e(url('/')) ?>"><?= e(t('install.success.view_site')) ?></a>
    </div>
    <p class="hint"><?= e(t('install.success.locked_note')) ?></p>

<?php elseif ($step === 'requirements'): ?>
    <p class="eyebrow"><?= e(t('install.steps.requirements')) ?></p>
    <h1><?= e(t('install.requirements.title')) ?></h1>
    <p class="muted"><?= e(t('install.requirements.lead')) ?></p>
    <ul class="requirements">
        <?php foreach ($requirements as $requirement): ?>
            <li class="<?= $requirement['ok'] ? 'is-ok' : ($requirement['required'] ? 'is-fail' : 'is-warn') ?>">
                <span class="req-mark" aria-hidden="true"><?= $requirement['ok'] ? '✓' : ($requirement['required'] ? '×' : '!') ?></span>
                <span class="req-body">
                    <strong><?= e($requirement['label']) ?><?= $requirement['required'] ? '' : ' <span class="badge badge-neutral">' . e(t('install.optional')) . '</span>' ?></strong>
                    <span class="muted small"><?= e($requirement['detail']) ?> — <?= e($requirement['hint']) ?></span>
                </span>
            </li>
        <?php endforeach; ?>
    </ul>
    <form method="post" action="<?= e(url('/install.php?step=requirements')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="step" value="requirements">
        <?php if ($canInstall): ?>
            <button type="submit" class="btn btn-primary btn-block"><?= e(t('install.continue')) ?></button>
        <?php else: ?>
            <div class="alert alert-error"><?= e(t('install.requirements.blocked')) ?></div>
            <button type="submit" class="btn btn-secondary btn-block" disabled><?= e(t('install.continue')) ?></button>
        <?php endif; ?>
    </form>

<?php elseif ($step === 'database'): ?>
    <p class="eyebrow"><?= e(t('install.steps.database')) ?></p>
    <h1><?= e(t('install.database.title')) ?></h1>
    <p class="muted"><?= e(t('install.database.lead')) ?></p>
    <form method="post" action="<?= e(url('/install.php?step=database')) ?>" class="form" data-db-form>
        <?= csrf_field() ?>
        <input type="hidden" name="step" value="database">
        <fieldset class="field">
            <legend><?= e(t('install.database.driver')) ?></legend>
            <div class="driver-grid">
                <?php foreach ($drivers as $driver): ?>
                    <?php $checked = ($db['driver'] ?? 'sqlite') === $driver['name']; ?>
                    <label class="driver-card <?= $checked ? 'is-selected' : '' ?> <?= $driver['available'] ? '' : 'is-disabled' ?>">
                        <input type="radio" name="driver" value="<?= e($driver['name']) ?>" <?= $checked ? 'checked' : '' ?> <?= $driver['available'] ? '' : 'disabled' ?> data-db-driver>
                        <span class="driver-head">
                            <span class="driver-name"><?= e($driver['label']) ?></span>
                            <?php if ($driver['recommended'] !== ''): ?>
                                <span class="driver-rec"><?= e($driver['recommended']) ?></span>
                            <?php endif; ?>
                        </span>
                        <span class="rating">
                            <span class="stars" aria-hidden="true"><?php for ($i = 1; $i <= 5; $i++): ?><span class="<?= $i <= $driver['stars'] ? 'on' : 'off' ?>"><?= $i <= $driver['stars'] ? '★' : '☆' ?></span><?php endfor; ?></span>
                            <span class="rating-value"><?= e($driver['rating']) ?></span>
                        </span>
                        <p class="driver-body"><?= e($driver['summary']) ?></p>
                        <ul class="driver-notes">
                            <?php foreach ($driver['notes'] as $note): ?>
                                <li class="<?= e($note['type']) ?>"><?= e($note['text']) ?></li>
                            <?php endforeach; ?>
                        </ul>
                        <span class="muted small"><?= e($driver['available'] ? t('install.database.available') : t('install.database.unavailable')) ?></span>
                    </label>
                <?php endforeach; ?>
            </div>
            <div class="alert alert-info">
                <strong><?= e(t('install.db.security_title')) ?></strong>
                <?= e(t('install.db.security_body')) ?>
            </div>
        </fieldset>
        <div class="field">
            <span class="hint"><?= e(t('install.database.sqlite_hint', [':path' => 'storage/app.db'])) ?></span>
        </div>
        <?php $serverDriver = in_array($db['driver'] ?? 'sqlite', ['mysql', 'pgsql'], true); ?>
        <div data-db-server <?= $serverDriver ? '' : 'hidden' ?>>
            <div class="grid-2">
                <div class="field">
                    <label for="host"><?= e(t('install.database.host')) ?></label>
                    <input type="text" id="host" name="host" value="<?= e((string) ($db['host'] ?? '127.0.0.1')) ?>" maxlength="190" autocomplete="off">
                </div>
                <div class="field">
                    <label for="port"><?= e(t('install.database.port')) ?></label>
                    <input type="number" id="port" name="port" value="<?= e((string) ($db['port'] ?? (($db['driver'] ?? '') === 'pgsql' ? '5432' : '3306'))) ?>" min="1" max="65535">
                </div>
            </div>
            <div class="field">
                <label for="database"><?= e(t('install.database.name')) ?></label>
                <input type="text" id="database" name="database" value="<?= e((string) ($db['database'] ?? '')) ?>" maxlength="64" autocomplete="off">
            </div>
            <div class="grid-2">
                <div class="field">
                    <label for="username"><?= e(t('install.database.user')) ?></label>
                    <input type="text" id="username" name="username" value="<?= e((string) ($db['username'] ?? '')) ?>" maxlength="190" autocomplete="username">
                </div>
                <div class="field">
                    <label for="password"><?= e(t('install.database.password')) ?></label>
                    <input type="password" id="password" name="password" value="" maxlength="200" autocomplete="current-password">
                </div>
            </div>
            <p class="hint"><?= e(t('install.database.server_hint')) ?></p>
        </div>
        <div class="wizard-actions">
            <button type="submit" class="btn btn-primary"><?= e(t('install.test_and_continue')) ?></button>
        </div>
    </form>

<?php elseif ($step === 'site'): ?>
    <p class="eyebrow"><?= e(t('install.steps.site')) ?></p>
    <h1><?= e(t('install.site.title')) ?></h1>
    <p class="muted"><?= e(t('install.site.lead')) ?></p>
    <form method="post" action="<?= e(url('/install.php?step=site')) ?>" class="form">
        <?= csrf_field() ?>
        <input type="hidden" name="step" value="site">
        <div class="field">
            <label for="site_name"><?= e(t('install.site.site_name')) ?> <span class="req">*</span></label>
            <input type="text" id="site_name" name="site_name" value="<?= e((string) $site['site_name']) ?>" required maxlength="100">
        </div>
        <div class="field">
            <label for="site_tagline"><?= e(t('install.site.tagline')) ?></label>
            <input type="text" id="site_tagline" name="site_tagline" value="<?= e((string) $site['site_tagline']) ?>" maxlength="190">
        </div>
        <div class="field">
            <label for="site_description"><?= e(t('install.site.description')) ?></label>
            <textarea id="site_description" name="site_description" rows="2" maxlength="500"><?= e((string) $site['site_description']) ?></textarea>
        </div>
        <div class="grid-2">
            <div class="field">
                <label for="base_url"><?= e(t('install.site.base_url')) ?></label>
                <input type="url" id="base_url" name="base_url" value="<?= e((string) $site['base_url']) ?>" maxlength="190" placeholder="https://example.com">
                <p class="hint"><?= e(t('install.site.base_url_hint')) ?></p>
            </div>
            <div class="field">
                <label for="contact_email"><?= e(t('install.site.contact_email')) ?></label>
                <input type="email" id="contact_email" name="contact_email" value="<?= e((string) $site['contact_email']) ?>" maxlength="190">
            </div>
        </div>
        <div class="grid-2">
            <div class="field">
                <label for="default_locale"><?= e(t('install.site.default_locale')) ?></label>
                <select id="default_locale" name="default_locale">
                    <?php foreach (FORTRESS_LOCALES as $code): ?>
                        <option value="<?= e($code) ?>" <?= $site['default_locale'] === $code ? 'selected' : '' ?>><?= e(\Fortress\Core\I18n::nativeName($code)) ?> (<?= e(strtoupper($code)) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label><?= e(t('install.site.languages')) ?></label>
                <div class="check-grid">
                    <?php foreach (FORTRESS_LOCALES as $code): ?>
                        <label class="check">
                            <input type="checkbox" name="enabled_locales[]" value="<?= e($code) ?>" <?= in_array($code, (array) $site['enabled_locales'], true) ? 'checked' : '' ?>>
                            <span><?= e(\Fortress\Core\I18n::nativeName($code)) ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <div class="field">
            <label for="security_contact"><?= e(t('install.site.security_contact')) ?></label>
            <input type="text" id="security_contact" name="security_contact" value="<?= e((string) ($site['security_contact'] ?? '')) ?>" maxlength="190" placeholder="mailto:security@example.com">
        </div>
        <label class="check">
            <input type="checkbox" name="force_https" value="1" <?= !empty($site['force_https']) ? 'checked' : '' ?>>
            <span><?= e(t('install.site.force_https')) ?></span>
        </label>
        <p class="hint"><?= e(t('install.site.force_https_hint')) ?></p>
        <div class="wizard-actions">
            <button type="submit" class="btn btn-primary"><?= e(t('install.continue')) ?></button>
        </div>
    </form>

<?php elseif ($step === 'admin'): ?>
    <p class="eyebrow"><?= e(t('install.steps.admin')) ?></p>
    <h1><?= e(t('install.admin.title')) ?></h1>
    <p class="muted"><?= e(t('install.admin.lead')) ?></p>
    <div class="alert alert-warning"><?= e(t('install.admin.warning')) ?></div>
    <form method="post" action="<?= e(url('/install.php?step=admin')) ?>" class="form">
        <?= csrf_field() ?>
        <input type="hidden" name="step" value="admin">
        <div class="grid-2">
            <div class="field">
                <label for="name"><?= e(t('install.admin.name')) ?> <span class="req">*</span></label>
                <input type="text" id="name" name="name" value="<?= e((string) $admin['name']) ?>" required maxlength="100" autocomplete="name">
            </div>
            <div class="field">
                <label for="email"><?= e(t('install.admin.email')) ?> <span class="req">*</span></label>
                <input type="email" id="email" name="email" value="<?= e((string) $admin['email']) ?>" required maxlength="190" autocomplete="email">
            </div>
        </div>
        <div class="field">
            <label for="password"><?= e(t('install.admin.password')) ?> <span class="req">*</span></label>
            <div class="input-with-action">
                <input type="password" id="password" name="password" required minlength="12" maxlength="200" autocomplete="new-password" data-password-strength>
                <button type="button" class="input-action" data-toggle-password="password" data-show-label="<?= e(t('common.show')) ?>" data-hide-label="<?= e(t('common.hide')) ?>"><?= e(t('common.show')) ?></button>
            </div>
            <div class="strength" aria-hidden="true"><span data-strength-bar></span></div>
            <p class="hint"><?= e(t('install.admin.password_hint')) ?></p>
        </div>
        <div class="field">
            <label for="password_confirm"><?= e(t('install.admin.password_confirm')) ?> <span class="req">*</span></label>
            <input type="password" id="password_confirm" name="password_confirm" required minlength="12" maxlength="200" autocomplete="new-password">
        </div>
        <div class="wizard-actions">
            <button type="submit" class="btn btn-primary btn-lg"><?= e(t('install.admin.install_button')) ?></button>
        </div>
        <p class="hint"><?= e(t('install.admin.lock_note')) ?></p>
    </form>
<?php endif; ?>
