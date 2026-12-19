<?php

declare(strict_types=1);

namespace OCA\RewardHub\Controller;

use OCA\RewardHub\Service\ConfigService;
use OCA\RewardHub\Service\LanguageService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\Attribute\NoAdminRequired;
use OCP\AppFramework\Http\Attribute\NoCSRFRequired;
use OCP\AppFramework\Http\DataResponse;
use OCP\AppFramework\Http\TemplateResponse;
use OCP\AppFramework\Services\IInitialState;
use OCP\IL10N;
use OCP\IRequest;
use OCP\IUserSession;

class PageController extends Controller {
    public function __construct(
        IRequest $request,
        private IUserSession $userSession,
        private LanguageService $languages,
        private IInitialState $initialState,
        private ConfigService $config,
    ) {
        parent::__construct('rewardhub', $request);
    }

    private function l(): IL10N {
        return $this->languages->getL10N();
    }

    private function page(string $template): TemplateResponse {
        $this->initialState->provideInitialState('l10n', $this->languages->getClientState());
        return new TemplateResponse($this->appName, $template, ['l10n' => $this->l()]);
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
    public function getSeasonalDesign(): DataResponse {
        return new DataResponse([
            'enabled' => $this->config->getConfig('seasonal_design_enabled', '1') === '1',
            'themes' => $this->config->getSeasonalThemes()
        ]);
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
