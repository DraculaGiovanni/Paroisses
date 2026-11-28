<?php

namespace App\Http\Middleware;

use App\Models\NotificationFidele;
use App\Support\AccentColor;
use App\Support\AccentColors;
use App\Support\BroadcastConfig;
use App\Support\Permission;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

class ShareInertiaData
{
    public function handle(Request $request, Closure $next)
    {
        Inertia::share([
            'mode_test' => fn (): bool => $request->hasSession()
                && $request->session()->has('support_origine_id')
                && $request->user()?->compte_test_de !== null,
            'auth' => [
                'user' => $request->user() ? [
                    'id' => $request->user()->id,
                    'name' => $request->user()->name,
                    'email' => $request->user()->email,
                    'role' => $request->user()->role,
                    'paroisse_id' => $request->user()->paroisse_id,
                    'permissions' => $request->user()->effectivePermissions(),
                    // Le modèle peut avoir été chargé avec une sélection partielle de colonnes.
                    'whatsapp_cure_url' => $request->user()->isAdmin()
                        && array_key_exists('whatsapp_cure_url', $request->user()->getAttributes())
                            ? $request->user()->whatsapp_cure_url
                            : null,
                ] : null,
            ],
            'paroisse' => function () use ($request) {
                $user = $request->user();
                if ($user && $user->paroisse_id) {
                    $paroisse = $user->paroisse;

                    return $paroisse ? [
                        'id' => $paroisse->id,
                        'nom' => $paroisse->nom,
                        'slug' => $paroisse->slug,
                        'couleur_principale' => $paroisse->couleur_principale,
                        'logo_url' => $paroisse->logo_path ? Storage::url($paroisse->logo_path) : null,
                        'couleur_vars' => AccentColor::vars($paroisse->couleur_principale),
                    ] : null;
                }

                return null;
            },
            // Paroisse suivie par le fidèle : thème (couleur d'accent) et en-tête de son espace.
            'paroisse_suivie' => function () use ($request) {
                $user = $request->user();

                if ($user === null || ! $user->isFidele() || $user->paroisse_suivie_id === null) {
                    return null;
                }

                $paroisse = $user->paroisseSuivie;

                return $paroisse ? [
                    'nom' => $paroisse->nom,
                    'slug' => $paroisse->slug,
                    'logo_url' => $paroisse->logo_path ? Storage::url($paroisse->logo_path) : null,
                    'couleur_vars' => AccentColor::vars($paroisse->couleur_principale),
                ] : null;
            },
            // Une seule source de vérité pour la palette, côté serveur comme côté JS.
            'accent_colors' => fn () => AccentColors::all(),
            'broadcasting' => fn () => BroadcastConfig::client(),
            // Pop-ups des nouvelles notifications du fidèle (3 dernières non lues).
            'notifications_popup' => function () use ($request): array {
                $user = $request->user();

                if ($user === null || ! $user->isFidele()) {
                    return [];
                }

                return NotificationFidele::pourUtilisateur($user->id)
                    ->nonLues()
                    ->orderByDesc('id')
                    ->limit(3)
                    ->get(['id', 'titre', 'message', 'donnees'])
                    ->map(fn (NotificationFidele $notification): array => [
                        'id' => $notification->id,
                        'titre' => $notification->titre,
                        'message' => $notification->message,
                        'url' => $notification->donnees['urls']['message']
                            ?? $notification->donnees['urls']['rendezvous']
                            ?? null,
                    ])
                    ->all();
            },
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
                'temporary_password' => fn () => $request->session()->get('temporary_password'),
            ],
            // Un seul closure et une seule requête pour les compteurs du menu :
            // les pages admin restent sous leur budget de requêtes.
            'menu' => function () use ($request): array {
                $user = $request->user();

                $intentionsNouvelles = 0;
                $messagesCureNouveaux = 0;
                $rendezVousNouveaux = 0;
                $contactsAAccepter = 0;
                $paiementsAVerifier = 0;
                $donsAVerifier = 0;
                $sacrementsNouveaux = 0;
                $notificationsNonLues = 0;
                $ticketsAVoir = 0;

                if ($user !== null && $user->paroisse_id !== null) {
                    $compteurs = DB::query()
                        ->from('users')
                        ->where('users.id', $user->id)
                        ->selectSub(
                            fn ($query) => $query->from('intentions_messe')
                                ->where('paroisse_id', $user->paroisse_id)
                                ->where('statut', 'recue')
                                ->selectRaw('count(*)'),
                            'intentions_nouvelles'
                        )
                        ->selectSub(
                            fn ($query) => $query->from('conversation_messages')
                                ->where('paroisse_id', $user->paroisse_id)
                                ->where('sens', 'fidele')
                                ->whereNull('lu_le')
                                ->whereNull('supprime_le')
                                ->selectRaw('count(*)'),
                            'conversations_non_lues'
                        )
                        ->selectSub(
                            fn ($query) => $query->from('rendez_vous')
                                ->where('paroisse_id', $user->paroisse_id)
                                ->where('statut', 'en_attente')
                                ->selectRaw('count(*)'),
                            'rendezvous_nouveaux'
                        )
                        ->selectSub(
                            fn ($query) => $query->from('tickets_support')
                                ->where('user_id', $user->id)
                                ->where('reponse_non_lue', true)
                                ->selectRaw('count(*)'),
                            'tickets_reponses'
                        )
                        ->selectSub(
                            fn ($query) => $query->from('conversations')
                                ->where('paroisse_id', $user->paroisse_id)
                                ->where('statut', 'en_attente')
                                ->selectRaw('count(*)'),
                            'contacts_a_accepter'
                        )
                        ->selectSub(
                            fn ($query) => $query->from('intentions_messe')
                                ->where('paroisse_id', $user->paroisse_id)
                                ->where('paiement_statut', 'preuve_envoyee')
                                ->selectRaw('count(*)'),
                            'paiements_a_verifier'
                        )
                        ->selectSub(
                            fn ($query) => $query->from('dons')
                                ->where('paroisse_id', $user->paroisse_id)
                                ->where('statut', 'en_attente')
                                ->selectRaw('count(*)'),
                            'dons_a_verifier'
                        )
                        ->selectSub(
                            fn ($query) => $query->from('demandes_sacrement')
                                ->where('paroisse_id', $user->paroisse_id)
                                ->where('statut', 'recue')
                                ->selectRaw('count(*)'),
                            'sacrements_nouveaux'
                        )
                        ->first();

                    if ($user->hasPermission(Permission::MessagesLire)) {
                        $contactsAAccepter = (int) ($compteurs->contacts_a_accepter ?? 0);
                    }

                    if ($user->hasPermission(Permission::IntentionsGerer)) {
                        $paiementsAVerifier = (int) ($compteurs->paiements_a_verifier ?? 0);
                    }

                    if ($user->hasPermission(Permission::DonsGerer)) {
                        $donsAVerifier = (int) ($compteurs->dons_a_verifier ?? 0);
                    }

                    if ($user->hasPermission(Permission::SacrementsGerer)) {
                        $sacrementsNouveaux = (int) ($compteurs->sacrements_nouveaux ?? 0);
                    }

                    if (! $user->isAdmin() && ! $user->hasPermission(Permission::IntentionsGerer)) {
                        $intentionsNouvelles = 0;
                    } else {
                        $intentionsNouvelles = (int) ($compteurs->intentions_nouvelles ?? 0);
                    }

                    if ($user->hasPermission(Permission::MessagesLire)) {
                        $messagesCureNouveaux = (int) ($compteurs->conversations_non_lues ?? 0);
                    }

                    if ($user->isAdmin() || $user->hasPermission(Permission::RendezVousGerer)) {
                        $rendezVousNouveaux = (int) ($compteurs->rendezvous_nouveaux ?? 0);
                    }

                    $ticketsAVoir = (int) ($compteurs->tickets_reponses ?? 0);
                } elseif ($user !== null) {
                    // Support : tickets à traiter. Autres comptes sans paroisse : réponses non lues.
                    $ticketsAVoir = $user->isSupport()
                        ? DB::table('tickets_support')->where('statut', 'ouvert')->count()
                        : DB::table('tickets_support')->where('user_id', $user->id)->where('reponse_non_lue', true)->count();
                }

                // Les fidèles n'ont pas de paroisse : leurs notifications sont comptées par utilisateur.
                if ($user !== null && $user->isFidele()) {
                    $notificationsNonLues = NotificationFidele::pourUtilisateur($user->id)->nonLues()->count();
                }

                return [
                    'intentions_nouvelles' => $intentionsNouvelles,
                    'messages_cure_nouveaux' => $messagesCureNouveaux,
                    'rendezvous_nouveaux' => $rendezVousNouveaux,
                    'contacts_a_accepter' => $contactsAAccepter,
                    'paiements_a_verifier' => $paiementsAVerifier,
                    'dons_a_verifier' => $donsAVerifier,
                    'sacrements_nouveaux' => $sacrementsNouveaux,
                    'notifications_non_lues' => $notificationsNonLues,
                    'tickets_a_voir' => $ticketsAVoir,
                ];
            },
        ]);

        return $next($request);
    }
}
