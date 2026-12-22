<?php

declare(strict_types=1);

namespace OCA\RewardHub\Service;

use OCP\IDBConnection;
use OCP\Notification\IManager;
use Psr\Log\LoggerInterface;

class BadgeService {
    public function __construct(
        private IDBConnection $db,
        private IManager $notificationManager,
        private Store $store,
        private LedgerService $ledger,
        private LoggerInterface $logger,
    ) {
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
        $points = $this->ledger->getUserPoints($userId);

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
                $achieved = $this->ledger->countUserActivities($userId) >= $badge['threshold'];
            } elseif ($badge['conditionType'] === 'reason_count') {
                $achieved = $this->ledger->countUserActivitiesByReason($userId, $badge['reasonFilter'] ?? '') >= $badge['threshold'];
            }

            if (!$achieved) {
                continue;
            }

            if (!$this->store->insertUnique('reward_user_badges', ['user' => $userId, 'badge_id' => $badge['id'], 'earned_at' => date(Constants::DATETIME_FORMAT)])) {
                continue;
            }

            $this->notifyBadgeEarned($userId, $badge);
            $newlyEarned[] = $badge['name'];
        }

        return $newlyEarned;
    }
    /** Das Abzeichen ist schon gespeichert; ein Fehler hier darf die Punktebuchung nicht scheitern lassen. */
    private function notifyBadgeEarned(string $userId, array $badge): void {
        try {
            $notification = $this->notificationManager->createNotification();
            $notification->setApp('rewardhub')
                ->setUser($userId)
                ->setDateTime(new \DateTime())
                ->setObject('badge', (string)$badge['id'])
                ->setSubject('badge_earned', ['name' => $badge['name'], 'description' => $badge['description'] ?? '']);
            $this->notificationManager->notify($notification);
        } catch (\Throwable $e) {
            $this->logger->warning('RewardHub: Benachrichtigung zum Abzeichen fehlgeschlagen', ['exception' => $e, 'app' => 'rewardhub']);
        }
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
}
