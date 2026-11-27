<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Requests\Messagerie\StoreConversationMessageRequest;
use App\Models\Conversation;
use App\Models\ConversationMessage;
use App\Models\NotificationFidele;
use App\Models\Paroisse;
use App\Services\MessagerieService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Conversations du fidèle avec le curé de sa paroisse (celle qu'il suit, ou celle
 * d'une conversation déjà ouverte : le fidèle retrouve toujours les messages du curé).
 */
class MessageFideleController extends Controller
{
    public function index(Request $request, MessagerieService $messagerie): Response
    {
        $user = $request->user();
        $conversations = $this->conversations($user->id);
        $paroisse = $this->paroisseActive($request, $conversations);
        $messages = [];

        if ($paroisse !== null) {
            $messagerie->marquerLus($paroisse->id, $user->id, ConversationMessage::SENS_FIDELE);

            NotificationFidele::pourUtilisateur($user->id)
                ->nonLues()
                ->where('type', 'message_cure_reponse')
                ->where('paroisse_id', $paroisse->id)
                ->update(['read_at' => now()]);

            $messages = $messagerie->fil($paroisse->id, $user->id, ConversationMessage::SENS_FIDELE, $user->name);
        }

        $statut = $paroisse !== null ? $messagerie->statut($paroisse->id, $user->id) : null;

        return Inertia::render('Fidele/Messages', [
            'messages' => $messages,
            'statut' => $statut,
            'peut_ecrire' => $paroisse !== null && in_array($statut, [null, Conversation::ACCEPTEE], true),
            'paroisse_active' => $paroisse ? ['nom' => $paroisse->nom, 'slug' => $paroisse->slug] : null,
            'autres_conversations' => $conversations
                ->filter(fn (array $conversation): bool => $conversation['slug'] !== $paroisse?->slug)
                ->values()
                ->all(),
            'interlocuteur' => 'Le curé',
            'envoi_url' => $paroisse ? route('compte.messages.store', ['paroisse' => $paroisse->slug]) : null,
            'configuration' => [
                'taille_max_ko' => (int) config('messagerie.taille_max_ko'),
                'duree_max_vocal' => (int) config('messagerie.duree_max_vocal'),
                'actualisation' => (int) config('messagerie.actualisation'),
            ],
        ]);
    }

    public function store(StoreConversationMessageRequest $request, MessagerieService $messagerie): RedirectResponse
    {
        $user = $request->user();
        $paroisse = $this->paroisseActive($request, $this->conversations($user->id));

        if ($paroisse === null) {
            return back()->with('error', 'Choisissez d’abord votre paroisse pour écrire au curé.');
        }

        // Écrire à un curé qu'on ne suivait pas encore : cette paroisse devient la sienne.
        if ($user->paroisse_suivie_id === null) {
            $user->forceFill(['paroisse_suivie_id' => $paroisse->id])->save();
        }

        $messagerie->envoyer(
            $user,
            $paroisse->id,
            $user->id,
            ConversationMessage::SENS_FIDELE,
            $request->input('corps'),
            $request->file('fichier'),
            $request->boolean('vocal'),
            $request->integer('duree') ?: null,
            $request->integer('reponse_a_id') ?: null,
        );

        return back();
    }

    public function destroy(Request $request, ConversationMessage $message, MessagerieService $messagerie): RedirectResponse
    {
        abort_unless(
            $message->fidele_id === $request->user()->id && $message->sens === ConversationMessage::SENS_FIDELE,
            403,
        );

        $messagerie->supprimer($message);

        return back()->with('success', 'Message supprimé.');
    }

    /**
     * Les conversations du fidèle, la plus récente d'abord, avec leurs messages non lus.
     *
     * @return Collection<int, array{id: int, slug: string, nom: string, non_lus: int}>
     */
    private function conversations(int $fideleId)
    {
        $lignes = ConversationMessage::query()
            ->where('fidele_id', $fideleId)
            ->selectRaw("paroisse_id, max(id) as dernier_id, sum(case when sens = 'cure' and lu_le is null and supprime_le is null then 1 else 0 end) as non_lus")
            ->groupBy('paroisse_id')
            ->orderByDesc('dernier_id')
            ->get();

        $paroisses = Paroisse::query()->whereIn('id', $lignes->pluck('paroisse_id'))->get(['id', 'nom', 'slug'])->keyBy('id');

        return $lignes
            ->filter(fn ($ligne): bool => $paroisses->has($ligne->paroisse_id))
            ->map(fn ($ligne): array => [
                'id' => (int) $ligne->paroisse_id,
                'slug' => $paroisses[$ligne->paroisse_id]->slug,
                'nom' => $paroisses[$ligne->paroisse_id]->nom,
                'non_lus' => (int) $ligne->non_lus,
            ])
            ->values();
    }

    /**
     * Paroisse demandée (?paroisse=slug) si le fidèle y a une conversation ou la suit ;
     * sinon la paroisse suivie ; sinon la conversation la plus récente.
     *
     * @param  Collection<int, array{id: int, slug: string, nom: string, non_lus: int}>  $conversations
     */
    private function paroisseActive(Request $request, $conversations): ?Paroisse
    {
        $user = $request->user();
        $suivie = $user->paroisseSuivie;
        $demandee = $request->query('paroisse');

        if (is_string($demandee) && $demandee !== '') {
            $paroisse = Paroisse::query()->where('slug', $demandee)->first();

            // Une paroisse demandée explicitement (lien « Écrire au curé ») ouvre une nouvelle demande.
            if ($paroisse !== null) {
                return $paroisse;
            }
        }

        if ($suivie !== null) {
            return $suivie;
        }

        $derniere = $conversations->first();

        return $derniere !== null ? Paroisse::query()->find($derniere['id']) : null;
    }
}
