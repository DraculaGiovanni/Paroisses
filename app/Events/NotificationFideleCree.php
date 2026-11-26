<?php

namespace App\Events;

use App\Events\Concerns\DiffuseAuxCanaux;
use App\Models\NotificationFidele;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class NotificationFideleCree implements ShouldBroadcast
{
    use DiffuseAuxCanaux, Dispatchable, InteractsWithSockets, SerializesModels;

    public readonly int $paroisseId;

    public readonly int $userId;

    /** @var array<string, mixed> */
    public readonly array $charge;

    public function __construct(public readonly NotificationFidele $notification)
    {
        $this->paroisseId = (int) $notification->paroisse_id;
        $this->userId = (int) $notification->user_id;
        $this->charge = [
            'id' => $notification->id,
            'titre' => $notification->titre,
            'type' => $notification->type,
        ];
    }
}
