<?php

namespace App\Support;

use Carbon\CarbonInterface;

final class Chapelet
{
    /** Jour ISO (1 = lundi) => slug des mystères du jour. */
    private const PAR_JOUR = [
        1 => 'mysteres-joyeux',
        2 => 'mysteres-douloureux',
        3 => 'mysteres-glorieux',
        4 => 'mysteres-lumineux',
        5 => 'mysteres-douloureux',
        6 => 'mysteres-joyeux',
        7 => 'mysteres-glorieux',
    ];

    public static function slugDuJour(CarbonInterface $date): string
    {
        return self::PAR_JOUR[$date->dayOfWeekIso];
    }
}
