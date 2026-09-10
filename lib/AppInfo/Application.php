<?php

declare(strict_types=1);

namespace OCA\RewardHub\AppInfo;

use OCP\AppFramework\App;
use OCP\AppFramework\Bootstrap\IBootContext;
use OCP\AppFramework\Bootstrap\IBootstrap;
use OCP\AppFramework\Bootstrap\IRegistrationContext;

class Application extends App implements IBootstrap {
	public const APP_ID = 'rewardhub';

	public function __construct(array $urlParams = []) {
		parent::__construct(self::APP_ID, $urlParams);
	}

	public function register(IRegistrationContext $context): void {
		$context->registerDashboardWidget(\OCA\RewardHub\Widget\RewardWidget::class);
		$context->registerNotifierService(\OCA\RewardHub\Notification\Notifier::class);

		$context->registerService('RewardService', function ($c) {
			return new \OCA\RewardHub\Service\RewardService(
				$c->get('OCP\IDBConnection'),
				$c->get('OCP\IUserSession'),
				$c->get('OCP\IGroupManager'),
				$c->get('OCP\IUserManager'),
				$c->get('OCP\Notification\IManager')
			);
		});

		$context->registerService('AdminController', function ($c) {
			return new \OCA\RewardHub\Controller\AdminController(
				$c->get('OCP\IRequest'),
				$c->get('RewardService'),
				$c->get('OCP\IUserSession')
			);
		});

		$context->registerService('RewardsController', function ($c) {
			return new \OCA\RewardHub\Controller\RewardsController(
				$c->get('OCP\IRequest'),
				$c->get('RewardService'),
				$c->get('OCP\IUserSession')
			);
		});
	}

	public function boot(IBootContext $context): void {
	}
}
