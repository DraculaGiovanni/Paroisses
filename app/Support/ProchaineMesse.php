<?php

namespace App\Support;

use Carbon\Carbon;

final class ProchaineMesse
{
    /**
     * Messe en cours ou prochaine messe de la semaine.
     *
     * @param  array<int, array<string, mixed>>  $horaires
     * @return array<string, mixed>|null
     */
    public static function trouver(array $horaires, Carbon $now): ?array
    {
        $nextMass = null;
        $nextDayOffset = null;
        $currentDay = $now->dayOfWeekIso;
        $currentTime = $now->format('H:i');

        foreach ($horaires as $horaire) {
            if ($horaire['type'] !== 'messe') {
                continue;
            }

            $start = (string) $horaire['heure'];
            $end = $horaire['heure_fin'] ?? null;
            $dayOffset = (((int) $horaire['jour_semaine'] - $currentDay + 7) % 7);

            if ($dayOffset === 0 && $end !== null && $start <= $currentTime && $currentTime <= $end) {
                return [
                    ...$horaire,
                    'status' => 'en_cours',
                    'until' => $end,
                ];
            }

            if ($dayOffset === 0 && $start <= $currentTime) {
                $dayOffset = 7;
            }

            if (
                $nextMass === null
                || $dayOffset < $nextDayOffset
                || ($dayOffset === $nextDayOffset && $start < $nextMass['heure'])
            ) {
                $nextMass = $horaire;
                $nextDayOffset = $dayOffset;
            }
        }

        return $nextMass ? [
            ...$nextMass,
            'status' => 'a_venir',
        ] : null;
    }
}
