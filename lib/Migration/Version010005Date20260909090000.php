<?php

declare(strict_types=1);

namespace OCA\RewardHub\Migration;

use Closure;
use OCP\DB\ISchemaWrapper;
use OCP\IDBConnection;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

class Version010005Date20260909090000 extends SimpleMigrationStep {
    private IDBConnection $db;

    public function __construct(IDBConnection $db) {
        $this->db = $db;
    }

    public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper {
        $schema = $schemaClosure();

        if (!$schema->hasTable('reward_badges')) {
            $table = $schema->createTable('reward_badges');
            $table->addColumn('id', 'integer', [
                'autoincrement' => true,
                'notnull' => true,
            ]);
            $table->addColumn('name', 'string', [
                'notnull' => true,
                'length' => 128,
            ]);
            $table->addColumn('description', 'string', [
                'notnull' => false,
                'length' => 255,
            ]);
            $table->addColumn('condition_type', 'string', [
                'notnull' => true,
                'length' => 32,
            ]);
            $table->addColumn('threshold', 'integer', [
                'notnull' => true,
            ]);
            $table->addColumn('reason_filter', 'string', [
                'notnull' => false,
                'length' => 255,
            ]);
            $table->setPrimaryKey(['id']);
        }

        return $schema;
    }

    public function postSchemaChange(IOutput $output, Closure $schemaClosure, array $options): void {
        // Startdaten: die vier ursprünglichen Abzeichen
        $badges = [
            ['Helfer', '10x anderen im Grund "Hilfe" erwähnt', 'reason_count', 10, 'Hilfe'],
            ['Dokumentations-Profi', '50x im Grund "Dokumentation" erwähnt', 'reason_count', 50, 'Dokumentation'],
            ['Gold', '200 Punkte insgesamt erreicht', 'points_total', 200, null],
            ['Legende', '500 Punkte insgesamt erreicht', 'points_total', 500, null],
        ];

        foreach ($badges as $badge) {
            $query = $this->db->prepare('INSERT INTO *PREFIX*reward_badges (name, description, condition_type, threshold, reason_filter) VALUES (?, ?, ?, ?, ?)');
            $query->execute($badge);
            $query->closeCursor();
        }
    }
}
