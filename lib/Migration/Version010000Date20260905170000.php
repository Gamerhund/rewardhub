<?php

declare(strict_types=1);

namespace OCA\RewardHub\Migration;

use Closure;
use OCP\DB\ISchemaWrapper;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

class Version010000Date20260905170000 extends SimpleMigrationStep {
    public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper {
        /** @var ISchemaWrapper $schema */
        $schema = $schemaClosure();

        // Tabelle reward_points erstellen
        if (!$schema->hasTable('reward_points')) {
            $table = $schema->createTable('reward_points');
            $table->addColumn('id', 'integer', [
                'autoincrement' => true,
                'notnull' => true,
            ]);
            $table->addColumn('user', 'string', [
                'notnull' => true,
                'length' => 64,
            ]);
            $table->addColumn('points', 'integer', [
                'notnull' => true,
            ]);
            $table->addColumn('reason', 'string', [
                'notnull' => true,
                'length' => 255,
            ]);
            $table->addColumn('admin', 'string', [
                'notnull' => true,
                'length' => 64,
            ]);
            $table->addColumn('date', 'datetime', [
                'notnull' => true,
            ]);
            $table->addColumn('comment', 'text', [
                'notnull' => false,
            ]);
            $table->setPrimaryKey(['id']);
            $table->addIndex(['user'], 'reward_points_user_idx');
        }

        // Tabelle reward_rewards erstellen
        if (!$schema->hasTable('reward_rewards')) {
            $table = $schema->createTable('reward_rewards');
            $table->addColumn('id', 'integer', [
                'autoincrement' => true,
                'notnull' => true,
            ]);
            $table->addColumn('points', 'integer', [
                'notnull' => true,
            ]);
            $table->addColumn('reward', 'string', [
                'notnull' => true,
                'length' => 255,
            ]);
            $table->setPrimaryKey(['id']);
        }

        return $schema;
    }
}
