<?php

declare(strict_types=1);

namespace OCA\RewardHub\Controller;

use OCA\RewardHub\Service\LanguageService;
use OCA\RewardHub\Service\RewardService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\DataResponse;
use OCP\IL10N;
use OCP\IRequest;
use OCP\IUserSession;

class AdminController extends Controller {
    private const SEASONAL_THEMES = ['spring', 'summer', 'autumn', 'winter', 'easter', 'halloween', 'christmas', 'silvester', 'newyear'];
    private RewardService $rewardService;
    private IUserSession $userSession;
    private LanguageService $languages;

    public function __construct(
        IRequest $request,
        RewardService $rewardService,
        IUserSession $userSession,
        LanguageService $languages
    ) {
        parent::__construct('rewardhub', $request);
        $this->rewardService = $rewardService;
        $this->userSession = $userSession;
        $this->languages = $languages;
    }

    private function l(): IL10N {
        return $this->languages->getL10N();
    }

    private const MAX_POINTS = 1000000;

    private function cleanText(string $value, int $maxLength): ?string {
        $value = trim($value);
        if ($value === '' || mb_strlen($value, 'UTF-8') > $maxLength) {
            return null;
        }
        return $value;
    }

    private function invalid(string $message): DataResponse {
        return new DataResponse(['error' => $message], 400);
    }

    private function checkAdmin(): bool {
        $user = $this->userSession->getUser();
        return $user !== null && $this->rewardService->isAdmin($user->getUID());
    }

    public function getConfig(): DataResponse {
        if (!$this->checkAdmin()) {
            return new DataResponse(['error' => $this->l()->t('Permission denied')], 403);
        }
        $config = [
            'leaderboard_enabled' => $this->rewardService->getConfig('leaderboard_enabled', '1'),
            'wheel_enabled' => $this->rewardService->getConfig('wheel_enabled', '1'),
            'wheel_min_points' => $this->rewardService->getConfig('wheel_min_points', '100'),
            'wheel_cooldown_hours' => $this->rewardService->getConfig('wheel_cooldown_hours', '24'),
            'seasonal_design_enabled' => $this->rewardService->getConfig('seasonal_design_enabled', '1'),
            'bonus_enabled' => $this->rewardService->getConfig('bonus_enabled', '0'),
            'seasonal_themes' => $this->rewardService->getSeasonalThemes()
        ];
        return new DataResponse($config);
    }

    public function setConfig(string $key, string $value): DataResponse {
        if (!$this->checkAdmin()) {
            return new DataResponse(['error' => $this->l()->t('Permission denied')], 403);
        }
        $error = null;
        if ($key === 'seasonal_themes') {
            [$value, $error] = $this->normalizeThemes($value);
        }
        $error ??= $this->configError($key, $value);
        if ($error !== null) {
            return $this->invalid($error);
        }
        $this->rewardService->setConfig($key, $value);
        return new DataResponse(['success' => true]);
    }

    /** @return array{0: string, 1: ?string} gespeicherter Wert und Fehlermeldung */
    private function normalizeThemes(string $value): array {
        $submittedThemes = json_decode($value, true);
        if (!is_array($submittedThemes)) {
            return [$value, $this->l()->t('Invalid seasonal design settings')];
        }
        $themes = [];
        foreach (self::SEASONAL_THEMES as $theme) {
            $enabled = $submittedThemes[$theme] ?? true;
            if (!is_bool($enabled) && !in_array($enabled, [0, 1, '0', '1'], true)) {
                return [$value, $this->l()->t('Invalid value for design theme: %s', [$theme])];
            }
            $themes[$theme] = in_array($enabled, [true, 1, '1'], true);
        }
        return [json_encode($themes, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), null];
    }

    private function configError(string $key, string $value): ?string {
        $booleanKeys = ['leaderboard_enabled', 'wheel_enabled', 'seasonal_design_enabled', 'bonus_enabled'];
        $numberKeys = ['wheel_min_points', 'wheel_cooldown_hours'];
        $error = null;
        if (!in_array($key, array_merge($booleanKeys, $numberKeys, ['seasonal_themes']), true)) {
            $error = $this->l()->t('Unknown setting');
        } elseif (in_array($key, $booleanKeys, true) && !in_array($value, ['0', '1'], true)) {
            $error = $this->l()->t('Invalid setting value');
        } elseif (in_array($key, $numberKeys, true) && (!ctype_digit($value) || (int)$value > 1000000)) {
            $error = $this->l()->t('Invalid number');
        }
        return $error;
    }

    public function getLevels(): DataResponse {
        if (!$this->checkAdmin()) {
            return new DataResponse(['error' => $this->l()->t('Permission denied')], 403);
        }
        return new DataResponse(['levels' => $this->rewardService->getLevels()]);
    }

    public function setLevels(array $levels): DataResponse {
        if (!$this->checkAdmin()) {
            return new DataResponse(['error' => $this->l()->t('Permission denied')], 403);
        }
        [$clean, $error] = $this->cleanLevels($levels);
        if ($error !== null) {
            return $this->invalid($error);
        }
        $this->rewardService->setLevels($clean);
        return new DataResponse(['success' => true]);
    }

    /** @return array{0: list<array{name: string, min_points: int, order: int}>, 1: ?string} */
    private function cleanLevels(array $levels): array {
        $clean = [];
        foreach ($levels as $level) {
            if (!is_array($level)) {
                return [[], $this->l()->t('Invalid rank list')];
            }
            $name = $this->cleanText((string)($level['name'] ?? ''), 64);
            $minPoints = filter_var($level['min_points'] ?? null, FILTER_VALIDATE_INT);
            $order = filter_var($level['order'] ?? null, FILTER_VALIDATE_INT);
            if ($name === null || $minPoints === false || $minPoints < 0 || $minPoints > self::MAX_POINTS || $order === false) {
                return [[], $this->l()->t('Every rank needs a name (max. 64 characters) and valid points')];
            }
            $clean[] = ['name' => $name, 'min_points' => $minPoints, 'order' => $order];
        }
        return [$clean, null];
    }

    public function getWheelPrizes(): DataResponse {
        if (!$this->checkAdmin()) {
            return new DataResponse(['error' => $this->l()->t('Permission denied')], 403);
        }
        return new DataResponse(['prizes' => $this->rewardService->getWheelPrizes()]);
    }

    public function addWheelPrize(string $name, int $points, int $weight): DataResponse {
        if (!$this->checkAdmin()) {
            return new DataResponse(['error' => $this->l()->t('Permission denied')], 403);
        }
        $name = $this->cleanText($name, 200);
        if ($name === null || $points < 0 || $points > self::MAX_POINTS || $weight < 1 || $weight > 1000) {
            return $this->invalid($this->l()->t('A prize needs a name (max. 200 characters), points from 0 and a weight from 1 to 1000'));
        }
        $this->rewardService->addWheelPrize($name, $points, $weight);
        return new DataResponse(['success' => true]);
    }

    public function deleteWheelPrize(int $id): DataResponse {
        if (!$this->checkAdmin()) {
            return new DataResponse(['error' => $this->l()->t('Permission denied')], 403);
        }
        $this->rewardService->deleteWheelPrize($id);
        return new DataResponse(['success' => true]);
    }

    public function addReward(int $points, string $reward): DataResponse {
        if (!$this->checkAdmin()) {
            return new DataResponse(['error' => $this->l()->t('Permission denied')], 403);
        }
        $reward = $this->cleanText($reward, 200);
        if ($reward === null || $points < 1 || $points > self::MAX_POINTS) {
            return $this->invalid($this->l()->t('A reward needs a name (max. 200 characters) and at least 1 point'));
        }
        $this->rewardService->addReward($points, $reward);
        return new DataResponse(['success' => true]);
    }

    public function deleteReward(int $id): DataResponse {
        if (!$this->checkAdmin()) {
            return new DataResponse(['error' => $this->l()->t('Permission denied')], 403);
        }
        $this->rewardService->deleteReward($id);
        return new DataResponse(['success' => true]);
    }

    public function addLevel(string $name, int $minPoints, int $order): DataResponse {
        if (!$this->checkAdmin()) {
            return new DataResponse(['error' => $this->l()->t('Permission denied')], 403);
        }
        $name = $this->cleanText($name, 64);
        if ($name === null || $minPoints < 0 || $minPoints > self::MAX_POINTS) {
            return $this->invalid($this->l()->t('A rank needs a name (max. 64 characters) and points from 0'));
        }
        $this->rewardService->addLevel($name, $minPoints, $order);
        return new DataResponse(['success' => true]);
    }

    public function deleteLevel(int $id): DataResponse {
        if (!$this->checkAdmin()) {
            return new DataResponse(['error' => $this->l()->t('Permission denied')], 403);
        }
        $this->rewardService->deleteLevel($id);
        return new DataResponse(['success' => true]);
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
        $id = $this->rewardService->createTraining($title, $points, $maxParticipants, $distribution, $user->getUID(), $calendarEventId);
        return new DataResponse(['success' => true, 'id' => $id]);
    }

    public function getTrainings(): DataResponse {
        if (!$this->checkAdmin()) {
            return new DataResponse(['error' => $this->l()->t('Permission denied')], 403);
        }
        return new DataResponse(['trainings' => $this->rewardService->getTrainings()]);
    }

    public function completeTraining(int $id): DataResponse {
        if (!$this->checkAdmin()) {
            return new DataResponse(['error' => $this->l()->t('Permission denied')], 403);
        }
        $user = $this->userSession->getUser();
        $result = $this->rewardService->completeTraining($id, $user->getUID());
        return new DataResponse($result);
    }

    public function deleteTraining(int $id): DataResponse {
        if (!$this->checkAdmin()) {
            return new DataResponse(['error' => $this->l()->t('Permission denied')], 403);
        }
        $this->rewardService->deleteTraining($id);
        return new DataResponse(['success' => true]);
    }

    public function getUsers(): DataResponse {
        if (!$this->checkAdmin()) {
            return new DataResponse(['error' => $this->l()->t('Permission denied')], 403);
        }
        return new DataResponse(['users' => $this->rewardService->getAllUsersWithStats()]);
    }

    public function toggleUserVisibility(string $uid): DataResponse {
        if (!$this->checkAdmin()) {
            return new DataResponse(['error' => $this->l()->t('Permission denied')], 403);
        }
        if (!$this->rewardService->userExists($uid)) {
            return $this->invalid($this->l()->t('User not found'));
        }
        $this->rewardService->toggleUserVisibility($uid);
        return new DataResponse(['success' => true]);
    }

    public function getBadges(): DataResponse {
        if (!$this->checkAdmin()) {
            return new DataResponse(['error' => $this->l()->t('Permission denied')], 403);
        }
        return new DataResponse(['badges' => $this->rewardService->getBadgeDefinitions()]);
    }

    public function addBadge(string $name, string $description, string $conditionType, int $threshold, ?string $reasonFilter = null): DataResponse {
        if (!$this->checkAdmin()) {
            return new DataResponse(['error' => $this->l()->t('Permission denied')], 403);
        }
        $name = $this->cleanText($name, 128);
        $description = trim($description);
        $reasonFilter = $conditionType === 'reason_count' ? $this->cleanText((string)$reasonFilter, 255) : null;
        $error = null;
        if ($name === null || mb_strlen($description, 'UTF-8') > 255
            || !in_array($conditionType, ['points_total', 'activity_count', 'reason_count'], true)
            || $threshold < 1 || $threshold > self::MAX_POINTS) {
            $error = $this->l()->t('Badge: enter a name (max. 128 characters), a valid condition and a threshold from 1');
        } elseif ($conditionType === 'reason_count' && $reasonFilter === null) {
            $error = $this->l()->t('Enter a search text for “specific reason”');
        }
        if ($error !== null) {
            return $this->invalid($error);
        }
        $this->rewardService->addBadge($name, $description, $conditionType, $threshold, $reasonFilter);
        return new DataResponse(['success' => true]);
    }

    public function deleteBadge(int $id): DataResponse {
        if (!$this->checkAdmin()) {
            return new DataResponse(['error' => $this->l()->t('Permission denied')], 403);
        }
        $this->rewardService->deleteBadge($id);
        return new DataResponse(['success' => true]);
    }

    public function getRedemptions(): DataResponse {
        if (!$this->checkAdmin()) {
            return new DataResponse(['error' => $this->l()->t('Permission denied')], 403);
        }
        return new DataResponse(['redemptions' => $this->rewardService->getRecentRedemptions()]);
    }

    public function getSeasonalEvents(): DataResponse {
        if (!$this->checkAdmin()) {
            return new DataResponse(['error' => $this->l()->t('Permission denied')], 403);
        }
        return new DataResponse([
            'events' => $this->rewardService->getSeasonalEventsForAdmin(),
            'claims' => $this->rewardService->getPendingSeasonalClaims()
        ]);
    }

    public function createSeasonalEvent(string $season, string $title, int $points, ?string $description = null, int $doorNumber = 0): DataResponse {
        if (!$this->checkAdmin()) {
            return new DataResponse(['error' => $this->l()->t('Permission denied')], 403);
        }
        $user = $this->userSession->getUser();
        $result = $this->rewardService->createSeasonalEvent($season, $doorNumber, $title, $description ?? '', $points, $user->getUID());
        return new DataResponse($result, $result['success'] ? 200 : 400);
    }

    public function deleteSeasonalEvent(int $eventId): DataResponse {
        if (!$this->checkAdmin()) {
            return new DataResponse(['error' => $this->l()->t('Permission denied')], 403);
        }
        $result = $this->rewardService->deleteSeasonalEvent($eventId);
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
        $result = $this->rewardService->reviewSeasonalClaim($claimId, $decision === 'approve', $user->getUID());
        return new DataResponse($result, $result['success'] ? 200 : 400);
    }
}
