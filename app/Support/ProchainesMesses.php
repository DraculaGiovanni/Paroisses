<?php

namespace App\Support;

use App\Models\Horaire;
use Illuminate\Support\Carbon;

class ProchainesMesses
{
    /**
     * Prochaines messes d'une paroisse, sans aucune messe passée.
     *
     * @return list<array{date: string, heure: string, lieu: string|null}>
     */
    public static function pourParoisse(int $paroisseId, ?Carbon $maintenant = null, int $limite = 3): array
    {
        $maintenant ??= Carbon::now('Africa/Porto-Novo');

        $horaires = Horaire::forParoisse($paroisseId)
            ->where('actif', true)
            ->where('type', 'messe')
            ->get(['jour_semaine', 'heure', 'lieu', 'valide_du', 'valide_au']);

        $messes = [];

        for ($decalage = 0; $decalage <= 7 && count($messes) < $limite; $decalage++) {
            $jour = $maintenant->copy()->addDays($decalage);
            $date = $jour->toDateString();

            foreach ($horaires as $horaire) {
                if ((int) $horaire->jour_semaine !== $jour->dayOfWeekIso) {
                    continue;
                }

                if ($horaire->valide_du !== null && $horaire->valide_du->greaterThan($jour)) {
                    continue;
                }

                if ($horaire->valide_au !== null && $horaire->valide_au->lessThan($jour)) {
                    continue;
                }

                $heure = $horaire->heure->format('H:i');

                if ($decalage === 0 && $heure <= $maintenant->format('H:i')) {
                    continue;
                }

                $messes[] = [
                    'date' => $date,
                    'heure' => $heure,
                    'lieu' => $horaire->lieu,
                ];
            }
        }

        usort($messes, static fn (array $a, array $b): int => strcmp($a['date'].$a['heure'], $b['date'].$b['heure']));

        return array_slice($messes, 0, $limite);
    }
}
