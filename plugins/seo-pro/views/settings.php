<?php
/** @var \Fortress\Plugin\PluginApi $api */
/** @var array<string, mixed> $settings */
/** @var list<array<string, mixed>> $media */
/** @var string $action */
?>
<h2><?= e($api->t('heading')) ?></h2>
<p class="muted"><?= e($api->t('lead')) ?></p>

<form method="post" action="<?= e($action) ?>" class="form">
    <?= csrf_field() ?>
    <div class="grid-2">
        <div class="field">
            <label for="twitter_site"><?= e($api->t('twitter')) ?></label>
            <input type="text" id="twitter_site" name="twitter_site" value="<?= e((string) $settings['twitter_site']) ?>" maxlength="16" placeholder="@microcms">
            <p class="hint"><?= e($api->t('twitter_hint')) ?></p>
        </div>
        <div class="field">
            <label for="organization"><?= e($api->t('organization')) ?></label>
            <input type="text" id="organization" name="organization" value="<?= e((string) $settings['organization']) ?>" maxlength="190">
            <p class="hint"><?= e($api->t('organization_hint')) ?></p>
        </div>
    </div>
    <div class="field">
        <label for="default_image"><?= e($api->t('default_image')) ?></label>
        <select id="default_image" name="default_image">
            <option value="0"><?= e($api->t('none')) ?></option>
            <?php foreach ($media as $image): ?>
                <option value="<?= (int) $image['id'] ?>" <?= (int) $settings['default_image'] === (int) $image['id'] ? 'selected' : '' ?>><?= e((string) $image['original_name']) ?></option>
            <?php endforeach; ?>
        </select>
        <p class="hint"><?= e($api->t('default_image_hint')) ?></p>
    </div>
    <label class="check">
        <input type="checkbox" name="enable_jsonld" value="1" <?= ($settings['enable_jsonld'] ?? '1') === '1' ? 'checked' : '' ?>>
        <span><?= e($api->t('jsonld')) ?></span>
    </label>
    <button type="submit" class="btn btn-primary"><?= e(t('common.save_changes')) ?></button>
</form>
