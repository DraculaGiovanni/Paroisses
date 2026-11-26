<?php

namespace App\Events;

use App\Events\Concerns\DiffuseAuxCanaux;
use App\Models\MessageCure;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class MessageCureEnvoye implements ShouldBroadcast
{
    use DiffuseAuxCanaux, Dispatchable, InteractsWithSockets, SerializesModels;

    public readonly int $paroisseId;

    public readonly ?int $userId;

    /** @var array<string, mixed> */
    public readonly array $charge;

    public function __construct(public readonly MessageCure $message)
    {
        $this->paroisseId = (int) $message->paroisse_id;
        // Le texte n'est jamais diffusé : seul le serveur le transmet au curé.
        $this->userId = null;
        $this->charge = [
            'id' => $message->id,
            'anonyme' => $message->anonyme,
            'date' => $message->created_at?->toDateString(),
        ];
    }
}
