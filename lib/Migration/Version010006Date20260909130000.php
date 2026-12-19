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
        // Schon erreichte Abzeichen rückwirkend eintragen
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

            $pointsQuery = $this->db->prepare('SELECT COALESCE(SUM(points), 0) as total FROM *PREFIX*reward_points WHERE `user` = ?');
            $pointsResult = $pointsQuery->execute([$uid]);
            $points = (int)($pointsResult->fetch()['total'] ?? 0);
            $pointsQuery->closeCursor();

            foreach ($badges as $badge) {
                if ($this->badgeAchieved($uid, $points, $badge)) {
                    $this->grantBadge($uid, (int)$badge['id'], $now);
                }
            }
        });
    }

    private function badgeAchieved(string $uid, int $points, array $badge): bool {
        $threshold = (int)$badge['threshold'];
        if ($badge['condition_type'] === 'points_total') {
            return $points >= $threshold;
        }
        if ($badge['condition_type'] === 'activity_count') {
            return $this->countPoints('SELECT COUNT(*) as count FROM *PREFIX*reward_points WHERE `user` = ?', [$uid]) >= $threshold;
        }
        return $badge['condition_type'] === 'reason_count' && !empty($badge['reason_filter'])
            && $this->countPoints('SELECT COUNT(*) as count FROM *PREFIX*reward_points WHERE `user` = ? AND reason LIKE ?', [$uid, '%' . $badge['reason_filter'] . '%']) >= $threshold;
    }

    private function countPoints(string $sql, array $params): int {
        $query = $this->db->prepare($sql);
        $result = $query->execute($params);
        $count = (int)($result->fetch()['count'] ?? 0);
        $query->closeCursor();
        return $count;
    }

    private function grantBadge(string $uid, int $badgeId, string $now): void {
        $insert = $this->db->prepare('INSERT INTO *PREFIX*reward_user_badges (`user`, badge_id, earned_at) VALUES (?, ?, ?)');
        try {
            $insert->execute([$uid, $badgeId, $now]);
        } catch (\Throwable) {
            // schon vorhanden (UNIQUE-Index), dann passt es
        }
        $insert->closeCursor();
    }
}
