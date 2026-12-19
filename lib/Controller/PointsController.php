<?php

declare(strict_types=1);

namespace OCA\RewardHub\Controller;

use OCA\RewardHub\Service\ConfigService;
use OCA\RewardHub\Service\LanguageService;
use OCA\RewardHub\Service\PointsService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\DataResponse;
use OCP\IL10N;
use OCP\IRequest;
use OCP\IUserSession;

class PointsController extends Controller {
    public function __construct(
        IRequest $request,
        private IUserSession $userSession,
        private LanguageService $languages,
        private ConfigService $config,
        private PointsService $points,
    ) {
        parent::__construct('rewardhub', $request);
    }

    private function l(): IL10N {
        return $this->languages->getL10N();
    }

    public function awardPoints(string $userId, int $points, string $reason, ?string $comment = null): DataResponse {
        $user = $this->userSession->getUser();
        if ($user === null || !$this->config->isAdmin($user->getUID())) {
            return $this->adminDenied($user !== null);
        }
        return $this->changePoints($user->getUID(), $userId, $points, 1, $reason, $comment);
    }

    public function deductPoints(string $userId, int $points, string $reason, ?string $comment = null): DataResponse {
        $user = $this->userSession->getUser();
        if ($user === null || !$this->config->isAdmin($user->getUID())) {
            return $this->adminDenied($user !== null);
        }
        return $this->changePoints($user->getUID(), $userId, $points, -1, $reason, $comment);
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
        $this->points->awardPoints($userId, $sign * $points, trim($reason), $adminId, $comment);
        return new DataResponse(['success' => true]);
    }

    private function validateAward(string $userId, int $points, string $reason, ?string $comment): ?string {
        $reason = trim($reason);
        $error = null;
        if (!$this->config->userExists($userId)) {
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
}
