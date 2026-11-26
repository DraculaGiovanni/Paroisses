<?php

namespace App\Jobs;

use App\Services\PushNotificationService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendRendezVousPushNotification implements ShouldQueue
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
        $service->notifyRendezVous(
            $this->paroisseId,
            $this->titre,
            $this->message,
            $this->url,
            $this->tag
        );
    }
}
