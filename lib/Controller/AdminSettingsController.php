<?php

declare(strict_types=1);

namespace OCA\RewardHub\Controller;

use OCA\RewardHub\Service\ConfigService;
use OCA\RewardHub\Service\Constants;
use OCA\RewardHub\Service\LanguageService;
use OCA\RewardHub\Service\PointsService;
use OCP\AppFramework\Http\DataResponse;
use OCP\IRequest;
use OCP\IUserSession;

class AdminSettingsController extends AdminBaseController {
    public function __construct(
        IRequest $request,
        ConfigService $config,
        IUserSession $userSession,
        LanguageService $languages,
        private PointsService $points,
    ) {
        parent::__construct($request, $config, $userSession, $languages);
    }

    public function getConfig(): DataResponse {
        if (!$this->checkAdmin()) {
            return new DataResponse(['error' => $this->l()->t('Permission denied')], 403);
        }
        $config = [
            'leaderboard_enabled' => $this->config->getConfig('leaderboard_enabled', '1'),
            'wheel_enabled' => $this->config->getConfig('wheel_enabled', '1'),
            'wheel_min_points' => $this->config->getConfig('wheel_min_points', '100'),
            'wheel_cooldown_hours' => $this->config->getConfig('wheel_cooldown_hours', '24'),
            'seasonal_design_enabled' => $this->config->getConfig('seasonal_design_enabled', '1'),
            'bonus_enabled' => $this->config->getConfig('bonus_enabled', '0'),
            'seasonal_themes' => $this->config->getSeasonalThemes()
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
        $this->config->setConfig($key, $value);
        return new DataResponse(['success' => true]);
    }

    /** @return array{0: string, 1: ?string} gespeicherter Wert und Fehlermeldung */
    private function normalizeThemes(string $value): array {
        $submittedThemes = json_decode($value, true);
        if (!is_array($submittedThemes)) {
            return [$value, $this->l()->t('Invalid seasonal design settings')];
        }
        $themes = [];
        foreach (Constants::SEASONAL_THEMES as $theme) {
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
        return new DataResponse(['levels' => $this->config->getLevels()]);
    }

    public function setLevels(array $levels): DataResponse {
        if (!$this->checkAdmin()) {
            return new DataResponse(['error' => $this->l()->t('Permission denied')], 403);
        }
        [$clean, $error] = $this->cleanLevels($levels);
        if ($error !== null) {
            return $this->invalid($error);
        }
        $this->config->setLevels($clean);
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

    public function addLevel(string $name, int $minPoints, int $order): DataResponse {
        if (!$this->checkAdmin()) {
            return new DataResponse(['error' => $this->l()->t('Permission denied')], 403);
        }
        $name = $this->cleanText($name, 64);
        if ($name === null || $minPoints < 0 || $minPoints > self::MAX_POINTS) {
            return $this->invalid($this->l()->t('A rank needs a name (max. 64 characters) and points from 0'));
        }
        $this->config->addLevel($name, $minPoints, $order);
        return new DataResponse(['success' => true]);
    }

    public function deleteLevel(int $id): DataResponse {
        if (!$this->checkAdmin()) {
            return new DataResponse(['error' => $this->l()->t('Permission denied')], 403);
        }
        $this->config->deleteLevel($id);
        return new DataResponse(['success' => true]);
    }

    public function getUsers(): DataResponse {
        if (!$this->checkAdmin()) {
            return new DataResponse(['error' => $this->l()->t('Permission denied')], 403);
        }
        return new DataResponse(['users' => $this->points->getAllUsersWithStats()]);
    }

    public function toggleUserVisibility(string $uid): DataResponse {
        if (!$this->checkAdmin()) {
            return new DataResponse(['error' => $this->l()->t('Permission denied')], 403);
        }
        if (!$this->config->userExists($uid)) {
            return $this->invalid($this->l()->t('User not found'));
        }
        $this->points->toggleUserVisibility($uid);
        return new DataResponse(['success' => true]);
    }
}
