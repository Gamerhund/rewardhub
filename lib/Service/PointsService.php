<?php

declare(strict_types=1);

namespace OCA\RewardHub\Service;

use OCP\IDBConnection;
use OCP\IL10N;
use OCP\IUserManager;

class PointsService {
    private ?IL10N $l10n = null;

    public function __construct(
        private IDBConnection $db,
        private IUserManager $userManager,
        private LanguageService $languages,
        private BadgeService $badges,
    ) {
    }

    /** Übersetzungen in der Sprache des angemeldeten Benutzers. */
    private function l(): IL10N {
        return $this->l10n ??= $this->languages->getL10N();
    }

    public function awardPoints(string $userId, int $points, string $reason, string $adminId, ?string $comment = null): void {
        $date = date(Constants::DATETIME_FORMAT);
        $query = $this->db->prepare('INSERT INTO *PREFIX*reward_points (`user`, points, reason, admin, date, comment) VALUES (?, ?, ?, ?, ?, ?)');
        $query->execute([$userId, $points, $reason, $adminId, $date, $comment]);
        $query->closeCursor();

        if ($points > 0) {
            $this->badges->checkAndAwardNewBadges($userId);
        }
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
}
