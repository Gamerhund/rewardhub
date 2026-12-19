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
    // Glücksrad-Buchungen erkennt man am Text im Grund (seit 1.0 so gespeichert)
    public const WHEEL_REASON_PATTERN = '%Glücksrad%';
    public const HOURS_SUFFIX = ' hours';
    public const SEASON_LABELS = [
        'spring' => 'Frühling', 'summer' => 'Sommer', 'autumn' => 'Herbst', 'winter' => 'Winter',
        'easter' => 'Ostern', 'halloween' => 'Halloween', 'christmas' => 'Weihnachten',
        'silvester' => 'Silvester', 'newyear' => 'Neujahr', 'bonus' => 'Bonus'
    ];
}
