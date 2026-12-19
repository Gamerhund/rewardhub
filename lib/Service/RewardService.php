<?php

declare(strict_types=1);

namespace OCA\RewardHub\Service;

use OCP\DB\Exception as DbException;
use OCP\DB\QueryBuilder\IQueryBuilder;
use OCP\IDBConnection;
use OCP\IGroupManager;
use OCP\IL10N;
use OCP\IUserManager;
use OCP\IUserSession;
use OCP\Notification\IManager;

class RewardService {
    private const SEASONAL_THEMES = ['spring', 'summer', 'autumn', 'winter', 'easter', 'halloween', 'christmas', 'silvester', 'newyear'];
    private const CALENDAR_DOORS = ['christmas' => 23, 'easter' => 4, 'halloween' => 8];
    // Bonus-Aufgaben ohne Zeitraum, immer offen
    private const BONUS_SEASON = 'bonus';
    private const DATETIME_FORMAT = 'Y-m-d H:i:s';
    // Glücksrad-Buchungen erkennt man am Text im Grund (seit 1.0 so gespeichert)
    private const WHEEL_REASON_PATTERN = '%Glücksrad%';
    private const HOURS_SUFFIX = ' hours';
    private const SEASON_LABELS = [
        'spring' => 'Frühling', 'summer' => 'Sommer', 'autumn' => 'Herbst', 'winter' => 'Winter',
        'easter' => 'Ostern', 'halloween' => 'Halloween', 'christmas' => 'Weihnachten',
        'silvester' => 'Silvester', 'newyear' => 'Neujahr', 'bonus' => 'Bonus'
    ];
    private IDBConnection $db;
    private IUserSession $userSession;
    private IGroupManager $groupManager;
    private IUserManager $userManager;
    private IManager $notificationManager;

    private LanguageService $languages;
    private ?IL10N $l10n = null;

    public function __construct(IDBConnection $db, IUserSession $userSession, IGroupManager $groupManager, IUserManager $userManager, IManager $notificationManager, LanguageService $languages) {
        $this->db = $db;
        $this->userSession = $userSession;
        $this->groupManager = $groupManager;
        $this->userManager = $userManager;
        $this->notificationManager = $notificationManager;
        $this->languages = $languages;
    }

    /** Übersetzungen in der Sprache des angemeldeten Benutzers. */
    private function l(): IL10N {
        return $this->l10n ??= $this->languages->getL10N();
    }

    public function seasonLabel(string $season): string {
        $labels = [
            'spring' => $this->l()->t('Spring'),
            'summer' => $this->l()->t('Summer'),
            'autumn' => $this->l()->t('Autumn'),
            'winter' => $this->l()->t('Winter'),
            'easter' => $this->l()->t('Easter'),
            'halloween' => $this->l()->t('Halloween'),
            'christmas' => $this->l()->t('Christmas'),
            'silvester' => $this->l()->t('New Year\'s Eve'),
            'newyear' => $this->l()->t('New Year'),
            'bonus' => $this->l()->t('Bonus'),
        ];
        return $labels[$season] ?? $season;
    }

    /**
     * Systemgründe werden auf Deutsch gespeichert (die Abklingzeit sucht z. B. nach "Glücksrad"),
     * angezeigt werden sie in der Sprache des Benutzers.
     */
    public function describeReason(string $reason): string {
        $prefixes = [
            'Belohnung eingelöst: ' => fn (string $value) => $this->l()->t('Reward redeemed: %s', [$value]),
            'Glücksrad gewonnen: ' => fn (string $value) => $this->l()->t('Lucky wheel win: %s', [$value]),
            'Glücksrad gedreht: ' => fn (string $value) => $this->l()->t('Lucky wheel spin: %s', [$value]),
            'Schulung abgeschlossen: ' => fn (string $value) => $this->l()->t('Training completed: %s', [$value]),
            'Bonus: ' => fn (string $value) => $this->l()->t('Bonus: %s', [$value]),
        ];
        foreach ($prefixes as $prefix => $describe) {
            if (str_starts_with($reason, $prefix)) {
                return $describe(substr($reason, strlen($prefix)));
            }
        }
        return $reason;
    }

    public function describeComment(string $comment): string {
        if (preg_match('/^Tag (\d+)$/', $comment, $m) === 1) {
            return $this->l()->t('Day %s', [$m[1]]);
        }
        if (preg_match('/^Teilnahme Platz #(\d+)$/', $comment, $m) === 1) {
            return $this->l()->t('Participation, place #%s', [$m[1]]);
        }
        $season = array_search($comment, self::SEASON_LABELS, true);
        return $season !== false ? $this->seasonLabel($season) : $comment;
    }

    public function getDb(): IDBConnection {
        return $this->db;
    }

    public function isAdmin(string $userId): bool {
        return $this->groupManager->isAdmin($userId);
    }

    public function userExists(string $userId): bool {
        return $userId !== '' && $this->userManager->userExists($userId);
    }

    /**
     * Sperre über den UNIQUE-Index auf reward_config.config_key, gegen parallele
     * Anfragen (doppelt drehen, doppelt einlösen). Nicht in einer Transaktion aufrufen.
     */
    private function withLock(string $scope, callable $callback, string $busyMessage): array {
        $key = 'lock:' . substr(hash('sha256', $scope), 0, 40);
        if (!$this->acquireLock($key)) {
            return ['success' => false, 'error' => $busyMessage];
        }
        try {
            return $callback();
        } finally {
            $release = $this->db->prepare('DELETE FROM *PREFIX*reward_config WHERE config_key = ?');
            $release->execute([$key]);
            $release->closeCursor();
        }
    }

    /** false, wenn die Zeile wegen eines UNIQUE-Index schon existiert */
    private function insertUnique(string $table, array $values): bool {
        $qb = $this->db->getQueryBuilder();
        $qb->insert($table);
        foreach ($values as $column => $value) {
            $qb->setValue($column, $qb->createNamedParameter($value, is_int($value) ? IQueryBuilder::PARAM_INT : IQueryBuilder::PARAM_STR));
        }
        try {
            $qb->executeStatement();
            return true;
        } catch (DbException $e) {
            if ($e->getReason() === DbException::REASON_UNIQUE_CONSTRAINT_VIOLATION) {
                return false;
            }
            throw $e;
        }
    }

    private function acquireLock(string $key): bool {
        for ($attempt = 0; $attempt < 2; $attempt++) {
            if ($this->insertUnique('reward_config', ['config_key' => $key, 'config_value' => (string)time()])) {
                return true;
            }
            // hängengebliebene Sperre nach 60 s freigeben
            $query = $this->db->prepare('SELECT config_value FROM *PREFIX*reward_config WHERE config_key = ?');
            $result = $query->execute([$key]);
            $row = $result->fetch();
            $query->closeCursor();
            if ($row && (int)$row['config_value'] < time() - 60) {
                $stale = $this->db->prepare('DELETE FROM *PREFIX*reward_config WHERE config_key = ? AND config_value = ?');
                $stale->execute([$key, $row['config_value']]);
                $stale->closeCursor();
                continue;
            }
            return false;
        }
        return false;
    }

    public function getUserPoints(string $userId): int {
        $query = $this->db->prepare('SELECT COALESCE(SUM(points), 0) as total FROM *PREFIX*reward_points WHERE `user` = ?');
        $result = $query->execute([$userId]);
        $row = $result->fetch();
        $query->closeCursor();

        return (int)($row['total'] ?? 0);
    }

    public function getUserLevel(int $points): array {
        $query = $this->db->prepare('SELECT * FROM *PREFIX*reward_levels ORDER BY level_order ASC');
        $result = $query->execute([]);
        $levels = [];
        while ($row = $result->fetch()) {
            $levels[] = [
                'order' => (int)$row['level_order'],
                'name' => $row['level_name'],
                'min_points' => (int)$row['min_points']
            ];
        }
        $query->closeCursor();

        if (empty($levels)) {
            return ['name' => $this->l()->t('No rank configured'), 'order' => 0, 'next_level' => null];
        }

        $currentLevel = $levels[0];
        $nextLevel = null;

        for ($i = count($levels) - 1; $i >= 0; $i--) {
            if ($points >= $levels[$i]['min_points']) {
                $currentLevel = $levels[$i];
                if ($i < count($levels) - 1) {
                    $nextLevel = $levels[$i + 1];
                }
                break;
            }
        }

        return [
            'name' => $currentLevel['name'],
            'order' => $currentLevel['order'],
            'next_level' => $nextLevel
        ];
    }

    public function getNextGoal(int $points): array {
        $levelInfo = $this->getUserLevel($points);

        if ($levelInfo['next_level']) {
            $nextLevel = $levelInfo['next_level'];
            return [
                'goal' => $nextLevel['min_points'],
                'remaining' => $nextLevel['min_points'] - $points,
                'level_name' => $nextLevel['name']
            ];
        }

        return ['goal' => null, 'remaining' => 0, 'level_name' => null];
    }

    public function getUserBadges(string $userId): array {
        $query = $this->db->prepare('
            SELECT b.name, b.description, ub.earned_at
            FROM *PREFIX*reward_user_badges ub
            JOIN *PREFIX*reward_badges b ON b.id = ub.badge_id
            WHERE ub.`user` = ?
            ORDER BY ub.earned_at DESC
        ');
        $result = $query->execute([$userId]);
        $earned = [];
        while ($row = $result->fetch()) {
            $earned[] = [
                'name' => $row['name'],
                'description' => $row['description'],
                'earnedAt' => $row['earned_at']
            ];
        }
        $query->closeCursor();

        return $earned;
    }

    public function checkAndAwardNewBadges(string $userId): array {
        $definitions = $this->getBadgeDefinitions();
        $points = $this->getUserPoints($userId);

        $already = $this->db->prepare('SELECT badge_id FROM *PREFIX*reward_user_badges WHERE `user` = ?');
        $result = $already->execute([$userId]);
        $alreadyEarned = [];
        while ($row = $result->fetch()) {
            $alreadyEarned[(int)$row['badge_id']] = true;
        }
        $already->closeCursor();

        $newlyEarned = [];

        foreach ($definitions as $badge) {
            if (isset($alreadyEarned[$badge['id']])) {
                continue;
            }

            $achieved = false;
            if ($badge['conditionType'] === 'points_total') {
                $achieved = $points >= $badge['threshold'];
            } elseif ($badge['conditionType'] === 'activity_count') {
                $achieved = $this->countUserActivities($userId) >= $badge['threshold'];
            } elseif ($badge['conditionType'] === 'reason_count') {
                $achieved = $this->countUserActivitiesByReason($userId, $badge['reasonFilter'] ?? '') >= $badge['threshold'];
            }

            if (!$achieved) {
                continue;
            }

            if (!$this->insertUnique('reward_user_badges', ['user' => $userId, 'badge_id' => $badge['id'], 'earned_at' => date(self::DATETIME_FORMAT)])) {
                continue;
            }

            $this->notifyBadgeEarned($userId, $badge);
            $newlyEarned[] = $badge['name'];
        }

        return $newlyEarned;
    }

    private function notifyBadgeEarned(string $userId, array $badge): void {
        $notification = $this->notificationManager->createNotification();
        $notification->setApp('rewardhub')
            ->setUser($userId)
            ->setDateTime(new \DateTime())
            ->setObject('badge', (string)$badge['id'])
            ->setSubject('badge_earned', ['name' => $badge['name'], 'description' => $badge['description'] ?? '']);
        $this->notificationManager->notify($notification);
    }

    public function getBadgeDefinitions(): array {
        $query = $this->db->prepare('SELECT * FROM *PREFIX*reward_badges ORDER BY id ASC');
        $result = $query->execute([]);
        $badges = [];
        while ($row = $result->fetch()) {
            $badges[] = [
                'id' => (int)$row['id'],
                'name' => $row['name'],
                'description' => $row['description'],
                'conditionType' => $row['condition_type'],
                'threshold' => (int)$row['threshold'],
                'reasonFilter' => $row['reason_filter']
            ];
        }
        $query->closeCursor();

        return $badges;
    }

    public function addBadge(string $name, string $description, string $conditionType, int $threshold, ?string $reasonFilter): void {
        $query = $this->db->prepare('INSERT INTO *PREFIX*reward_badges (name, description, condition_type, threshold, reason_filter) VALUES (?, ?, ?, ?, ?)');
        $query->execute([$name, $description, $conditionType, $threshold, $reasonFilter]);
        $query->closeCursor();
    }

    public function deleteBadge(int $id): void {
        $query = $this->db->prepare('DELETE FROM *PREFIX*reward_badges WHERE id = ?');
        $query->execute([$id]);
        $query->closeCursor();
    }

    public function countUserActivities(string $userId): int {
        $query = $this->db->prepare('SELECT COUNT(*) as count FROM *PREFIX*reward_points WHERE `user` = ?');
        $result = $query->execute([$userId]);
        $row = $result->fetch();
        $query->closeCursor();

        return $row ? (int)$row['count'] : 0;
    }

    public function countUserActivitiesByReason(string $userId, string $reasonFilter): int {
        if ($reasonFilter === '') {
            return 0;
        }
        $query = $this->db->prepare('SELECT COUNT(*) as count FROM *PREFIX*reward_points WHERE `user` = ? AND reason LIKE ?');
        $result = $query->execute([$userId, '%' . $reasonFilter . '%']);
        $row = $result->fetch();
        $query->closeCursor();

        return $row ? (int)$row['count'] : 0;
    }

    public function getUserActivities(string $userId, int $limit = 10): array {
        $query = $this->db->prepare('SELECT * FROM *PREFIX*reward_points WHERE `user` = ? ORDER BY date DESC LIMIT ' . $limit);
        $result = $query->execute([$userId]);
        $activities = [];
        while ($row = $result->fetch()) {
            $activities[] = [
                'points' => (int)$row['points'],
                'reason' => $row['reason'],
                'reason_label' => $this->describeReason((string)$row['reason']),
                'admin' => $row['admin'],
                'date' => $row['date'],
                'comment' => $row['comment'] ?? null,
                'comment_label' => $this->describeComment((string)($row['comment'] ?? '')),
            ];
        }
        $query->closeCursor();

        return $activities;
    }

    public function awardPoints(string $userId, int $points, string $reason, string $adminId, ?string $comment = null): void {
        $date = date(self::DATETIME_FORMAT);
        $query = $this->db->prepare('INSERT INTO *PREFIX*reward_points (`user`, points, reason, admin, date, comment) VALUES (?, ?, ?, ?, ?, ?)');
        $query->execute([$userId, $points, $reason, $adminId, $date, $comment]);
        $query->closeCursor();

        if ($points > 0) {
            $this->checkAndAwardNewBadges($userId);
        }
    }

    public function getAllUsersWithStats(): array {
        $query = $this->db->prepare('SELECT `user`, SUM(points) as total FROM *PREFIX*reward_points GROUP BY `user`');
        $result = $query->execute([]);
        $pointsByUser = [];
        while ($row = $result->fetch()) {
            $pointsByUser[$row['user']] = (int)$row['total'];
        }
        $query->closeCursor();

        $hiddenQuery = $this->db->prepare('SELECT `user` FROM *PREFIX*reward_hidden_users');
        $hiddenResult = $hiddenQuery->execute([]);
        $hiddenUsers = [];
        while ($row = $hiddenResult->fetch()) {
            $hiddenUsers[$row['user']] = true;
        }
        $hiddenQuery->closeCursor();

        $users = [];
        $this->userManager->callForAllUsers(function ($user) use (&$users, $pointsByUser, $hiddenUsers) {
            $uid = $user->getUID();
            $users[] = [
                'uid' => $uid,
                'displayName' => $user->getDisplayName(),
                'points' => $pointsByUser[$uid] ?? 0,
                'hidden' => isset($hiddenUsers[$uid]),
                'enabled' => $user->isEnabled()
            ];
        });

        usort($users, function ($a, $b) {
            return $b['points'] <=> $a['points'];
        });

        return $users;
    }

    public function setUserHidden(string $uid, bool $hidden): void {
        $check = $this->db->prepare('SELECT COUNT(*) as count FROM *PREFIX*reward_hidden_users WHERE `user` = ?');
        $result = $check->execute([$uid]);
        $row = $result->fetch();
        $check->closeCursor();
        $exists = $row && (int)$row['count'] > 0;

        if ($hidden && !$exists) {
            $insert = $this->db->prepare('INSERT INTO *PREFIX*reward_hidden_users (`user`) VALUES (?)');
            $insert->execute([$uid]);
            $insert->closeCursor();
        } elseif (!$hidden && $exists) {
            $delete = $this->db->prepare('DELETE FROM *PREFIX*reward_hidden_users WHERE `user` = ?');
            $delete->execute([$uid]);
            $delete->closeCursor();
        }
    }

    public function toggleUserVisibility(string $uid): void {
        $check = $this->db->prepare('SELECT COUNT(*) as count FROM *PREFIX*reward_hidden_users WHERE `user` = ?');
        $result = $check->execute([$uid]);
        $row = $result->fetch();
        $check->closeCursor();
        $currentlyHidden = $row && (int)$row['count'] > 0;

        $this->setUserHidden($uid, !$currentlyHidden);
    }

    public function getLeaderboard(): array {
        $users = $this->getAllUsersWithStats();
        $leaderboard = [];
        $rank = 1;
        foreach ($users as $user) {
            if ($user['hidden'] || !$user['enabled']) {
                continue;
            }
            $leaderboard[] = [
                'rank' => $rank++,
                'user' => $user['displayName'],
                'uid' => $user['uid'],
                'points' => $user['points']
            ];
        }

        return $leaderboard;
    }

    public function getRewards(): array {
        $query = $this->db->prepare('SELECT * FROM *PREFIX*reward_rewards ORDER BY points ASC');
        $result = $query->execute([]);
        $rewards = [];
        while ($row = $result->fetch()) {
            $rewards[] = [
                'id' => (int)$row['id'],
                'points' => (int)$row['points'],
                'reward' => $row['reward']
            ];
        }
        $query->closeCursor();

        return $rewards;
    }

    public function redeemReward(string $userId, int $rewardId): array {
        return $this->withLock('redeem:' . $userId, function () use ($userId, $rewardId) {
            return $this->redeemRewardLocked($userId, $rewardId);
        }, $this->l()->t('A redemption is already in progress. Please wait a moment.'));
    }

    private function redeemRewardLocked(string $userId, int $rewardId): array {
        $reward = $this->fetchRow('SELECT * FROM *PREFIX*reward_rewards WHERE id = ?', [$rewardId]);
        $pointsNeeded = $reward ? (int)$reward['points'] : 0;
        $error = null;
        if (!$reward) {
            $error = $this->l()->t('Reward not found');
        } elseif ($pointsNeeded < 1) {
            $error = $this->l()->t('This reward is not configured correctly');
        } elseif ($this->getUserPoints($userId) < $pointsNeeded) {
            $error = $this->l()->t('Not enough points');
        }
        if ($error !== null) {
            return $this->fail($error);
        }

        $this->awardPoints($userId, -$pointsNeeded, 'Belohnung eingelöst: ' . $reward['reward'], 'System');
        $this->notifyRedemption($userId, $reward['reward'], $pointsNeeded);

        return ['success' => true, 'reward' => $reward['reward'], 'points' => $pointsNeeded];
    }

    private function fail(string $error, array $extra = []): array {
        return ['success' => false, 'error' => $error] + $extra;
    }

    /** @return array<string, mixed>|false */
    private function fetchRow(string $sql, array $params): array|false {
        $query = $this->db->prepare($sql);
        $result = $query->execute($params);
        $row = $result->fetch();
        $query->closeCursor();
        return $row;
    }

    private function countRows(string $sql, array $params): int {
        $row = $this->fetchRow($sql, $params);
        return $row ? (int)$row['count'] : 0;
    }

    private function notifyRedemption(string $userId, string $rewardName, int $points): void {
        $user = $this->userManager->get($userId);
        $displayName = $user ? $user->getDisplayName() : $userId;

        $selfNotification = $this->notificationManager->createNotification();
        $selfNotification->setApp('rewardhub')
            ->setUser($userId)
            ->setDateTime(new \DateTime())
            ->setObject('redemption', $userId . '-' . time())
            ->setSubject('reward_redeemed_self', ['reward' => $rewardName, 'points' => $points]);
        $this->notificationManager->notify($selfNotification);

        $adminGroup = $this->groupManager->get('admin');
        if (!$adminGroup) {
            return;
        }

        $adminNotification = $this->notificationManager->createNotification();
        $adminNotification->setApp('rewardhub')
            ->setDateTime(new \DateTime())
            ->setObject('redemption', $userId . '-' . time())
            ->setSubject('reward_redeemed_admin', ['user' => $displayName, 'reward' => $rewardName, 'points' => $points]);

        foreach ($adminGroup->getUsers() as $admin) {
            if ($admin->getUID() === $userId) {
                continue;
            }
            $adminNotification->setUser($admin->getUID());
            $this->notificationManager->notify($adminNotification);
        }
    }

    public function getRecentRedemptions(int $limit = 20): array {
        $query = $this->db->prepare("SELECT * FROM *PREFIX*reward_points WHERE reason LIKE 'Belohnung eingelöst:%' ORDER BY date DESC LIMIT " . $limit);
        $result = $query->execute([]);
        $redemptions = [];
        while ($row = $result->fetch()) {
            $user = $this->userManager->get($row['user']);
            $redemptions[] = [
                'user' => $user ? $user->getDisplayName() : $row['user'],
                'reward' => trim(str_replace('Belohnung eingelöst:', '', $row['reason'])),
                'points' => abs((int)$row['points']),
                'date' => $row['date']
            ];
        }
        $query->closeCursor();

        return $redemptions;
    }

    public function getWheelStatus(string $userId): array {
        $enabled = $this->getConfig('wheel_enabled', '1') === '1';
        $minPoints = (int)$this->getConfig('wheel_min_points', '100');
        $cooldownHours = (int)$this->getConfig('wheel_cooldown_hours', '24');
        $currentPoints = $this->getUserPoints($userId);

        $cooldownTime = date(self::DATETIME_FORMAT, strtotime('-' . $cooldownHours . self::HOURS_SUFFIX));
        $query = $this->db->prepare('SELECT COUNT(*) as count FROM *PREFIX*reward_points WHERE `user` = ? AND reason LIKE ? AND date > ?');
        $result = $query->execute([$userId, self::WHEEL_REASON_PATTERN, $cooldownTime]);
        $row = $result->fetch();
        $query->closeCursor();

        $remainingTime = 0;
        if ($row && (int)$row['count'] > 0) {
            $query = $this->db->prepare('SELECT date FROM *PREFIX*reward_points WHERE `user` = ? AND reason LIKE ? ORDER BY date DESC LIMIT 1');
            $result = $query->execute([$userId, self::WHEEL_REASON_PATTERN]);
            $lastSpin = $result->fetch();
            $query->closeCursor();

            if ($lastSpin) {
                $nextSpinTime = strtotime($lastSpin['date'] . ' +' . $cooldownHours . self::HOURS_SUFFIX);
                $remainingTime = max(0, $nextSpinTime - time());
            }
        }

        $canSpin = $enabled && ($currentPoints >= $minPoints) && ($remainingTime === 0);
        $token = null;

        if ($canSpin) {
            $token = $this->getOrCreateWheelToken($userId);
        }

        return [
            'enabled' => $enabled,
            'min_points' => $minPoints,
            'current_points' => $currentPoints,
            'can_spin' => $canSpin,
            'cooldown_remaining' => $remainingTime,
            'cooldown_hours' => $cooldownHours,
            'token' => $token,
            'prizes' => $this->getWheelPrizes()
        ];
    }

    // Ein offener Token pro Benutzer, das Widget fragt den Status alle 30 s ab.
    private function getOrCreateWheelToken(string $userId): string {
        $minCreated = date(self::DATETIME_FORMAT, time() - 86400);
        $query = $this->db->prepare('SELECT token FROM *PREFIX*reward_wheel_tokens WHERE `user` = ? AND used = 0 AND created_at > ? ORDER BY id DESC LIMIT 1');
        $result = $query->execute([$userId, $minCreated]);
        $row = $result->fetch();
        $query->closeCursor();
        if ($row) {
            return (string)$row['token'];
        }

        $cleanup = $this->db->prepare('DELETE FROM *PREFIX*reward_wheel_tokens WHERE `user` = ?');
        $cleanup->execute([$userId]);
        $cleanup->closeCursor();

        $token = bin2hex(random_bytes(24));
        $insert = $this->db->prepare('INSERT INTO *PREFIX*reward_wheel_tokens (`user`, token, created_at, used) VALUES (?, ?, ?, 0)');
        $insert->execute([$userId, $token, date(self::DATETIME_FORMAT)]);
        $insert->closeCursor();
        return $token;
    }

    public function spinWheel(string $userId, ?string $token = null): array {
        if ($token === null || $token === '' || strlen($token) > 64) {
            return ['success' => false, 'error' => $this->l()->t('Spin token missing. Please reload the page.')];
        }
        return $this->withLock('wheel:' . $userId, function () use ($userId, $token) {
            return $this->spinWheelLocked($userId, $token);
        }, $this->l()->t('The lucky wheel is already spinning.'));
    }

    private function spinWheelLocked(string $userId, string $token): array {
        $minPoints = (int)$this->getConfig('wheel_min_points', '100');
        $cooldownHours = (int)$this->getConfig('wheel_cooldown_hours', '24');

        $failure = $this->spinFailure($userId, $token, $minPoints, $cooldownHours);
        $prizes = $failure === null ? $this->getWheelPrizes() : [];
        if ($failure === null && empty($prizes)) {
            $failure = $this->fail($this->l()->t('No prizes configured'));
        }
        if ($failure !== null) {
            return $failure;
        }

        $selectedPrize = $this->pickPrize($prizes);
        if ($selectedPrize['points'] > 0) {
            $this->awardPoints($userId, $selectedPrize['points'], 'Glücksrad gewonnen: ' . $selectedPrize['name'], 'System');
        } else {
            $this->awardPoints($userId, 0, 'Glücksrad gedreht: ' . $selectedPrize['name'], 'System');
        }

        return [
            'success' => true,
            'prize' => $selectedPrize['name'],
            'points' => $selectedPrize['points'],
            'prize_id' => $selectedPrize['id'],
            'cooldown_hours' => $cooldownHours,
            'new_points' => $this->getUserPoints($userId)
        ];
    }

    /** Reihenfolge wichtig: der Token wird erst verbraucht, wenn Rad und Punkte passen. */
    private function spinFailure(string $userId, string $token, int $minPoints, int $cooldownHours): ?array {
        $failure = null;
        if ($this->getConfig('wheel_enabled', '1') !== '1') {
            $failure = $this->fail($this->l()->t('The lucky wheel is disabled'));
        } elseif ($this->getUserPoints($userId) < $minPoints) {
            $failure = $this->fail($this->l()->t('You need at least %s points to spin the lucky wheel', [$minPoints]));
        } elseif (!$this->consumeSpinToken($userId, $token)) {
            $failure = $this->fail($this->l()->t('Invalid or already used spin token. Please reload the page.'));
        } else {
            $failure = $this->spinCooldownFailure($userId, $cooldownHours);
        }
        return $failure;
    }

    // atomar: nur eine Anfrage kann used von 0 auf 1 setzen
    private function consumeSpinToken(string $userId, string $token): bool {
        $consume = $this->db->prepare('UPDATE *PREFIX*reward_wheel_tokens SET used = 1 WHERE `user` = ? AND token = ? AND used = 0 AND created_at > ?');
        $consumed = $consume->execute([$userId, $token, date(self::DATETIME_FORMAT, time() - 86400)]);
        $consumedRows = $consumed->rowCount();
        $consume->closeCursor();
        return $consumedRows === 1;
    }

    private function spinCooldownFailure(string $userId, int $cooldownHours): ?array {
        $cooldownTime = date(self::DATETIME_FORMAT, strtotime('-' . $cooldownHours . self::HOURS_SUFFIX));
        $recentSpins = $this->countRows('SELECT COUNT(*) as count FROM *PREFIX*reward_points WHERE `user` = ? AND reason LIKE ? AND date > ?', [$userId, self::WHEEL_REASON_PATTERN, $cooldownTime]);
        $lastSpin = $recentSpins > 0
            ? $this->fetchRow('SELECT date FROM *PREFIX*reward_points WHERE `user` = ? AND reason LIKE ? ORDER BY date DESC LIMIT 1', [$userId, self::WHEEL_REASON_PATTERN])
            : false;
        if (!$lastSpin) {
            return null;
        }
        $nextSpinTime = strtotime($lastSpin['date'] . ' +' . $cooldownHours . self::HOURS_SUFFIX);
        $remainingTime = max(0, $nextSpinTime - time());
        $hours = floor($remainingTime / 3600);
        $minutes = floor(($remainingTime % 3600) / 60);
        return $this->fail(
            $this->l()->t('You can spin the lucky wheel again in %1$s h %2$s min', [$hours, $minutes]),
            ['cooldown_remaining' => $remainingTime]
        );
    }

    private function pickPrize(array $prizes): array {
        $totalWeight = 0;
        foreach ($prizes as $prize) {
            $totalWeight += max(1, (int)$prize['weight']);
        }
        $random = random_int(1, max(1, $totalWeight));
        $accumulatedWeight = 0;
        foreach ($prizes as $prize) {
            $accumulatedWeight += max(1, (int)$prize['weight']);
            if ($random <= $accumulatedWeight) {
                return $prize;
            }
        }
        return $prizes[0];
    }

    public function getConfig(string $key, string $default = ''): string {
        $query = $this->db->prepare('SELECT config_value FROM *PREFIX*reward_config WHERE config_key = ?');
        $result = $query->execute([$key]);
        $row = $result->fetch();
        $query->closeCursor();

        return $row['config_value'] ?? $default;
    }

    public function getSeasonalThemes(): array {
        $stored = json_decode($this->getConfig('seasonal_themes', '{}'), true);
        $themes = [];
        foreach (self::SEASONAL_THEMES as $theme) {
            $value = is_array($stored) && array_key_exists($theme, $stored) ? $stored[$theme] : true;
            $themes[$theme] = in_array($value, [true, 1, '1'], true);
        }
        return $themes;
    }

    public function setConfig(string $key, string $value): void {
        $check = $this->db->prepare('SELECT COUNT(*) as count FROM *PREFIX*reward_config WHERE config_key = ?');
        $result = $check->execute([$key]);
        $row = $result->fetch();
        $check->closeCursor();
        $exists = $row && (int)$row['count'] > 0;

        if ($exists) {
            $update = $this->db->prepare('UPDATE *PREFIX*reward_config SET config_value = ? WHERE config_key = ?');
            $update->execute([$value, $key]);
            $update->closeCursor();
        } else {
            $insert = $this->db->prepare('INSERT INTO *PREFIX*reward_config (config_key, config_value) VALUES (?, ?)');
            $insert->execute([$key, $value]);
            $insert->closeCursor();
        }
    }

    public function getLevels(): array {
        $query = $this->db->prepare('SELECT * FROM *PREFIX*reward_levels ORDER BY level_order ASC');
        $result = $query->execute([]);
        $levels = [];
        while ($row = $result->fetch()) {
            $levels[] = [
                'id' => (int)$row['id'],
                'order' => (int)$row['level_order'],
                'name' => $row['level_name'],
                'min_points' => (int)$row['min_points']
            ];
        }
        $query->closeCursor();

        return $levels;
    }

    public function setLevels(array $levels): void {
        $this->db->beginTransaction();
        try {
            $delete = $this->db->prepare('DELETE FROM *PREFIX*reward_levels');
            $delete->execute();
            $delete->closeCursor();

            $insert = $this->db->prepare('INSERT INTO *PREFIX*reward_levels (level_order, level_name, min_points) VALUES (?, ?, ?)');
            foreach ($levels as $level) {
                $insert->execute([$level['order'], $level['name'], $level['min_points']]);
            }
            $insert->closeCursor();

            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function getWheelPrizes(): array {
        $query = $this->db->prepare('SELECT * FROM *PREFIX*reward_wheel_prizes ORDER BY weight ASC');
        $result = $query->execute([]);
        $prizes = [];
        while ($row = $result->fetch()) {
            $prizes[] = [
                'id' => (int)$row['id'],
                'name' => $row['prize_name'],
                'points' => (int)$row['points'],
                'weight' => (int)$row['weight']
            ];
        }
        $query->closeCursor();

        return $prizes;
    }

    public function addWheelPrize(string $name, int $points, int $weight): void {
        $query = $this->db->prepare('INSERT INTO *PREFIX*reward_wheel_prizes (prize_name, points, weight) VALUES (?, ?, ?)');
        $query->execute([$name, $points, $weight]);
        $query->closeCursor();
    }

    public function deleteWheelPrize(int $id): void {
        $query = $this->db->prepare('DELETE FROM *PREFIX*reward_wheel_prizes WHERE id = ?');
        $query->execute([$id]);
        $query->closeCursor();
    }

    public function addReward(int $points, string $reward): void {
        $query = $this->db->prepare('INSERT INTO *PREFIX*reward_rewards (points, reward) VALUES (?, ?)');
        $query->execute([$points, $reward]);
        $query->closeCursor();
    }

    public function deleteReward(int $id): void {
        $query = $this->db->prepare('DELETE FROM *PREFIX*reward_rewards WHERE id = ?');
        $query->execute([$id]);
        $query->closeCursor();
    }

    public function addLevel(string $name, int $minPoints, int $order): void {
        $query = $this->db->prepare('INSERT INTO *PREFIX*reward_levels (level_name, min_points, level_order) VALUES (?, ?, ?)');
        $query->execute([$name, $minPoints, $order]);
        $query->closeCursor();
    }

    public function deleteLevel(int $id): void {
        $query = $this->db->prepare('DELETE FROM *PREFIX*reward_levels WHERE id = ?');
        $query->execute([$id]);
        $query->closeCursor();
    }

    public function createTraining(string $title, int $points, int $maxParticipants, string $distribution, string $adminId, ?string $calendarEventId = null): int {
        $date = date(self::DATETIME_FORMAT);
        $query = $this->db->prepare('INSERT INTO *PREFIX*reward_trainings (title, calendar_event_id, points, max_participants, distribution, status, admin, date) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
        $query->execute([$title, $calendarEventId, $points, $maxParticipants, $distribution, 'open', $adminId, $date]);
        $id = (int)$this->db->lastInsertId('*PREFIX*reward_trainings');
        $query->closeCursor();
        return $id;
    }

    public function getTrainings(string $status = ''): array {
        $sql = 'SELECT * FROM *PREFIX*reward_trainings';
        $params = [];
        if ($status !== '') {
            $sql .= ' WHERE status = ?';
            $params[] = $status;
        }
        $sql .= ' ORDER BY date DESC';

        $query = $this->db->prepare($sql);
        $result = $query->execute($params);
        $trainings = [];

        while ($row = $result->fetch()) {
            $tId = (int)$row['id'];
            $pQuery = $this->db->prepare('SELECT `user`, registered_at, points_awarded FROM *PREFIX*reward_training_participants WHERE training_id = ? ORDER BY registered_at ASC');
            $pResult = $pQuery->execute([$tId]);
            $participants = [];
            while ($pRow = $pResult->fetch()) {
                $participants[] = [
                    'user' => $pRow['user'],
                    'registered_at' => $pRow['registered_at'],
                    'points_awarded' => (int)$pRow['points_awarded']
                ];
            }
            $pQuery->closeCursor();

            $trainings[] = [
                'id' => $tId,
                'title' => $row['title'],
                'calendar_event_id' => $row['calendar_event_id'],
                'points' => (int)$row['points'],
                'max_participants' => (int)$row['max_participants'],
                'distribution' => $row['distribution'],
                'status' => $row['status'],
                'admin' => $row['admin'],
                'date' => $row['date'],
                'participants' => $participants,
                'current_participants' => count($participants)
            ];
        }
        $query->closeCursor();

        return $trainings;
    }

    public function joinTraining(int $trainingId, string $userId): array {
        return $this->withLock('training:' . $trainingId, function () use ($trainingId, $userId) {
            return $this->joinTrainingLocked($trainingId, $userId);
        }, $this->l()->t('The training is being processed right now. Please try again.'));
    }

    private function joinTrainingLocked(int $trainingId, string $userId): array {
        $training = $this->fetchRow('SELECT * FROM *PREFIX*reward_trainings WHERE id = ?', [$trainingId]);
        $error = null;
        if (!$training) {
            $error = $this->l()->t('Training not found');
        } elseif ($training['status'] !== 'open') {
            $error = $this->l()->t('The training is no longer open');
        } elseif ($this->countRows('SELECT COUNT(*) as count FROM *PREFIX*reward_training_participants WHERE training_id = ? AND `user` = ?', [$trainingId, $userId]) > 0) {
            $error = $this->l()->t('Already registered for this training');
        } elseif ($this->countRows('SELECT COUNT(*) as count FROM *PREFIX*reward_training_participants WHERE training_id = ?', [$trainingId]) >= (int)$training['max_participants']) {
            $error = $this->l()->t('Maximum number of participants reached');
        }
        if ($error !== null) {
            return $this->fail($error);
        }

        $date = date(self::DATETIME_FORMAT);
        $query = $this->db->prepare('INSERT INTO *PREFIX*reward_training_participants (training_id, `user`, registered_at, points_awarded) VALUES (?, ?, ?, 0)');
        $query->execute([$trainingId, $userId, $date]);
        $query->closeCursor();

        return ['success' => true, 'message' => $this->l()->t('Registered successfully')];
    }

    public function completeTraining(int $trainingId, string $adminId): array {
        return $this->withLock('training:' . $trainingId, function () use ($trainingId, $adminId) {
            return $this->completeTrainingLocked($trainingId, $adminId);
        }, $this->l()->t('The training is being processed right now. Please try again.'));
    }

    private function completeTrainingLocked(int $trainingId, string $adminId): array {
        $training = $this->fetchRow('SELECT * FROM *PREFIX*reward_trainings WHERE id = ?', [$trainingId]);
        $error = null;
        if (!$training) {
            $error = $this->l()->t('Training not found');
        } elseif ($training['status'] === 'completed') {
            $error = $this->l()->t('The training has already been completed');
        }
        if ($error !== null) {
            return $this->fail($error);
        }

        $query = $this->db->prepare('SELECT * FROM *PREFIX*reward_training_participants WHERE training_id = ? ORDER BY registered_at ASC');
        $result = $query->execute([$trainingId]);
        $participants = [];
        while ($row = $result->fetch()) {
            $participants[] = $row;
        }
        $query->closeCursor();

        $participantCount = count($participants);
        foreach ($participants as $index => $part) {
            $pointsToAward = $this->trainingShare((string)$training['distribution'], (int)$training['points'], $participantCount, $index);
            if ($pointsToAward > 0) {
                $this->awardPoints(
                    $part['user'],
                    $pointsToAward,
                    'Schulung abgeschlossen: ' . $training['title'],
                    $adminId,
                    'Teilnahme Platz #' . ($index + 1)
                );
            }

            $query = $this->db->prepare('UPDATE *PREFIX*reward_training_participants SET points_awarded = ? WHERE id = ?');
            $query->execute([$pointsToAward, $part['id']]);
            $query->closeCursor();
        }

        $query = $this->db->prepare('UPDATE *PREFIX*reward_trainings SET status = ? WHERE id = ?');
        $query->execute(['completed', $trainingId]);
        $query->closeCursor();

        $message = $participantCount === 0
            ? $this->l()->t('Training completed (no participants)')
            : $this->l()->t('Points awarded to the participants!');
        return ['success' => true, 'message' => $message];
    }

    /** Anteil eines Teilnehmers; Reihenfolge = Anmeldung. Unbekannte Verteilung zählt wie „gleich“. */
    private function trainingShare(string $distribution, int $totalPoints, int $participantCount, int $index): int {
        $ranked = [
            'first_only' => [1.0],
            'top_three' => [0.5, 0.3, 0.2],
        ];
        if (isset($ranked[$distribution])) {
            return (int)floor($totalPoints * ($ranked[$distribution][$index] ?? 0));
        }
        return (int)floor($totalPoints / max(1, $participantCount));
    }

    public function deleteTraining(int $trainingId): void {
        $query = $this->db->prepare('DELETE FROM *PREFIX*reward_training_participants WHERE training_id = ?');
        $query->execute([$trainingId]);
        $query->closeCursor();

        $query = $this->db->prepare('DELETE FROM *PREFIX*reward_trainings WHERE id = ?');
        $query->execute([$trainingId]);
        $query->closeCursor();
    }

    public function getSeasonalEventsForUser(string $userId): array {
        $query = $this->db->prepare('SELECT e.*, c.status AS claim_status FROM *PREFIX*reward_seasonal_events e LEFT JOIN *PREFIX*reward_seasonal_claims c ON c.event_id = e.id AND c.`user` = ? WHERE e.enabled = 1 ORDER BY e.season ASC, e.door_number ASC, e.created_at ASC');
        $result = $query->execute([$userId]);
        $events = [];
        $today = (new \DateTimeImmutable('today'))->format('Y-m-d');
        while ($row = $result->fetch()) {
            $season = (string)$row['season'];
            $doorNumber = (int)$row['door_number'];
            $window = $this->getSeasonalWindow($season, $doorNumber);
            $opensOn = $window['opens_on'] ?? '';
            $closesOn = $window['closes_on'] ?? '';
            $events[] = [
                'id' => (int)$row['id'],
                'season' => $season,
                'season_label' => $this->seasonLabel($season),
                'door_number' => $doorNumber,
                'title' => $row['title'],
                'description' => $row['description'] ?? '',
                'points' => (int)$row['points'],
                'opens_on' => $opensOn,
                'closes_on' => $closesOn,
                'is_open' => $opensOn !== '' && $today >= $opensOn && $today <= $closesOn,
                'claim_status' => $row['claim_status'] ?? ''
            ];
        }
        $query->closeCursor();

        return $events;
    }

    public function getSeasonalEventsForAdmin(): array {
        $query = $this->db->prepare('SELECT * FROM *PREFIX*reward_seasonal_events ORDER BY season ASC, door_number ASC, created_at DESC');
        $result = $query->execute([]);
        $events = [];
        while ($row = $result->fetch()) {
            $window = $this->getSeasonalWindow((string)$row['season'], (int)$row['door_number']);
            $countQuery = $this->db->prepare('SELECT COUNT(*) AS count FROM *PREFIX*reward_seasonal_claims WHERE event_id = ? AND status = ?');
            $countResult = $countQuery->execute([(int)$row['id'], 'pending']);
            $pending = (int)($countResult->fetch()['count'] ?? 0);
            $countQuery->closeCursor();
            $events[] = [
                'id' => (int)$row['id'],
                'season' => $row['season'],
                'season_label' => $this->seasonLabel($row['season']),
                'door_number' => (int)$row['door_number'],
                'title' => $row['title'],
                'description' => $row['description'] ?? '',
                'points' => (int)$row['points'],
                'opens_on' => $window['opens_on'] ?? '',
                'enabled' => (bool)$row['enabled'],
                'pending_claims' => $pending
            ];
        }
        $query->closeCursor();

        return $events;
    }

    public function getPendingSeasonalClaims(): array {
        $query = $this->db->prepare('SELECT c.id, c.`user`, c.claimed_at, e.season, e.door_number, e.title, e.points FROM *PREFIX*reward_seasonal_claims c JOIN *PREFIX*reward_seasonal_events e ON e.id = c.event_id WHERE c.status = ? ORDER BY c.claimed_at DESC');
        $result = $query->execute(['pending']);
        $claims = [];
        while ($row = $result->fetch()) {
            $user = $this->userManager->get($row['user']);
            $season = (string)$row['season'];
            $claims[] = [
                'id' => (int)$row['id'],
                'user' => $user ? $user->getDisplayName() : $row['user'],
                'season' => $season,
                'season_label' => $this->seasonLabel($season),
                'door_number' => (int)$row['door_number'],
                'title' => $row['title'],
                'points' => (int)$row['points'],
                'claimed_at' => $row['claimed_at']
            ];
        }
        $query->closeCursor();

        return $claims;
    }

    public function createSeasonalEvent(string $season, int $doorNumber, string $title, string $description, int $points, string $adminId): array {
        $title = trim($title);
        $description = trim($description);
        $error = $this->seasonalEventError($season, $doorNumber, $title, $description, $points);
        if ($error === null && (self::CALENDAR_DOORS[$season] ?? 0) > 0) {
            [$doorNumber, $error] = $this->pickDoor($season, $doorNumber);
        }
        if ($error !== null) {
            return $this->fail($error);
        }

        $createdAt = date(self::DATETIME_FORMAT);
        $query = $this->db->prepare('INSERT INTO *PREFIX*reward_seasonal_events (season, door_number, title, description, points, enabled, created_by, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
        $query->execute([$season, $doorNumber, $title, $description, $points, 1, $adminId, $createdAt]);
        $id = (int)$this->db->lastInsertId('*PREFIX*reward_seasonal_events');
        $query->closeCursor();

        return ['success' => true, 'id' => $id, 'door_number' => $doorNumber];
    }

    private function seasonalEventError(string $season, int $doorNumber, string $title, string $description, int $points): ?string {
        $doorCount = self::CALENDAR_DOORS[$season] ?? 0;
        $error = null;
        if ($season !== self::BONUS_SEASON && !in_array($season, self::SEASONAL_THEMES, true)) {
            $error = $this->l()->t('Unknown period');
        } elseif ($title === '' || mb_strlen($title, 'UTF-8') > 128 || mb_strlen($description, 'UTF-8') > 2000) {
            $error = $this->l()->t('Title missing or title/description too long');
        } elseif ($points < 1 || $points > 100000 || $doorNumber < 0) {
            $error = $this->l()->t('Invalid points or invalid day');
        } elseif ($doorCount === 0 && $doorNumber !== 0) {
            $error = $this->l()->t('A day cannot be chosen for this period');
        } elseif ($doorNumber > $doorCount && $doorCount > 0) {
            $error = $this->l()->t('The day is outside the period');
        }
        return $error;
    }

    /** Tag 0 = freien Tag zufällig wählen. @return array{0: int, 1: ?string} */
    private function pickDoor(string $season, int $doorNumber): array {
        $occupiedQuery = $this->db->prepare('SELECT door_number FROM *PREFIX*reward_seasonal_events WHERE season = ? AND door_number > 0 AND enabled = 1');
        $occupiedResult = $occupiedQuery->execute([$season]);
        $occupied = [];
        while ($row = $occupiedResult->fetch()) {
            $occupied[] = (int)$row['door_number'];
        }
        $occupiedQuery->closeCursor();

        if ($doorNumber !== 0) {
            return [$doorNumber, in_array($doorNumber, $occupied, true) ? $this->l()->t('This day is already taken') : null];
        }
        $available = array_values(array_diff(range(1, self::CALENDAR_DOORS[$season]), $occupied));
        if ($available === []) {
            return [0, $this->l()->t('All days in this period are already taken')];
        }
        return [$available[random_int(0, count($available) - 1)], null];
    }

    public function claimSeasonalEvent(int $eventId, string $userId): array {
        $event = $this->fetchRow('SELECT * FROM *PREFIX*reward_seasonal_events WHERE id = ? AND enabled = 1', [$eventId]);
        $existing = $event
            ? $this->fetchRow('SELECT id, status FROM *PREFIX*reward_seasonal_claims WHERE event_id = ? AND `user` = ?', [$eventId, $userId])
            : false;
        $error = $this->claimError($event, $existing);
        if ($error === null && !$this->saveClaim($eventId, $userId, $existing)) {
            $error = $this->l()->t('Already submitted');
        }
        if ($error !== null) {
            return $this->fail($error);
        }
        return ['success' => true, 'message' => $this->l()->t('Reported as done. The points will be credited after review.')];
    }

    private function claimError(array|false $event, array|false $existing): ?string {
        $error = null;
        if (!$event) {
            $error = $this->l()->t('Bonus task not found');
        } elseif (!$this->isEventOpen($event)) {
            $error = $this->l()->t('This bonus task is not open right now');
        } elseif ($existing && $existing['status'] === 'approved') {
            $error = $this->l()->t('Points have already been credited');
        } elseif ($existing && $existing['status'] !== 'rejected') {
            $error = $this->l()->t('Your submission is already waiting for review');
        }
        return $error;
    }

    private function isEventOpen(array $event): bool {
        $window = $this->getSeasonalWindow((string)$event['season'], (int)$event['door_number']);
        $today = (new \DateTimeImmutable('today'))->format('Y-m-d');
        return (bool)$window && $today >= $window['opens_on'] && $today <= $window['closes_on'];
    }

    /** Abgelehnte Meldung wird neu eingereicht, sonst neu angelegt. false = gab es schon (paralleler Klick). */
    private function saveClaim(int $eventId, string $userId, array|false $existing): bool {
        $claimedAt = date(self::DATETIME_FORMAT);
        if ($existing) {
            $update = $this->db->prepare('UPDATE *PREFIX*reward_seasonal_claims SET status = ?, claimed_at = ?, reviewed_at = NULL, reviewed_by = NULL WHERE id = ? AND status = ?');
            $update->execute(['pending', $claimedAt, (int)$existing['id'], 'rejected']);
            $update->closeCursor();
            return true;
        }
        $insert = $this->db->prepare('INSERT INTO *PREFIX*reward_seasonal_claims (event_id, `user`, status, claimed_at, reviewed_at, reviewed_by) VALUES (?, ?, ?, ?, NULL, NULL)');
        try {
            $insert->execute([$eventId, $userId, 'pending', $claimedAt]);
            return true;
        } catch (\Throwable) {
            return false;
        } finally {
            $insert->closeCursor();
        }
    }

    public function reviewSeasonalClaim(int $claimId, bool $approve, string $adminId): array {
        $this->db->beginTransaction();
        try {
            $query = $this->db->prepare('SELECT c.*, e.title, e.points, e.season, e.door_number FROM *PREFIX*reward_seasonal_claims c JOIN *PREFIX*reward_seasonal_events e ON e.id = c.event_id WHERE c.id = ?');
            $result = $query->execute([$claimId]);
            $claim = $result->fetch();
            $query->closeCursor();
            if (!$claim || $claim['status'] !== 'pending') {
                $this->db->rollBack();
                return ['success' => false, 'error' => $this->l()->t('This submission is no longer open')];
            }

            $status = $approve ? 'approved' : 'rejected';
            $update = $this->db->prepare('UPDATE *PREFIX*reward_seasonal_claims SET status = ?, reviewed_at = ?, reviewed_by = ? WHERE id = ? AND status = ?');
            $updated = $update->execute([$status, date(self::DATETIME_FORMAT), $adminId, $claimId, 'pending']);
            $affectedRows = $updated->rowCount();
            $update->closeCursor();
            if ($affectedRows !== 1) {
                $this->db->rollBack();
                return ['success' => false, 'error' => $this->l()->t('This submission has already been reviewed')];
            }

            if ($approve) {
                $door = (int)$claim['door_number'];
                $reason = 'Bonus: ' . $claim['title'];
                $comment = $door > 0 ? 'Tag ' . $door : self::SEASON_LABELS[$claim['season']] ?? $claim['season'];
                $this->awardPoints($claim['user'], (int)$claim['points'], $reason, $adminId, $comment);
            }

            $this->db->commit();
            return ['success' => true, 'message' => $approve ? $this->l()->t('Points credited.') : $this->l()->t('Submission rejected.')];
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function deleteSeasonalEvent(int $eventId): array {
        $countQuery = $this->db->prepare('SELECT COUNT(*) AS count FROM *PREFIX*reward_seasonal_claims WHERE event_id = ?');
        $countResult = $countQuery->execute([$eventId]);
        $hasClaims = (int)($countResult->fetch()['count'] ?? 0) > 0;
        $countQuery->closeCursor();

        if ($hasClaims) {
            $query = $this->db->prepare('UPDATE *PREFIX*reward_seasonal_events SET enabled = 0 WHERE id = ?');
            $query->execute([$eventId]);
            $query->closeCursor();
            return ['success' => true, 'message' => $this->l()->t('Task archived so that its submissions are kept.')];
        }

        $query = $this->db->prepare('DELETE FROM *PREFIX*reward_seasonal_events WHERE id = ?');
        $query->execute([$eventId]);
        $query->closeCursor();
        return ['success' => true, 'message' => $this->l()->t('Task deleted.')];
    }

    private function getSeasonalWindow(string $season, int $doorNumber = 0): ?array {
        $today = new \DateTimeImmutable('today');
        $timezone = $today->getTimezone();
        $year = (int)$today->format('Y');
        $month = (int)$today->format('n');
        $doorCount = self::CALENDAR_DOORS[$season] ?? 0;
        if ($doorNumber > 0 && $doorCount > 0) {
            if ($doorNumber > $doorCount) {
                return null;
            }
            if ($season === 'christmas') {
                $start = new \DateTimeImmutable(sprintf('%04d-12-%02d', $year, $doorNumber), $timezone);
                $end = new \DateTimeImmutable(sprintf('%04d-12-26', $year), $timezone);
            } elseif ($season === 'halloween') {
                $start = (new \DateTimeImmutable(sprintf('%04d-10-24', $year), $timezone))->modify('+' . ($doorNumber - 1) . ' days');
                $end = new \DateTimeImmutable(sprintf('%04d-11-01', $year), $timezone);
            } else {
                $easter = $this->getEasterSunday($year, $timezone);
                $start = $easter->modify(($doorNumber - 3) . ' days');
                $end = $easter->modify('+1 day');
            }
        } else {
            switch ($season) {
            case 'spring': $start = new \DateTimeImmutable(sprintf('%04d-03-01', $year), $timezone); $end = new \DateTimeImmutable(sprintf('%04d-05-31', $year), $timezone); break;
            case 'summer': $start = new \DateTimeImmutable(sprintf('%04d-06-01', $year), $timezone); $end = new \DateTimeImmutable(sprintf('%04d-08-31', $year), $timezone); break;
            case 'autumn': $start = new \DateTimeImmutable(sprintf('%04d-09-01', $year), $timezone); $end = new \DateTimeImmutable(sprintf('%04d-11-30', $year), $timezone); break;
            case 'winter':
                $startYear = $month <= 2 ? $year - 1 : $year;
                $start = new \DateTimeImmutable(sprintf('%04d-12-01', $startYear), $timezone);
                $end = (new \DateTimeImmutable(sprintf('%04d-03-01', $startYear + 1), $timezone))->modify('-1 day');
                break;
            case 'christmas': $start = new \DateTimeImmutable(sprintf('%04d-12-01', $year), $timezone); $end = new \DateTimeImmutable(sprintf('%04d-12-26', $year), $timezone); break;
            case 'silvester': $start = new \DateTimeImmutable(sprintf('%04d-12-27', $year), $timezone); $end = new \DateTimeImmutable(sprintf('%04d-12-31', $year), $timezone); break;
            case 'newyear': $start = new \DateTimeImmutable(sprintf('%04d-01-01', $year), $timezone); $end = new \DateTimeImmutable(sprintf('%04d-01-07', $year), $timezone); break;
            case 'halloween': $start = new \DateTimeImmutable(sprintf('%04d-10-24', $year), $timezone); $end = new \DateTimeImmutable(sprintf('%04d-11-01', $year), $timezone); break;
            case 'easter':
                $easter = $this->getEasterSunday($year, $timezone);
                $start = $easter->modify('-2 days');
                $end = $easter->modify('+1 day');
                break;
            case self::BONUS_SEASON: $start = new \DateTimeImmutable('2000-01-01', $timezone); $end = new \DateTimeImmutable('2999-12-31', $timezone); break;
            default: return null;
            }
        }

        return ['opens_on' => $start->format('Y-m-d'), 'closes_on' => $end->format('Y-m-d')];
    }

    private function getEasterSunday(int $year, \DateTimeZone $timezone): \DateTimeImmutable {
        $a = $year % 19;
        $b = intdiv($year, 100);
        $c = $year % 100;
        $d = intdiv($b, 4);
        $e = $b % 4;
        $f = intdiv($b + 8, 25);
        $g = intdiv($b - $f + 1, 3);
        $h = (19 * $a + $b - $d - $g + 15) % 30;
        $i = intdiv($c, 4);
        $k = $c % 4;
        $l = (32 + 2 * $e + 2 * $i - $h - $k) % 7;
        $m = intdiv($a + 11 * $h + 22 * $l, 451);
        $value = $h + $l - 7 * $m + 114;
        $month = intdiv($value, 31);
        $day = ($value % 31) + 1;
        return new \DateTimeImmutable(sprintf('%04d-%02d-%02d', $year, $month, $day), $timezone);
    }

    public function getPersonalSummary(string $userId): array {
        $points = $this->getUserPoints($userId);
        $levelInfo = $this->getUserLevel($points);
        $badges = $this->getUserBadges($userId);
        $activities = $this->getUserActivities($userId, 10);

        $lastReceived = null;
        foreach ($activities as $act) {
            if ($act['points'] > 0) {
                $lastReceived = $act;
                break;
            }
        }

        $leaderboard = $this->getLeaderboard();
        $userRank = null;
        foreach ($leaderboard as $entry) {
            if ($entry['uid'] === $userId) {
                $userRank = $entry['rank'];
                break;
            }
        }

        return [
            'points' => $points,
            'level' => $levelInfo['name'],
            'level_order' => $levelInfo['order'],
            'next_goal' => $this->getNextGoal($points),
            'badges' => $badges,
            'rank' => $userRank,
            'last_received' => $lastReceived,
            'activities' => $activities,
            'rewards' => $this->getRewards(),
            'wheel_status' => $this->getWheelStatus($userId)
        ];
    }
}
