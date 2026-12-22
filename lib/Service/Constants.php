<?php

declare(strict_types=1);

namespace OCA\RewardHub\Service;

/** Feste Werte, die mehrere Dienste brauchen. */
final class Constants {
    public const SEASONAL_THEMES = ['spring', 'summer', 'autumn', 'winter', 'easter', 'halloween', 'christmas', 'silvester', 'newyear'];
    public const CALENDAR_DOORS = ['christmas' => 23, 'easter' => 4, 'halloween' => 8];
    // Bonus-Aufgaben ohne Zeitraum, immer offen
    public const BONUS_SEASON = 'bonus';
    public const DATETIME_FORMAT = 'Y-m-d H:i:s';
    // Glücksrad-Buchungen: „Glücksrad gewonnen: …“ / „Glücksrad gedreht: …“, gebucht von „System“.
    // Nur am Anfang suchen, sonst zählen Belohnungen oder Schulungen mit „Glücksrad“ im Namen mit.
    public const WHEEL_REASON_PATTERN = 'Glücksrad ge%';
    public const SYSTEM_ADMIN = 'System';
    public const HOURS_SUFFIX = ' hours';
    public const SEASON_LABELS = [
        'spring' => 'Frühling', 'summer' => 'Sommer', 'autumn' => 'Herbst', 'winter' => 'Winter',
        'easter' => 'Ostern', 'halloween' => 'Halloween', 'christmas' => 'Weihnachten',
        'silvester' => 'Silvester', 'newyear' => 'Neujahr', 'bonus' => 'Bonus'
    ];
}
