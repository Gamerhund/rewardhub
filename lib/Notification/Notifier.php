<?php

declare(strict_types=1);

namespace OCA\RewardHub\Notification;

use OCP\IURLGenerator;
use OCP\L10N\IFactory;
use OCP\Notification\INotification;
use OCP\Notification\INotifier;
use OCP\Notification\UnknownNotificationException;

class Notifier implements INotifier {
	private IFactory $l10nFactory;
	private IURLGenerator $urlGenerator;

	public function __construct(IFactory $l10nFactory, IURLGenerator $urlGenerator) {
		$this->l10nFactory = $l10nFactory;
		$this->urlGenerator = $urlGenerator;
	}

	public function getID(): string {
		return 'rewardhub';
	}

	public function getName(): string {
		return $this->l10nFactory->get('rewardhub')->t('RewardHub');
	}

	public function prepare(INotification $notification, string $languageCode): INotification {
		if ($notification->getApp() !== 'rewardhub') {
			throw new UnknownNotificationException();
		}

		$l = $this->l10nFactory->get('rewardhub', $languageCode);
		$notification->setIcon($this->urlGenerator->imagePath('rewardhub', 'rewardhub.svg'));

		if ($notification->getSubject() === 'badge_earned') {
			$params = $notification->getSubjectParameters();
			$notification->setParsedSubject(
				$l->t('Neues Abzeichen erhalten: %s', [$params['name'] ?? ''])
			);
			if (!empty($params['description'])) {
				$notification->setParsedMessage($params['description']);
			}
			return $notification;
		}

		if ($notification->getSubject() === 'reward_redeemed_self') {
			$params = $notification->getSubjectParameters();
			$notification->setParsedSubject(
				$l->t('Du hast "%1$s" eingelöst (-%2$s Punkte)', [$params['reward'] ?? '', $params['points'] ?? 0])
			);
			return $notification;
		}

		if ($notification->getSubject() === 'reward_redeemed_admin') {
			$params = $notification->getSubjectParameters();
			$notification->setParsedSubject(
				$l->t('%1$s hat "%2$s" eingelöst (-%3$s Punkte)', [$params['user'] ?? '', $params['reward'] ?? '', $params['points'] ?? 0])
			);
			return $notification;
		}

		throw new UnknownNotificationException();
	}
}
