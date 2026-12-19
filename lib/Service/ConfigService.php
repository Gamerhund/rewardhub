<?php

declare(strict_types=1);

namespace OCA\RewardHub\Service;

use OCP\IDBConnection;
use OCP\IGroupManager;
use OCP\IUserManager;

class ConfigService {
    public function __construct(
        private IDBConnection $db,
        private IGroupManager $groupManager,
        private IUserManager $userManager,
    ) {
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
        foreach (Constants::SEASONAL_THEMES as $theme) {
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
    public function isAdmin(string $userId): bool {
        return $this->groupManager->isAdmin($userId);
    }
    public function userExists(string $userId): bool {
        return $userId !== '' && $this->userManager->userExists($userId);
    }
}
