<?php

namespace App\Jobs;

use App\Services\PushNotificationService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Web Push personnel (réponse du curé…) vers les appareils d'un fidèle.
 * Le contenu privé n'est jamais inclus dans la charge utile.
 */
class SendUserPush implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly int $userId,
        public readonly string $titre,
        public readonly string $message,
        public readonly string $url,
        public readonly string $tag,
        public readonly array $options = [],
    ) {}

    public function handle(PushNotificationService $service): void
    {
        $service->notifyUser($this->userId, $this->titre, $this->message, $this->url, $this->tag, $this->options);
    }
}
