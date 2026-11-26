<?php

namespace App\Events\Concerns;

use Illuminate\Broadcasting\PrivateChannel;

/**
 * Diffuse uniquement des données non personnelles sur les canaux privés
 * du fidèle concerné et de sa paroisse.
 */
trait DiffuseAuxCanaux
{
    /** @return array<int, PrivateChannel> */
    public function broadcastOn(): array
    {
        $canaux = [new PrivateChannel('paroisse.'.$this->paroisseId)];

        if ($this->userId !== null) {
            $canaux[] = new PrivateChannel('user.'.$this->userId);
        }

        return $canaux;
    }

    /** @return array<string, mixed> */
    public function broadcastWith(): array
    {
        return $this->charge;
    }
}
