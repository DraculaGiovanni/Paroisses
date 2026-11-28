<?php

namespace App\Services;

use App\Models\TicketMessage;
use App\Models\TicketPieceJointe;
use App\Models\TicketSupport;
use App\Models\User;
use App\Support\PreuvePaiement;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Création et suivi des tickets d'aide. Les captures sont chiffrées, hors du dossier public.
 */
class TicketsSupportService
{
    /**
     * @param  array{categorie: string, priorite: string, sujet: string, description: string}  $donnees
     * @param  list<UploadedFile>  $captures
     * @param  array<string, mixed>  $contexte
     */
    public function creer(User $demandeur, array $donnees, array $captures, array $contexte): TicketSupport
    {
        return DB::transaction(function () use ($demandeur, $donnees, $captures, $contexte): TicketSupport {
            $ticket = TicketSupport::query()->create([
                'reference' => TicketSupport::genererReference(),
                'user_id' => $demandeur->id,
                'paroisse_id' => $demandeur->paroisse_id,
                'role_demandeur' => $demandeur->role,
                'categorie' => $donnees['categorie'],
                'priorite' => $donnees['priorite'],
                'sujet' => $donnees['sujet'],
                'description' => $donnees['description'],
                'statut' => 'ouvert',
                'contexte' => $contexte,
                'derniere_activite_le' => now(),
            ]);

            $this->joindre($ticket, null, $captures);

            return $ticket;
        });
    }

    /**
     * @param  list<UploadedFile>  $captures
     */
    public function repondre(TicketSupport $ticket, User $auteur, string $message, array $captures = [], bool $interne = false): TicketMessage
    {
        return DB::transaction(function () use ($ticket, $auteur, $message, $captures, $interne): TicketMessage {
            $reponse = $ticket->messages()->create([
                'user_id' => $auteur->id,
                'auteur' => $auteur->isSupport() ? 'support' : 'demandeur',
                'interne' => $interne && $auteur->isSupport(),
                'message' => $message,
            ]);

            $this->joindre($ticket, $reponse, $captures);

            if (! $reponse->interne) {
                $ticket->forceFill([
                    'derniere_activite_le' => now(),
                    'reponse_non_lue' => $auteur->isSupport(),
                    'statut' => $auteur->isSupport()
                        ? ($ticket->statut === 'ouvert' ? 'en_cours' : $ticket->statut)
                        : (in_array($ticket->statut, ['resolu', 'attente_demandeur'], true) ? 'ouvert' : $ticket->statut),
                    'resolu_le' => $auteur->isSupport() ? $ticket->resolu_le : null,
                ])->save();
            }

            return $reponse;
        });
    }

    /**
     * Informations utiles au support, collectées automatiquement (jamais de mot de passe ni de contenu de formulaire).
     *
     * @return array{page: ?string, role: string, navigateur: string, appareil: string, heure: string, version: ?string}
     */
    public function contexte(User $demandeur, ?string $page, ?string $agent): array
    {
        $agent = (string) $agent;
        $navigateur = match (true) {
            str_contains($agent, 'Edg/') => 'Edge',
            str_contains($agent, 'OPR/') || str_contains($agent, 'Opera') => 'Opera',
            str_contains($agent, 'Firefox/') => 'Firefox',
            str_contains($agent, 'Chrome/') => 'Chrome',
            str_contains($agent, 'Safari/') => 'Safari',
            default => 'Inconnu',
        };
        $systeme = match (true) {
            str_contains($agent, 'Android') => 'Android',
            str_contains($agent, 'iPhone') || str_contains($agent, 'iPad') => 'iOS',
            str_contains($agent, 'Windows') => 'Windows',
            str_contains($agent, 'Mac OS') => 'macOS',
            str_contains($agent, 'Linux') => 'Linux',
            default => 'Inconnu',
        };

        return [
            'page' => $page,
            'role' => $demandeur->role,
            'navigateur' => "{$navigateur} ({$systeme})",
            'appareil' => preg_match('/Mobile|Android|iPhone/i', $agent) === 1 ? 'mobile' : 'ordinateur',
            'heure' => now('Africa/Porto-Novo')->format('d/m/Y H:i'),
            'version' => config('support.version') ?: null,
        ];
    }

    /** N'accepte qu'un chemin interne du site (« /admin/rendezvous »), jamais une adresse externe. */
    public function pageInterne(?string $valeur): ?string
    {
        if ($valeur === null || ! preg_match('#^/[A-Za-z0-9/_\-.]*$#', $valeur) || str_starts_with($valeur, '//')) {
            return null;
        }

        return Str::limit($valeur, 150, '');
    }

    /**
     * @param  list<UploadedFile>  $captures
     */
    private function joindre(TicketSupport $ticket, ?TicketMessage $message, array $captures): void
    {
        foreach ($captures as $capture) {
            TicketPieceJointe::query()->create([
                'ticket_id' => $ticket->id,
                'ticket_message_id' => $message?->id,
                'chemin' => PreuvePaiement::enregistrer($capture, 0, 'tickets'),
                'nom' => Str::limit(preg_replace('/[^A-Za-z0-9._ -]/', '_', $capture->getClientOriginalName()) ?: 'capture', 100, ''),
                'taille' => (int) $capture->getSize(),
            ]);
        }
    }
}
