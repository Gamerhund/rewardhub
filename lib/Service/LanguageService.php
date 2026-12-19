<?php

declare(strict_types=1);

namespace OCA\RewardHub\Service;

use OCP\App\IAppManager;
use OCP\IConfig;
use OCP\IL10N;
use OCP\IUserSession;
use OCP\L10N\IFactory;

/**
 * Sprache von RewardHub je Benutzer. Ohne eigene Wahl gilt die Nextcloud-Sprache.
 * Verfügbar ist Englisch (Quelltexte) plus jede Datei l10n/<code>.json.
 */
class LanguageService {
    public const AUTO = 'auto';
    private const APP = 'rewardhub';
    private const CONFIG_KEY = 'language';

    private ?array $available = null;

    public function __construct(
        private IConfig $config,
        private IFactory $factory,
        private IUserSession $userSession,
        private IAppManager $appManager,
    ) {
    }

    /** @return array<string, string> Code => Name in der jeweiligen Sprache */
    public function getAvailable(): array {
        if ($this->available !== null) {
            return $this->available;
        }
        $codes = ['en'];
        foreach (glob($this->appManager->getAppPath(self::APP) . '/l10n/*.json') ?: [] as $file) {
            $code = basename($file, '.json');
            if (preg_match('/^[a-z]{2,3}(_[A-Z]{2})?$/', $code) === 1) {
                $codes[] = $code;
            }
        }
        $names = $this->nativeNames();
        $available = [];
        foreach (array_unique($codes) as $code) {
            $available[$code] = $names[$code] ?? $code;
        }
        asort($available, SORT_NATURAL | SORT_FLAG_CASE);
        return $this->available = $available;
    }

    /** Leer = noch nicht gewählt, "auto" = wie Nextcloud, sonst ein Sprachcode. */
    public function getChoice(?string $uid = null): string {
        $uid ??= $this->currentUid();
        return $uid === null ? '' : $this->config->getUserValue($uid, self::APP, self::CONFIG_KEY, '');
    }

    public function setChoice(string $uid, string $choice): bool {
        if ($choice !== self::AUTO && !isset($this->getAvailable()[$choice])) {
            return false;
        }
        $this->config->setUserValue($uid, self::APP, self::CONFIG_KEY, $choice);
        return true;
    }

    public function resolve(?string $uid = null): string {
        $uid ??= $this->currentUid();
        $available = $this->getAvailable();
        $choice = $this->getChoice($uid);
        if (isset($available[$choice])) {
            return $choice;
        }
        $nextcloud = $uid !== null ? $this->config->getUserValue($uid, 'core', 'lang', '') : '';
        if ($nextcloud === '') {
            $nextcloud = $this->factory->findLanguage();
        }
        return $this->match($nextcloud, $available);
    }

    public function getL10N(?string $uid = null): IL10N {
        return $this->factory->get(self::APP, $this->resolve($uid));
    }

    /** Für das Frontend: aktive Sprache, Wahl, Auswahl und alle Übersetzungen der aktiven Sprache. */
    public function getClientState(): array {
        $language = $this->resolve();
        $translations = [];
        $pluralForm = 'nplurals=2; plural=(n != 1);';
        if ($language !== 'en') {
            $file = $this->appManager->getAppPath(self::APP) . '/l10n/' . $language . '.json';
            $data = is_file($file) ? json_decode((string)file_get_contents($file), true) : null;
            if (is_array($data)) {
                $translations = is_array($data['translations'] ?? null) ? $data['translations'] : [];
                $pluralForm = is_string($data['pluralForm'] ?? null) ? $data['pluralForm'] : $pluralForm;
            }
        }
        return [
            'language' => $language,
            'choice' => $this->getChoice(),
            'nextcloudLanguage' => $this->match($this->factory->findLanguage(), $this->getAvailable()),
            'available' => $this->getAvailable(),
            'translations' => $translations,
            'pluralForm' => $pluralForm,
        ];
    }

    private function match(string $language, array $available): string {
        $language = str_replace('-', '_', $language);
        $base = strtolower(explode('_', $language)[0]);
        $sameBase = array_filter(array_keys($available), fn ($code) => str_starts_with((string)$code, $base . '_'));
        foreach ([$language, $base, ...$sameBase] as $code) {
            if (isset($available[$code])) {
                return (string)$code;
            }
        }
        return 'en';
    }

    private function currentUid(): ?string {
        return $this->userSession->getUser()?->getUID();
    }

    /** @return array<string, string> */
    private function nativeNames(): array {
        $names = ['en' => 'English', 'de' => 'Deutsch'];
        $languages = $this->factory->getLanguages();
        foreach (array_merge($languages['commonLanguages'] ?? [], $languages['otherLanguages'] ?? []) as $language) {
            if (isset($language['code'], $language['name'])) {
                $names[$language['code']] ??= $language['name'];
            }
        }
        return $names;
    }
}
