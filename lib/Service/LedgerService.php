<?php

declare(strict_types=1);

namespace OCA\RewardHub\Service;

use OCP\IDBConnection;
use OCP\IL10N;

class LedgerService {
    private ?IL10N $l10n = null;

    public function __construct(
        private IDBConnection $db,
        private LanguageService $languages,
    ) {
    }

    /** Übersetzungen in der Sprache des angemeldeten Benutzers. */
    private function l(): IL10N {
        return $this->l10n ??= $this->languages->getL10N();
    }

    public function getUserPoints(string $userId): int {
        $query = $this->db->prepare('SELECT COALESCE(SUM(points), 0) as total FROM *PREFIX*reward_points WHERE `user` = ?');
        $result = $query->execute([$userId]);
        $row = $result->fetch();
        $query->closeCursor();

        return (int)($row['total'] ?? 0);
    }
    public function countUserActivities(string $userId): int {
        $query = $this->db->prepare('SELECT COUNT(*) as count FROM *PREFIX*reward_points WHERE `user` = ?');
        $result = $query->execute([$userId]);
        $row = $result->fetch();
        $query->closeCursor();

        return $row ? (int)$row['count'] : 0;
    }
    public function countUserActivitiesByReason(string $userId, string $reasonFilter): int {
        if ($reasonFilter === '') {
            return 0;
        }
        // iLike: ohne Groß-/Kleinschreibung auf allen Datenbanken (PostgreSQL unterscheidet sonst), % und _ maskiert
        $qb = $this->db->getQueryBuilder();
        $qb->select($qb->func()->count('*', 'count'))
            ->from('reward_points')
            ->where($qb->expr()->eq('user', $qb->createNamedParameter($userId)))
            ->andWhere($qb->expr()->iLike('reason', $qb->createNamedParameter('%' . $this->db->escapeLikeParameter($reasonFilter) . '%')));
        $result = $qb->executeQuery();
        $count = (int)$result->fetchOne();
        $result->closeCursor();

        return $count;
    }
    public function getUserActivities(string $userId, int $limit = 10): array {
        $query = $this->db->prepare('SELECT * FROM *PREFIX*reward_points WHERE `user` = ? ORDER BY date DESC LIMIT ' . $limit);
        $result = $query->execute([$userId]);
        $activities = [];
        while ($row = $result->fetch()) {
            $activities[] = [
                'points' => (int)$row['points'],
                'reason' => $row['reason'],
                'reason_label' => $this->describeReason((string)$row['reason']),
                'admin' => $row['admin'],
                'date' => $row['date'],
                'comment' => $row['comment'] ?? null,
                'comment_label' => $this->describeComment((string)($row['comment'] ?? '')),
            ];
        }
        $query->closeCursor();

        return $activities;
    }
    /**
     * Systemgründe werden auf Deutsch gespeichert (die Abklingzeit sucht z. B. nach "Glücksrad"),
     * angezeigt werden sie in der Sprache des Benutzers.
     */
    public function describeReason(string $reason): string {
        $prefixes = [
            'Belohnung eingelöst: ' => fn (string $value) => $this->l()->t('Reward redeemed: %s', [$value]),
            'Glücksrad gewonnen: ' => fn (string $value) => $this->l()->t('Lucky wheel win: %s', [$value]),
            'Glücksrad gedreht: ' => fn (string $value) => $this->l()->t('Lucky wheel spin: %s', [$value]),
            'Schulung abgeschlossen: ' => fn (string $value) => $this->l()->t('Training completed: %s', [$value]),
            'Bonus: ' => fn (string $value) => $this->l()->t('Bonus: %s', [$value]),
        ];
        foreach ($prefixes as $prefix => $describe) {
            if (str_starts_with($reason, $prefix)) {
                return $describe(substr($reason, strlen($prefix)));
            }
        }
        return $reason;
    }
    public function describeComment(string $comment): string {
        if (preg_match('/^Tag (\d+)$/', $comment, $m) === 1) {
            return $this->l()->t('Day %s', [$m[1]]);
        }
        if (preg_match('/^Teilnahme Platz #(\d+)$/', $comment, $m) === 1) {
            return $this->l()->t('Participation, place #%s', [$m[1]]);
        }
        $season = array_search($comment, Constants::SEASON_LABELS, true);
        return $season !== false ? $this->seasonLabel($season) : $comment;
    }
    public function seasonLabel(string $season): string {
        $labels = [
            'spring' => $this->l()->t('Spring'),
            'summer' => $this->l()->t('Summer'),
            'autumn' => $this->l()->t('Autumn'),
            'winter' => $this->l()->t('Winter'),
            'easter' => $this->l()->t('Easter'),
            'halloween' => $this->l()->t('Halloween'),
            'christmas' => $this->l()->t('Christmas'),
            'silvester' => $this->l()->t('New Year\'s Eve'),
            'newyear' => $this->l()->t('New Year'),
            'bonus' => $this->l()->t('Bonus'),
        ];
        return $labels[$season] ?? $season;
    }
}
