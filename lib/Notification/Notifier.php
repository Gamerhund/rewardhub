<?php

declare(strict_types=1);

namespace OCA\RewardHub\Notification;

use OCA\RewardHub\Service\LanguageService;
use OCP\IURLGenerator;
use OCP\L10N\IFactory;
use OCP\Notification\INotification;
use OCP\Notification\INotifier;
use OCP\Notification\UnknownNotificationException;

class Notifier implements INotifier {
    private IFactory $l10nFactory;
    private IURLGenerator $urlGenerator;
    private LanguageService $languages;

    public function __construct(IFactory $l10nFactory, IURLGenerator $urlGenerator, LanguageService $languages) {
        $this->l10nFactory = $l10nFactory;
        $this->urlGenerator = $urlGenerator;
        $this->languages = $languages;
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

        // Eigene Sprachwahl in RewardHub geht vor, sonst die von Nextcloud übergebene Sprache.
        $choice = $this->languages->getChoice($notification->getUser());
        $language = isset($this->languages->getAvailable()[$choice]) ? $choice : $languageCode;
        $l = $this->l10nFactory->get('rewardhub', $language);
        // Nextcloud verlangt eine absolute URL, sonst wird die Benachrichtigung verworfen
        $notification->setIcon($this->urlGenerator->getAbsoluteURL($this->urlGenerator->imagePath('rewardhub', 'rewardhub.svg')));

        if ($notification->getSubject() === 'badge_earned') {
            $params = $notification->getSubjectParameters();
            $notification->setParsedSubject(
                $l->t('New badge earned: %s', [$params['name'] ?? ''])
            );
            if (!empty($params['description'])) {
                $notification->setParsedMessage($params['description']);
            }
            return $notification;
        }

        if ($notification->getSubject() === 'reward_redeemed_self') {
            $params = $notification->getSubjectParameters();
            $notification->setParsedSubject(
                $l->t('You redeemed "%1$s" (-%2$s points)', [$params['reward'] ?? '', $params['points'] ?? 0])
            );
            return $notification;
        }

        if ($notification->getSubject() === 'reward_redeemed_admin') {
            $params = $notification->getSubjectParameters();
            $notification->setParsedSubject(
                $l->t('%1$s redeemed "%2$s" (-%3$s points)', [$params['user'] ?? '', $params['reward'] ?? '', $params['points'] ?? 0])
            );
            return $notification;
        }

        throw new UnknownNotificationException();
    }
}
