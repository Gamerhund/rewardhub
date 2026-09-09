<?php

declare(strict_types=1);

namespace OCA\RewardHub\Settings;

use OCP\IL10N;
use OCP\IURLGenerator;
use OCP\AppFramework\Http\TemplateResponse;
use OCP\Settings\ISettings;

class Personal implements ISettings {
	private IL10N $l;
	private IURLGenerator $urlGenerator;

	public function __construct(IL10N $l, IURLGenerator $urlGenerator) {
		$this->l = $l;
		$this->urlGenerator = $urlGenerator;
	}

	public function getPriority(): int {
		return 80;
	}

	public function getSection(): string {
		return 'rewardhub';
	}

	public function getSectionID(): string {
		return 'rewardhub';
	}

	public function getForm(): TemplateResponse {
		return new TemplateResponse('rewardhub', 'personal');
	}
}
