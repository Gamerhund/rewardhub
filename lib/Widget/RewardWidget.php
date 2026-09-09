<?php

declare(strict_types=1);

namespace OCA\RewardHub\Widget;

use OCP\Dashboard\IIconWidget;
use OCP\Dashboard\IWidget;
use OCP\IL10N;
use OCP\IURLGenerator;

class RewardWidget implements IWidget, IIconWidget {
	private IL10N $l;
	private IURLGenerator $urlGenerator;

	public function __construct(IL10N $l, IURLGenerator $urlGenerator) {
		$this->l = $l;
		$this->urlGenerator = $urlGenerator;
	}

	public function getId(): string {
		return 'rewardhub';
	}

	public function getTitle(): string {
		return $this->l->t('RewardHub');
	}

	public function getOrder(): int {
		return 10;
	}

	public function getName(): string {
		return $this->l->t('RewardHub');
	}

	public function getDescription(): string {
		return $this->l->t('Rangliste, Glücksrad und Belohnungen');
	}

	public function getIconClass(): string {
		return 'icon-rewardhub';
	}

	public function getIconUrl(): string {
		return $this->urlGenerator->imagePath('rewardhub', 'rewardhub.svg');
	}

	public function getUrl(): string {
		try {
			return $this->urlGenerator->linkToRouteAbsolute(
				'settings.PersonalSettings.index',
				['section' => 'rewardhub']
			);
		} catch (\Throwable $e) {
			return $this->urlGenerator->linkToRouteAbsolute(
				'rewardhub.Rewards.index'
			);
		}
	}

	public function load(): void {
		\OCP\Util::addScript('rewardhub', 'widget');
		\OCP\Util::addStyle('rewardhub', 'widget');
	}
}
