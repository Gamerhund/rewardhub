<?php

declare(strict_types=1);

namespace OCA\RewardHub\Controller;

use OCA\RewardHub\Service\BadgeService;
use OCA\RewardHub\Service\ConfigService;
use OCA\RewardHub\Service\LanguageService;
use OCA\RewardHub\Service\LedgerService;
use OCA\RewardHub\Service\PointsService;
use OCA\RewardHub\Service\SeasonalService;
use OCA\RewardHub\Service\ShopService;
use OCA\RewardHub\Service\SummaryService;
use OCA\RewardHub\Service\TrainingService;
use OCA\RewardHub\Service\WheelService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\DataResponse;
use OCP\IL10N;
use OCP\IRequest;
use OCP\IUserSession;

class RewardsController extends Controller {
    public function __construct(
        IRequest $request,
        private IUserSession $userSession,
        private LanguageService $languages,
        private ConfigService $config,
        private LedgerService $ledger,
        private BadgeService $badges,
        private PointsService $points,
        private ShopService $shop,
        private WheelService $wheel,
        private TrainingService $trainings,
        private SeasonalService $seasonal,
        private SummaryService $summary,
    ) {
        parent::__construct('rewardhub', $request);
    }

    private function l(): IL10N {
        return $this->languages->getL10N();
    }

    private function bonusEnabled(): bool {
        return $this->config->getConfig('bonus_enabled', '0') === '1';
    }

    #[NoAdminRequired]
    public function getUserPoints(): DataResponse {
        $user = $this->userSession->getUser();
        if (!$user) {
            return new DataResponse(['error' => $this->l()->t('Not logged in')], 401);
        }

        $userId = $user->getUID();
        $points = $this->ledger->getUserPoints($userId);
        $badges = $this->badges->getUserBadges($userId);
        $levelInfo = $this->points->getUserLevel($points);

        return new DataResponse([
            'points' => $points,
            'level' => $levelInfo['name'],
            'level_order' => $levelInfo['order'],
            'badges' => $badges,
            'nextGoal' => $this->points->getNextGoal($points)
        ]);
    }

    #[NoAdminRequired]
    public function getUserActivities(): DataResponse {
        $user = $this->userSession->getUser();
        if (!$user) {
            return new DataResponse(['error' => $this->l()->t('Not logged in')], 401);
        }

        $activities = $this->ledger->getUserActivities($user->getUID());
        return new DataResponse(['activities' => $activities]);
    }

    #[NoAdminRequired]
    public function getLeaderboard(): DataResponse {
        if ($this->config->getConfig('leaderboard_enabled', '1') !== '1') {
            return new DataResponse(['enabled' => false, 'leaderboard' => []]);
        }
        $uid = $this->userSession->getUser()?->getUID();
        $leaderboard = $this->points->getLeaderboard($uid);
        return new DataResponse(['enabled' => true, 'leaderboard' => $leaderboard]);
    }

    #[NoAdminRequired]
    public function setLeaderboardVisibility(bool $hidden): DataResponse {
        $user = $this->userSession->getUser();
        if (!$user) {
            return new DataResponse(['error' => $this->l()->t('Not logged in')], 401);
        }
        $this->points->setOptedOut($user->getUID(), $hidden);
        return new DataResponse(['success' => true, 'hidden' => $hidden]);
    }

    #[NoAdminRequired]
    public function getRewards(): DataResponse {
        $rewards = $this->shop->getRewards();
        return new DataResponse(['rewards' => $rewards]);
    }

    #[NoAdminRequired]
    public function redeemReward(int $rewardId): DataResponse {
        $user = $this->userSession->getUser();
        if (!$user) {
            return new DataResponse(['error' => $this->l()->t('Not logged in')], 401);
        }

        $result = $this->shop->redeemReward($user->getUID(), $rewardId);
        if ($result['success']) {
            return new DataResponse($result);
        } else {
            return new DataResponse($result, 400);
        }
    }

    #[NoAdminRequired]
    public function getWheelStatus(): DataResponse {
        $user = $this->userSession->getUser();
        if (!$user) {
            return new DataResponse(['error' => $this->l()->t('Not logged in')], 401);
        }

        $status = $this->wheel->getWheelStatus($user->getUID());
        return new DataResponse($status);
    }

    #[NoAdminRequired]
    public function spinWheel(?string $token = null): DataResponse {
        $user = $this->userSession->getUser();
        if (!$user) {
            return new DataResponse(['error' => $this->l()->t('Not logged in')], 401);
        }

        $result = $this->wheel->spinWheel($user->getUID(), $token);
        return new DataResponse($result);
    }

    #[NoAdminRequired]
    public function getUserSummary(): DataResponse {
        $user = $this->userSession->getUser();
        if (!$user) {
            return new DataResponse(['error' => $this->l()->t('Not logged in')], 401);
        }

        $summary = $this->summary->getPersonalSummary($user->getUID());
        return new DataResponse($summary);
    }

    #[NoAdminRequired]
    public function getSeasonalEvents(): DataResponse {
        $user = $this->userSession->getUser();
        if (!$user) {
            return new DataResponse(['error' => $this->l()->t('Not logged in')], 401);
        }
        if (!$this->bonusEnabled()) {
            return new DataResponse(['enabled' => false, 'events' => []]);
        }
        return new DataResponse(['enabled' => true, 'events' => $this->seasonal->getSeasonalEventsForUser($user->getUID())]);
    }

    #[NoAdminRequired]
    public function claimSeasonalEvent(int $eventId): DataResponse {
        $user = $this->userSession->getUser();
        if (!$user) {
            return new DataResponse(['error' => $this->l()->t('Not logged in')], 401);
        }
        if (!$this->bonusEnabled()) {
            return new DataResponse(['success' => false, 'error' => $this->l()->t('Bonus is currently turned off')], 400);
        }
        $result = $this->seasonal->claimSeasonalEvent($eventId, $user->getUID());
        return new DataResponse($result, $result['success'] ? 200 : 400);
    }

    #[NoAdminRequired]
    public function getTrainings(): DataResponse {
        $user = $this->userSession->getUser();
        if (!$user) {
            return new DataResponse(['error' => $this->l()->t('Not logged in')], 401);
        }
        return new DataResponse(['trainings' => $this->trainings->getOpenTrainingsForUser($user->getUID())]);
    }

    #[NoAdminRequired]
    public function joinTraining(int $trainingId): DataResponse {
        $user = $this->userSession->getUser();
        if (!$user) {
            return new DataResponse(['error' => $this->l()->t('Not logged in')], 401);
        }

        $result = $this->trainings->joinTraining($trainingId, $user->getUID());
        if ($result['success']) {
            return new DataResponse($result);
        }
        return new DataResponse($result, 400);
    }
}
