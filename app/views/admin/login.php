<?php
/** @var string $email */
/** @var string $error */
/** @var int $retry */
/** @var string $next */
?>
<h2 class="auth-title"><?= e(t('auth.login_title')) ?></h2>
<p class="auth-subtitle"><?= e(t('auth.login_subtitle')) ?></p>

<?php if ($error !== ''): ?>
    <div class="alert alert-error" role="alert"><?= e($error) ?></div>
<?php endif; ?>
<?php if ($retry > 0): ?>
    <div class="alert alert-warning"><?= e(t('auth.retry_in', [':time' => human_duration($retry)])) ?></div>
<?php endif; ?>

<form method="post" action="<?= e(url('/admin/login')) ?>" class="form" autocomplete="on">
    <?= csrf_field() ?>
    <input type="hidden" name="next" value="<?= e($next) ?>">
    <input type="hidden" name="username" value="" autocomplete="username">
    <div class="field">
        <label for="email"><?= e(t('auth.email')) ?></label>
        <input type="email" id="email" name="email" value="<?= e($email) ?>" required autocomplete="username" inputmode="email" maxlength="190" autofocus>
    </div>
    <div class="field">
        <label for="password"><?= e(t('auth.password')) ?></label>
        <div class="input-with-action">
            <input type="password" id="password" name="password" required autocomplete="current-password" maxlength="200">
            <button type="button" class="input-action" data-toggle-password="password" data-show-label="<?= e(t('common.show')) ?>" data-hide-label="<?= e(t('common.hide')) ?>"><?= e(t('common.show')) ?></button>
        </div>
    </div>
    <div class="field">
        <label for="code"><?= e(t('auth.code_optional')) ?></label>
        <input type="text" id="code" name="code" inputmode="numeric" pattern="[0-9A-Fa-f-]{6,15}" autocomplete="one-time-code" maxlength="15" placeholder="123456">
        <p class="hint"><?= e(t('auth.code_hint')) ?></p>
    </div>
    <button type="submit" class="btn btn-primary btn-block"><?= e(t('auth.login_button')) ?></button>
</form>

<div class="auth-security">
    <p><strong><?= e(t('auth.security_note_title')) ?></strong> <?= e(t('auth.security_note')) ?></p>
</div>
