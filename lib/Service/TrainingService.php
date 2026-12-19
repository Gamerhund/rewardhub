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

        $query = $this->db->prepare('SELECT * FROM *PREFIX*reward_training_participants WHERE training_id = ? ORDER BY registered_at ASC');
        $result = $query->execute([$trainingId]);
        $participants = [];
        while ($row = $result->fetch()) {
            $participants[] = $row;
        }
        $query->closeCursor();

        $participantCount = count($participants);
        foreach ($participants as $index => $part) {
            $pointsToAward = $this->trainingShare((string)$training['distribution'], (int)$training['points'], $participantCount, $index);
            if ($pointsToAward > 0) {
                $this->points->awardPoints(
                    $part['user'],
                    $pointsToAward,
                    'Schulung abgeschlossen: ' . $training['title'],
                    $adminId,
                    'Teilnahme Platz #' . ($index + 1)
                );
            }

            $query = $this->db->prepare('UPDATE *PREFIX*reward_training_participants SET points_awarded = ? WHERE id = ?');
            $query->execute([$pointsToAward, $part['id']]);
            $query->closeCursor();
        }

        $query = $this->db->prepare('UPDATE *PREFIX*reward_trainings SET status = ? WHERE id = ?');
        $query->execute(['completed', $trainingId]);
        $query->closeCursor();

        $message = $participantCount === 0
            ? $this->l()->t('Training completed (no participants)')
            : $this->l()->t('Points awarded to the participants!');
        return ['success' => true, 'message' => $message];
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
