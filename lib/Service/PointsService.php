<?php

declare(strict_types=1);

namespace OCA\RewardHub\Service;

use OCP\IConfig;
use OCP\IDBConnection;
use OCP\IL10N;
use OCP\IUserManager;

class PointsService {
    /** Benutzereinstellung: „1“ = will nicht in der Rangliste stehen */
    private const APP = 'rewardhub';
    private const OPT_OUT_KEY = 'leaderboard_hidden';

    private ?IL10N $l10n = null;

    public function __construct(
        private IDBConnection $db,
        private IUserManager $userManager,
        private LanguageService $languages,
        private BadgeService $badges,
        private IConfig $config,
    ) {
    }

    /** Übersetzungen in der Sprache des angemeldeten Benutzers. */
    private function l(): IL10N {
        return $this->l10n ??= $this->languages->getL10N();
    }

    public function awardPoints(string $userId, int $points, string $reason, string $adminId, ?string $comment = null): void {
        $this->recordPoints($userId, $points, $reason, $adminId, $comment);
        if ($points > 0) {
            $this->refreshBadges($userId);
        }
    }
    /** Nur die Buchung, ohne Abzeichen und Benachrichtigung. Für Transaktionen; danach refreshBadges() aufrufen. */
    public function recordPoints(string $userId, int $points, string $reason, string $adminId, ?string $comment = null): void {
        $date = date(Constants::DATETIME_FORMAT);
        $query = $this->db->prepare('INSERT INTO *PREFIX*reward_points (`user`, points, reason, admin, date, comment) VALUES (?, ?, ?, ?, ?, ?)');
        $query->execute([$userId, $points, $reason, $adminId, $date, $comment]);
        $query->closeCursor();
    }
    public function refreshBadges(string $userId): void {
        $this->badges->checkAndAwardNewBadges($userId);
    }
    public function getUserLevel(int $points): array {
        // nach Schwelle sortiert, nicht nach Reihenfolge im Formular
        $query = $this->db->prepare('SELECT * FROM *PREFIX*reward_levels ORDER BY min_points ASC, level_order ASC');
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

        // unter der ersten Schwelle (z. B. nach einem Abzug): noch kein Rang, die erste Stufe ist das Ziel
        if ($points < $levels[0]['min_points']) {
            return ['name' => $this->l()->t('No rank yet'), 'order' => 0, 'next_level' => $levels[0]];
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
    /** @return array<string, int> Punktestand je Benutzer, nur wer schon Buchungen hat */
    private function pointsByUser(): array {
        $query = $this->db->prepare('SELECT `user`, SUM(points) as total FROM *PREFIX*reward_points GROUP BY `user`');
        $result = $query->execute([]);
        $pointsByUser = [];
        while ($row = $result->fetch()) {
            $pointsByUser[(string)$row['user']] = (int)$row['total'];
        }
        $query->closeCursor();
        return $pointsByUser;
    }
    /** @return array<string, true> vom Admin ausgeblendet */
    private function hiddenUsers(): array {
        $hiddenQuery = $this->db->prepare('SELECT `user` FROM *PREFIX*reward_hidden_users');
        $hiddenResult = $hiddenQuery->execute([]);
        $hiddenUsers = [];
        while ($row = $hiddenResult->fetch()) {
            $hiddenUsers[(string)$row['user']] = true;
        }
        $hiddenQuery->closeCursor();
        return $hiddenUsers;
    }
    /** @return array<string, true> selbst ausgeblendet */
    private function optedOutUsers(): array {
        return array_fill_keys($this->config->getUsersForUserValue(self::APP, self::OPT_OUT_KEY, '1'), true);
    }
    /** Alle Konten für die Admin-Verwaltung (Punkte vergeben, ausblenden). */
    public function getAllUsersWithStats(): array {
        $pointsByUser = $this->pointsByUser();
        $hiddenUsers = $this->hiddenUsers();
        $optedOut = $this->optedOutUsers();

        $users = [];
        $this->userManager->callForAllUsers(function ($user) use (&$users, $pointsByUser, $hiddenUsers, $optedOut) {
            $uid = $user->getUID();
            $users[] = [
                'uid' => $uid,
                'displayName' => $user->getDisplayName(),
                'points' => $pointsByUser[$uid] ?? 0,
                'hidden' => isset($hiddenUsers[$uid]),
                'self_hidden' => isset($optedOut[$uid]),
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
    public function isOptedOut(string $uid): bool {
        return $this->config->getUserValue($uid, self::APP, self::OPT_OUT_KEY, '') === '1';
    }
    /** Mitarbeiter blendet sich selbst aus der Rangliste aus (unabhängig vom Ausblenden durch den Admin). */
    public function setOptedOut(string $uid, bool $optOut): void {
        if ($optOut) {
            $this->config->setUserValue($uid, self::APP, self::OPT_OUT_KEY, '1');
        } else {
            $this->config->deleteUserValue($uid, self::APP, self::OPT_OUT_KEY);
        }
    }
    /**
     * Öffentliche Rangliste: nur Anzeigename und Punkte. Die Benutzer-ID geht nicht raus,
     * stattdessen markiert „self“ den Eintrag des anfragenden Benutzers.
     */
    /**
     * Nur wer schon Punkte bekommen hat, nicht alle Konten der Instanz: Das umgeht nicht die
     * Nextcloud-Einstellungen gegen das Auflisten von Benutzern und bleibt bei vielen Konten schnell.
     */
    public function getLeaderboard(?string $viewerUid = null): array {
        $hiddenUsers = $this->hiddenUsers();
        $optedOut = $this->optedOutUsers();
        $entries = [];
        foreach ($this->pointsByUser() as $uid => $points) {
            $uid = (string)$uid; // PHP macht aus numerischen IDs (z. B. LDAP-Personalnummern) int-Schlüssel
            if (isset($hiddenUsers[$uid]) || isset($optedOut[$uid])) {
                continue;
            }
            $user = $this->userManager->get($uid);
            if ($user === null || !$user->isEnabled()) {
                continue;
            }
            $entries[] = ['uid' => $uid, 'user' => $user->getDisplayName(), 'points' => $points];
        }
        usort($entries, fn ($a, $b) => [$b['points'], $a['user']] <=> [$a['points'], $b['user']]);

        $leaderboard = [];
        foreach ($entries as $index => $entry) {
            $leaderboard[] = [
                'rank' => $index + 1,
                'user' => $entry['user'],
                'points' => $entry['points'],
                'self' => $viewerUid !== null && $entry['uid'] === $viewerUid,
            ];
        }
        return $leaderboard;
    }
}
