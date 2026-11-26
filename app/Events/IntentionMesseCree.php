<?php

namespace App\Events;

use App\Events\Concerns\DiffuseAuxCanaux;
use App\Models\IntentionMesse;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class IntentionMesseCree implements ShouldBroadcast
{
    use DiffuseAuxCanaux, Dispatchable, InteractsWithSockets, SerializesModels;

    public readonly int $paroisseId;

    public readonly ?int $userId;

    /** @var array<string, mixed> */
    public readonly array $charge;

    public function __construct(public readonly IntentionMesse $intention)
    {
        $this->paroisseId = (int) $intention->paroisse_id;
        $this->userId = null;
        $this->charge = [
            'id' => $intention->id,
            'type' => $intention->type,
            'date' => $intention->date_souhaitee?->toDateString(),
        ];
    }
}
