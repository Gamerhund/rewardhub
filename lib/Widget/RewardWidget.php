<?php

declare(strict_types=1);

namespace OCA\RewardHub\Widget;

use OCA\RewardHub\Service\LanguageService;
use OCP\AppFramework\Services\IInitialState;
use OCP\Dashboard\IIconWidget;
use OCP\Dashboard\IWidget;
use OCP\IL10N;
use OCP\IURLGenerator;

class RewardWidget implements IWidget, IIconWidget {
    private IURLGenerator $urlGenerator;
    private LanguageService $languages;
    private IInitialState $initialState;

    public function __construct(IURLGenerator $urlGenerator, LanguageService $languages, IInitialState $initialState) {
        $this->urlGenerator = $urlGenerator;
        $this->languages = $languages;
        $this->initialState = $initialState;
    }

    private function l(): IL10N {
        return $this->languages->getL10N();
    }

    public function getId(): string {
        return 'rewardhub';
    }

    public function getTitle(): string {
        return $this->l()->t('RewardHub');
    }

    public function getOrder(): int {
        return 10;
    }

    public function getName(): string {
        return $this->l()->t('RewardHub');
    }

    public function getDescription(): string {
        return $this->l()->t('Leaderboard, lucky wheel and rewards');
    }

    public function getIconClass(): string {
        return 'icon-rewardhub';
    }

    public function getIconUrl(): string {
        return $this->urlGenerator->imagePath('rewardhub', 'rewardhub.svg');
    }

    public function getUrl(): string {
        return $this->urlGenerator->linkToRouteAbsolute('rewardhub.Rewards.index');
    }

    public function load(): void {
        $this->initialState->provideInitialState('l10n', $this->languages->getClientState());
        \OCP\Util::addScript('rewardhub', 'l10n');
        \OCP\Util::addScript('rewardhub', 'domain');
        \OCP\Util::addScript('rewardhub', 'seasonal');
        \OCP\Util::addScript('rewardhub', 'widget');
        \OCP\Util::addStyle('rewardhub', 'widget');
        \OCP\Util::addStyle('rewardhub', 'seasonal-decor');
    }
}
