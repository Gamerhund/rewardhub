<?php

declare(strict_types=1);

namespace OCA\RewardHub\Service;

use OCP\IDateTimeZone;
use OCP\IDBConnection;
use OCP\IL10N;
use OCP\IUserManager;

class SeasonalService {
    private ?IL10N $l10n = null;

    public function __construct(
        private IDBConnection $db,
        private IUserManager $userManager,
        private LanguageService $languages,
        private Store $store,
        private LedgerService $ledger,
        private PointsService $points,
        private IDateTimeZone $dateTimeZone,
    ) {
    }

    /** Übersetzungen in der Sprache des angemeldeten Benutzers. */
    private function l(): IL10N {
        return $this->l10n ??= $this->languages->getL10N();
    }
    /** „Heute“ in der Zeitzone des Benutzers (sonst des Servers), nicht in UTC wie PHP in Nextcloud. */
    private function today(): \DateTimeImmutable {
        return new \DateTimeImmutable('today', $this->dateTimeZone->getTimeZone());
    }
    /**
     * Eine Meldung zählt nur im aktuellen Zeitraum; saisonale Aufgaben kehren jedes Jahr wieder.
     * claimed_at ist UTC, der Zeitraum gilt in Ortszeit: zwei Tage Puffer, die Meldung aus dem
     * vorigen Zeitraum liegt ohnehin rund ein Jahr zurück.
     */
    private function isCurrentClaim(?string $claimedAt, ?array $window): bool {
        if ($claimedAt === null || $claimedAt === '' || $window === null) {
            return false;
        }
        $earliest = (new \DateTimeImmutable($window['opens_on']))->modify('-2 days')->format('Y-m-d');
        return substr($claimedAt, 0, 10) >= $earliest;
    }

    public function getSeasonalEventsForUser(string $userId): array {
        $query = $this->db->prepare('SELECT e.*, c.status AS claim_status, c.claimed_at AS claim_claimed_at FROM *PREFIX*reward_seasonal_events e LEFT JOIN *PREFIX*reward_seasonal_claims c ON c.event_id = e.id AND c.`user` = ? WHERE e.enabled = 1 ORDER BY e.season ASC, e.door_number ASC, e.created_at ASC');
        $result = $query->execute([$userId]);
        $events = [];
        $today = $this->today()->format('Y-m-d');
        while ($row = $result->fetch()) {
            $season = (string)$row['season'];
            $doorNumber = (int)$row['door_number'];
            $window = $this->getSeasonalWindow($season, $doorNumber);
            $opensOn = $window['opens_on'] ?? '';
            $closesOn = $window['closes_on'] ?? '';
            $events[] = [
                'id' => (int)$row['id'],
                'season' => $season,
                'season_label' => $this->ledger->seasonLabel($season),
                'door_number' => $doorNumber,
                'title' => $row['title'],
                'description' => $row['description'] ?? '',
                'points' => (int)$row['points'],
                'opens_on' => $opensOn,
                'closes_on' => $closesOn,
                'is_open' => $opensOn !== '' && $today >= $opensOn && $today <= $closesOn,
                'claim_status' => $this->isCurrentClaim($row['claim_claimed_at'] ?? null, $window) ? (string)$row['claim_status'] : ''
            ];
        }
        $query->closeCursor();

        return $events;
    }
    public function getSeasonalEventsForAdmin(): array {
        $query = $this->db->prepare('SELECT * FROM *PREFIX*reward_seasonal_events ORDER BY season ASC, door_number ASC, created_at DESC');
        $result = $query->execute([]);
        $events = [];
        while ($row = $result->fetch()) {
            $window = $this->getSeasonalWindow((string)$row['season'], (int)$row['door_number']);
            $countQuery = $this->db->prepare('SELECT COUNT(*) AS count FROM *PREFIX*reward_seasonal_claims WHERE event_id = ? AND status = ?');
            $countResult = $countQuery->execute([(int)$row['id'], 'pending']);
            $pending = (int)($countResult->fetch()['count'] ?? 0);
            $countQuery->closeCursor();
            $events[] = [
                'id' => (int)$row['id'],
                'season' => $row['season'],
                'season_label' => $this->ledger->seasonLabel($row['season']),
                'door_number' => (int)$row['door_number'],
                'title' => $row['title'],
                'description' => $row['description'] ?? '',
                'points' => (int)$row['points'],
                'opens_on' => $window['opens_on'] ?? '',
                'enabled' => (bool)$row['enabled'],
                'pending_claims' => $pending
            ];
        }
        $query->closeCursor();

        return $events;
    }
    public function getPendingSeasonalClaims(): array {
        $query = $this->db->prepare('SELECT c.id, c.`user`, c.claimed_at, e.season, e.door_number, e.title, e.points FROM *PREFIX*reward_seasonal_claims c JOIN *PREFIX*reward_seasonal_events e ON e.id = c.event_id WHERE c.status = ? ORDER BY c.claimed_at DESC');
        $result = $query->execute(['pending']);
        $claims = [];
        while ($row = $result->fetch()) {
            $user = $this->userManager->get($row['user']);
            $season = (string)$row['season'];
            $claims[] = [
                'id' => (int)$row['id'],
                'user' => $user ? $user->getDisplayName() : $row['user'],
                'season' => $season,
                'season_label' => $this->ledger->seasonLabel($season),
                'door_number' => (int)$row['door_number'],
                'title' => $row['title'],
                'points' => (int)$row['points'],
                'claimed_at' => $row['claimed_at']
            ];
        }
        $query->closeCursor();

        return $claims;
    }
    public function createSeasonalEvent(string $season, int $doorNumber, string $title, string $description, int $points, string $adminId): array {
        $title = trim($title);
        $description = trim($description);
        $error = $this->seasonalEventError($season, $doorNumber, $title, $description, $points);
        if ($error === null && (Constants::CALENDAR_DOORS[$season] ?? 0) > 0) {
            [$doorNumber, $error] = $this->pickDoor($season, $doorNumber);
        }
        if ($error !== null) {
            return $this->store->fail($error);
        }

        $createdAt = date(Constants::DATETIME_FORMAT);
        $query = $this->db->prepare('INSERT INTO *PREFIX*reward_seasonal_events (season, door_number, title, description, points, enabled, created_by, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
        $query->execute([$season, $doorNumber, $title, $description, $points, 1, $adminId, $createdAt]);
        $id = (int)$this->db->lastInsertId('*PREFIX*reward_seasonal_events');
        $query->closeCursor();

        return ['success' => true, 'id' => $id, 'door_number' => $doorNumber];
    }
    private function seasonalEventError(string $season, int $doorNumber, string $title, string $description, int $points): ?string {
        $doorCount = Constants::CALENDAR_DOORS[$season] ?? 0;
        $error = null;
        if ($season !== Constants::BONUS_SEASON && !in_array($season, Constants::SEASONAL_THEMES, true)) {
            $error = $this->l()->t('Unknown period');
        } elseif ($title === '' || mb_strlen($title, 'UTF-8') > 128 || mb_strlen($description, 'UTF-8') > 2000) {
            $error = $this->l()->t('Title missing or title/description too long');
        } elseif ($points < 1 || $points > 100000 || $doorNumber < 0) {
            $error = $this->l()->t('Invalid points or invalid day');
        } elseif ($doorCount === 0 && $doorNumber !== 0) {
            $error = $this->l()->t('A day cannot be chosen for this period');
        } elseif ($doorNumber > $doorCount && $doorCount > 0) {
            $error = $this->l()->t('The day is outside the period');
        }
        return $error;
    }
    /** Tag 0 = freien Tag zufällig wählen. @return array{0: int, 1: ?string} */
    private function pickDoor(string $season, int $doorNumber): array {
        $occupiedQuery = $this->db->prepare('SELECT door_number FROM *PREFIX*reward_seasonal_events WHERE season = ? AND door_number > 0 AND enabled = 1');
        $occupiedResult = $occupiedQuery->execute([$season]);
        $occupied = [];
        while ($row = $occupiedResult->fetch()) {
            $occupied[] = (int)$row['door_number'];
        }
        $occupiedQuery->closeCursor();

        if ($doorNumber !== 0) {
            return [$doorNumber, in_array($doorNumber, $occupied, true) ? $this->l()->t('This day is already taken') : null];
        }
        $available = array_values(array_diff(range(1, Constants::CALENDAR_DOORS[$season]), $occupied));
        if ($available === []) {
            return [0, $this->l()->t('All days in this period are already taken')];
        }
        return [$available[random_int(0, count($available) - 1)], null];
    }
    public function claimSeasonalEvent(int $eventId, string $userId): array {
        $event = $this->store->fetchRow('SELECT * FROM *PREFIX*reward_seasonal_events WHERE id = ? AND enabled = 1', [$eventId]);
        $existing = $event
            ? $this->store->fetchRow('SELECT id, status, claimed_at FROM *PREFIX*reward_seasonal_claims WHERE event_id = ? AND `user` = ?', [$eventId, $userId])
            : false;
        // Meldung aus einem früheren Zeitraum (z. B. letztes Weihnachten) blockiert nicht
        $current = $existing && $this->isCurrentClaim((string)$existing['claimed_at'], $this->getSeasonalWindow((string)$event['season'], (int)$event['door_number']));
        $error = $this->claimError($event, $current ? $existing : false);
        if ($error === null && !$this->saveClaim($eventId, $userId, $existing, $current)) {
            $error = $this->l()->t('Already submitted');
        }
        if ($error !== null) {
            return $this->store->fail($error);
        }
        return ['success' => true, 'message' => $this->l()->t('Reported as done. The points will be credited after review.')];
    }
    private function claimError(array|false $event, array|false $existing): ?string {
        $error = null;
        if (!$event) {
            $error = $this->l()->t('Bonus task not found');
        } elseif (!$this->isEventOpen($event)) {
            $error = $this->l()->t('This bonus task is not open right now');
        } elseif ($existing && $existing['status'] === 'approved') {
            $error = $this->l()->t('Points have already been credited');
        } elseif ($existing && $existing['status'] !== 'rejected') {
            $error = $this->l()->t('Your submission is already waiting for review');
        }
        return $error;
    }
    private function isEventOpen(array $event): bool {
        $window = $this->getSeasonalWindow((string)$event['season'], (int)$event['door_number']);
        $today = $this->today()->format('Y-m-d');
        return (bool)$window && $today >= $window['opens_on'] && $today <= $window['closes_on'];
    }
    /**
     * Abgelehnte Meldung oder eine aus einem früheren Zeitraum wird neu eingereicht, sonst neu angelegt.
     * false = jemand war schneller (paralleler Klick). Andere Datenbankfehler werden weitergeworfen.
     */
    private function saveClaim(int $eventId, string $userId, array|false $existing, bool $current): bool {
        $claimedAt = date(Constants::DATETIME_FORMAT);
        if ($existing) {
            // bedingt auf den gelesenen Stand, damit zwei gleichzeitige Klicks nicht beide durchgehen
            $update = $current
                ? $this->db->prepare('UPDATE *PREFIX*reward_seasonal_claims SET status = ?, claimed_at = ?, reviewed_at = NULL, reviewed_by = NULL WHERE id = ? AND status = ?')
                : $this->db->prepare('UPDATE *PREFIX*reward_seasonal_claims SET status = ?, claimed_at = ?, reviewed_at = NULL, reviewed_by = NULL WHERE id = ? AND claimed_at = ?');
            $value = $current ? 'rejected' : (string)$existing['claimed_at'];
            $updated = $update->execute(['pending', $claimedAt, (int)$existing['id'], $value])->rowCount();
            $update->closeCursor();
            return $updated === 1;
        }
        return $this->store->insertUnique('reward_seasonal_claims', [
            'event_id' => $eventId,
            'user' => $userId,
            'status' => 'pending',
            'claimed_at' => $claimedAt,
        ]);
    }
    public function reviewSeasonalClaim(int $claimId, bool $approve, string $adminId): array {
        $this->db->beginTransaction();
        try {
            $query = $this->db->prepare('SELECT c.*, e.title, e.points, e.season, e.door_number FROM *PREFIX*reward_seasonal_claims c JOIN *PREFIX*reward_seasonal_events e ON e.id = c.event_id WHERE c.id = ?');
            $result = $query->execute([$claimId]);
            $claim = $result->fetch();
            $query->closeCursor();
            if (!$claim || $claim['status'] !== 'pending') {
                $this->db->rollBack();
                return ['success' => false, 'error' => $this->l()->t('This submission is no longer open')];
            }

            $status = $approve ? 'approved' : 'rejected';
            $update = $this->db->prepare('UPDATE *PREFIX*reward_seasonal_claims SET status = ?, reviewed_at = ?, reviewed_by = ? WHERE id = ? AND status = ?');
            $updated = $update->execute([$status, date(Constants::DATETIME_FORMAT), $adminId, $claimId, 'pending']);
            $affectedRows = $updated->rowCount();
            $update->closeCursor();
            if ($affectedRows !== 1) {
                $this->db->rollBack();
                return ['success' => false, 'error' => $this->l()->t('This submission has already been reviewed')];
            }

            if ($approve) {
                $door = (int)$claim['door_number'];
                $reason = 'Bonus: ' . $claim['title'];
                $comment = $door > 0 ? 'Tag ' . $door : Constants::SEASON_LABELS[$claim['season']] ?? $claim['season'];
                $this->points->recordPoints($claim['user'], (int)$claim['points'], $reason, $adminId, $comment);
            }

            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
        // Abzeichen erst nach dem Commit, damit keine Benachrichtigung zu einer zurückgerollten Buchung rausgeht
        if ($approve && (int)$claim['points'] > 0) {
            $this->points->refreshBadges($claim['user']);
        }
        return ['success' => true, 'message' => $approve ? $this->l()->t('Points credited.') : $this->l()->t('Submission rejected.')];
    }
    public function deleteSeasonalEvent(int $eventId): array {
        $countQuery = $this->db->prepare('SELECT COUNT(*) AS count FROM *PREFIX*reward_seasonal_claims WHERE event_id = ?');
        $countResult = $countQuery->execute([$eventId]);
        $hasClaims = (int)($countResult->fetch()['count'] ?? 0) > 0;
        $countQuery->closeCursor();

        if ($hasClaims) {
            $query = $this->db->prepare('UPDATE *PREFIX*reward_seasonal_events SET enabled = 0 WHERE id = ?');
            $query->execute([$eventId]);
            $query->closeCursor();
            return ['success' => true, 'message' => $this->l()->t('Task archived so that its submissions are kept.')];
        }

        $query = $this->db->prepare('DELETE FROM *PREFIX*reward_seasonal_events WHERE id = ?');
        $query->execute([$eventId]);
        $query->closeCursor();
        return ['success' => true, 'message' => $this->l()->t('Task deleted.')];
    }
    private function getSeasonalWindow(string $season, int $doorNumber = 0): ?array {
        $today = $this->today();
        $timezone = $today->getTimezone();
        $year = (int)$today->format('Y');
        $month = (int)$today->format('n');
        $doorCount = Constants::CALENDAR_DOORS[$season] ?? 0;
        if ($doorNumber > 0 && $doorCount > 0) {
            if ($doorNumber > $doorCount) {
                return null;
            }
            if ($season === 'christmas') {
                $start = new \DateTimeImmutable(sprintf('%04d-12-%02d', $year, $doorNumber), $timezone);
                $end = new \DateTimeImmutable(sprintf('%04d-12-26', $year), $timezone);
            } elseif ($season === 'halloween') {
                $start = (new \DateTimeImmutable(sprintf('%04d-10-24', $year), $timezone))->modify('+' . ($doorNumber - 1) . ' days');
                $end = new \DateTimeImmutable(sprintf('%04d-11-01', $year), $timezone);
            } else {
                $easter = $this->getEasterSunday($year, $timezone);
                $start = $easter->modify(($doorNumber - 3) . ' days');
                $end = $easter->modify('+1 day');
            }
        } else {
            switch ($season) {
            case 'spring': $start = new \DateTimeImmutable(sprintf('%04d-03-01', $year), $timezone); $end = new \DateTimeImmutable(sprintf('%04d-05-31', $year), $timezone); break;
            case 'summer': $start = new \DateTimeImmutable(sprintf('%04d-06-01', $year), $timezone); $end = new \DateTimeImmutable(sprintf('%04d-08-31', $year), $timezone); break;
            case 'autumn': $start = new \DateTimeImmutable(sprintf('%04d-09-01', $year), $timezone); $end = new \DateTimeImmutable(sprintf('%04d-11-30', $year), $timezone); break;
            case 'winter':
                $startYear = $month <= 2 ? $year - 1 : $year;
                $start = new \DateTimeImmutable(sprintf('%04d-12-01', $startYear), $timezone);
                $end = (new \DateTimeImmutable(sprintf('%04d-03-01', $startYear + 1), $timezone))->modify('-1 day');
                break;
            case 'christmas': $start = new \DateTimeImmutable(sprintf('%04d-12-01', $year), $timezone); $end = new \DateTimeImmutable(sprintf('%04d-12-26', $year), $timezone); break;
            case 'silvester': $start = new \DateTimeImmutable(sprintf('%04d-12-27', $year), $timezone); $end = new \DateTimeImmutable(sprintf('%04d-12-31', $year), $timezone); break;
            case 'newyear': $start = new \DateTimeImmutable(sprintf('%04d-01-01', $year), $timezone); $end = new \DateTimeImmutable(sprintf('%04d-01-07', $year), $timezone); break;
            case 'halloween': $start = new \DateTimeImmutable(sprintf('%04d-10-24', $year), $timezone); $end = new \DateTimeImmutable(sprintf('%04d-11-01', $year), $timezone); break;
            case 'easter':
                $easter = $this->getEasterSunday($year, $timezone);
                $start = $easter->modify('-2 days');
                $end = $easter->modify('+1 day');
                break;
            case Constants::BONUS_SEASON: $start = new \DateTimeImmutable('2000-01-01', $timezone); $end = new \DateTimeImmutable('2999-12-31', $timezone); break;
            default: return null;
            }
        }

        return ['opens_on' => $start->format('Y-m-d'), 'closes_on' => $end->format('Y-m-d')];
    }
    private function getEasterSunday(int $year, \DateTimeZone $timezone): \DateTimeImmutable {
        $a = $year % 19;
        $b = intdiv($year, 100);
        $c = $year % 100;
        $d = intdiv($b, 4);
        $e = $b % 4;
        $f = intdiv($b + 8, 25);
        $g = intdiv($b - $f + 1, 3);
        $h = (19 * $a + $b - $d - $g + 15) % 30;
        $i = intdiv($c, 4);
        $k = $c % 4;
        $l = (32 + 2 * $e + 2 * $i - $h - $k) % 7;
        $m = intdiv($a + 11 * $h + 22 * $l, 451);
        $value = $h + $l - 7 * $m + 114;
        $month = intdiv($value, 31);
        $day = ($value % 31) + 1;
        return new \DateTimeImmutable(sprintf('%04d-%02d-%02d', $year, $month, $day), $timezone);
    }
}
