<?php

declare(strict_types=1);

namespace OCA\RewardHub\Migration;

use OCA\RewardHub\Service\LanguageService;
use OCP\DB\QueryBuilder\IQueryBuilder;
use OCP\IDBConnection;
use OCP\IL10N;
use OCP\Migration\IOutput;
use OCP\Migration\IRepairStep;

/**
 * Startdaten bei einer Neuinstallation. Nextcloud legt dabei nur das Schema an und
 * überspringt postSchemaChange() der Migrationen. Füllt nur leere Tabellen.
 * Die Texte werden in der Sprache dessen angelegt, der die App installiert (sonst Server-Standard).
 */
class InstallDefaults implements IRepairStep {
    private const LEVELS = [
        [1, 'Welcome', 0],
        [2, 'Bronze', 50],
        [3, 'Silver', 100],
        [4, 'Gold', 200],
        [5, 'Legend', 500],
    ];

    private const REWARDS = [
        [50, 'Coffee'],
        [100, 'Lunch'],
        [200, 'Leave 30 minutes early'],
        [300, 'Half day off'],
        [500, 'Voucher'],
    ];

    private const PRIZES = [
        ['Leave 15 minutes early', 0, 20],
        ['Coffee', 0, 20],
        ['Snack', 0, 20],
        ['Pick a song in the office', 0, 20],
        ['10 bonus points', 10, 15],
        ['20 bonus points', 20, 4],
        ['No luck', 0, 1],
    ];

    private const BADGES = [
        ['Helper', '10 times "help" in the reason', 'reason_count', 10, 'help'],
        ['Documentation pro', '50 times "documentation" in the reason', 'reason_count', 50, 'documentation'],
        ['Gold', '200 points in total', 'points_total', 200, null],
        ['Legend', '500 points in total', 'points_total', 500, null],
    ];

    private const CONFIG = [
        'leaderboard_enabled' => '1',
        'wheel_enabled' => '1',
        'wheel_min_points' => '100',
        'wheel_cooldown_hours' => '24',
    ];

    private IDBConnection $db;
    private LanguageService $languages;

    public function __construct(IDBConnection $db, LanguageService $languages) {
        $this->db = $db;
        $this->languages = $languages;
    }

    public function getName(): string {
        return 'RewardHub: create default data';
    }

    private function paramType(mixed $value): int {
        if (is_int($value)) {
            return IQueryBuilder::PARAM_INT;
        }
        return $value === null ? IQueryBuilder::PARAM_NULL : IQueryBuilder::PARAM_STR;
    }

    public function run(IOutput $output): void {
        $l = $this->languages->getL10N();
        $this->fill('reward_levels', ['level_order', 'level_name', 'min_points'], $this->translate($l, self::LEVELS, [1]));
        $this->fill('reward_rewards', ['points', 'reward'], $this->translate($l, self::REWARDS, [1]));
        $this->fill('reward_wheel_prizes', ['prize_name', 'points', 'weight'], $this->translate($l, self::PRIZES, [0]));
        $this->fill('reward_badges', ['name', 'description', 'condition_type', 'threshold', 'reason_filter'], $this->translate($l, self::BADGES, [0, 1, 4]));

        foreach (self::CONFIG as $key => $value) {
            $qb = $this->db->getQueryBuilder();
            $qb->select('id')->from('reward_config')->where($qb->expr()->eq('config_key', $qb->createNamedParameter($key)));
            $exists = $qb->executeQuery()->fetchOne();
            if ($exists === false) {
                $insert = $this->db->getQueryBuilder();
                $insert->insert('reward_config')
                    ->setValue('config_key', $insert->createNamedParameter($key))
                    ->setValue('config_value', $insert->createNamedParameter($value))
                    ->executeStatement();
            }
        }
    }

    private function translate(IL10N $l, array $rows, array $columns): array {
        foreach ($rows as &$row) {
            foreach ($columns as $column) {
                if (is_string($row[$column])) {
                    $row[$column] = $l->t($row[$column]);
                }
            }
        }
        return $rows;
    }

    private function fill(string $table, array $columns, array $rows): void {
        $qb = $this->db->getQueryBuilder();
        $qb->select($qb->func()->count('*'))->from($table);
        if ((int)$qb->executeQuery()->fetchOne() > 0) {
            return;
        }
        foreach ($rows as $row) {
            $insert = $this->db->getQueryBuilder();
            $insert->insert($table);
            foreach ($columns as $i => $column) {
                $value = $row[$i];
                $insert->setValue($column, $insert->createNamedParameter($value, $this->paramType($value)));
            }
            $insert->executeStatement();
        }
    }
}
