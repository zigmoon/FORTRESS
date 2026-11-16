<?php
/** @var array{published: int, ai: int, percent: int, provider: string, engine: bool} $summary */
/** @var list<array<string, mixed>> $ledger */
$mode = \Fortress\Core\Settings::get('ai_disclosure', 'badge');
$aiCount = (int) $summary['ai'];
?>
<section class="ai-hero">
    <div class="container">
        <p class="eyebrow"><span class="ai-star" aria-hidden="true">✦</span> <?= e(t('ai.eyebrow')) ?></p>
        <h1><?= e(t('ai.page_title')) ?></h1>
        <p class="ai-lead"><?= e(t('ai.page_lead')) ?></p>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="ai-stats">
            <div class="ai-stat">
                <span class="ai-stat-value"><?= e((string) $summary['published']) ?></span>
                <span class="ai-stat-label"><?= e(t('ai.stat_published')) ?></span>
            </div>
            <div class="ai-stat">
                <span class="ai-stat-value"><?= e((string) $aiCount) ?></span>
                <span class="ai-stat-label"><?= e(t('ai.stat_ai')) ?></span>
            </div>
            <div class="ai-stat">
                <span class="ai-stat-value"><?= e($summary['percent'] . '%') ?></span>
                <span class="ai-stat-label"><?= e(t('ai.stat_share')) ?></span>
            </div>
            <div class="ai-stat">
                <span class="ai-stat-value"><?= e($summary['engine'] ? t('common.enabled') : t('common.disabled')) ?></span>
                <span class="ai-stat-label"><?= e(t('ai.stat_engine')) ?><?= $summary['provider'] !== '' ? ' · ' . e($summary['provider']) : '' ?></span>
            </div>
        </div>

        <div class="ai-answer">
            <p>
                <?php if ($aiCount === 0): ?>
                    <?= e(t('ai.answer_none')) ?>
                <?php else: ?>
                    <?= e(t('ai.answer_some', [':count' => (string) $aiCount, ':total' => (string) $summary['published']])) ?>
                <?php endif; ?>
            </p>
            <p class="muted small"><?= e(t('ai.method')) ?></p>
            <p class="hint"><?= e(t('ai.method_watermark')) ?></p>
        </div>
    </div>
</section>

<?php if ($ledger !== []): ?>
    <section class="section section-alt">
        <div class="container">
            <div class="section-head">
                <p class="eyebrow"><?= e(t('ai.ledger_eyebrow')) ?></p>
                <h2><?= e(t('ai.ledger_title')) ?></h2>
                <p class="section-lead"><?= e(t('ai.ledger_lead')) ?></p>
            </div>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th scope="col"><?= e(t('ai.col_item')) ?></th>
                            <th scope="col"><?= e(t('ai.col_type')) ?></th>
                            <th scope="col"><?= e(t('ai.col_origin')) ?></th>
                            <th scope="col"><?= e(t('ai.col_date')) ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($ledger as $row): ?>
                            <?php
                            $isAi = (int) ($row['ai_generated'] ?? 0) === 1;
                            $href = ($row['type'] === 'post' ? '/blog/' : '/') . (string) $row['slug'];
                            ?>
                            <tr>
                                <td><a href="<?= e(url($href)) ?>"><?= e((string) $row['title']) ?></a></td>
                                <td><?= e(t('content.type_' . (string) $row['type'])) ?></td>
                                <td>
                                    <?php if ($isAi): ?>
                                        <span class="ai-mark"><span aria-hidden="true">✦</span> <?= e(t('ai.mark')) ?></span>
                                    <?php else: ?>
                                        <span class="ai-human"><?= e(t('ai.human')) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td class="muted"><?= e(\Fortress\Core\I18n::date((string) ($row['published_at'] ?? $row['created_at']))) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </section>
<?php endif; ?>

<section class="section">
    <div class="container">
        <div class="ai-policy">
            <h2><?= e(t('ai.policy_title')) ?></h2>
            <ul class="ai-policy-list">
                <li><?= e(t('ai.policy_1')) ?></li>
                <li><?= e(t('ai.policy_2')) ?></li>
                <li><?= e(t('ai.policy_3')) ?></li>
            </ul>
            <?php if ($mode === 'badge'): ?>
                <p class="hint"><?= e(t('ai.policy_badge')) ?></p>
            <?php endif; ?>
        </div>
    </div>
</section>
