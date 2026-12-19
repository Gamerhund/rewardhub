<?php

declare(strict_types=1);

namespace OCA\RewardHub\Migration;

use Closure;
use OCP\DB\ISchemaWrapper;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

class Version010003Date20260905221500 extends SimpleMigrationStep {
    public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper {
        $schema = $schemaClosure();

        if (!$schema->hasTable('reward_trainings')) {
            $table = $schema->createTable('reward_trainings');
            $table->addColumn('id', 'integer', [
                'autoincrement' => true,
                'notnull' => true,
            ]);
            $table->addColumn('title', 'string', [
                'notnull' => true,
                'length' => 255,
            ]);
            $table->addColumn('calendar_event_id', 'string', [
                'notnull' => false,
                'length' => 255,
            ]);
            $table->addColumn('points', 'integer', [
                'notnull' => true,
                'default' => 100,
            ]);
            $table->addColumn('max_participants', 'integer', [
                'notnull' => true,
                'default' => 3,
            ]);
            $table->addColumn('distribution', 'string', [
                'notnull' => true,
                'length' => 64,
                'default' => 'equal',
            ]);
            $table->addColumn('status', 'string', [
                'notnull' => true,
                'length' => 32,
                'default' => 'open',
            ]);
            $table->addColumn('admin', 'string', [
                'notnull' => true,
                'length' => 64,
            ]);
            $table->addColumn('date', 'datetime', [
                'notnull' => true,
            ]);
            $table->setPrimaryKey(['id']);
        }

        if (!$schema->hasTable('reward_training_participants')) {
            $table = $schema->createTable('reward_training_participants');
            $table->addColumn('id', 'integer', [
                'autoincrement' => true,
                'notnull' => true,
            ]);
            $table->addColumn('training_id', 'integer', [
                'notnull' => true,
            ]);
            $table->addColumn('user', 'string', [
                'notnull' => true,
                'length' => 64,
            ]);
            $table->addColumn('registered_at', 'datetime', [
                'notnull' => true,
            ]);
            $table->addColumn('points_awarded', 'integer', [
                'notnull' => true,
                'default' => 0,
            ]);
            $table->setPrimaryKey(['id']);
            $table->addIndex(['training_id'], 'reward_tp_training_idx');
            $table->addIndex(['user'], 'reward_tp_user_idx');
        }

        if (!$schema->hasTable('reward_wheel_tokens')) {
            $table = $schema->createTable('reward_wheel_tokens');
            $table->addColumn('id', 'integer', [
                'autoincrement' => true,
                'notnull' => true,
            ]);
            $table->addColumn('user', 'string', [
                'notnull' => true,
                'length' => 64,
            ]);
            $table->addColumn('token', 'string', [
                'notnull' => true,
                'length' => 64,
            ]);
            $table->addColumn('created_at', 'datetime', [
                'notnull' => true,
            ]);
            $table->addColumn('used', 'integer', [
                'notnull' => true,
                'default' => 0,
            ]);
            $table->setPrimaryKey(['id']);
            $table->addUniqueIndex(['token'], 'reward_wheel_token_idx');
            $table->addIndex(['user'], 'reward_wheel_user_idx');
        }

        return $schema;
    }
}
