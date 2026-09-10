<?php

declare(strict_types=1);

namespace OCA\RewardHub\Migration;

use Closure;
use OCP\DB\ISchemaWrapper;
use OCP\IDBConnection;
use OCP\IUserManager;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;
use OCP\Server;

class Version010006Date20260909130000 extends SimpleMigrationStep {
	private IDBConnection $db;

	public function __construct(IDBConnection $db) {
		$this->db = $db;
	}

	public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper {
		$schema = $schemaClosure();

		if (!$schema->hasTable('reward_user_badges')) {
			$table = $schema->createTable('reward_user_badges');
			$table->addColumn('id', 'integer', [
				'autoincrement' => true,
				'notnull' => true,
			]);
			$table->addColumn('user', 'string', [
				'notnull' => true,
				'length' => 64,
			]);
			$table->addColumn('badge_id', 'integer', [
				'notnull' => true,
			]);
			$table->addColumn('earned_at', 'datetime', [
				'notnull' => true,
			]);
			$table->setPrimaryKey(['id']);
			$table->addUniqueIndex(['user', 'badge_id'], 'reward_user_badge_idx');
		}

		return $schema;
	}

	public function postSchemaChange(IOutput $output, Closure $schemaClosure, array $options): void {
		// Bereits erfüllte Abzeichen für bestehende Nutzer rückwirkend eintragen,
		// damit z.B. ein schon sichtbares "Gold"-Abzeichen nach dem Update nicht verschwindet.
		$badgeQuery = $this->db->prepare('SELECT * FROM *PREFIX*reward_badges');
		$badgeResult = $badgeQuery->execute([]);
		$badges = [];
		while ($row = $badgeResult->fetch()) {
			$badges[] = $row;
		}
		$badgeQuery->closeCursor();

		if (empty($badges)) {
			return;
		}

		$userManager = Server::get(IUserManager::class);
		$now = date('Y-m-d H:i:s');

		$userManager->callForAllUsers(function ($user) use ($badges, $now) {
			$uid = $user->getUID();

			$pointsQuery = $this->db->prepare('SELECT COALESCE(SUM(points), 0) as total FROM *PREFIX*reward_points WHERE user = ?');
			$pointsResult = $pointsQuery->execute([$uid]);
			$points = (int)($pointsResult->fetch()['total'] ?? 0);
			$pointsQuery->closeCursor();

			foreach ($badges as $badge) {
				$achieved = false;

				if ($badge['condition_type'] === 'points_total') {
					$achieved = $points >= (int)$badge['threshold'];
				} elseif ($badge['condition_type'] === 'activity_count') {
					$countQuery = $this->db->prepare('SELECT COUNT(*) as count FROM *PREFIX*reward_points WHERE user = ?');
					$countResult = $countQuery->execute([$uid]);
					$achieved = (int)($countResult->fetch()['count'] ?? 0) >= (int)$badge['threshold'];
					$countQuery->closeCursor();
				} elseif ($badge['condition_type'] === 'reason_count' && !empty($badge['reason_filter'])) {
					$countQuery = $this->db->prepare('SELECT COUNT(*) as count FROM *PREFIX*reward_points WHERE user = ? AND reason LIKE ?');
					$countResult = $countQuery->execute([$uid, '%' . $badge['reason_filter'] . '%']);
					$achieved = (int)($countResult->fetch()['count'] ?? 0) >= (int)$badge['threshold'];
					$countQuery->closeCursor();
				}

				if ($achieved) {
					$insert = $this->db->prepare('INSERT INTO *PREFIX*reward_user_badges (user, badge_id, earned_at) VALUES (?, ?, ?)');
					try {
						$insert->execute([$uid, (int)$badge['id'], $now]);
					} catch (\Throwable $e) {
						// Bereits vorhanden (unique constraint) - ignorieren
					}
					$insert->closeCursor();
				}
			}
		});
	}
}
