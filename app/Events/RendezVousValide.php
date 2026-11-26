<?php

namespace App\Events;

use App\Events\Concerns\DiffuseAuxCanaux;
use App\Models\RendezVous;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class RendezVousValide implements ShouldBroadcast
{
    use DiffuseAuxCanaux, Dispatchable, InteractsWithSockets, SerializesModels;

    public readonly int $paroisseId;

    public readonly int $userId;

    /** @var array<string, mixed> */
    public readonly array $charge;

    /**
     * @param  list<int>  $demandesIndisponibles
     */
    public function __construct(
        public readonly RendezVous $rendezVous,
        public readonly array $demandesIndisponibles,
        public readonly int $adminId,
    ) {
        $this->paroisseId = (int) $rendezVous->paroisse_id;
        $this->userId = (int) $rendezVous->user_id;
        $this->charge = [
            'id' => $rendezVous->id,
            'statut' => 'valide',
            'date' => $rendezVous->date_rdv->toDateString(),
            'heure' => $rendezVous->heure_debut,
            'indisponibles' => count($demandesIndisponibles),
        ];
    }
}
