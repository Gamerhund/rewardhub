<?php

declare(strict_types=1);

script('rewardhub', 'l10n');
script('rewardhub', 'domain');
script('rewardhub', 'seasonal');
script('rewardhub', 'admin');
style('rewardhub', 'admin');

/** @var array $_ */
/** @var \OCP\IL10N $l10n */
$l10n = $_['l10n'];
?>

<div id="rewardhub-admin" class="rewardhub-admin">
    <div class="rewardhub-admin-header">
        <h1><?php p($l10n->t('RewardHub administration')); ?></h1>
        <p><?php p($l10n->t('Award points, set rules and define rewards')); ?></p>
    </div>

    <div class="rewardhub-admin-sections">
        <div class="rewardhub-admin-section">
            <h2><?php p($l10n->t('Award points')); ?></h2>
            <form id="rewardhub-award-form" class="rewardhub-form">
                <div class="rewardhub-form-group">
                    <label for="rewardhub-user"><?php p($l10n->t('User')); ?></label>
                    <select id="rewardhub-user" name="user" required>
                        <option value=""><?php p($l10n->t('Select user…')); ?></option>
                    </select>
                </div>
                <div class="rewardhub-form-group">
                    <label for="rewardhub-points"><?php p($l10n->t('Points')); ?></label>
                    <input type="number" id="rewardhub-points" name="points" required placeholder="<?php p($l10n->t('e.g. 10')); ?>">
                </div>
                <div class="rewardhub-form-group">
                    <label for="rewardhub-reason"><?php p($l10n->t('Reason')); ?></label>
                    <input type="text" id="rewardhub-reason" name="reason" required placeholder="<?php p($l10n->t('e.g. praised by a customer, helped a colleague …')); ?>">
                </div>
                <div class="rewardhub-form-group">
                    <label for="rewardhub-comment"><?php p($l10n->t('Comment (optional)')); ?></label>
                    <textarea id="rewardhub-comment" name="comment" rows="3"></textarea>
                </div>
                <div class="rewardhub-form-actions">
                    <button type="submit" class="rewardhub-button rewardhub-button-primary"><?php p($l10n->t('Award points')); ?></button>
                    <button type="button" class="rewardhub-button rewardhub-button-secondary" id="rewardhub-deduct-button"><?php p($l10n->t('Deduct points')); ?></button>
                </div>
            </form>
        </div>

        <div class="rewardhub-admin-section">
            <h2><?php p($l10n->t('Manage rewards')); ?></h2>
            <div class="rewardhub-rewards-list" id="rewardhub-admin-rewards">
            </div>
            <form id="rewardhub-add-reward-form" class="rewardhub-form">
                <h3><?php p($l10n->t('Add new reward')); ?></h3>
                <div class="rewardhub-form-group">
                    <label for="rewardhub-new-reward-points"><?php p($l10n->t('Points')); ?></label>
                    <input type="number" id="rewardhub-new-reward-points" name="points" required placeholder="<?php p($l10n->t('e.g. 50')); ?>">
                </div>
                <div class="rewardhub-form-group">
                    <label for="rewardhub-new-reward-name"><?php p($l10n->t('Reward')); ?></label>
                    <input type="text" id="rewardhub-new-reward-name" name="reward" required placeholder="<?php p($l10n->t('e.g. coffee')); ?>">
                </div>
                <div class="rewardhub-form-actions">
                    <button type="submit" class="rewardhub-button rewardhub-button-primary"><?php p($l10n->t('Add reward')); ?></button>
                </div>
            </form>
        </div>

        <div class="rewardhub-admin-section">
            <h2><?php p($l10n->t('Leaderboard')); ?></h2>
            <p class="rewardhub-section-desc"><?php p($l10n->t('All employees, sorted by points. Use the button on the right to choose who appears in the public widget.')); ?></p>
            <label class="rewardhub-sort-control" for="rewardhub-admin-user-sort">
                <?php p($l10n->t('Sort')); ?>
                <select id="rewardhub-admin-user-sort" class="rewardhub-sort-select">
                    <option value="points_desc"><?php p($l10n->t('Points descending')); ?></option>
                    <option value="points_asc"><?php p($l10n->t('Points ascending')); ?></option>
                    <option value="name_asc"><?php p($l10n->t('Name A–Z')); ?></option>
                    <option value="name_desc"><?php p($l10n->t('Name Z–A')); ?></option>
                </select>
            </label>
            <div class="rewardhub-admin-leaderboard" id="rewardhub-admin-leaderboard">
            </div>
        </div>

        <div class="rewardhub-admin-section">
            <h2><?php p($l10n->t('Configure levels & ranks')); ?></h2>
            <p class="rewardhub-section-desc"><?php p($l10n->t('Define the ranks and the points a user needs to reach each one.')); ?></p>
            <form id="rewardhub-levels-form" class="rewardhub-form">
                <div id="rewardhub-levels-dynamic-container" class="rewardhub-levels-dynamic">
                </div>
                <div class="rewardhub-form-actions">
                    <button type="button" class="rewardhub-button rewardhub-button-secondary" id="rewardhub-add-level-row-btn"><?php p($l10n->t('+ Add another rank')); ?></button>
                    <button type="submit" class="rewardhub-button rewardhub-button-primary"><?php p($l10n->t('Save ranks')); ?></button>
                </div>
            </form>
        </div>

        <div class="rewardhub-admin-section">
            <h2><?php p($l10n->t('Manage lucky wheel prizes')); ?></h2>
            <div class="rewardhub-wheel-prizes-list" id="rewardhub-admin-wheel-prizes">
            </div>
            <form id="rewardhub-add-prize-form" class="rewardhub-form">
                <h3><?php p($l10n->t('Add new prize')); ?></h3>
                <div class="rewardhub-form-group">
                    <label for="rewardhub-prize-name"><?php p($l10n->t('Prize name')); ?></label>
                    <input type="text" id="rewardhub-prize-name" name="prize_name" required placeholder="<?php p($l10n->t('e.g. coffee, 15 min break, 25 bonus points')); ?>">
                </div>
                <div class="rewardhub-form-group">
                    <label for="rewardhub-prize-points"><?php p($l10n->t('Points (optional, 0 for a non-cash prize)')); ?></label>
                    <input type="number" id="rewardhub-prize-points" name="points" value="0" min="0">
                </div>
                <div class="rewardhub-form-group">
                    <label for="rewardhub-prize-weight"><?php p($l10n->t('Probability / weight')); ?></label>
                    <input type="number" id="rewardhub-prize-weight" name="weight" value="10" min="1">
                </div>
                <div class="rewardhub-form-actions">
                    <button type="submit" class="rewardhub-button rewardhub-button-primary"><?php p($l10n->t('Add prize')); ?></button>
                </div>
            </form>
        </div>

        <div class="rewardhub-admin-section">
            <h2><?php p($l10n->t('Trainings & calendar events')); ?></h2>
            <form id="rewardhub-training-form" class="rewardhub-form">
                <h3><?php p($l10n->t('Create new event / training')); ?></h3>
                <div class="rewardhub-form-group">
                    <label for="rewardhub-training-name"><?php p($l10n->t('Name / topic')); ?></label>
                    <input type="text" id="rewardhub-training-name" name="training_name" required placeholder="<?php p($l10n->t('e.g. Nextcloud training, fire safety …')); ?>">
                </div>
                <div class="rewardhub-form-group">
                    <label for="rewardhub-training-calendar-id"><?php p($l10n->t('Calendar event ID / link (optional)')); ?></label>
                    <input type="text" id="rewardhub-training-calendar-id" name="calendar_event_id" placeholder="<?php p($l10n->t('e.g. event-1234')); ?>">
                </div>
                <div class="rewardhub-form-group">
                    <label for="rewardhub-training-points"><?php p($l10n->t('Total points')); ?></label>
                    <input type="number" id="rewardhub-training-points" name="training_points" required value="100" min="1">
                </div>
                <div class="rewardhub-form-group">
                    <label for="rewardhub-training-participants"><?php p($l10n->t('Maximum number of participants')); ?></label>
                    <input type="number" id="rewardhub-training-participants" name="training_participants" required value="3" min="1">
                </div>
                <div class="rewardhub-form-group">
                    <label for="rewardhub-training-distribution"><?php p($l10n->t('Point distribution')); ?></label>
                    <select id="rewardhub-training-distribution" name="training_distribution">
                        <option value="equal"><?php p($l10n->t('Split equally (e.g. 100 points / 3 people = 33 P each)')); ?></option>
                        <option value="first_only"><?php p($l10n->t('Only the first / fastest gets all points')); ?></option>
                        <option value="top_three"><?php p($l10n->t('Top 3 tiers (1st 50%%, 2nd 30%%, 3rd 20%%)')); ?></option>
                    </select>
                </div>
                <div class="rewardhub-form-actions">
                    <button type="submit" class="rewardhub-button rewardhub-button-primary"><?php p($l10n->t('Create event')); ?></button>
                </div>
            </form>

            <h3 style="margin-top: 24px;"><?php p($l10n->t('Active trainings & participants')); ?></h3>
            <label class="rewardhub-sort-control" for="rewardhub-admin-trainings-sort">
                <?php p($l10n->t('Sort')); ?>
                <select id="rewardhub-admin-trainings-sort" class="rewardhub-sort-select">
                    <option value="open_first"><?php p($l10n->t('Open first')); ?></option>
                    <option value="newest"><?php p($l10n->t('Newest first')); ?></option>
                    <option value="title"><?php p($l10n->t('Title A–Z')); ?></option>
                    <option value="points_desc"><?php p($l10n->t('Points descending')); ?></option>
                </select>
            </label>
            <div id="rewardhub-admin-trainings-list" class="rewardhub-trainings-list">
            </div>
        </div>

        <div class="rewardhub-admin-section">
            <h2><?php p($l10n->t('Bonus')); ?></h2>
            <p class="rewardhub-section-desc"><?php p($l10n->t('Create bonus tasks with free text. Employees report them as done; the points are only credited after your review.')); ?> <strong id="rewardhub-bonus-state"><?php p($l10n->t('Bonus is turned off for employees')); ?></strong> – <?php p($l10n->t('turn it on under “General settings”.')); ?></p>
            <form id="rewardhub-seasonal-event-form" class="rewardhub-form">
                <h3><?php p($l10n->t('Create new bonus task')); ?></h3>
                <div class="rewardhub-form-group">
                    <label for="rewardhub-seasonal-title"><?php p($l10n->t('Task title')); ?></label>
                    <input type="text" id="rewardhub-seasonal-title" name="title" maxlength="128" required>
                </div>
                <div class="rewardhub-form-group">
                    <label for="rewardhub-seasonal-description"><?php p($l10n->t('Description')); ?></label>
                    <textarea id="rewardhub-seasonal-description" name="description" rows="3" maxlength="2000"></textarea>
                </div>
                <div class="rewardhub-form-group">
                    <label for="rewardhub-seasonal-points"><?php p($l10n->t('Points after review')); ?></label>
                    <input type="number" id="rewardhub-seasonal-points" name="points" value="10" min="1" max="100000" required>
                </div>
                <details class="rewardhub-bonus-advanced">
                    <summary><?php p($l10n->t('Advanced: only offer during a specific period')); ?></summary>
                    <div class="rewardhub-form-group">
                        <label for="rewardhub-seasonal-season"><?php p($l10n->t('Period')); ?></label>
                        <select id="rewardhub-seasonal-season" name="season">
                            <option value="bonus" selected><?php p($l10n->t('Always (all year)')); ?></option>
                            <option value="christmas"><?php p($l10n->t('Christmas (Dec 1–26)')); ?></option>
                            <option value="easter"><?php p($l10n->t('Easter (Good Friday – Easter Monday)')); ?></option>
                            <option value="halloween"><?php p($l10n->t('Halloween (Oct 24 – Nov 1)')); ?></option>
                            <option value="silvester"><?php p($l10n->t('New Year\'s Eve (Dec 27–31)')); ?></option>
                            <option value="newyear"><?php p($l10n->t('New Year (Jan 1–7)')); ?></option>
                            <option value="spring"><?php p($l10n->t('Spring')); ?></option>
                            <option value="summer"><?php p($l10n->t('Summer')); ?></option>
                            <option value="autumn"><?php p($l10n->t('Autumn')); ?></option>
                            <option value="winter"><?php p($l10n->t('Winter')); ?></option>
                        </select>
                    </div>
                    <div class="rewardhub-form-group" id="rewardhub-seasonal-door-group" hidden>
                        <label for="rewardhub-seasonal-door"><?php p($l10n->t('Day within the period (optional)')); ?></label>
                        <input type="number" id="rewardhub-seasonal-door" name="door_number" value="0" min="0" max="23">
                        <p class="rewardhub-section-desc"><?php p($l10n->t('Only for Christmas, Easter and Halloween: the task opens on this day. 0 = random free day.')); ?></p>
                    </div>
                </details>
                <div class="rewardhub-form-actions">
                    <button type="submit" class="rewardhub-button rewardhub-button-primary"><?php p($l10n->t('Create bonus task')); ?></button>
                </div>
            </form>
            <h3><?php p($l10n->t('Bonus tasks')); ?></h3>
            <label class="rewardhub-sort-control" for="rewardhub-admin-seasonal-sort">
                <?php p($l10n->t('Sort')); ?>
                <select id="rewardhub-admin-seasonal-sort" class="rewardhub-sort-select">
                    <option value="door"><?php p($l10n->t('Period')); ?></option>
                    <option value="title"><?php p($l10n->t('Title A–Z')); ?></option>
                    <option value="points_desc"><?php p($l10n->t('Points descending')); ?></option>
                </select>
            </label>
            <div id="rewardhub-admin-seasonal-events" class="rewardhub-seasonal-admin-list"></div>
            <h3><?php p($l10n->t('Open submissions')); ?></h3>
            <label class="rewardhub-sort-control" for="rewardhub-admin-seasonal-claims-sort">
                <?php p($l10n->t('Sort')); ?>
                <select id="rewardhub-admin-seasonal-claims-sort" class="rewardhub-sort-select">
                    <option value="newest"><?php p($l10n->t('Newest first')); ?></option>
                    <option value="name"><?php p($l10n->t('Name A–Z')); ?></option>
                    <option value="points_desc"><?php p($l10n->t('Points descending')); ?></option>
                </select>
            </label>
            <div id="rewardhub-admin-seasonal-claims" class="rewardhub-seasonal-admin-list"></div>
        </div>

        <div class="rewardhub-admin-section">
            <h2><?php p($l10n->t('General settings')); ?></h2>
            <form id="rewardhub-settings-form" class="rewardhub-form">
                <h3><?php p($l10n->t('Design')); ?></h3>
                <div class="rewardhub-form-group">
                    <label>
                        <input type="checkbox" id="rewardhub-seasonal-design-enabled" name="seasonal_design_enabled" checked>
                        <?php p($l10n->t('Enable seasonal designs automatically')); ?>
                    </label>
                    <p class="rewardhub-section-desc"><?php p($l10n->t('Turns on holiday and season colours automatically for the matching dates. You can turn off individual themes here.')); ?></p>
                    <fieldset class="rewardhub-theme-options">
                        <legend><?php p($l10n->t('Design themes')); ?></legend>
                        <label><input type="checkbox" data-seasonal-theme="easter" checked> <?php p($l10n->t('Easter')); ?></label>
                        <label><input type="checkbox" data-seasonal-theme="halloween" checked> <?php p($l10n->t('Halloween')); ?></label>
                        <label><input type="checkbox" data-seasonal-theme="christmas" checked> <?php p($l10n->t('Christmas')); ?></label>
                        <label><input type="checkbox" data-seasonal-theme="silvester" checked> <?php p($l10n->t('New Year\'s Eve')); ?></label>
                        <label><input type="checkbox" data-seasonal-theme="newyear" checked> <?php p($l10n->t('New Year')); ?></label>
                        <label><input type="checkbox" data-seasonal-theme="spring" checked> <?php p($l10n->t('Spring')); ?></label>
                        <label><input type="checkbox" data-seasonal-theme="summer" checked> <?php p($l10n->t('Summer')); ?></label>
                        <label><input type="checkbox" data-seasonal-theme="autumn" checked> <?php p($l10n->t('Autumn')); ?></label>
                        <label><input type="checkbox" data-seasonal-theme="winter" checked> <?php p($l10n->t('Winter')); ?></label>
                    </fieldset>
                </div>
                <h3><?php p($l10n->t('Features')); ?></h3>
                <div class="rewardhub-form-group">
                    <label>
                        <input type="checkbox" id="rewardhub-bonus-enabled" name="bonus_enabled">
                        <?php p($l10n->t('Show bonus to employees')); ?>
                    </label>
                    <p class="rewardhub-section-desc"><?php p($l10n->t('Off by default. When on, “Bonus” appears on the RewardHub page and in the dashboard widget.')); ?></p>
                </div>
                <div class="rewardhub-form-group">
                    <label>
                        <input type="checkbox" id="rewardhub-leaderboard-enabled" name="leaderboard_enabled" checked>
                        <?php p($l10n->t('Show leaderboard in the widget')); ?>
                    </label>
                </div>
                <div class="rewardhub-form-group">
                    <label>
                        <input type="checkbox" id="rewardhub-wheel-enabled" name="wheel_enabled" checked>
                        <?php p($l10n->t('Enable lucky wheel')); ?>
                    </label>
                </div>
                <div class="rewardhub-form-group">
                    <label for="rewardhub-wheel-threshold"><?php p($l10n->t('Minimum points to spin')); ?></label>
                    <input type="number" id="rewardhub-wheel-threshold" name="wheel_threshold" value="100" min="0">
                </div>
                <div class="rewardhub-form-group">
                    <label for="rewardhub-wheel-cooldown"><?php p($l10n->t('Cooldown (hours)')); ?></label>
                    <input type="number" id="rewardhub-wheel-cooldown" name="wheel_cooldown" value="24" min="1">
                </div>
                <div class="rewardhub-form-actions">
                    <button type="submit" class="rewardhub-button rewardhub-button-primary"><?php p($l10n->t('Save settings')); ?></button>
                </div>
            </form>
        </div>

        <div class="rewardhub-admin-section">
            <h2><?php p($l10n->t('Configure badges')); ?></h2>
            <p class="rewardhub-section-desc"><?php p($l10n->t('Define the condition under which an employee automatically receives a badge.')); ?></p>
            <div id="rewardhub-admin-badges" class="rewardhub-admin-badges-list">
            </div>

            <h3 style="margin-top: 24px;"><?php p($l10n->t('Add new badge')); ?></h3>
            <form id="rewardhub-add-badge-form" class="rewardhub-form">
                <div class="rewardhub-form-group">
                    <label for="rewardhub-badge-name"><?php p($l10n->t('Name')); ?></label>
                    <input type="text" id="rewardhub-badge-name" name="name" required placeholder="<?php p($l10n->t('e.g. early bird')); ?>">
                </div>
                <div class="rewardhub-form-group">
                    <label for="rewardhub-badge-description"><?php p($l10n->t('Description')); ?></label>
                    <input type="text" id="rewardhub-badge-description" name="description" placeholder="<?php p($l10n->t('e.g. on time for the early shift 5 times')); ?>">
                </div>
                <div class="rewardhub-form-group">
                    <label for="rewardhub-badge-condition-type"><?php p($l10n->t('Condition')); ?></label>
                    <select id="rewardhub-badge-condition-type" name="conditionType">
                        <option value="points_total"><?php p($l10n->t('Total points reached')); ?></option>
                        <option value="activity_count"><?php p($l10n->t('Number of point entries reached')); ?></option>
                        <option value="reason_count"><?php p($l10n->t('Specific reason awarded X times')); ?></option>
                    </select>
                </div>
                <div class="rewardhub-form-group" id="rewardhub-badge-reason-group" style="display: none;">
                    <label for="rewardhub-badge-reason"><?php p($l10n->t('Reason contains')); ?></label>
                    <input type="text" id="rewardhub-badge-reason" name="reasonFilter" placeholder="<?php p($l10n->t('e.g. help')); ?>">
                </div>
                <div class="rewardhub-form-group">
                    <label for="rewardhub-badge-threshold"><?php p($l10n->t('Threshold')); ?></label>
                    <input type="number" id="rewardhub-badge-threshold" name="threshold" value="10" min="1">
                </div>
                <div class="rewardhub-form-actions">
                    <button type="submit" class="rewardhub-button rewardhub-button-primary"><?php p($l10n->t('Add badge')); ?></button>
                </div>
            </form>
        </div>

        <div class="rewardhub-admin-section">
            <h2><?php p($l10n->t('Recent redemptions')); ?></h2>
            <p class="rewardhub-section-desc"><?php p($l10n->t('Who recently exchanged points for what – as a record, without having to ask.')); ?></p>
            <div id="rewardhub-admin-redemptions" class="rewardhub-admin-redemptions-list">
            </div>
        </div>
    </div>
</div>
