<?php

namespace App\Jobs;

use App\Services\PushNotificationService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Web Push de repli pour les utilisateurs hors ligne (intention, message au curé).
 * Le contenu privé n'est jamais inclus dans la charge utile.
 */
class SendNotificationPush implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly int $paroisseId,
        public readonly string $titre,
        public readonly string $message,
        public readonly string $url,
        public readonly string $tag,
    ) {}

    public function handle(PushNotificationService $service): void
    {
        $service->notifyRendezVous($this->paroisseId, $this->titre, $this->message, $this->url, $this->tag);
    }
}
