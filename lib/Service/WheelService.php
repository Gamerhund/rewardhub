<?php

declare(strict_types=1);

namespace OCA\RewardHub\Service;

use OCP\IDBConnection;
use OCP\IL10N;

class WheelService {
    private ?IL10N $l10n = null;

    public function __construct(
        private IDBConnection $db,
        private LanguageService $languages,
        private Store $store,
        private ConfigService $config,
        private LedgerService $ledger,
        private PointsService $points,
    ) {
    }

    /** Übersetzungen in der Sprache des angemeldeten Benutzers. */
    private function l(): IL10N {
        return $this->l10n ??= $this->languages->getL10N();
    }

    public function getWheelStatus(string $userId): array {
        $enabled = $this->config->getConfig('wheel_enabled', '1') === '1';
        $minPoints = (int)$this->config->getConfig('wheel_min_points', '100');
        $cooldownHours = (int)$this->config->getConfig('wheel_cooldown_hours', '24');
        $currentPoints = $this->ledger->getUserPoints($userId);

        $cooldownTime = date(Constants::DATETIME_FORMAT, strtotime('-' . $cooldownHours . Constants::HOURS_SUFFIX));
        $query = $this->db->prepare('SELECT COUNT(*) as count FROM *PREFIX*reward_points WHERE `user` = ? AND reason LIKE ? AND admin = ? AND date > ?');
        $result = $query->execute([$userId, Constants::WHEEL_REASON_PATTERN, Constants::SYSTEM_ADMIN, $cooldownTime]);
        $row = $result->fetch();
        $query->closeCursor();

        $remainingTime = 0;
        if ($row && (int)$row['count'] > 0) {
            $query = $this->db->prepare('SELECT date FROM *PREFIX*reward_points WHERE `user` = ? AND reason LIKE ? AND admin = ? ORDER BY date DESC LIMIT 1');
            $result = $query->execute([$userId, Constants::WHEEL_REASON_PATTERN, Constants::SYSTEM_ADMIN]);
            $lastSpin = $result->fetch();
            $query->closeCursor();

            if ($lastSpin) {
                $nextSpinTime = strtotime($lastSpin['date'] . ' +' . $cooldownHours . Constants::HOURS_SUFFIX);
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
        $minCreated = date(Constants::DATETIME_FORMAT, time() - 86400);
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
        $insert->execute([$userId, $token, date(Constants::DATETIME_FORMAT)]);
        $insert->closeCursor();
        return $token;
    }
    public function spinWheel(string $userId, ?string $token = null): array {
        if ($token === null || $token === '' || strlen($token) > 64) {
            return ['success' => false, 'error' => $this->l()->t('Spin token missing. Please reload the page.')];
        }
        return $this->store->withLock('wheel:' . $userId, function () use ($userId, $token) {
            return $this->spinWheelLocked($userId, $token);
        }, $this->l()->t('The lucky wheel is already spinning.'));
    }
    private function spinWheelLocked(string $userId, string $token): array {
        $minPoints = (int)$this->config->getConfig('wheel_min_points', '100');
        $cooldownHours = (int)$this->config->getConfig('wheel_cooldown_hours', '24');

        $failure = $this->spinFailure($userId, $token, $minPoints, $cooldownHours);
        $prizes = $failure === null ? $this->getWheelPrizes() : [];
        if ($failure === null && empty($prizes)) {
            $failure = $this->store->fail($this->l()->t('No prizes configured'));
        }
        if ($failure !== null) {
            return $failure;
        }

        $selectedPrize = $this->pickPrize($prizes);
        if ($selectedPrize['points'] > 0) {
            $this->points->awardPoints($userId, $selectedPrize['points'], 'Glücksrad gewonnen: ' . $selectedPrize['name'], Constants::SYSTEM_ADMIN);
        } else {
            $this->points->awardPoints($userId, 0, 'Glücksrad gedreht: ' . $selectedPrize['name'], Constants::SYSTEM_ADMIN);
        }

        return [
            'success' => true,
            'prize' => $selectedPrize['name'],
            'points' => $selectedPrize['points'],
            'prize_id' => $selectedPrize['id'],
            'cooldown_hours' => $cooldownHours,
            'new_points' => $this->ledger->getUserPoints($userId)
        ];
    }
    /** Reihenfolge wichtig: der Token wird erst verbraucht, wenn Rad und Punkte passen. */
    private function spinFailure(string $userId, string $token, int $minPoints, int $cooldownHours): ?array {
        $failure = null;
        if ($this->config->getConfig('wheel_enabled', '1') !== '1') {
            $failure = $this->store->fail($this->l()->t('The lucky wheel is disabled'));
        } elseif ($this->ledger->getUserPoints($userId) < $minPoints) {
            $failure = $this->store->fail($this->l()->t('You need at least %s points to spin the lucky wheel', [$minPoints]));
        } elseif (!$this->consumeSpinToken($userId, $token)) {
            $failure = $this->store->fail($this->l()->t('Invalid or already used spin token. Please reload the page.'));
        } else {
            $failure = $this->spinCooldownFailure($userId, $cooldownHours);
        }
        return $failure;
    }
    // atomar: nur eine Anfrage kann used von 0 auf 1 setzen
    private function consumeSpinToken(string $userId, string $token): bool {
        $consume = $this->db->prepare('UPDATE *PREFIX*reward_wheel_tokens SET used = 1 WHERE `user` = ? AND token = ? AND used = 0 AND created_at > ?');
        $consumed = $consume->execute([$userId, $token, date(Constants::DATETIME_FORMAT, time() - 86400)]);
        $consumedRows = $consumed->rowCount();
        $consume->closeCursor();
        return $consumedRows === 1;
    }
    private function spinCooldownFailure(string $userId, int $cooldownHours): ?array {
        $cooldownTime = date(Constants::DATETIME_FORMAT, strtotime('-' . $cooldownHours . Constants::HOURS_SUFFIX));
        $recentSpins = $this->store->countRows('SELECT COUNT(*) as count FROM *PREFIX*reward_points WHERE `user` = ? AND reason LIKE ? AND admin = ? AND date > ?', [$userId, Constants::WHEEL_REASON_PATTERN, Constants::SYSTEM_ADMIN, $cooldownTime]);
        $lastSpin = $recentSpins > 0
            ? $this->store->fetchRow('SELECT date FROM *PREFIX*reward_points WHERE `user` = ? AND reason LIKE ? AND admin = ? ORDER BY date DESC LIMIT 1', [$userId, Constants::WHEEL_REASON_PATTERN, Constants::SYSTEM_ADMIN])
            : false;
        if (!$lastSpin) {
            return null;
        }
        $nextSpinTime = strtotime($lastSpin['date'] . ' +' . $cooldownHours . Constants::HOURS_SUFFIX);
        $remainingTime = max(0, $nextSpinTime - time());
        $hours = floor($remainingTime / 3600);
        $minutes = floor(($remainingTime % 3600) / 60);
        return $this->store->fail(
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
}
