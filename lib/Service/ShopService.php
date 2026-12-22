<?php

declare(strict_types=1);

namespace OCA\RewardHub\Service;

use OCP\IDBConnection;
use OCP\IGroupManager;
use OCP\IL10N;
use OCP\IUserManager;
use OCP\Notification\IManager;
use Psr\Log\LoggerInterface;

class ShopService {
    private ?IL10N $l10n = null;

    public function __construct(
        private IDBConnection $db,
        private IGroupManager $groupManager,
        private IUserManager $userManager,
        private IManager $notificationManager,
        private LanguageService $languages,
        private Store $store,
        private LedgerService $ledger,
        private PointsService $points,
        private LoggerInterface $logger,
    ) {
    }

    /** Übersetzungen in der Sprache des angemeldeten Benutzers. */
    private function l(): IL10N {
        return $this->l10n ??= $this->languages->getL10N();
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
        return $this->store->withLock('redeem:' . $userId, function () use ($userId, $rewardId) {
            return $this->redeemRewardLocked($userId, $rewardId);
        }, $this->l()->t('A redemption is already in progress. Please wait a moment.'));
    }
    private function redeemRewardLocked(string $userId, int $rewardId): array {
        $reward = $this->store->fetchRow('SELECT * FROM *PREFIX*reward_rewards WHERE id = ?', [$rewardId]);
        $pointsNeeded = $reward ? (int)$reward['points'] : 0;
        $error = null;
        if (!$reward) {
            $error = $this->l()->t('Reward not found');
        } elseif ($pointsNeeded < 1) {
            $error = $this->l()->t('This reward is not configured correctly');
        } elseif ($this->ledger->getUserPoints($userId) < $pointsNeeded) {
            $error = $this->l()->t('Not enough points');
        }
        if ($error !== null) {
            return $this->store->fail($error);
        }

        $this->points->awardPoints($userId, -$pointsNeeded, 'Belohnung eingelöst: ' . $reward['reward'], Constants::SYSTEM_ADMIN);
        // Die Einlösung ist gebucht. Ein Fehler bei der Benachrichtigung darf sie nicht als
        // gescheitert melden, sonst versucht der Benutzer es erneut und zahlt doppelt.
        try {
            $this->notifyRedemption($userId, $reward['reward'], $pointsNeeded);
        } catch (\Throwable $e) {
            $this->logger->warning('RewardHub: Benachrichtigung zur Einlösung fehlgeschlagen', ['exception' => $e, 'app' => 'rewardhub']);
        }

        return ['success' => true, 'reward' => $reward['reward'], 'points' => $pointsNeeded];
    }
    /** Nextcloud erlaubt höchstens 64 Zeichen; lange Benutzer-IDs würden das sprengen. */
    private function redemptionObjectId(string $userId): string {
        return substr(hash('sha256', $userId), 0, 16) . '-' . time();
    }
    private function notifyRedemption(string $userId, string $rewardName, int $points): void {
        $user = $this->userManager->get($userId);
        $displayName = $user ? $user->getDisplayName() : $userId;

        $selfNotification = $this->notificationManager->createNotification();
        $selfNotification->setApp('rewardhub')
            ->setUser($userId)
            ->setDateTime(new \DateTime())
            ->setObject('redemption', $this->redemptionObjectId($userId))
            ->setSubject('reward_redeemed_self', ['reward' => $rewardName, 'points' => $points]);
        $this->notificationManager->notify($selfNotification);

        $adminGroup = $this->groupManager->get('admin');
        if (!$adminGroup) {
            return;
        }

        $adminNotification = $this->notificationManager->createNotification();
        $adminNotification->setApp('rewardhub')
            ->setDateTime(new \DateTime())
            ->setObject('redemption', $this->redemptionObjectId($userId))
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
}
