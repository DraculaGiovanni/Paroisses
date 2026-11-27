<?php

namespace App\Observers;

use App\Models\RendezVous;
use App\Services\RappelService;

/**
 * Recalcule les rappels dès qu'un rendez-vous est validé, déplacé ou annulé.
 */
class RendezVousObserver
{
    public function __construct(private readonly RappelService $rappels) {}

    public function saved(RendezVous $rendezVous): void
    {
        if ($rendezVous->wasRecentlyCreated || $rendezVous->wasChanged(['statut', 'date_rdv', 'heure_debut', 'user_id'])) {
            $this->rappels->synchroniserRendezVous($rendezVous);
        }
    }
}
