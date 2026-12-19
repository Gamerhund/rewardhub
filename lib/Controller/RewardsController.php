<?php

declare(strict_types=1);

namespace OCA\RewardHub\Controller;

use OCA\RewardHub\Service\LanguageService;
use OCA\RewardHub\Service\RewardService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\DataResponse;
use OCP\AppFramework\Http\TemplateResponse;
use OCP\AppFramework\Services\IInitialState;
use OCP\IL10N;
use OCP\IRequest;
use OCP\IUserSession;

class RewardsController extends Controller {
    private RewardService $rewardService;
    private IUserSession $userSession;
    private LanguageService $languages;
    private IInitialState $initialState;

    public function __construct(
        IRequest $request,
        RewardService $rewardService,
        IUserSession $userSession,
        LanguageService $languages,
        IInitialState $initialState
    ) {
        parent::__construct('rewardhub', $request);
        $this->rewardService = $rewardService;
        $this->userSession = $userSession;
        $this->languages = $languages;
        $this->initialState = $initialState;
    }

    private function l(): IL10N {
        return $this->languages->getL10N();
    }

    private function page(string $template): TemplateResponse {
        $this->initialState->provideInitialState('l10n', $this->languages->getClientState());
        return new TemplateResponse($this->appName, $template, ['l10n' => $this->l()]);
    }

    #[NoAdminRequired]
    public function getUserPoints(): DataResponse {
        $user = $this->userSession->getUser();
        if (!$user) {
            return new DataResponse(['error' => $this->l()->t('Not logged in')], 401);
        }

        $userId = $user->getUID();
        $points = $this->rewardService->getUserPoints($userId);
        $badges = $this->rewardService->getUserBadges($userId);
        $levelInfo = $this->rewardService->getUserLevel($points);

        return new DataResponse([
            'points' => $points,
            'level' => $levelInfo['name'],
            'level_order' => $levelInfo['order'],
            'badges' => $badges,
            'nextGoal' => $this->rewardService->getNextGoal($points)
        ]);
    }

    #[NoAdminRequired]
    public function getUserActivities(): DataResponse {
        $user = $this->userSession->getUser();
        if (!$user) {
            return new DataResponse(['error' => $this->l()->t('Not logged in')], 401);
        }

        $activities = $this->rewardService->getUserActivities($user->getUID());
        return new DataResponse(['activities' => $activities]);
    }

    public function awardPoints(string $userId, int $points, string $reason, ?string $comment = null): DataResponse {
        $user = $this->userSession->getUser();
        if ($user === null || !$this->rewardService->isAdmin($user->getUID())) {
            return $this->adminDenied($user !== null);
        }
        return $this->changePoints($user->getUID(), $userId, $points, 1, $reason, $comment);
    }

    public function deductPoints(string $userId, int $points, string $reason, ?string $comment = null): DataResponse {
        $user = $this->userSession->getUser();
        if ($user === null || !$this->rewardService->isAdmin($user->getUID())) {
            return $this->adminDenied($user !== null);
        }
        return $this->changePoints($user->getUID(), $userId, $points, -1, $reason, $comment);
    }

    private function bonusEnabled(): bool {
        return $this->rewardService->getConfig('bonus_enabled', '0') === '1';
    }

    private function adminDenied(bool $loggedIn): DataResponse {
        return $loggedIn
            ? new DataResponse(['error' => $this->l()->t('Permission denied')], 403)
            : new DataResponse(['error' => $this->l()->t('Not logged in')], 401);
    }

    private function changePoints(string $adminId, string $userId, int $points, int $sign, string $reason, ?string $comment): DataResponse {
        $error = $this->validateAward($userId, $points, $reason, $comment);
        if ($error !== null) {
            return new DataResponse(['error' => $error], 400);
        }
        $this->rewardService->awardPoints($userId, $sign * $points, trim($reason), $adminId, $comment);
        return new DataResponse(['success' => true]);
    }

    private function validateAward(string $userId, int $points, string $reason, ?string $comment): ?string {
        $reason = trim($reason);
        $error = null;
        if (!$this->rewardService->userExists($userId)) {
            $error = $this->l()->t('User not found');
        } elseif ($points < 1 || $points > 1000000) {
            $error = $this->l()->t('Points must be between 1 and 1,000,000');
        } elseif ($reason === '' || mb_strlen($reason, 'UTF-8') > 255) {
            $error = $this->l()->t('Reason missing or longer than 255 characters');
        } elseif ($comment !== null && mb_strlen($comment, 'UTF-8') > 2000) {
            $error = $this->l()->t('Comment is longer than 2000 characters');
        }
        return $error;
    }

    #[NoAdminRequired]
    public function getLeaderboard(): DataResponse {
        if ($this->rewardService->getConfig('leaderboard_enabled', '1') !== '1') {
            return new DataResponse(['enabled' => false, 'leaderboard' => []]);
        }
        $leaderboard = $this->rewardService->getLeaderboard();
        return new DataResponse(['enabled' => true, 'leaderboard' => $leaderboard]);
    }

    #[NoAdminRequired]
    public function getRewards(): DataResponse {
        $rewards = $this->rewardService->getRewards();
        return new DataResponse(['rewards' => $rewards]);
    }

    #[NoAdminRequired]
    public function redeemReward(int $rewardId): DataResponse {
        $user = $this->userSession->getUser();
        if (!$user) {
            return new DataResponse(['error' => $this->l()->t('Not logged in')], 401);
        }

        $result = $this->rewardService->redeemReward($user->getUID(), $rewardId);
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

        $status = $this->rewardService->getWheelStatus($user->getUID());
        return new DataResponse($status);
    }

    #[NoAdminRequired]
    public function spinWheel(?string $token = null): DataResponse {
        $user = $this->userSession->getUser();
        if (!$user) {
            return new DataResponse(['error' => $this->l()->t('Not logged in')], 401);
        }

        $result = $this->rewardService->spinWheel($user->getUID(), $token);
        return new DataResponse($result);
    }

    #[NoAdminRequired]
    public function getUserSummary(): DataResponse {
        $user = $this->userSession->getUser();
        if (!$user) {
            return new DataResponse(['error' => $this->l()->t('Not logged in')], 401);
        }

        $summary = $this->rewardService->getPersonalSummary($user->getUID());
        return new DataResponse($summary);
    }

    #[NoAdminRequired]
    public function getSeasonalDesign(): DataResponse {
        return new DataResponse([
            'enabled' => $this->rewardService->getConfig('seasonal_design_enabled', '1') === '1',
            'themes' => $this->rewardService->getSeasonalThemes()
        ]);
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
        return new DataResponse(['enabled' => true, 'events' => $this->rewardService->getSeasonalEventsForUser($user->getUID())]);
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
        $result = $this->rewardService->claimSeasonalEvent($eventId, $user->getUID());
        return new DataResponse($result, $result['success'] ? 200 : 400);
    }

    #[NoAdminRequired]
    public function getTrainings(): DataResponse {
        $trainings = $this->rewardService->getTrainings('open');
        return new DataResponse(['trainings' => $trainings]);
    }

    #[NoAdminRequired]
    public function joinTraining(int $trainingId): DataResponse {
        $user = $this->userSession->getUser();
        if (!$user) {
            return new DataResponse(['error' => $this->l()->t('Not logged in')], 401);
        }

        $result = $this->rewardService->joinTraining($trainingId, $user->getUID());
        if ($result['success']) {
            return new DataResponse($result);
        }
        return new DataResponse($result, 400);
    }

    #[NoAdminRequired]
    #[NoCSRFRequired]
    public function index(): TemplateResponse {
        return $this->page('index');
    }

    #[NoAdminRequired]
    #[NoCSRFRequired]
    public function widget(): TemplateResponse {
        return $this->page('widget');
    }

    #[NoCSRFRequired]
    public function admin(): TemplateResponse {
        return $this->page('admin');
    }

    #[NoAdminRequired]
    public function getLanguage(): DataResponse {
        $state = $this->languages->getClientState();
        unset($state['translations']);
        return new DataResponse($state);
    }

    #[NoAdminRequired]
    public function setLanguage(string $language): DataResponse {
        $user = $this->userSession->getUser();
        if (!$user) {
            return new DataResponse(['error' => $this->l()->t('Not logged in')], 401);
        }
        if (!$this->languages->setChoice($user->getUID(), $language)) {
            return new DataResponse(['error' => $this->l()->t('Unknown language')], 400);
        }
        return new DataResponse(['success' => true, 'language' => $this->languages->resolve($user->getUID())]);
    }
}
