<?php

namespace App\Actions\RendezVous;

use App\Events\RendezVousDeplace;
use App\Models\Creneau;
use App\Models\RendezVous;
use App\Models\User;
use App\Support\CreneauOccurrences;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class DeplacerRendezVous
{
    /**
     * Déplace un rendez-vous vers une autre occurrence disponible.
     *
     * @throws ValidationException
     */
    public function execute(RendezVous $rendezVous, Creneau $creneau, string $date, User $admin): RendezVous
    {
        if (! $rendezVous->peutPasserA('deplace')) {
            throw ValidationException::withMessages([
                'statut' => 'Ce rendez-vous ne peut plus être déplacé.',
            ]);
        }

        $validation = Validator::make(
            ['date_rdv' => $date],
            ['date_rdv' => ['required', 'date', 'after_or_equal:today']],
            ['date_rdv.after_or_equal' => 'La date doit être aujourd’hui ou future.']
        );

        if ($validation->fails()) {
            throw new ValidationException($validation);
        }

        $date = Carbon::parse($date, 'Africa/Porto-Novo')->toDateString();

        if (
            ((int) $rendezVous->creneau_id === $creneau->id)
            && $rendezVous->date_rdv->toDateString() === $date
        ) {
            throw ValidationException::withMessages([
                'creneau_id' => 'Choisissez un autre créneau.',
            ]);
        }

        if ((int) $creneau->paroisse_id !== (int) $rendezVous->paroisse_id) {
            throw ValidationException::withMessages([
                'creneau_id' => 'Ce créneau n’appartient pas à cette paroisse.',
            ]);
        }

        if (! CreneauOccurrences::estDisponible($creneau, $date)) {
            throw ValidationException::withMessages([
                'creneau_id' => 'Ce créneau n’est pas disponible à cette date.',
            ]);
        }

        $datePrecedente = $rendezVous->date_rdv->format('d/m/Y');
        $heurePrecedente = $rendezVous->heure_debut;

        $rendezVous->forceFill([
            'creneau_id' => $creneau->id,
            'date_rdv' => $date,
            'heure_debut' => $creneau->heure_debut,
            'heure_fin' => $creneau->heure_fin,
            'statut' => 'deplace',
            'traitee_par' => $admin->id,
            'date_traitement' => Carbon::now('Africa/Porto-Novo'),
        ])->save();

        $rendezVousMisAJour = $rendezVous->fresh();

        RendezVousDeplace::dispatch($rendezVousMisAJour, $datePrecedente, $heurePrecedente, $admin->id);

        return $rendezVousMisAJour;
    }
}
