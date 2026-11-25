<?php

namespace App\Jobs;

use App\Models\Annonce;
use App\Services\PushNotificationService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendAnnoncePushNotification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Annonce $annonce) {}

    public function handle(PushNotificationService $service): void
    {
        // L'annonce peut avoir été modifiée, archivée ou supprimée entre la
        // création du job (éventuellement différé) et son exécution.
        $annonce = $this->annonce->fresh();

        if (
            $annonce === null
            || ! $annonce->notifier
            || ! $annonce->actif
            || $annonce->archivee_le !== null
            || $annonce->publie_le === null
            || $annonce->publie_le->isFuture()
        ) {
            return;
        }

        $service->notifyAnnonce($annonce);
    }
}
