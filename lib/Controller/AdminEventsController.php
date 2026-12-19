<?php

declare(strict_types=1);

namespace OCA\RewardHub\Controller;

use OCA\RewardHub\Service\ConfigService;
use OCA\RewardHub\Service\LanguageService;
use OCA\RewardHub\Service\SeasonalService;
use OCA\RewardHub\Service\TrainingService;
use OCP\AppFramework\Http\DataResponse;
use OCP\IRequest;
use OCP\IUserSession;

class AdminEventsController extends AdminBaseController {
    public function __construct(
        IRequest $request,
        ConfigService $config,
        IUserSession $userSession,
        LanguageService $languages,
        private TrainingService $trainings,
        private SeasonalService $seasonal,
    ) {
        parent::__construct($request, $config, $userSession, $languages);
    }

    public function createTraining(string $title, int $points, int $maxParticipants, string $distribution, ?string $calendarEventId = null): DataResponse {
        if (!$this->checkAdmin()) {
            return new DataResponse(['error' => $this->l()->t('Permission denied')], 403);
        }
        $title = $this->cleanText($title, 200);
        if ($title === null || $points < 1 || $points > self::MAX_POINTS || $maxParticipants < 1 || $maxParticipants > 10000
            || !in_array($distribution, ['equal', 'first_only', 'top_three'], true)
            || ($calendarEventId !== null && mb_strlen($calendarEventId, 'UTF-8') > 255)) {
            return $this->invalid($this->l()->t('Training: enter a title (max. 200 characters), points from 1, participants from 1 and a valid distribution'));
        }
        $user = $this->userSession->getUser();
        $id = $this->trainings->createTraining($title, $points, $maxParticipants, $distribution, $user->getUID(), $calendarEventId);
        return new DataResponse(['success' => true, 'id' => $id]);
    }

    public function getTrainings(): DataResponse {
        if (!$this->checkAdmin()) {
            return new DataResponse(['error' => $this->l()->t('Permission denied')], 403);
        }
        return new DataResponse(['trainings' => $this->trainings->getTrainings()]);
    }

    public function completeTraining(int $id): DataResponse {
        if (!$this->checkAdmin()) {
            return new DataResponse(['error' => $this->l()->t('Permission denied')], 403);
        }
        $user = $this->userSession->getUser();
        $result = $this->trainings->completeTraining($id, $user->getUID());
        return new DataResponse($result);
    }

    public function deleteTraining(int $id): DataResponse {
        if (!$this->checkAdmin()) {
            return new DataResponse(['error' => $this->l()->t('Permission denied')], 403);
        }
        $this->trainings->deleteTraining($id);
        return new DataResponse(['success' => true]);
    }

    public function getSeasonalEvents(): DataResponse {
        if (!$this->checkAdmin()) {
            return new DataResponse(['error' => $this->l()->t('Permission denied')], 403);
        }
        return new DataResponse([
            'events' => $this->seasonal->getSeasonalEventsForAdmin(),
            'claims' => $this->seasonal->getPendingSeasonalClaims()
        ]);
    }

    public function createSeasonalEvent(string $season, string $title, int $points, ?string $description = null, int $doorNumber = 0): DataResponse {
        if (!$this->checkAdmin()) {
            return new DataResponse(['error' => $this->l()->t('Permission denied')], 403);
        }
        $user = $this->userSession->getUser();
        $result = $this->seasonal->createSeasonalEvent($season, $doorNumber, $title, $description ?? '', $points, $user->getUID());
        return new DataResponse($result, $result['success'] ? 200 : 400);
    }

    public function deleteSeasonalEvent(int $eventId): DataResponse {
        if (!$this->checkAdmin()) {
            return new DataResponse(['error' => $this->l()->t('Permission denied')], 403);
        }
        $result = $this->seasonal->deleteSeasonalEvent($eventId);
        return new DataResponse($result, $result['success'] ? 200 : 400);
    }

    public function reviewSeasonalClaim(int $claimId, string $decision): DataResponse {
        if (!$this->checkAdmin()) {
            return new DataResponse(['error' => $this->l()->t('Permission denied')], 403);
        }
        if (!in_array($decision, ['approve', 'reject'], true)) {
            return new DataResponse(['error' => $this->l()->t('Invalid review decision')], 400);
        }
        $user = $this->userSession->getUser();
        $result = $this->seasonal->reviewSeasonalClaim($claimId, $decision === 'approve', $user->getUID());
        return new DataResponse($result, $result['success'] ? 200 : 400);
    }
}
