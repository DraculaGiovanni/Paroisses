<?php

namespace App\Services;

use App\Models\Annonce;
use App\Models\PushSubscription;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;

class PushNotificationService
{
    public function isConfigured(): bool
    {
        return filled(config('webpush.vapid.public_key'))
            && filled(config('webpush.vapid.private_key'));
    }

    /**
     * Envoie la notification à tous les appareils abonnés de la paroisse.
     *
     * @return array{envoyees: int, expirees: int}
     */
    public function notifyAnnonce(Annonce $annonce): array
    {
        $resultat = ['envoyees' => 0, 'expirees' => 0];

        if (! $this->isConfigured()) {
            return $resultat;
        }

        $abonnements = PushSubscription::forParoisse($annonce->paroisse_id)->get();

        if ($abonnements->isEmpty()) {
            return $resultat;
        }

        $annonce->loadMissing('paroisse');

        $webPush = new WebPush([
            'VAPID' => [
                'subject' => config('webpush.vapid.subject'),
                'publicKey' => config('webpush.vapid.public_key'),
                'privateKey' => config('webpush.vapid.private_key'),
            ],
        ], [
            'TTL' => 86400,
            'urgency' => $annonce->categorie === 'urgence' ? 'high' : 'normal',
        ]);

        $payload = json_encode([
            'title' => Str::limit($annonce->titre, 80, ''),
            'body' => Str::limit(strip_tags($annonce->contenu), 120, ''),
            'url' => route('paroisse.annonces.show', [$annonce->paroisse->slug, $annonce->id]),
            'tag' => 'annonce-'.$annonce->id,
            'icon' => config('webpush.notification.icon'),
        ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);

        foreach ($abonnements as $abonnement) {
            $webPush->queueNotification(
                new Subscription(
                    $abonnement->endpoint,
                    $abonnement->p256dh_key,
                    $abonnement->auth_token,
                ),
                $payload,
            );
        }

        $endpointsExpires = [];

        foreach ($webPush->flush() as $rapport) {
            if ($rapport->isSuccess()) {
                $resultat['envoyees'] += 1;

                continue;
            }

            if ($rapport->isSubscriptionExpired()) {
                $endpointsExpires[] = $rapport->getEndpoint();
                $resultat['expirees'] += 1;
            }

            // Aucune donnée personnelle, aucun endpoint ni payload dans les logs.
            Log::channel('daily')->warning('Web Push : échec d\'envoi', [
                'reason' => $rapport->getReason(),
            ]);
        }

        if ($endpointsExpires !== []) {
            PushSubscription::forParoisse($annonce->paroisse_id)
                ->whereIn('endpoint', $endpointsExpires)
                ->delete();
        }

        return $resultat;
    }
}
