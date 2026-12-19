<?php

declare(strict_types=1);

namespace OCA\RewardHub\Migration;

use OCP\IDBConnection;
use OCP\Migration\IOutput;
use OCP\Migration\IRepairStep;

/**
 * Startdaten bei einer Neuinstallation. Nextcloud legt dabei nur das Schema an und
 * überspringt postSchemaChange() der Migrationen. Füllt nur leere Tabellen.
 */
class InstallDefaults implements IRepairStep {
	private const LEVELS = [
		[1, 'Willkommen', 0],
		[2, 'Bronze', 50],
		[3, 'Silber', 100],
		[4, 'Gold', 200],
		[5, 'Legende', 500],
	];

	private const REWARDS = [
		[50, 'Kaffee'],
		[100, 'Mittagessen'],
		[200, '30 Minuten früher Feierabend'],
		[300, 'halber Urlaubstag'],
		[500, 'Gutschein'],
	];

	private const PRIZES = [
		['15 Minuten früher Feierabend', 0, 20],
		['Kaffee', 0, 20],
		['Snack', 0, 20],
		['Wunschlied im Büro', 0, 20],
		['10 Bonuspunkte', 10, 15],
		['20 Bonuspunkte', 20, 4],
		['Niete', 0, 1],
	];

	private const BADGES = [
		['Helfer', '10x anderen im Grund "Hilfe" erwähnt', 'reason_count', 10, 'Hilfe'],
		['Dokumentations-Profi', '50x im Grund "Dokumentation" erwähnt', 'reason_count', 50, 'Dokumentation'],
		['Gold', '200 Punkte insgesamt erreicht', 'points_total', 200, null],
		['Legende', '500 Punkte insgesamt erreicht', 'points_total', 500, null],
	];

	private const CONFIG = [
		'leaderboard_enabled' => '1',
		'wheel_enabled' => '1',
		'wheel_min_points' => '100',
		'wheel_cooldown_hours' => '24',
	];

	private IDBConnection $db;

	public function __construct(IDBConnection $db) {
		$this->db = $db;
	}

	public function getName(): string {
		return 'RewardHub: Startdaten anlegen';
	}

	public function run(IOutput $output): void {
		$this->fill('reward_levels', ['level_order', 'level_name', 'min_points'], self::LEVELS);
		$this->fill('reward_rewards', ['points', 'reward'], self::REWARDS);
		$this->fill('reward_wheel_prizes', ['prize_name', 'points', 'weight'], self::PRIZES);
		$this->fill('reward_badges', ['name', 'description', 'condition_type', 'threshold', 'reason_filter'], self::BADGES);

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
				$type = is_int($value) ? \OCP\DB\QueryBuilder\IQueryBuilder::PARAM_INT : (is_null($value) ? \OCP\DB\QueryBuilder\IQueryBuilder::PARAM_NULL : \OCP\DB\QueryBuilder\IQueryBuilder::PARAM_STR);
				$insert->setValue($column, $insert->createNamedParameter($value, $type));
			}
			$insert->executeStatement();
		}
	}
}
