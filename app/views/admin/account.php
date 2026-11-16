<?php
/** @var array<string, mixed> $account */
/** @var array<string, mixed>|null $twofaSetup */
/** @var list<string>|null $recoveryCodes */
/** @var list<string> $errors */
/** @var string $activeTab */
$twofaEnabled = (int) ($account['totp_enabled'] ?? 0) === 1;
$setup = is_array($twofaSetup ?? null) ? $twofaSetup : null;
$codes = is_array($recoveryCodes ?? null) ? $recoveryCodes : [];
$activeTab = in_array($activeTab ?? '', ['profile', 'security'], true) ? $activeTab : 'profile';
$uri = '';
if ($setup !== null && !empty($setup['secret_plain'])) {
    $uri = \Fortress\Core\Totp::uri((string) $setup['secret_plain'], (string) $account['email']);
}
?>
<div class="page-head">
    <div>
        <p class="eyebrow"><?= e(t('admin.account.eyebrow')) ?></p>
        <h2><?= e(t('admin.account.heading')) ?></h2>
        <p class="muted"><?= e(t('admin.account.lead')) ?></p>
    </div>
</div>

<?php if ($errors !== []): ?>
    <div class="alert alert-error" role="alert">
        <strong><?= e(t('admin.account.fix_errors')) ?></strong>
        <ul class="alert-list"><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul>
    </div>
<?php endif; ?>

<?php if ($codes !== []): ?>
    <div class="alert alert-warning">
        <strong><?= e(t('admin.account.recovery_once')) ?></strong>
        <ul class="recovery-codes">
            <?php foreach ($codes as $code): ?><li><code><?= e((string) $code) ?></code></li><?php endforeach; ?>
        </ul>
        <p class="small"><?= e(t('admin.account.recovery_warning')) ?></p>
    </div>
<?php endif; ?>

<div class="tabs" role="tablist" aria-label="<?= e(t('admin.account.tabs')) ?>">
    <button type="button" class="tab <?= $activeTab === 'profile' ? 'is-active' : '' ?>" role="tab" data-admin-tab="profile" aria-selected="<?= $activeTab === 'profile' ? 'true' : 'false' ?>"><?= e(t('admin.account.profile_tab')) ?></button>
    <button type="button" class="tab <?= $activeTab === 'security' ? 'is-active' : '' ?>" role="tab" data-admin-tab="security" aria-selected="<?= $activeTab === 'security' ? 'true' : 'false' ?>"><?= e(t('admin.account.security_tab')) ?></button>
</div>

<section class="tab-panel <?= $activeTab === 'profile' ? 'is-active' : '' ?>" data-admin-panel="profile" <?= $activeTab === 'profile' ? '' : 'hidden' ?>>
    <div class="grid-2">
        <div class="card">
            <h3 class="card-title"><?= e(t('admin.account.profile')) ?></h3>
            <form method="post" action="<?= e(url('/admin/account')) ?>" class="form">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="profile">
                <div class="field">
                    <label for="name"><?= e(t('admin.account.name')) ?></label>
                    <input type="text" id="name" name="name" value="<?= e((string) $account['name']) ?>" required maxlength="100">
                </div>
                <div class="field">
                    <label for="email"><?= e(t('admin.account.email')) ?></label>
                    <input type="email" id="email" name="email" value="<?= e((string) $account['email']) ?>" required maxlength="190">
                </div>
                <button type="submit" class="btn btn-primary"><?= e(t('common.save_changes')) ?></button>
            </form>
        </div>
        <div class="card">
            <h3 class="card-title"><?= e(t('admin.account.info')) ?></h3>
            <dl class="details-list">
                <div><dt><?= e(t('admin.account.role')) ?></dt><dd><span class="badge badge-neutral"><?= e((string) $account['role']) ?></span></dd></div>
                <div><dt><?= e(t('admin.account.created')) ?></dt><dd><?= e(\Fortress\Core\I18n::date((string) $account['created_at'])) ?></dd></div>
                <div><dt><?= e(t('admin.account.last_login')) ?></dt><dd><?= e($account['last_login_at'] !== null ? \Fortress\Core\I18n::date((string) $account['last_login_at']) : t('common.never')) ?></dd></div>
                <div><dt><?= e(t('admin.account.2fa')) ?></dt><dd><span class="badge <?= $twofaEnabled ? 'badge-success' : 'badge-warning' ?>"><?= $twofaEnabled ? e(t('common.enabled')) : e(t('common.disabled')) ?></span></dd></div>
            </dl>
        </div>
    </div>
</section>

<section class="tab-panel <?= $activeTab === 'security' ? 'is-active' : '' ?>" id="security" data-admin-panel="security" <?= $activeTab === 'security' ? '' : 'hidden' ?>>
    <div class="grid-2">
        <div class="card">
            <h3 class="card-title"><?= e(t('admin.account.change_password')) ?></h3>
            <p class="hint"><?= e(t('admin.account.password_hint')) ?></p>
            <form method="post" action="<?= e(url('/admin/account')) ?>" class="form">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="password">
                <div class="field">
                    <label for="current_password"><?= e(t('admin.account.current_password')) ?></label>
                    <input type="password" id="current_password" name="current_password" required autocomplete="current-password" maxlength="200">
                </div>
                <div class="field">
                    <label for="password"><?= e(t('admin.account.new_password')) ?></label>
                    <div class="input-with-action">
                        <input type="password" id="password" name="password" required autocomplete="new-password" minlength="12" maxlength="200" data-password-strength>
                        <button type="button" class="input-action" data-toggle-password="password" data-show-label="<?= e(t('common.show')) ?>" data-hide-label="<?= e(t('common.hide')) ?>"><?= e(t('common.show')) ?></button>
                    </div>
                    <div class="strength" aria-hidden="true"><span data-strength-bar></span></div>
                    <p class="hint"><?= e(t('admin.account.password_rules')) ?></p>
                </div>
                <div class="field">
                    <label for="password_confirm"><?= e(t('admin.account.confirm_password')) ?></label>
                    <input type="password" id="password_confirm" name="password_confirm" required autocomplete="new-password" minlength="12" maxlength="200">
                </div>
                <button type="submit" class="btn btn-primary"><?= e(t('admin.account.update_password')) ?></button>
            </form>
        </div>

        <div class="card">
            <h3 class="card-title"><?= e(t('admin.account.2fa_title')) ?></h3>

            <?php if ($twofaEnabled): ?>
                <p><span class="badge badge-success"><?= e(t('admin.account.2fa_active')) ?></span></p>
                <p class="muted"><?= e(t('admin.account.2fa_active_hint')) ?></p>
                <details class="danger-zone">
                    <summary><?= e(t('admin.account.2fa_disable')) ?></summary>
                    <form method="post" action="<?= e(url('/admin/account')) ?>" class="form" data-confirm="<?= e(t('admin.account.confirm_disable_2fa')) ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="2fa_disable">
                        <div class="field">
                            <label for="disable_password"><?= e(t('admin.account.current_password')) ?></label>
                            <input type="password" id="disable_password" name="password" required autocomplete="current-password" maxlength="200">
                        </div>
                        <div class="field">
                            <label for="disable_code"><?= e(t('auth.code')) ?></label>
                            <input type="text" id="disable_code" name="code" required inputmode="numeric" autocomplete="one-time-code" maxlength="15">
                        </div>
                        <button type="submit" class="btn btn-danger"><?= e(t('admin.account.2fa_disable_button')) ?></button>
                    </form>
                </details>
            <?php elseif ($setup !== null): ?>
                <p><?= e(t('admin.account.2fa_setup_intro')) ?></p>
                <div class="field">
                    <label><?= e(t('admin.account.2fa_secret')) ?></label>
                    <div class="copy-row">
                        <code class="api-key-value"><?= e((string) ($setup['secret_plain'] ?? '')) ?></code>
                        <button type="button" class="btn btn-secondary btn-sm" data-copy="<?= e((string) ($setup['secret_plain'] ?? '')) ?>" data-copied-label="<?= e(t('common.copied')) ?>"><?= e(t('common.copy')) ?></button>
                    </div>
                </div>
                <div class="field">
                    <label><?= e(t('admin.account.2fa_uri')) ?></label>
                    <code class="uri-value"><?= e($uri) ?></code>
                </div>
                <p class="hint"><?= e(t('admin.account.2fa_manual')) ?></p>
                <?php if (!empty($setup['plain_codes']) && is_array($setup['plain_codes'])): ?>
                    <p><strong><?= e(t('admin.account.recovery_codes')) ?></strong></p>
                    <ul class="recovery-codes">
                        <?php foreach ($setup['plain_codes'] as $code): ?><li><code><?= e((string) $code) ?></code></li><?php endforeach; ?>
                    </ul>
                <?php endif; ?>
                <form method="post" action="<?= e(url('/admin/account')) ?>" class="form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="2fa_enable">
                    <div class="field">
                        <label for="enable_code"><?= e(t('admin.account.2fa_confirm')) ?></label>
                        <input type="text" id="enable_code" name="code" required inputmode="numeric" autocomplete="one-time-code" maxlength="6" placeholder="123456">
                    </div>
                    <button type="submit" class="btn btn-primary"><?= e(t('admin.account.2fa_enable_button')) ?></button>
                </form>
            <?php else: ?>
                <p><span class="badge badge-warning"><?= e(t('admin.account.2fa_inactive')) ?></span></p>
                <p class="muted"><?= e(t('admin.account.2fa_inactive_hint')) ?></p>
                <form method="post" action="<?= e(url('/admin/account')) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="2fa_begin">
                    <button type="submit" class="btn btn-primary"><?= e(t('admin.account.2fa_start')) ?></button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</section>
