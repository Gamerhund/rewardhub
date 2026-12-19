<?php

declare(strict_types=1);

namespace OCA\RewardHub\Migration;

use Closure;
use OCP\DB\ISchemaWrapper;
use OCP\IDBConnection;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

class Version010001Date20260905170100 extends SimpleMigrationStep {
    private IDBConnection $db;

    public function __construct(IDBConnection $db) {
        $this->db = $db;
    }

    public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper {
        // Keine Schema-Änderungen
        return null;
    }

    public function postSchemaChange(IOutput $output, Closure $schemaClosure, array $options): void {
        // Standard-Belohnungen einfügen
        $rewards = [
            [50, 'Kaffee'],
            [100, 'Mittagessen'],
            [200, '30 Minuten früher Feierabend'],
            [300, 'halber Urlaubstag'],
            [500, 'Gutschein']
        ];

        foreach ($rewards as $reward) {
            $query = $this->db->prepare('INSERT INTO *PREFIX*reward_rewards (points, reward) VALUES (?, ?)');
            $query->execute($reward);
            $query->closeCursor();
        }
    }
}
