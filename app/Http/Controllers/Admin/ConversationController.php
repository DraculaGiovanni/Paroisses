<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Messagerie\StoreConversationMessageRequest;
use App\Models\Conversation;
use App\Models\ConversationMessage;
use App\Models\MessageCure;
use App\Models\User;
use App\Services\MessagerieService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Conversations de l'équipe avec les fidèles de la paroisse (une par fidèle).
 */
class ConversationController extends Controller
{
    public function index(Request $request, MessagerieService $messagerie): Response
    {
        Gate::authorize('viewAny', MessageCure::class);
        $paroisseId = $this->paroisseId($request);

        $resume = ConversationMessage::query()
            ->where('paroisse_id', $paroisseId)
            ->selectRaw("fidele_id, max(id) as dernier_id, sum(case when sens = 'fidele' and lu_le is null and supprime_le is null then 1 else 0 end) as non_lus")
            ->groupBy('fidele_id')
            ->orderByDesc('dernier_id')
            ->paginate(25);

        $derniers = ConversationMessage::query()->whereIn('id', $resume->pluck('dernier_id'))->get()->keyBy('id');
        $fideles = User::query()->whereIn('id', $resume->pluck('fidele_id'))->get(['id', 'name'])->keyBy('id');

        $statuts = Conversation::query()
            ->where('paroisse_id', $paroisseId)
            ->whereIn('fidele_id', $resume->pluck('fidele_id'))
            ->pluck('statut', 'fidele_id');

        $conversations = $resume->through(function ($ligne) use ($derniers, $fideles, $messagerie, $statuts): array {
            $dernier = $derniers[$ligne->dernier_id];

            return [
                'fidele_id' => (int) $ligne->fidele_id,
                'statut' => $statuts[$ligne->fidele_id] ?? Conversation::ACCEPTEE,
                'nom' => $fideles[$ligne->fidele_id]->name ?? 'Fidèle',
                'non_lus' => (int) $ligne->non_lus,
                'apercu' => $dernier->estSupprime() ? 'Message supprimé' : $messagerie->apercu($dernier),
                'moi' => $dernier->sens === ConversationMessage::SENS_CURE,
                'date' => $dernier->created_at->copy()->timezone(MessagerieService::TIMEZONE)->format('d/m/Y H:i'),
                'url' => route('admin.messagerie.show', $ligne->fidele_id),
            ];
        });

        return Inertia::render('Admin/Messagerie/Index', ['conversations' => $conversations]);
    }

    public function show(Request $request, User $fidele, MessagerieService $messagerie): Response
    {
        Gate::authorize('viewAny', MessageCure::class);
        $paroisseId = $this->paroisseId($request);

        abort_unless(
            ConversationMessage::query()->conversation($paroisseId, $fidele->id)->exists(),
            404,
        );

        $messagerie->marquerLus($paroisseId, $fidele->id, ConversationMessage::SENS_CURE);

        $statut = $messagerie->statut($paroisseId, $fidele->id);

        return Inertia::render('Admin/Messagerie/Show', [
            'fidele' => ['id' => $fidele->id, 'name' => $fidele->name],
            'statut' => $statut,
            'peut_ecrire' => $statut === Conversation::ACCEPTEE,
            'decision_url' => route('admin.messagerie.decision', $fidele->id),
            'messages' => $messagerie->fil($paroisseId, $fidele->id, ConversationMessage::SENS_CURE, $fidele->name),
            'interlocuteur' => $fidele->name,
            'envoi_url' => route('admin.messagerie.store', $fidele->id),
            'configuration' => [
                'taille_max_ko' => (int) config('messagerie.taille_max_ko'),
                'duree_max_vocal' => (int) config('messagerie.duree_max_vocal'),
                'actualisation' => (int) config('messagerie.actualisation'),
            ],
        ]);
    }

    public function store(StoreConversationMessageRequest $request, User $fidele, MessagerieService $messagerie): RedirectResponse
    {
        Gate::authorize('viewAny', MessageCure::class);
        $paroisseId = $this->paroisseId($request);

        abort_unless(
            ConversationMessage::query()->conversation($paroisseId, $fidele->id)->exists(),
            404,
        );

        $messagerie->envoyer(
            $request->user(),
            $paroisseId,
            $fidele->id,
            ConversationMessage::SENS_CURE,
            $request->input('corps'),
            $request->file('fichier'),
            $request->boolean('vocal'),
            $request->integer('duree') ?: null,
            $request->integer('reponse_a_id') ?: null,
        );

        return back();
    }

    /**
     * Le curé accepte (échanges libres) ou refuse la demande de contact d'un fidèle.
     */
    public function decision(Request $request, User $fidele, MessagerieService $messagerie): RedirectResponse
    {
        Gate::authorize('viewAny', MessageCure::class);
        $paroisseId = $this->paroisseId($request);

        $donnees = $request->validate(['decision' => ['required', 'in:accepter,refuser']]);

        abort_unless(Conversation::query()->where('paroisse_id', $paroisseId)->where('fidele_id', $fidele->id)->exists(), 404);

        $accepte = $donnees['decision'] === 'accepter';
        $messagerie->decider($paroisseId, $fidele->id, $accepte, $request->user());

        return back()->with('success', $accepte ? 'Demande acceptée : '.$fidele->name.' est prévenu et vous pouvez lui répondre.' : 'Demande refusée.');
    }

    public function destroy(Request $request, ConversationMessage $message, MessagerieService $messagerie): RedirectResponse
    {
        Gate::authorize('viewAny', MessageCure::class);

        abort_unless(
            $message->paroisse_id === $this->paroisseId($request)
            && $message->sens === ConversationMessage::SENS_CURE,
            403,
        );

        $messagerie->supprimer($message);

        return back()->with('success', 'Message supprimé.');
    }

    private function paroisseId(Request $request): int
    {
        $paroisseId = $request->user()->paroisse_id;
        abort_if($paroisseId === null, 403, 'La messagerie est réservée à l’équipe d’une paroisse.');

        return (int) $paroisseId;
    }
}
