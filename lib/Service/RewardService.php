<?php

declare(strict_types=1);

namespace OCA\RewardHub\Service;

use OCP\IDBConnection;
use OCP\IGroupManager;
use OCP\IUserManager;
use OCP\IUserSession;
use OCP\Notification\IManager;

class RewardService {
	private IDBConnection $db;
	private IUserSession $userSession;
	private IGroupManager $groupManager;
	private IUserManager $userManager;
	private IManager $notificationManager;

	public function __construct(IDBConnection $db, IUserSession $userSession, IGroupManager $groupManager, IUserManager $userManager, IManager $notificationManager) {
		$this->db = $db;
		$this->userSession = $userSession;
		$this->groupManager = $groupManager;
		$this->userManager = $userManager;
		$this->notificationManager = $notificationManager;
	}

	public function getDb(): IDBConnection {
		return $this->db;
	}

	public function isAdmin(string $userId): bool {
		return $this->groupManager->isAdmin($userId);
	}

	public function getUserPoints(string $userId): int {
		$query = $this->db->prepare('SELECT COALESCE(SUM(points), 0) as total FROM *PREFIX*reward_points WHERE user = ?');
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
			return ['name' => 'Kein Rang konfiguriert', 'order' => 0, 'next_level' => null];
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
			WHERE ub.user = ?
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

		$already = $this->db->prepare('SELECT badge_id FROM *PREFIX*reward_user_badges WHERE user = ?');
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

			$insert = $this->db->prepare('INSERT INTO *PREFIX*reward_user_badges (user, badge_id, earned_at) VALUES (?, ?, ?)');
			$insert->execute([$userId, $badge['id'], date('Y-m-d H:i:s')]);
			$insert->closeCursor();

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
		$query = $this->db->prepare('SELECT COUNT(*) as count FROM *PREFIX*reward_points WHERE user = ?');
		$result = $query->execute([$userId]);
		$row = $result->fetch();
		$query->closeCursor();

		return $row ? (int)$row['count'] : 0;
	}

	public function countUserActivitiesByReason(string $userId, string $reasonFilter): int {
		if ($reasonFilter === '') {
			return 0;
		}
		$query = $this->db->prepare('SELECT COUNT(*) as count FROM *PREFIX*reward_points WHERE user = ? AND reason LIKE ?');
		$result = $query->execute([$userId, '%' . $reasonFilter . '%']);
		$row = $result->fetch();
		$query->closeCursor();

		return $row ? (int)$row['count'] : 0;
	}

	public function getUserActivities(string $userId, int $limit = 10): array {
		$query = $this->db->prepare('SELECT * FROM *PREFIX*reward_points WHERE user = ? ORDER BY date DESC LIMIT ' . $limit);
		$result = $query->execute([$userId]);
		$activities = [];
		while ($row = $result->fetch()) {
			$activities[] = [
				'points' => (int)$row['points'],
				'reason' => $row['reason'],
				'admin' => $row['admin'],
				'date' => $row['date'],
				'comment' => $row['comment'] ?? null
			];
		}
		$query->closeCursor();

		return $activities;
	}

	public function awardPoints(string $userId, int $points, string $reason, string $adminId, ?string $comment = null): void {
		$date = date('Y-m-d H:i:s');
		$query = $this->db->prepare('INSERT INTO *PREFIX*reward_points (user, points, reason, admin, date, comment) VALUES (?, ?, ?, ?, ?, ?)');
		$query->execute([$userId, $points, $reason, $adminId, $date, $comment]);
		$query->closeCursor();

		if ($points > 0) {
			$this->checkAndAwardNewBadges($userId);
		}
	}

	public function getAllUsersWithStats(): array {
		$query = $this->db->prepare('SELECT user, SUM(points) as total FROM *PREFIX*reward_points GROUP BY user');
		$result = $query->execute([]);
		$pointsByUser = [];
		while ($row = $result->fetch()) {
			$pointsByUser[$row['user']] = (int)$row['total'];
		}
		$query->closeCursor();

		$hiddenQuery = $this->db->prepare('SELECT user FROM *PREFIX*reward_hidden_users');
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
				'hidden' => isset($hiddenUsers[$uid])
			];
		});

		usort($users, function ($a, $b) {
			return $b['points'] <=> $a['points'];
		});

		return $users;
	}

	public function setUserHidden(string $uid, bool $hidden): void {
		$check = $this->db->prepare('SELECT COUNT(*) as count FROM *PREFIX*reward_hidden_users WHERE user = ?');
		$result = $check->execute([$uid]);
		$row = $result->fetch();
		$check->closeCursor();
		$exists = $row && (int)$row['count'] > 0;

		if ($hidden && !$exists) {
			$insert = $this->db->prepare('INSERT INTO *PREFIX*reward_hidden_users (user) VALUES (?)');
			$insert->execute([$uid]);
			$insert->closeCursor();
		} elseif (!$hidden && $exists) {
			$delete = $this->db->prepare('DELETE FROM *PREFIX*reward_hidden_users WHERE user = ?');
			$delete->execute([$uid]);
			$delete->closeCursor();
		}
	}

	public function toggleUserVisibility(string $uid): void {
		$check = $this->db->prepare('SELECT COUNT(*) as count FROM *PREFIX*reward_hidden_users WHERE user = ?');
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
			if ($user['hidden']) {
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
		$query = $this->db->prepare('SELECT * FROM *PREFIX*reward_rewards WHERE id = ?');
		$result = $query->execute([$rewardId]);
		$reward = $result->fetch();
		$query->closeCursor();

		if (!$reward) {
			return ['success' => false, 'error' => 'Belohnung nicht gefunden'];
		}

		$pointsNeeded = (int)$reward['points'];
		$currentPoints = $this->getUserPoints($userId);

		if ($currentPoints < $pointsNeeded) {
			return ['success' => false, 'error' => 'Nicht genug Punkte'];
		}

		$this->awardPoints($userId, -$pointsNeeded, 'Belohnung eingelöst: ' . $reward['reward'], 'System');
		$this->notifyRedemption($userId, $reward['reward'], $pointsNeeded);

		return ['success' => true, 'reward' => $reward['reward'], 'points' => $pointsNeeded];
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

		$cooldownTime = date('Y-m-d H:i:s', strtotime('-' . $cooldownHours . ' hours'));
		$query = $this->db->prepare('SELECT COUNT(*) as count FROM *PREFIX*reward_points WHERE user = ? AND reason LIKE ? AND date > ?');
		$result = $query->execute([$userId, '%Glücksrad%', $cooldownTime]);
		$row = $result->fetch();
		$query->closeCursor();

		$remainingTime = 0;
		if ($row && (int)$row['count'] > 0) {
			$query = $this->db->prepare('SELECT date FROM *PREFIX*reward_points WHERE user = ? AND reason LIKE ? ORDER BY date DESC LIMIT 1');
			$result = $query->execute([$userId, '%Glücksrad%']);
			$lastSpin = $result->fetch();
			$query->closeCursor();

			if ($lastSpin) {
				$nextSpinTime = strtotime($lastSpin['date'] . ' +' . $cooldownHours . ' hours');
				$remainingTime = max(0, $nextSpinTime - time());
			}
		}

		$canSpin = $enabled && ($currentPoints >= $minPoints) && ($remainingTime === 0);
		$token = null;

		if ($canSpin) {
			$token = bin2hex(random_bytes(24));
			$date = date('Y-m-d H:i:s');
			$query = $this->db->prepare('INSERT INTO *PREFIX*reward_wheel_tokens (user, token, created_at, used) VALUES (?, ?, ?, 0)');
			$query->execute([$userId, $token, $date]);
			$query->closeCursor();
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

	public function spinWheel(string $userId, ?string $token = null): array {
		$minPoints = (int)$this->getConfig('wheel_min_points', '100');
		$cooldownHours = (int)$this->getConfig('wheel_cooldown_hours', '24');

		if ($this->getConfig('wheel_enabled', '1') !== '1') {
			return [
				'success' => false,
				'error' => 'Glücksrad ist deaktiviert'
			];
		}

		$currentPoints = $this->getUserPoints($userId);
		if ($currentPoints < $minPoints) {
			return [
				'success' => false,
				'error' => 'Du brauchst mindestens ' . $minPoints . ' Punkte um das Glücksrad zu drehen'
			];
		}

		if ($token !== null && $token !== '') {
			$query = $this->db->prepare('SELECT id, used FROM *PREFIX*reward_wheel_tokens WHERE user = ? AND token = ?');
			$result = $query->execute([$userId, $token]);
			$tokenRow = $result->fetch();
			$query->closeCursor();

			if (!$tokenRow || (int)$tokenRow['used'] === 1) {
				return [
					'success' => false,
					'error' => 'Ungültiger oder bereits genutzter Dreh-Token'
				];
			}

			$query = $this->db->prepare('UPDATE *PREFIX*reward_wheel_tokens SET used = 1 WHERE id = ?');
			$query->execute([$tokenRow['id']]);
			$query->closeCursor();
		}

		$cooldownTime = date('Y-m-d H:i:s', strtotime('-' . $cooldownHours . ' hours'));
		$query = $this->db->prepare('SELECT COUNT(*) as count FROM *PREFIX*reward_points WHERE user = ? AND reason LIKE ? AND date > ?');
		$result = $query->execute([$userId, '%Glücksrad%', $cooldownTime]);
		$row = $result->fetch();
		$query->closeCursor();

		if ($row && (int)$row['count'] > 0) {
			$query = $this->db->prepare('SELECT date FROM *PREFIX*reward_points WHERE user = ? AND reason LIKE ? ORDER BY date DESC LIMIT 1');
			$result = $query->execute([$userId, '%Glücksrad%']);
			$lastSpin = $result->fetch();
			$query->closeCursor();

			if ($lastSpin) {
				$nextSpinTime = strtotime($lastSpin['date'] . ' +' . $cooldownHours . ' hours');
				$remainingTime = max(0, $nextSpinTime - time());
				$hours = floor($remainingTime / 3600);
				$minutes = floor(($remainingTime % 3600) / 60);

				return [
					'success' => false,
					'error' => 'Du kannst das Glücksrad erst in ' . $hours . 'h ' . $minutes . 'min wieder drehen',
					'cooldown_remaining' => $remainingTime
				];
			}
		}

		$prizes = $this->getWheelPrizes();
		if (empty($prizes)) {
			return [
				'success' => false,
				'error' => 'Keine Preise konfiguriert'
			];
		}

		$totalWeight = 0;
		foreach ($prizes as $prize) {
			$totalWeight += (int)$prize['weight'];
		}

		$random = mt_rand(1, max(1, $totalWeight));
		$accumulatedWeight = 0;
		$selectedPrize = $prizes[0];

		foreach ($prizes as $prize) {
			$accumulatedWeight += $prize['weight'];
			if ($random <= $accumulatedWeight) {
				$selectedPrize = $prize;
				break;
			}
		}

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

	public function getConfig(string $key, string $default = ''): string {
		$query = $this->db->prepare('SELECT config_value FROM *PREFIX*reward_config WHERE config_key = ?');
		$result = $query->execute([$key]);
		$row = $result->fetch();
		$query->closeCursor();

		return $row['config_value'] ?? $default;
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
		$date = date('Y-m-d H:i:s');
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
			$pQuery = $this->db->prepare('SELECT user, registered_at, points_awarded FROM *PREFIX*reward_training_participants WHERE training_id = ? ORDER BY registered_at ASC');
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
		$query = $this->db->prepare('SELECT * FROM *PREFIX*reward_trainings WHERE id = ?');
		$result = $query->execute([$trainingId]);
		$training = $result->fetch();
		$query->closeCursor();

		if (!$training) {
			return ['success' => false, 'error' => 'Schulung nicht gefunden'];
		}

		if ($training['status'] !== 'open') {
			return ['success' => false, 'error' => 'Schulung ist nicht mehr offen'];
		}

		$query = $this->db->prepare('SELECT COUNT(*) as count FROM *PREFIX*reward_training_participants WHERE training_id = ? AND user = ?');
		$result = $query->execute([$trainingId, $userId]);
		$already = $result->fetch();
		$query->closeCursor();

		if ($already && (int)$already['count'] > 0) {
			return ['success' => false, 'error' => 'Bereits für diese Schulung angemeldet'];
		}

		$query = $this->db->prepare('SELECT COUNT(*) as count FROM *PREFIX*reward_training_participants WHERE training_id = ?');
		$result = $query->execute([$trainingId]);
		$currCount = (int)($result->fetch()['count'] ?? 0);
		$query->closeCursor();

		if ($currCount >= (int)$training['max_participants']) {
			return ['success' => false, 'error' => 'Maximale Teilnehmerzahl erreicht'];
		}

		$date = date('Y-m-d H:i:s');
		$query = $this->db->prepare('INSERT INTO *PREFIX*reward_training_participants (training_id, user, registered_at, points_awarded) VALUES (?, ?, ?, 0)');
		$query->execute([$trainingId, $userId, $date]);
		$query->closeCursor();

		return ['success' => true, 'message' => 'Erfolgreich angemeldet'];
	}

	public function completeTraining(int $trainingId, string $adminId): array {
		$query = $this->db->prepare('SELECT * FROM *PREFIX*reward_trainings WHERE id = ?');
		$result = $query->execute([$trainingId]);
		$training = $result->fetch();
		$query->closeCursor();

		if (!$training) {
			return ['success' => false, 'error' => 'Schulung nicht gefunden'];
		}

		if ($training['status'] === 'completed') {
			return ['success' => false, 'error' => 'Schulung wurde bereits abgeschlossen'];
		}

		$query = $this->db->prepare('SELECT * FROM *PREFIX*reward_training_participants WHERE training_id = ? ORDER BY registered_at ASC');
		$result = $query->execute([$trainingId]);
		$participants = [];
		while ($row = $result->fetch()) {
			$participants[] = $row;
		}
		$query->closeCursor();

		$totalPoints = (int)$training['points'];
		$participantCount = count($participants);

		if ($participantCount === 0) {
			$query = $this->db->prepare('UPDATE *PREFIX*reward_trainings SET status = ? WHERE id = ?');
			$query->execute(['completed', $trainingId]);
			$query->closeCursor();
			return ['success' => true, 'message' => 'Schulung abgeschlossen (keine Teilnehmer)'];
		}

		$distribution = $training['distribution'];

		foreach ($participants as $index => $part) {
			$pointsToAward = 0;
			if ($distribution === 'equal') {
				$pointsToAward = (int)floor($totalPoints / max(1, $participantCount));
			} elseif ($distribution === 'first_only') {
				$pointsToAward = ($index === 0) ? $totalPoints : 0;
			} elseif ($distribution === 'top_three') {
				if ($index === 0) {
					$pointsToAward = (int)floor($totalPoints * 0.5);
				} elseif ($index === 1) {
					$pointsToAward = (int)floor($totalPoints * 0.3);
				} elseif ($index === 2) {
					$pointsToAward = (int)floor($totalPoints * 0.2);
				} else {
					$pointsToAward = 0;
				}
			} else {
				$pointsToAward = (int)floor($totalPoints / max(1, $participantCount));
			}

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

		return ['success' => true, 'message' => 'Punkte erfolgreich an die Teilnehmer vergeben!'];
	}

	public function deleteTraining(int $trainingId): void {
		$query = $this->db->prepare('DELETE FROM *PREFIX*reward_training_participants WHERE training_id = ?');
		$query->execute([$trainingId]);
		$query->closeCursor();

		$query = $this->db->prepare('DELETE FROM *PREFIX*reward_trainings WHERE id = ?');
		$query->execute([$trainingId]);
		$query->closeCursor();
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
