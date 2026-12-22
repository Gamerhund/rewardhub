<?php

declare(strict_types=1);

script('rewardhub', 'l10n');
script('rewardhub', 'domain');
script('rewardhub', 'seasonal');
script('rewardhub', 'personal');
style('rewardhub', 'personal');
style('rewardhub', 'seasonal-decor');

/** @var array $_ */
/** @var \OCP\IL10N $l10n */
$l10n = $_['l10n'];
?>

<div id="rewardhub-personal" class="rewardhub-personal">
    <div class="rewardhub-personal-header">
        <h1><?php p($l10n->t('RewardHub – personal overview')); ?></h1>
        <p><?php p($l10n->t('Your points, ranks, badges and rewards')); ?></p>
    </div>

    <div class="rewardhub-personal-sections">
        <div class="rewardhub-personal-section">
            <h2><?php p($l10n->t('Language')); ?></h2>
            <label class="rewardhub-sort-control" for="rewardhub-language-select">
                <?php p($l10n->t('Language of RewardHub')); ?>
                <select id="rewardhub-language-select" class="rewardhub-sort-select" data-rewardhub-language-select></select>
            </label>
        </div>

        <div class="rewardhub-personal-section">
            <h2><?php p($l10n->t('Leaderboard')); ?></h2>
            <p class="rewardhub-privacy-hint"><?php p($l10n->t('Colleagues see your name and points on the leaderboard. You can hide yourself at any time.')); ?></p>
            <label class="rewardhub-sort-control" for="rewardhub-leaderboard-visible">
                <input type="checkbox" id="rewardhub-leaderboard-visible" disabled>
                <?php p($l10n->t('Show me on the leaderboard')); ?>
            </label>
        </div>

        <div class="rewardhub-personal-section">
            <h2><?php p($l10n->t('Points & rank')); ?></h2>
            <div class="rewardhub-points-overview">
                <div class="rewardhub-points-value" id="rewardhub-points">…</div>
                <div class="rewardhub-points-label"><?php p($l10n->t('Current points')); ?></div>
                <div class="rewardhub-level" id="rewardhub-level">…</div>
                <div class="rewardhub-personal-rank" id="rewardhub-rank-badge" style="margin-top: 6px; font-weight: 600; color: var(--color-primary);">…</div>
            </div>
            <div class="rewardhub-progress-section" style="margin-top: 14px;">
                <div class="rewardhub-progress-bar">
                    <div class="rewardhub-progress-fill" id="rewardhub-progress-fill" style="width: 0%;"></div>
                </div>
                <div class="rewardhub-progress-text" id="rewardhub-progress-text" style="font-size: 12px; margin-top: 4px; color: var(--color-text-maxcontrast);">…</div>
            </div>
        </div>

        <div class="rewardhub-personal-section">
            <h2><?php p($l10n->t('Last points received')); ?></h2>
            <div id="rewardhub-last-received-card" class="rewardhub-last-received-box" style="padding: 16px; background: var(--color-background-dark); border-radius: var(--border-radius); min-height: 80px;">
                <div style="color: var(--color-text-maxcontrast); font-size: 13px;"><?php p($l10n->t('Loading…')); ?></div>
            </div>
        </div>

        <div class="rewardhub-personal-section">
            <h2><?php p($l10n->t('Your awards & badges')); ?></h2>
            <div class="rewardhub-badges" id="rewardhub-badges">
            </div>
        </div>

        <div class="rewardhub-personal-section">
            <h2><?php p($l10n->t('Ways to earn points & trainings')); ?></h2>
            <label class="rewardhub-sort-control" for="rewardhub-personal-trainings-sort">
                <?php p($l10n->t('Sort')); ?>
                <select id="rewardhub-personal-trainings-sort" class="rewardhub-sort-select">
                    <option value="newest"><?php p($l10n->t('Newest first')); ?></option>
                    <option value="title"><?php p($l10n->t('Title A–Z')); ?></option>
                    <option value="points_desc"><?php p($l10n->t('Points descending')); ?></option>
                </select>
            </label>
            <div id="rewardhub-personal-trainings" class="rewardhub-trainings-list">
                <div style="color: var(--color-text-maxcontrast); font-size: 13px;"><?php p($l10n->t('Loading…')); ?></div>
            </div>
        </div>

        <div class="rewardhub-personal-section">
            <h2><?php p($l10n->t('Points shop: redeem rewards')); ?></h2>
            <div class="rewardhub-rewards" id="rewardhub-rewards">
            </div>
        </div>

        <div class="rewardhub-personal-section">
            <h2><?php p($l10n->t('Activity history')); ?></h2>
            <div class="rewardhub-activities" id="rewardhub-activities">
            </div>
        </div>
    </div>
</div>
