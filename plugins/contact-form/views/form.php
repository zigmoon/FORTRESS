<?php
/** @var \Fortress\Plugin\PluginApi $api */
/** @var bool $sent */
/** @var list<string> $errors */
/** @var array<string, string> $old */
?>
<div class="contact-page">
    <h2><?= e($api->t('form_heading')) ?></h2>
    <p class="muted"><?= e($api->t('form_lead')) ?></p>

    <?php if ($sent): ?>
        <div class="alert alert-success" role="status"><?= e($api->t('success')) ?></div>
    <?php endif; ?>

    <?php if ($errors !== []): ?>
        <div class="alert alert-error" role="alert">
            <ul class="alert-list"><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul>
        </div>
    <?php endif; ?>

    <form method="post" action="<?= e($api->url('/contact')) ?>" class="form">
        <?= csrf_field() ?>
        <div class="honeypot" aria-hidden="true">
            <label for="website">Website</label>
            <input type="text" id="website" name="website" value="" tabindex="-1" autocomplete="off">
        </div>
        <div class="grid-2">
            <div class="field">
                <label for="name"><?= e($api->t('name')) ?> <span class="req">*</span></label>
                <input type="text" id="name" name="name" value="<?= e($old['name']) ?>" required maxlength="100" autocomplete="name">
            </div>
            <div class="field">
                <label for="email"><?= e($api->t('email')) ?> <span class="req">*</span></label>
                <input type="email" id="email" name="email" value="<?= e($old['email']) ?>" required maxlength="190" autocomplete="email">
            </div>
        </div>
        <div class="field">
            <label for="message"><?= e($api->t('message')) ?> <span class="req">*</span></label>
            <textarea id="message" name="message" rows="7" required minlength="10" maxlength="5000"><?= e($old['message']) ?></textarea>
            <p class="hint"><?= e($api->t('privacy')) ?></p>
        </div>
        <button type="submit" class="btn btn-primary"><?= e($api->t('submit')) ?></button>
    </form>
</div>
