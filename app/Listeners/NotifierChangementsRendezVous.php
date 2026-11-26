<?php

namespace App\Listeners;

use App\Events\CreneauIndisponible;
use App\Events\NotificationFideleCree;
use App\Events\RendezVousDeplace;
use App\Events\RendezVousValide;
use App\Jobs\SendRendezVousPushNotification;
use App\Models\NotificationFidele;
use App\Models\RendezVous;
use App\Support\WhatsAppUrl;

class NotifierChangementsRendezVous
{
    public function valide(RendezVousValide $event): void
    {
        $rendezVous = $event->rendezVous;
        $paroisse = $rendezVous->paroisse;
        $slug = $paroisse?->slug;
        $date = $rendezVous->date_rdv->format('d/m/Y');
        $message = 'Votre demande pour le créneau du '.$date.' à '.$rendezVous->heure_debut.' n’est plus disponible.';

        $demandes = RendezVous::forParoisse($rendezVous->paroisse_id)
            ->whereIn('id', $event->demandesIndisponibles)
            ->get();

        foreach ($demandes as $demande) {
            CreneauIndisponible::dispatch($demande);

            $this->notifier(
                $demande,
                'Créneau indisponible',
                $message,
                'rendezvous.indisponible',
                $slug === null ? [] : [
                    'urls' => [
                        'rendezvous' => route('paroisse.rendezvous.index', $slug),
                        'message' => route('paroisse.message-cure.create', $slug),
                    ],
                    'whatsapp_url' => WhatsAppUrl::pourParoisse(
                        $paroisse,
                        'Bonjour, mon demande de rendez-vous du '.$date.' n’est plus disponible. Merci.'
                    ),
                ]
            );
        }

        if ($demandes->isNotEmpty() && $slug !== null) {
            $this->pousser(
                (int) $rendezVous->paroisse_id,
                'Créneau indisponible',
                $message,
                route('paroisse.rendezvous.index', $slug),
                'rendezvous-'.$rendezVous->id
            );
        }
    }

    public function deplace(RendezVousDeplace $event): void
    {
        $rendezVous = $event->rendezVous;
        $paroisse = $rendezVous->paroisse;
        $slug = $paroisse?->slug;

        $nouvelleDate = $rendezVous->date_rdv->format('d/m/Y');
        $message = 'Votre rendez-vous initialement prévu le '.$event->datePrecedente.' à '.$event->heurePrecedente
           .' a été déplacé au '.$nouvelleDate.' à '.$rendezVous->heure_debut.'.';

        $this->notifier(
            $rendezVous,
            'Rendez-vous déplacé',
            $message,
            'rendezvous.deplace',
            $slug === null ? [] : [
                'urls' => [
                    'rendezvous' => route('paroisse.rendezvous.index', $slug),
                    'message' => route('paroisse.message-cure.create', $slug),
                ],
                'whatsapp_url' => WhatsAppUrl::pourParoisse(
                    $paroisse,
                    'Bonjour, merci pour le déplacement de mon rendez-vous au '.$nouvelleDate.' à '.$rendezVous->heure_debut.'.'
                ),
            ]
        );

        if ($slug !== null) {
            $this->pousser(
                (int) $rendezVous->paroisse_id,
                'Rendez-vous déplacé',
                $message,
                route('paroisse.rendezvous.index', $slug),
                'rendezvous-'.$rendezVous->id
            );
        }
    }

    /** @param array<string, mixed> $donnees */
    private function notifier(
        RendezVous $rendezVous,
        string $titre,
        string $message,
        string $type,
        array $donnees
    ): void {
        $notification = NotificationFidele::withoutEvents(fn () => NotificationFidele::create([
            'paroisse_id' => $rendezVous->paroisse_id,
            'user_id' => $rendezVous->user_id,
            'type' => $type,
            'titre' => $titre,
            'message' => $message,
            'donnees' => $donnees === [] ? null : $donnees,
        ]));

        NotificationFideleCree::dispatch($notification);
    }

    private function pousser(int $paroisseId, string $titre, string $message, string $url, string $tag): void
    {
        SendRendezVousPushNotification::dispatch($paroisseId, $titre, $message, $url, $tag);
    }
}
