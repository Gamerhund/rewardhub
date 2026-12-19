<?php

declare(strict_types=1);

namespace OCA\RewardHub\Service;

use OCP\DB\Exception as DbException;
use OCP\DB\QueryBuilder\IQueryBuilder;
use OCP\IDBConnection;

class Store {
    public function __construct(
        private IDBConnection $db,
    ) {
    }

    /**
     * Sperre über den UNIQUE-Index auf reward_config.config_key, gegen parallele
     * Anfragen (doppelt drehen, doppelt einlösen). Nicht in einer Transaktion aufrufen.
     */
    public function withLock(string $scope, callable $callback, string $busyMessage): array {
        $key = 'lock:' . substr(hash('sha256', $scope), 0, 40);
        if (!$this->acquireLock($key)) {
            return ['success' => false, 'error' => $busyMessage];
        }
        try {
            return $callback();
        } finally {
            $release = $this->db->prepare('DELETE FROM *PREFIX*reward_config WHERE config_key = ?');
            $release->execute([$key]);
            $release->closeCursor();
        }
    }
    /** false, wenn die Zeile wegen eines UNIQUE-Index schon existiert */
    public function insertUnique(string $table, array $values): bool {
        $qb = $this->db->getQueryBuilder();
        $qb->insert($table);
        foreach ($values as $column => $value) {
            $qb->setValue($column, $qb->createNamedParameter($value, is_int($value) ? IQueryBuilder::PARAM_INT : IQueryBuilder::PARAM_STR));
        }
        try {
            $qb->executeStatement();
            return true;
        } catch (DbException $e) {
            if ($e->getReason() === DbException::REASON_UNIQUE_CONSTRAINT_VIOLATION) {
                return false;
            }
            throw $e;
        }
    }
    private function acquireLock(string $key): bool {
        for ($attempt = 0; $attempt < 2; $attempt++) {
            if ($this->insertUnique('reward_config', ['config_key' => $key, 'config_value' => (string)time()])) {
                return true;
            }
            // hängengebliebene Sperre nach 60 s freigeben
            $query = $this->db->prepare('SELECT config_value FROM *PREFIX*reward_config WHERE config_key = ?');
            $result = $query->execute([$key]);
            $row = $result->fetch();
            $query->closeCursor();
            if ($row && (int)$row['config_value'] < time() - 60) {
                $stale = $this->db->prepare('DELETE FROM *PREFIX*reward_config WHERE config_key = ? AND config_value = ?');
                $stale->execute([$key, $row['config_value']]);
                $stale->closeCursor();
                continue;
            }
            return false;
        }
        return false;
    }
    /** @return array<string, mixed>|false */
    public function fetchRow(string $sql, array $params): array|false {
        $query = $this->db->prepare($sql);
        $result = $query->execute($params);
        $row = $result->fetch();
        $query->closeCursor();
        return $row;
    }
    public function countRows(string $sql, array $params): int {
        $row = $this->fetchRow($sql, $params);
        return $row ? (int)$row['count'] : 0;
    }
    public function fail(string $error, array $extra = []): array {
        return ['success' => false, 'error' => $error] + $extra;
    }
}
