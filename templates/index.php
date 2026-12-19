<?php

declare(strict_types=1);

script('rewardhub', 'l10n');
script('rewardhub', 'domain');
script('rewardhub', 'seasonal');
script('rewardhub', 'app');
style('rewardhub', 'style');
style('rewardhub', 'seasonal-decor');

/** @var array $_ */
/** @var \OCP\IL10N $l10n */
$l10n = $_['l10n'];
?>

<div id="app-content">
<div id="rewardhub-app" class="rewardhub-app">
    <div class="rewardhub-container">
        <div class="rewardhub-header">
            <h1>RewardHub</h1>
            <p><?php p($l10n->t('Employee reward system')); ?></p>
        </div>

        <div class="rewardhub-main">
            <div class="rewardhub-points-section">
                <div class="rewardhub-points-card">
                    <div class="rewardhub-points-value" id="rewardhub-points">…</div>
                    <div class="rewardhub-points-label"><?php p($l10n->t('Points')); ?></div>
                </div>
                <div class="rewardhub-level-card">
                    <div class="rewardhub-level" id="rewardhub-level">…</div>
                    <div class="rewardhub-rank" id="rewardhub-rank">…</div>
                </div>
            </div>

            <div class="rewardhub-progress-section">
                <h3><?php p($l10n->t('Next goal')); ?></h3>
                <div class="rewardhub-progress-bar">
                    <div class="rewardhub-progress-fill" id="rewardhub-progress-fill"></div>
                </div>
                <div class="rewardhub-progress-text" id="rewardhub-progress-text">…</div>
            </div>

            <div class="rewardhub-badges-section">
                <h3><?php p($l10n->t('Badges')); ?></h3>
                <div class="rewardhub-badges" id="rewardhub-badges">
                </div>
            </div>

            <div class="rewardhub-seasonal-section" id="rewardhub-seasonal-section" hidden>
                <div class="rewardhub-seasonal-heading">
                    <div>
                        <h3><?php p($l10n->t('Bonus')); ?></h3>
                        <p><?php p($l10n->t('Done? Report the task – you get the points after it has been reviewed.')); ?></p>
                    </div>
                    <label class="rewardhub-sort-control" for="rewardhub-seasonal-events-sort">
                        <?php p($l10n->t('Sort')); ?>
                        <select id="rewardhub-seasonal-events-sort" class="rewardhub-sort-select">
                            <option value="door"><?php p($l10n->t('Period')); ?></option>
                            <option value="title"><?php p($l10n->t('Title A–Z')); ?></option>
                            <option value="points_desc"><?php p($l10n->t('Points descending')); ?></option>
                        </select>
                    </label>
                </div>
                <div class="rewardhub-seasonal-events" id="rewardhub-seasonal-events"></div>
            </div>

            <div class="rewardhub-wheel-section">
                <h3><?php p($l10n->t('Lucky wheel')); ?></h3>
                <div class="rewardhub-wheel-container">
                    <div class="rewardhub-wheel" id="rewardhub-wheel">
                        <canvas id="rewardhub-main-wheel" width="320" height="320" aria-label="<?php p($l10n->t('Lucky wheel')); ?>"></canvas>
                    </div>
                    <button class="rewardhub-wheel-button" id="rewardhub-spin-button" disabled>
                        <?php p($l10n->t('Spin for a reward')); ?>
                    </button>
                </div>
                <div class="rewardhub-wheel-result" id="rewardhub-wheel-result"></div>
            </div>

            <div class="rewardhub-activities-section">
                <h3><?php p($l10n->t('Recent activities')); ?></h3>
                <div class="rewardhub-activities" id="rewardhub-activities">
                </div>
            </div>

            <div class="rewardhub-rewards-section">
                <h3><?php p($l10n->t('Redeem rewards')); ?></h3>
                <div class="rewardhub-rewards" id="rewardhub-rewards">
                </div>
            </div>

            <div class="rewardhub-leaderboard-section" id="rewardhub-leaderboard-section">
                <h3><?php p($l10n->t('Leaderboard')); ?></h3>
                <label class="rewardhub-sort-control" for="rewardhub-public-leaderboard-sort">
                    <?php p($l10n->t('Sort')); ?>
                    <select id="rewardhub-public-leaderboard-sort" class="rewardhub-sort-select">
                        <option value="points_desc"><?php p($l10n->t('Points descending')); ?></option>
                        <option value="points_asc"><?php p($l10n->t('Points ascending')); ?></option>
                        <option value="name_asc"><?php p($l10n->t('Name A–Z')); ?></option>
                        <option value="name_desc"><?php p($l10n->t('Name Z–A')); ?></option>
                    </select>
                </label>
                <div class="rewardhub-leaderboard" id="rewardhub-leaderboard">
                </div>
            </div>
        </div>
    </div>
</div>
</div>
