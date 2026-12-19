<?php

declare(strict_types=1);

namespace OCA\RewardHub\Settings;

use OCA\RewardHub\Service\LanguageService;
use OCP\AppFramework\Http\TemplateResponse;
use OCP\AppFramework\Services\IInitialState;
use OCP\Settings\ISettings;

class Admin implements ISettings {
    private LanguageService $languages;
    private IInitialState $initialState;

    public function __construct(LanguageService $languages, IInitialState $initialState) {
        $this->languages = $languages;
        $this->initialState = $initialState;
    }

    public function getPriority(): int {
        return 80;
    }

    public function getSection(): string {
        return 'rewardhub';
    }

    public function getForm(): TemplateResponse {
        $this->initialState->provideInitialState('l10n', $this->languages->getClientState());
        return new TemplateResponse('rewardhub', 'admin', ['l10n' => $this->languages->getL10N()]);
    }
}
