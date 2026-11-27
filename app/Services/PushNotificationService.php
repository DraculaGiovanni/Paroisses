<?php

namespace App\Services;

use App\Models\Annonce;
use App\Models\PushSubscription;
use Illuminate\Database\Eloquent\Collection;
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
        $annonce->loadMissing('paroisse');

        return $this->envoyer((int) $annonce->paroisse_id, [
            'title' => Str::limit($annonce->titre, 80, ''),
            'body' => Str::limit(strip_tags($annonce->contenu), 120, ''),
            'url' => route('paroisse.annonces.show', [$annonce->paroisse->slug, $annonce->id]),
            'tag' => 'annonce-'.$annonce->id,
            'icon' => config('webpush.notification.icon'),
        ], $annonce->categorie === 'urgence' ? 'high' : 'normal');
    }

    /**
     * Notification liée à un rendez-vous (déplacement, créneau indisponible).
     *
     * @return array{envoyees: int, expirees: int}
     */
    public function notifyRendezVous(
        int $paroisseId,
        string $titre,
        string $message,
        string $url,
        string $tag
    ): array {
        return $this->envoyer($paroisseId, [
            'title' => Str::limit($titre, 80, ''),
            'body' => Str::limit($message, 120, ''),
            'url' => $url,
            'tag' => $tag,
            'icon' => config('webpush.notification.icon'),
        ]);
    }

    /**
     * Notification personnelle : uniquement les appareils où ce fidèle était
     * connecté au moment de son abonnement. Aucun contenu privé dans la charge.
     *
     * @param  array{vibrate?: list<int>, requireInteraction?: bool}  $options
     * @return array{envoyees: int, expirees: int}
     */
    public function notifyUser(int $userId, string $titre, string $message, string $url, string $tag, array $options = []): array
    {
        $abonnements = PushSubscription::query()->withoutGlobalScope('paroisse')->where('user_id', $userId)->get();

        return $this->envoyerAux($abonnements, [
            'title' => Str::limit($titre, 80, ''),
            'body' => Str::limit($message, 120, ''),
            'url' => $url,
            'tag' => $tag,
            'icon' => config('webpush.notification.icon'),
        ] + $options, $options === [] ? 'normal' : 'high');
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{envoyees: int, expirees: int}
     */
    private function envoyer(int $paroisseId, array $payload, string $urgency = 'normal'): array
    {
        return $this->envoyerAux(PushSubscription::forParoisse($paroisseId)->get(), $payload, $urgency);
    }

    /**
     * @param  Collection<int, PushSubscription>  $abonnements
     * @param  array<string, mixed>  $payload
     * @return array{envoyees: int, expirees: int}
     */
    private function envoyerAux(Collection $abonnements, array $payload, string $urgency = 'normal'): array
    {
        $resultat = ['envoyees' => 0, 'expirees' => 0];

        if (! $this->isConfigured()) {
            return $resultat;
        }

        if ($abonnements->isEmpty()) {
            return $resultat;
        }

        $webPush = new WebPush([
            'VAPID' => [
                'subject' => config('webpush.vapid.subject'),
                'publicKey' => config('webpush.vapid.public_key'),
                'privateKey' => config('webpush.vapid.private_key'),
            ],
        ], [
            'TTL' => 86400,
            'urgency' => $urgency,
        ]);

        $charge = json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);

        foreach ($abonnements as $abonnement) {
            $webPush->queueNotification(
                new Subscription(
                    $abonnement->endpoint,
                    $abonnement->p256dh_key,
                    $abonnement->auth_token,
                ),
                $charge,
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
            PushSubscription::query()->withoutGlobalScope('paroisse')
                ->whereIn('endpoint', $endpointsExpires)
                ->delete();
        }

        return $resultat;
    }
}
