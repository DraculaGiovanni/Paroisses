<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Resources\HoraireResource;
use App\Http\Resources\PublicParoisseResource;
use App\Models\Annonce;
use App\Models\ConversationMessage;
use App\Models\Don;
use App\Models\Horaire;
use App\Models\NotificationFidele;
use App\Models\Paroisse;
use App\Models\RendezVous;
use App\Services\LiturgicalDayService;
use App\Services\MessagerieService;
use App\Support\Chapelet;
use App\Support\CureContact;
use App\Support\ProchaineMesse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Espace du fidèle : tableau de bord, calendrier, notifications et profil.
 * Un fidèle n'a pas de paroisse d'équipe ; il « suit » une paroisse
 * (users.paroisse_suivie_id) qui alimente son tableau de bord.
 */
class FideleController extends Controller
{
    public function dashboard(Request $request, LiturgicalDayService $liturgy): Response
    {
        $user = $request->user();
        $paroisse = $user->paroisseSuivie;
        $now = Carbon::now(LiturgicalDayService::TIMEZONE);

        $props = [
            'paroisse_suivie' => $paroisse ? PublicParoisseResource::make($paroisse)->resolve($request) : null,
            'paroisses' => $paroisse ? [] : $this->paroissesDisponibles(),
            'notifications' => $this->dernieresNotifications($user->id, 6),
            'messages_resume' => $this->resumeMessages($user->id, $paroisse?->id),
            'rendez_vous' => $this->prochainsRendezVous($user->id, $now),
            'now' => $now->toIso8601String(),
        ];

        if ($paroisse === null) {
            return Inertia::render('Fidele/Compte', $props + [
                'jour' => $liturgy->forDate($now),
                'semaine' => [],
                'horaires_du_jour' => [],
                'prochaine_messe' => null,
                'annonces' => [],
                'chapelet' => null,
                'cure_whatsapp_url' => null,
            ]);
        }

        $horaires = $this->horairesValides($request, $paroisse, $now);
        $jourSemaine = $now->dayOfWeekIso;

        return Inertia::render('Fidele/Compte', $props + [
            'jour' => $liturgy->forDate($now, $paroisse->id),
            'semaine' => $this->semaine($liturgy, $paroisse->id, $now),
            'horaires_du_jour' => array_values(array_filter(
                $horaires,
                static fn (array $horaire): bool => (int) $horaire['jour_semaine'] === $jourSemaine,
            )),
            'prochaine_messe' => ProchaineMesse::trouver($horaires, $now),
            'annonces' => $this->annonces($paroisse, $now),
            'chapelet' => Chapelet::slugDuJour($now),
            'cure_whatsapp_url' => CureContact::whatsappUrl($paroisse->id),
        ]);
    }

    public function calendrier(Request $request, LiturgicalDayService $liturgy): Response
    {
        $paroisse = $request->user()->paroisseSuivie;
        $now = Carbon::now(LiturgicalDayService::TIMEZONE);

        return Inertia::render('Fidele/Calendrier', [
            'paroisse_suivie' => $paroisse ? PublicParoisseResource::make($paroisse)->resolve($request) : null,
            'calendrier' => $liturgy->calendarProps($paroisse?->id, $request->query('mois')),
            'horaires' => $paroisse ? $this->horairesValides($request, $paroisse, $now, false) : [],
        ]);
    }

    public function notifications(Request $request): Response
    {
        $notifications = NotificationFidele::pourUtilisateur($request->user()->id)
            ->orderByDesc('created_at')
            ->paginate(15)
            ->through(fn (NotificationFidele $notification): array => $this->formaterNotification($notification));

        return Inertia::render('Fidele/Notifications', ['notifications' => $notifications]);
    }

    /**
     * Historique des dons du fidèle connecté : uniquement les siens, jamais ceux d'un autre.
     */
    public function mesDons(Request $request): Response
    {
        $dons = Don::query()
            ->withoutGlobalScope('paroisse')
            ->where('user_id', $request->user()->id)
            ->with(['cause:id,titre', 'paroisse:id,nom'])
            ->orderByDesc('created_at')
            ->paginate(15)
            ->through(fn (Don $don): array => [
                'id' => $don->id,
                'cause' => $don->cause?->titre,
                'paroisse' => $don->paroisse?->nom,
                'montant' => $don->montant,
                'statut' => $don->statut,
                'statut_label' => Don::STATUTS[$don->statut] ?? $don->statut,
                'motif_refus' => $don->statut === 'refuse' ? $don->motif_refus : null,
                'date' => $don->created_at->format('d/m/Y'),
            ]);

        $totalConfirme = (int) Don::query()
            ->withoutGlobalScope('paroisse')
            ->where('user_id', $request->user()->id)
            ->where('statut', 'confirme')
            ->sum('montant');

        return Inertia::render('Fidele/MesDons', ['dons' => $dons, 'total_confirme' => $totalConfirme]);
    }

    public function toutMarquerLu(Request $request): RedirectResponse
    {
        NotificationFidele::pourUtilisateur($request->user()->id)
            ->nonLues()
            ->update(['read_at' => Carbon::now(LiturgicalDayService::TIMEZONE)]);

        return back()->with('success', 'Toutes les notifications sont marquées comme lues.');
    }

    public function profil(): Response
    {
        return Inertia::render('Fidele/Profil');
    }

    public function suivre(Request $request, Paroisse $paroisse): RedirectResponse
    {
        $request->user()->forceFill(['paroisse_suivie_id' => $paroisse->id])->save();

        return redirect()->route('compte.edit')->with('success', 'Vous suivez maintenant '.$paroisse->nom.'.');
    }

    public function nePlusSuivre(Request $request): RedirectResponse
    {
        $request->user()->forceFill(['paroisse_suivie_id' => null])->save();

        return redirect()->route('compte.edit')->with('success', 'Vous ne suivez plus de paroisse.');
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function paroissesDisponibles(): array
    {
        return Paroisse::query()
            ->orderBy('nom')
            ->get(['id', 'nom', 'ville', 'diocese', 'slug', 'logo_path', 'couleur_principale'])
            ->map(static fn (Paroisse $paroisse): array => [
                'slug' => $paroisse->slug,
                'nom' => $paroisse->nom,
                'ville' => $paroisse->ville,
                'diocese' => $paroisse->diocese,
                'couleur_principale' => $paroisse->couleur_principale ?: '#1E40AF',
                'logo_url' => $paroisse->logo_path ? Storage::url($paroisse->logo_path) : null,
            ])
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function horairesValides(Request $request, Paroisse $paroisse, Carbon $now, bool $filtrer = true): array
    {
        $horaires = Horaire::forParoisse($paroisse->id)
            ->actifs()
            ->orderBy('jour_semaine')
            ->orderBy('heure')
            ->get();

        $liste = array_values(HoraireResource::collection($horaires)->resolve($request));

        if (! $filtrer) {
            return $liste;
        }

        $date = $now->toDateString();

        return array_values(array_filter($liste, static fn (array $horaire): bool => (($horaire['valide_du'] ?? null) === null || $horaire['valide_du'] <= $date)
            && (($horaire['valide_au'] ?? null) === null || $horaire['valide_au'] >= $date)));
    }

    /**
     * Les sept prochains jours, pour la bande « Cette semaine ».
     *
     * @return array<int, array<string, mixed>>
     */
    private function semaine(LiturgicalDayService $liturgy, int $paroisseId, Carbon $now): array
    {
        $jours = [];

        for ($i = 0; $i < 7; $i++) {
            $jour = $liturgy->forDate($now->copy()->addDays($i), $paroisseId);
            $jours[] = [
                'date' => $jour['date'],
                'nom' => $jour['main_name'],
                'rang' => $jour['rank'],
                'couleur' => $jour['color'],
            ];
        }

        return $jours;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function annonces(Paroisse $paroisse, Carbon $now): array
    {
        return Annonce::forParoisse($paroisse->id)
            ->whereNotNull('publie_le')
            ->where('publie_le', '<=', $now)
            ->actives()
            ->nonArchivees()
            ->where(fn ($query) => $query->whereNull('expire_le')->orWhere('expire_le', '>', $now))
            ->orderByDesc('epinglee')
            ->orderByDesc('publie_le')
            ->limit(3)
            ->get(['id', 'titre', 'contenu', 'categorie', 'epinglee', 'publie_le', 'image_path'])
            ->map(fn (Annonce $annonce): array => [
                'id' => $annonce->id,
                'titre' => $annonce->titre,
                'extrait' => str($annonce->contenu)->squish()->limit(140)->toString(),
                'categorie_label' => $annonce->category()->label(),
                'epinglee' => $annonce->categorie === 'urgence' || $annonce->epinglee,
                'date' => $annonce->publie_le->format('d/m/Y'),
                'image_url' => $annonce->image_path ? Storage::url($annonce->image_path) : null,
                'url' => route('paroisse.annonces.show', [$paroisse, $annonce->id]),
            ])
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function dernieresNotifications(int $userId, int $limite): array
    {
        return NotificationFidele::pourUtilisateur($userId)
            ->orderByDesc('created_at')
            ->limit($limite)
            ->get()
            ->map(fn (NotificationFidele $notification): array => $this->formaterNotification($notification))
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function formaterNotification(NotificationFidele $notification): array
    {
        return [
            'id' => $notification->id,
            'type' => $notification->type,
            'titre' => $notification->titre,
            'message' => $notification->message,
            'donnees' => $notification->donnees,
            'read_at' => $notification->read_at?->toIso8601String(),
            'created_at' => $notification->created_at->format('d/m/Y H:i'),
        ];
    }

    /**
     * @return array{non_lus: int, total: int, dernier: array<string, mixed>|null}
     */
    private function resumeMessages(int $userId, ?int $paroisseId): array
    {
        if ($paroisseId === null) {
            return ['non_lus' => 0, 'total' => 0, 'dernier' => null];
        }

        $base = fn () => ConversationMessage::query()->conversation($paroisseId, $userId)->whereNull('supprime_le');
        $dernier = $base()->latest('id')->first();

        return [
            'non_lus' => $base()->where('sens', ConversationMessage::SENS_CURE)->whereNull('lu_le')->count(),
            'total' => $base()->count(),
            'dernier' => $dernier ? [
                'apercu' => app(MessagerieService::class)->apercu($dernier),
                'moi' => $dernier->sens === ConversationMessage::SENS_FIDELE,
                'date' => $dernier->created_at->copy()->timezone(LiturgicalDayService::TIMEZONE)->format('d/m/Y H:i'),
            ] : null,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function prochainsRendezVous(int $userId, Carbon $now): array
    {
        return RendezVous::query()
            ->withoutGlobalScope('paroisse')
            ->with('paroisse:id,nom,slug')
            ->where('user_id', $userId)
            ->whereIn('statut', ['en_attente', 'valide', 'deplace'])
            ->whereDate('date_rdv', '>=', $now->toDateString())
            ->orderBy('date_rdv')
            ->orderBy('heure_debut')
            ->limit(3)
            ->get()
            ->map(fn (RendezVous $rendezVous): array => [
                'id' => $rendezVous->id,
                'date' => $rendezVous->date_rdv->toDateString(),
                'heure' => substr((string) $rendezVous->heure_debut, 0, 5),
                'statut' => $rendezVous->statut,
                'statut_label' => RendezVous::STATUTS[$rendezVous->statut] ?? $rendezVous->statut,
                'motif' => $rendezVous->motif,
                'paroisse' => $rendezVous->paroisse?->nom,
                'url' => $rendezVous->paroisse ? route('paroisse.rendezvous.index', $rendezVous->paroisse->slug) : null,
            ])
            ->all();
    }
}
