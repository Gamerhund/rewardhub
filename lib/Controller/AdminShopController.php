<?php

declare(strict_types=1);

namespace OCA\RewardHub\Controller;

use OCA\RewardHub\Service\BadgeService;
use OCA\RewardHub\Service\ConfigService;
use OCA\RewardHub\Service\LanguageService;
use OCA\RewardHub\Service\ShopService;
use OCA\RewardHub\Service\WheelService;
use OCP\AppFramework\Http\DataResponse;
use OCP\IRequest;
use OCP\IUserSession;

class AdminShopController extends AdminBaseController {
    public function __construct(
        IRequest $request,
        ConfigService $config,
        IUserSession $userSession,
        LanguageService $languages,
        private BadgeService $badges,
        private ShopService $shop,
        private WheelService $wheel,
    ) {
        parent::__construct($request, $config, $userSession, $languages);
    }

    public function getWheelPrizes(): DataResponse {
        if (!$this->checkAdmin()) {
            return new DataResponse(['error' => $this->l()->t('Permission denied')], 403);
        }
        return new DataResponse(['prizes' => $this->wheel->getWheelPrizes()]);
    }

    public function addWheelPrize(string $name, int $points, int $weight): DataResponse {
        if (!$this->checkAdmin()) {
            return new DataResponse(['error' => $this->l()->t('Permission denied')], 403);
        }
        $name = $this->cleanText($name, 200);
        if ($name === null || $points < 0 || $points > self::MAX_POINTS || $weight < 1 || $weight > 1000) {
            return $this->invalid($this->l()->t('A prize needs a name (max. 200 characters), points from 0 and a weight from 1 to 1000'));
        }
        $this->wheel->addWheelPrize($name, $points, $weight);
        return new DataResponse(['success' => true]);
    }

    public function deleteWheelPrize(int $id): DataResponse {
        if (!$this->checkAdmin()) {
            return new DataResponse(['error' => $this->l()->t('Permission denied')], 403);
        }
        $this->wheel->deleteWheelPrize($id);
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
        $this->shop->addReward($points, $reward);
        return new DataResponse(['success' => true]);
    }

    public function deleteReward(int $id): DataResponse {
        if (!$this->checkAdmin()) {
            return new DataResponse(['error' => $this->l()->t('Permission denied')], 403);
        }
        $this->shop->deleteReward($id);
        return new DataResponse(['success' => true]);
    }

    public function getBadges(): DataResponse {
        if (!$this->checkAdmin()) {
            return new DataResponse(['error' => $this->l()->t('Permission denied')], 403);
        }
        return new DataResponse(['badges' => $this->badges->getBadgeDefinitions()]);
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
        $this->badges->addBadge($name, $description, $conditionType, $threshold, $reasonFilter);
        return new DataResponse(['success' => true]);
    }

    public function deleteBadge(int $id): DataResponse {
        if (!$this->checkAdmin()) {
            return new DataResponse(['error' => $this->l()->t('Permission denied')], 403);
        }
        $this->badges->deleteBadge($id);
        return new DataResponse(['success' => true]);
    }

    public function getRedemptions(): DataResponse {
        if (!$this->checkAdmin()) {
            return new DataResponse(['error' => $this->l()->t('Permission denied')], 403);
        }
        return new DataResponse(['redemptions' => $this->shop->getRecentRedemptions()]);
    }
}
