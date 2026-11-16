<?php
/** @var string $error */
/** @var int $retry */
?>
<h2 class="auth-title"><?= e(t('auth.twofa_title')) ?></h2>
<p class="auth-subtitle"><?= e(t('auth.twofa_subtitle')) ?></p>

<?php if ($error !== ''): ?>
    <div class="alert alert-error" role="alert"><?= e($error) ?></div>
<?php endif; ?>
<?php if ($retry > 0): ?>
    <div class="alert alert-warning"><?= e(t('auth.retry_in', [':time' => human_duration($retry)])) ?></div>
<?php endif; ?>

<form method="post" action="<?= e(url('/admin/2fa')) ?>" class="form">
    <?= csrf_field() ?>
    <div class="field">
        <label for="code"><?= e(t('auth.twofa_code')) ?></label>
        <input type="text" id="code" name="code" inputmode="numeric" autocomplete="one-time-code" required autofocus maxlength="15" placeholder="123456">
        <p class="hint"><?= e(t('auth.twofa_recovery_hint')) ?></p>
    </div>
    <button type="submit" class="btn btn-primary btn-block"><?= e(t('auth.twofa_button')) ?></button>
</form>

<p class="auth-foot"><a href="<?= e(url('/admin/login')) ?>">← <?= e(t('auth.back_to_login')) ?></a></p>
