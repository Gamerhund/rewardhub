<?php

declare(strict_types=1);

namespace OCA\RewardHub\Migration;

use Closure;
use OCP\DB\ISchemaWrapper;
use OCP\IDBConnection;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

class Version010002Date20260905175000 extends SimpleMigrationStep {
    private IDBConnection $db;

    public function __construct(IDBConnection $db) {
        $this->db = $db;
    }

    public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper {
        $schema = $schemaClosure();

        if (!$schema->hasTable('reward_config')) {
            $table = $schema->createTable('reward_config');
            $table->addColumn('id', 'integer', [
                'autoincrement' => true,
                'notnull' => true,
            ]);
            $table->addColumn('config_key', 'string', [
                'notnull' => true,
                'length' => 64,
            ]);
            $table->addColumn('config_value', 'text', [
                'notnull' => false,
            ]);
            $table->setPrimaryKey(['id']);
            $table->addUniqueIndex(['config_key'], 'reward_config_key_idx');
        }

        if (!$schema->hasTable('reward_levels')) {
            $table = $schema->createTable('reward_levels');
            $table->addColumn('id', 'integer', [
                'autoincrement' => true,
                'notnull' => true,
            ]);
            $table->addColumn('level_order', 'integer', [
                'notnull' => true,
            ]);
            $table->addColumn('level_name', 'string', [
                'notnull' => true,
                'length' => 64,
            ]);
            $table->addColumn('min_points', 'integer', [
                'notnull' => true,
            ]);
            $table->setPrimaryKey(['id']);
        }

        if (!$schema->hasTable('reward_wheel_prizes')) {
            $table = $schema->createTable('reward_wheel_prizes');
            $table->addColumn('id', 'integer', [
                'autoincrement' => true,
                'notnull' => true,
            ]);
            $table->addColumn('prize_name', 'string', [
                'notnull' => true,
                'length' => 255,
            ]);
            $table->addColumn('points', 'integer', [
                'notnull' => true,
                'default' => 0,
            ]);
            $table->addColumn('weight', 'integer', [
                'notnull' => true,
                'default' => 10,
            ]);
            $table->setPrimaryKey(['id']);
        }

        return $schema;
    }

    public function postSchemaChange(IOutput $output, Closure $schemaClosure, array $options): void {
        // Standard-Level-Konfiguration
        $defaultLevels = [
            [1, 'Willkommen', 0],
            [2, 'Bronze', 50],
            [3, 'Silber', 100],
            [4, 'Gold', 200],
            [5, 'Legende', 500]
        ];

        foreach ($defaultLevels as $level) {
            $query = $this->db->prepare('INSERT INTO *PREFIX*reward_levels (level_order, level_name, min_points) VALUES (?, ?, ?)');
            $query->execute($level);
            $query->closeCursor();
        }

        // Standard-Konfiguration
        $defaultConfig = [
            ['leaderboard_enabled', '1'],
            ['wheel_enabled', '1'],
            ['wheel_min_points', '100'],
            ['wheel_cooldown_hours', '24']
        ];

        foreach ($defaultConfig as $config) {
            $query = $this->db->prepare('INSERT INTO *PREFIX*reward_config (config_key, config_value) VALUES (?, ?)');
            $query->execute($config);
            $query->closeCursor();
        }

        // Standard-Glücksrad-Preise
        $defaultPrizes = [
            ['15 Minuten früher Feierabend', 0, 20],
            ['Kaffee', 0, 20],
            ['Snack', 0, 20],
            ['Wunschlied im Büro', 0, 20],
            ['10 Bonuspunkte', 10, 15],
            ['20 Bonuspunkte', 20, 4],
            ['Niete', 0, 1]
        ];

        foreach ($defaultPrizes as $prize) {
            $query = $this->db->prepare('INSERT INTO *PREFIX*reward_wheel_prizes (prize_name, points, weight) VALUES (?, ?, ?)');
            $query->execute($prize);
            $query->closeCursor();
        }
    }
}
