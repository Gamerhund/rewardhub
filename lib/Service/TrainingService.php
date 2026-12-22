<?php

declare(strict_types=1);

namespace OCA\RewardHub\Service;

use OCP\IDBConnection;
use OCP\IL10N;

class TrainingService {
    private ?IL10N $l10n = null;

    public function __construct(
        private IDBConnection $db,
        private LanguageService $languages,
        private Store $store,
        private PointsService $points,
    ) {
    }

    /** Übersetzungen in der Sprache des angemeldeten Benutzers. */
    private function l(): IL10N {
        return $this->l10n ??= $this->languages->getL10N();
    }

    public function createTraining(string $title, int $points, int $maxParticipants, string $distribution, string $adminId, ?string $calendarEventId = null): int {
        $date = date(Constants::DATETIME_FORMAT);
        $query = $this->db->prepare('INSERT INTO *PREFIX*reward_trainings (title, calendar_event_id, points, max_participants, distribution, status, admin, date) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
        $query->execute([$title, $calendarEventId, $points, $maxParticipants, $distribution, 'open', $adminId, $date]);
        $id = (int)$this->db->lastInsertId('*PREFIX*reward_trainings');
        $query->closeCursor();
        return $id;
    }
    public function getTrainings(string $status = ''): array {
        $sql = 'SELECT * FROM *PREFIX*reward_trainings';
        $params = [];
        if ($status !== '') {
            $sql .= ' WHERE status = ?';
            $params[] = $status;
        }
        $sql .= ' ORDER BY date DESC';

        $query = $this->db->prepare($sql);
        $result = $query->execute($params);
        $trainings = [];

        while ($row = $result->fetch()) {
            $tId = (int)$row['id'];
            $pQuery = $this->db->prepare('SELECT `user`, registered_at, points_awarded FROM *PREFIX*reward_training_participants WHERE training_id = ? ORDER BY registered_at ASC');
            $pResult = $pQuery->execute([$tId]);
            $participants = [];
            while ($pRow = $pResult->fetch()) {
                $participants[] = [
                    'user' => $pRow['user'],
                    'registered_at' => $pRow['registered_at'],
                    'points_awarded' => (int)$pRow['points_awarded']
                ];
            }
            $pQuery->closeCursor();

            $trainings[] = [
                'id' => $tId,
                'title' => $row['title'],
                'calendar_event_id' => $row['calendar_event_id'],
                'points' => (int)$row['points'],
                'max_participants' => (int)$row['max_participants'],
                'distribution' => $row['distribution'],
                'status' => $row['status'],
                'admin' => $row['admin'],
                'date' => $row['date'],
                'participants' => $participants,
                'current_participants' => count($participants)
            ];
        }
        $query->closeCursor();

        return $trainings;
    }
    /**
     * Offene Schulungen für Mitarbeitende: ohne Teilnehmerliste und ohne Admin-ID,
     * nur Belegung und ob der Benutzer selbst angemeldet ist.
     */
    public function getOpenTrainingsForUser(string $userId): array {
        $trainings = [];
        foreach ($this->getTrainings('open') as $training) {
            $joined = false;
            foreach ($training['participants'] as $participant) {
                if ((string)$participant['user'] === $userId) {
                    $joined = true;
                    break;
                }
            }
            unset($training['participants'], $training['admin']);
            $training['joined'] = $joined;
            $trainings[] = $training;
        }
        return $trainings;
    }
    public function joinTraining(int $trainingId, string $userId): array {
        return $this->store->withLock('training:' . $trainingId, function () use ($trainingId, $userId) {
            return $this->joinTrainingLocked($trainingId, $userId);
        }, $this->l()->t('The training is being processed right now. Please try again.'));
    }
    private function joinTrainingLocked(int $trainingId, string $userId): array {
        $training = $this->store->fetchRow('SELECT * FROM *PREFIX*reward_trainings WHERE id = ?', [$trainingId]);
        $error = null;
        if (!$training) {
            $error = $this->l()->t('Training not found');
        } elseif ($training['status'] !== 'open') {
            $error = $this->l()->t('The training is no longer open');
        } elseif ($this->store->countRows('SELECT COUNT(*) as count FROM *PREFIX*reward_training_participants WHERE training_id = ? AND `user` = ?', [$trainingId, $userId]) > 0) {
            $error = $this->l()->t('Already registered for this training');
        } elseif ($this->store->countRows('SELECT COUNT(*) as count FROM *PREFIX*reward_training_participants WHERE training_id = ?', [$trainingId]) >= (int)$training['max_participants']) {
            $error = $this->l()->t('Maximum number of participants reached');
        }
        if ($error !== null) {
            return $this->store->fail($error);
        }

        $date = date(Constants::DATETIME_FORMAT);
        $query = $this->db->prepare('INSERT INTO *PREFIX*reward_training_participants (training_id, `user`, registered_at, points_awarded) VALUES (?, ?, ?, 0)');
        $query->execute([$trainingId, $userId, $date]);
        $query->closeCursor();

        return ['success' => true, 'message' => $this->l()->t('Registered successfully')];
    }
    public function completeTraining(int $trainingId, string $adminId): array {
        return $this->store->withLock('training:' . $trainingId, function () use ($trainingId, $adminId) {
            return $this->completeTrainingLocked($trainingId, $adminId);
        }, $this->l()->t('The training is being processed right now. Please try again.'));
    }
    private function completeTrainingLocked(int $trainingId, string $adminId): array {
        $training = $this->store->fetchRow('SELECT * FROM *PREFIX*reward_trainings WHERE id = ?', [$trainingId]);
        $error = null;
        if (!$training) {
            $error = $this->l()->t('Training not found');
        } elseif ($training['status'] === 'completed') {
            $error = $this->l()->t('The training has already been completed');
        }
        if ($error !== null) {
            return $this->store->fail($error);
        }

        // Alles oder nichts: Bricht die Anfrage mittendrin ab, ist weder ausgezahlt noch abgeschlossen.
        $this->db->beginTransaction();
        try {
            $payout = $this->payOutTraining($training, $adminId);
            if ($payout === null) {
                $this->db->rollBack();
                return $this->store->fail($this->l()->t('The training has already been completed'));
            }
            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
        foreach ($payout['paid'] as $userId) {
            $this->points->refreshBadges($userId);
        }

        $message = $payout['participants'] === 0
            ? $this->l()->t('Training completed (no participants)')
            : $this->l()->t('Points awarded to the participants!');
        return ['success' => true, 'message' => $message];
    }
    /**
     * Setzt die Schulung auf „abgeschlossen“ und bucht die Punkte. Läuft in der Transaktion des Aufrufers.
     * Das bedingte UPDATE zuerst sperrt die Zeile: Eine zweite Anfrage wartet und findet danach nichts mehr
     * zu tun, auch wenn die Store-Sperre schon abgelaufen ist.
     *
     * @return array{participants: int, paid: list<string>}|null null, wenn schon abgeschlossen
     */
    private function payOutTraining(array $training, string $adminId): ?array {
        $trainingId = (int)$training['id'];
        $claim = $this->db->prepare('UPDATE *PREFIX*reward_trainings SET status = ? WHERE id = ? AND status <> ?');
        $claimed = $claim->execute(['completed', $trainingId, 'completed'])->rowCount();
        $claim->closeCursor();
        if ($claimed !== 1) {
            return null;
        }

        $query = $this->db->prepare('SELECT * FROM *PREFIX*reward_training_participants WHERE training_id = ? ORDER BY registered_at ASC, id ASC');
        $result = $query->execute([$trainingId]);
        $participants = [];
        while ($row = $result->fetch()) {
            $participants[] = $row;
        }
        $query->closeCursor();

        $participantCount = count($participants);
        $paid = [];
        foreach ($participants as $index => $part) {
            $pointsToAward = $this->trainingShare((string)$training['distribution'], (int)$training['points'], $participantCount, $index);
            if ($pointsToAward > 0) {
                $this->points->recordPoints(
                    $part['user'],
                    $pointsToAward,
                    'Schulung abgeschlossen: ' . $training['title'],
                    $adminId,
                    'Teilnahme Platz #' . ($index + 1)
                );
                $paid[] = (string)$part['user'];
            }

            $update = $this->db->prepare('UPDATE *PREFIX*reward_training_participants SET points_awarded = ? WHERE id = ?');
            $update->execute([$pointsToAward, $part['id']]);
            $update->closeCursor();
        }
        return ['participants' => $participantCount, 'paid' => array_values(array_unique($paid))];
    }
    /** Anteil eines Teilnehmers; Reihenfolge = Anmeldung. Unbekannte Verteilung zählt wie „gleich“. */
    private function trainingShare(string $distribution, int $totalPoints, int $participantCount, int $index): int {
        $ranked = [
            'first_only' => [1.0],
            'top_three' => [0.5, 0.3, 0.2],
        ];
        if (isset($ranked[$distribution])) {
            return (int)floor($totalPoints * ($ranked[$distribution][$index] ?? 0));
        }
        return (int)floor($totalPoints / max(1, $participantCount));
    }
    public function deleteTraining(int $trainingId): void {
        $query = $this->db->prepare('DELETE FROM *PREFIX*reward_training_participants WHERE training_id = ?');
        $query->execute([$trainingId]);
        $query->closeCursor();

        $query = $this->db->prepare('DELETE FROM *PREFIX*reward_trainings WHERE id = ?');
        $query->execute([$trainingId]);
        $query->closeCursor();
    }
}
