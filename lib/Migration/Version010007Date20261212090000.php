<?php

declare(strict_types=1);

namespace OCA\RewardHub\Migration;

use Closure;
use OCP\DB\ISchemaWrapper;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

class Version010007Date20261212090000 extends SimpleMigrationStep {
    public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper {
        $schema = $schemaClosure();

        if (!$schema->hasTable('reward_seasonal_events')) {
            $table = $schema->createTable('reward_seasonal_events');
            $table->addColumn('id', 'integer', [
                'autoincrement' => true,
                'notnull' => true,
            ]);
            $table->addColumn('season', 'string', [
                'notnull' => true,
                'length' => 24,
            ]);
            $table->addColumn('door_number', 'integer', [
                'notnull' => true,
                'default' => 0,
            ]);
            $table->addColumn('title', 'string', [
                'notnull' => true,
                'length' => 128,
            ]);
            $table->addColumn('description', 'text', [
                'notnull' => false,
            ]);
            $table->addColumn('points', 'integer', [
                'notnull' => true,
            ]);
            $table->addColumn('enabled', 'integer', [
                'notnull' => true,
                'default' => 1,
            ]);
            $table->addColumn('created_by', 'string', [
                'notnull' => true,
                'length' => 64,
            ]);
            $table->addColumn('created_at', 'datetime', [
                'notnull' => true,
            ]);
            $table->setPrimaryKey(['id']);
            $table->addIndex(['season', 'door_number', 'enabled'], 'reward_seasonal_slot_idx');
        }

        if (!$schema->hasTable('reward_seasonal_claims')) {
            $table = $schema->createTable('reward_seasonal_claims');
            $table->addColumn('id', 'integer', [
                'autoincrement' => true,
                'notnull' => true,
            ]);
            $table->addColumn('event_id', 'integer', [
                'notnull' => true,
            ]);
            $table->addColumn('user', 'string', [
                'notnull' => true,
                'length' => 64,
            ]);
            $table->addColumn('status', 'string', [
                'notnull' => true,
                'length' => 16,
            ]);
            $table->addColumn('claimed_at', 'datetime', [
                'notnull' => true,
            ]);
            $table->addColumn('reviewed_at', 'datetime', [
                'notnull' => false,
            ]);
            $table->addColumn('reviewed_by', 'string', [
                'notnull' => false,
                'length' => 64,
            ]);
            $table->setPrimaryKey(['id']);
            $table->addUniqueIndex(['event_id', 'user'], 'reward_seasonal_claim_idx');
            $table->addIndex(['status', 'claimed_at'], 'reward_seasonal_status_idx');
        }

        return $schema;
    }
}
