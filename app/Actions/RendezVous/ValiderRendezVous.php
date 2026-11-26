<?php

namespace App\Actions\RendezVous;

use App\Events\RendezVousValide;
use App\Models\RendezVous;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class ValiderRendezVous
{
    /**
     * Valide une demande et rend le créneau indisponible aux autres demandes
     * de la même occurrence.
     *
     * @throws ValidationException
     */
    public function execute(RendezVous $rendezVous, User $admin): RendezVous
    {
        if (! $rendezVous->peutPasserA('valide')) {
            throw ValidationException::withMessages([
                'statut' => 'Cette demande ne peut plus être validée.',
            ]);
        }

        $maintenant = Carbon::now('Africa/Porto-Novo');

        $rendezVous->forceFill([
            'statut' => 'valide',
            'traitee_par' => $admin->id,
            'date_traitement' => $maintenant,
            'motif_refus' => null,
        ])->save();

        $demandesIndisponibles = RendezVous::forParoisse($rendezVous->paroisse_id)
            ->where('creneau_id', $rendezVous->creneau_id)
            ->whereDate('date_rdv', $rendezVous->date_rdv->toDateString())
            ->whereKeyNot($rendezVous->id)
            ->where('statut', 'en_attente')
            ->pluck('id')
            ->all();

        if ($demandesIndisponibles !== []) {
            RendezVous::forParoisse($rendezVous->paroisse_id)
                ->whereIn('id', $demandesIndisponibles)
                ->update([
                    'statut' => 'creneau_indisponible',
                    'traitee_par' => $admin->id,
                    'date_traitement' => $maintenant,
                ]);
        }

        $rendezVousMisAJour = $rendezVous->fresh();

        RendezVousValide::dispatch($rendezVousMisAJour, $demandesIndisponibles, $admin->id);

        return $rendezVousMisAJour;
    }
}
