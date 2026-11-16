<?php
/** @var list<string> $consentCategories */
/** @var bool $consentDecided */
/** @var list<string> $consentChoices */
/** @var string $consentPolicyUrl */
$consentAction = url('/consent');
$consentReturn = \Fortress\Core\Request::current()->path;
$consentOptional = array_values(array_filter($consentCategories, static fn (string $c): bool => $c !== 'necessary'));
?>
<div class="consent" data-consent data-endpoint="<?= e($consentAction) ?>" data-decided="<?= $consentDecided ? '1' : '0' ?>" data-choices="<?= e(implode(',', $consentChoices)) ?>">
    <section class="consent-bar<?= $consentDecided ? ' is-hidden' : '' ?>" data-consent-bar aria-labelledby="consent-title">
        <div class="container consent-inner">
            <div class="consent-copy">
                <p class="consent-kicker"><?= e(t('consent.kicker')) ?></p>
                <h2 id="consent-title"><?= e(t('consent.title')) ?></h2>
                <p><?= e(t('consent.text')) ?>
                    <?php if ($consentPolicyUrl !== ''): ?>
                        <a href="<?= e($consentPolicyUrl) ?>"><?= e(t('consent.policy')) ?></a>
                    <?php endif; ?>
                </p>
            </div>
            <div class="consent-actions">
                <form method="post" action="<?= e($consentAction) ?>" data-consent-form>
                    <?= csrf_field() ?>
                    <input type="hidden" name="decision" value="all">
                    <input type="hidden" name="return" value="<?= e($consentReturn) ?>">
                    <button class="consent-btn consent-btn-solid" type="submit"><?= e(t('consent.accept_all')) ?></button>
                </form>
                <form method="post" action="<?= e($consentAction) ?>" data-consent-form>
                    <?= csrf_field() ?>
                    <input type="hidden" name="decision" value="essential">
                    <input type="hidden" name="return" value="<?= e($consentReturn) ?>">
                    <button class="consent-btn" type="submit"><?= e(t('consent.reject')) ?></button>
                </form>
                <button class="consent-btn consent-btn-quiet" type="button" data-consent-open><?= e(t('consent.customise')) ?></button>
            </div>
        </div>
    </section>

    <dialog class="consent-dialog" data-consent-dialog aria-labelledby="consent-dialog-title">
        <form method="post" action="<?= e($consentAction) ?>" data-consent-form data-consent-custom>
            <?= csrf_field() ?>
            <input type="hidden" name="decision" value="custom">
            <input type="hidden" name="return" value="<?= e($consentReturn) ?>">
            <header class="consent-dialog-head">
                <h2 id="consent-dialog-title"><?= e(t('consent.dialog_title')) ?></h2>
                <p><?= e(t('consent.dialog_lead')) ?></p>
            </header>

            <ul class="consent-list">
                <li class="consent-item is-locked">
                    <div>
                        <h3><?= e(t('consent.cat_necessary_t')) ?></h3>
                        <p><?= e(t('consent.cat_necessary_b')) ?></p>
                    </div>
                    <span class="consent-state"><?= e(t('consent.always_on')) ?></span>
                </li>
                <?php foreach ($consentOptional as $category): ?>
                    <li class="consent-item">
                        <div>
                            <h3><?= e(t('consent.cat_' . $category . '_t')) ?></h3>
                            <p><?= e(t('consent.cat_' . $category . '_b')) ?></p>
                        </div>
                        <label class="switch">
                            <input type="checkbox" name="categories[]" value="<?= e($category) ?>" <?= in_array($category, $consentChoices, true) ? 'checked' : '' ?>>
                            <span class="switch-track" aria-hidden="true"></span>
                            <span class="sr-only"><?= e(t('consent.cat_' . $category . '_t')) ?></span>
                        </label>
                    </li>
                <?php endforeach; ?>
            </ul>

            <footer class="consent-dialog-foot">
                <?php if ($consentPolicyUrl !== ''): ?>
                    <a class="consent-policy-link" href="<?= e($consentPolicyUrl) ?>"><?= e(t('consent.what')) ?></a>
                <?php else: ?>
                    <span></span>
                <?php endif; ?>
                <div class="consent-dialog-buttons">
                    <button class="consent-btn consent-btn-line" type="button" data-consent-close><?= e(t('consent.close')) ?></button>
                    <button class="consent-btn consent-btn-solid" type="submit"><?= e(t('consent.save')) ?></button>
                </div>
            </footer>
        </form>
    </dialog>
</div>
