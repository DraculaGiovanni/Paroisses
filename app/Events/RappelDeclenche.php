<?php

namespace App\Events;

use App\Models\Reminder;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Rappel déclenché : diffusé uniquement sur le canal privé de son destinataire
 * (jamais sur le canal de la paroisse, le contenu est personnel).
 */
class RappelDeclenche implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public readonly int $userId;

    /** @var array<string, mixed> */
    public readonly array $charge;

    public function __construct(Reminder $reminder, string $titre, string $message, string $url)
    {
        $this->userId = (int) $reminder->user_id;
        $this->charge = [
            'id' => $reminder->id,
            'type' => $reminder->type,
            'titre' => $titre,
            'message' => $message,
            'url' => $url,
            'declenche_le' => $reminder->declenche_le->toIso8601String(),
        ];
    }

    /** @return array<int, PrivateChannel> */
    public function broadcastOn(): array
    {
        return [new PrivateChannel('user.'.$this->userId)];
    }

    /** @return array<string, mixed> */
    public function broadcastWith(): array
    {
        return $this->charge;
    }
}
