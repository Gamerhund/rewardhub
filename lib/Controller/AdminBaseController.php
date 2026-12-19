<?php

declare(strict_types=1);

namespace OCA\RewardHub\Controller;

use OCA\RewardHub\Service\ConfigService;
use OCA\RewardHub\Service\LanguageService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\DataResponse;
use OCP\IL10N;
use OCP\IRequest;
use OCP\IUserSession;

abstract class AdminBaseController extends Controller {
    protected const MAX_POINTS = 1000000;

    public function __construct(
        IRequest $request,
        protected ConfigService $config,
        protected IUserSession $userSession,
        protected LanguageService $languages,
    ) {
        parent::__construct('rewardhub', $request);
    }

    protected function l(): IL10N {
        return $this->languages->getL10N();
    }

    protected function cleanText(string $value, int $maxLength): ?string {
        $value = trim($value);
        if ($value === '' || mb_strlen($value, 'UTF-8') > $maxLength) {
            return null;
        }
        return $value;
    }
    protected function invalid(string $message): DataResponse {
        return new DataResponse(['error' => $message], 400);
    }
    protected function checkAdmin(): bool {
        $user = $this->userSession->getUser();
        return $user !== null && $this->config->isAdmin($user->getUID());
    }
}
