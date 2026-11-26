<?php

namespace App\Support;

use App\Models\Creneau;
use App\Models\Horaire;
use App\Models\Indisponibilite;
use App\Models\RendezVous;
use Illuminate\Support\Carbon;

class CreneauOccurrences
{
    /**
     * Occurrences disponibles d'une paroisse sur une période, triées par date puis heure.
     *
     * @return list<array<string, mixed>>
     */
    public static function pourParoisse(int $paroisseId, Carbon $debut, Carbon $fin): array
    {
        $creneaux = Creneau::forParoisse($paroisseId)->where('actif', true)->get();
        $indisponibilites = Indisponibilite::forParoisse($paroisseId)
            ->whereDate('date', '>=', $debut->toDateString())
            ->whereDate('date', '<=', $fin->toDateString())
            ->get();
        $reserves = RendezVous::forParoisse($paroisseId)
            ->where('statut', 'valide')
            ->whereDate('date_rdv', '>=', $debut->toDateString())
            ->whereDate('date_rdv', '<=', $fin->toDateString())
            ->get(['creneau_id', 'date_rdv']);

        $reservees = [];
        foreach ($reserves as $reservation) {
            $reservees[$reservation->creneau_id.'|'.$reservation->date_rdv->toDateString()] = true;
        }

        $maintenant = Carbon::now('Africa/Porto-Novo');
        $occurrences = [];

        for ($jour = $debut->copy(); $jour->lessThanOrEqualTo($fin); $jour->addDay()) {
            $date = $jour->toDateString();

            foreach ($creneaux as $creneau) {
                $correspond = $creneau->date?->isSameDay($jour)
                    || ($creneau->date === null && $creneau->jour_semaine === $jour->dayOfWeekIso);

                if (! $correspond) {
                    continue;
                }

                $finCreneau = self::heureFin($creneau->heure_debut, $creneau->heure_fin);

                if ($date === $maintenant->toDateString() && $creneau->heure_debut <= $maintenant->format('H:i')) {
                    continue;
                }

                $raison = null;

                foreach ($indisponibilites as $indisponibilite) {
                    if ($indisponibilite->couvre($date, $creneau->heure_debut, $finCreneau)) {
                        $raison = 'indisponibilite';

                        break;
                    }
                }

                if ($raison === null && isset($reservees[$creneau->id.'|'.$date])) {
                    $raison = 'reserve';
                }

                $occurrences[] = [
                    'creneau_id' => $creneau->id,
                    'date' => $date,
                    'jour' => Horaire::JOURS[$jour->dayOfWeekIso],
                    'heure_debut' => $creneau->heure_debut,
                    'heure_fin' => $finCreneau,
                    'lieu' => $creneau->lieu,
                    'note' => $creneau->note,
                    'disponible' => $raison === null,
                    'raison' => $raison,
                ];
            }
        }

        usort($occurrences, static function (array $gauche, array $droite): int {
            return strcmp(
                $gauche['date'].' '.$gauche['heure_debut'],
                $droite['date'].' '.$droite['heure_debut']
            );
        });

        return $occurrences;
    }

    public static function estDisponible(Creneau $creneau, string $date): bool
    {
        if (! $creneau->actif) {
            return false;
        }

        $jour = Carbon::parse($date, 'Africa/Porto-Novo');
        $correspond = $creneau->date?->isSameDay($jour)
            || ($creneau->date === null && $creneau->jour_semaine === $jour->dayOfWeekIso);

        if (! $correspond || $jour->isPast()) {
            return false;
        }

        $maintenant = Carbon::now('Africa/Porto-Novo');
        if ($jour->isSameDay($maintenant) && $creneau->heure_debut <= $maintenant->format('H:i')) {
            return false;
        }

        $finCreneau = self::heureFin($creneau->heure_debut, $creneau->heure_fin);

        $indisponible = Indisponibilite::forParoisse($creneau->paroisse_id)
            ->whereDate('date', $date)
            ->get()
            ->contains(fn (Indisponibilite $indisponibilite): bool => $indisponibilite->couvre($date, $creneau->heure_debut, $finCreneau));

        if ($indisponible) {
            return false;
        }

        return ! RendezVous::forParoisse($creneau->paroisse_id)
            ->where('creneau_id', $creneau->id)
            ->whereDate('date_rdv', $date)
            ->where('statut', 'valide')
            ->exists();
    }

    private static function heureFin(string $heureDebut, ?string $heureFin): string
    {
        if ($heureFin !== null) {
            return $heureFin;
        }

        return Carbon::parse($heureDebut)->addHour()->format('H:i');
    }
}
