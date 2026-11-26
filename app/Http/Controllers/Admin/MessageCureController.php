<?php

namespace App\Http\Controllers\Admin;

use App\Events\NotificationFideleCree;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RepondreMessageCureRequest;
use App\Jobs\SendUserPush;
use App\Models\MessageCure;
use App\Models\NotificationFidele;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class MessageCureController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', MessageCure::class);

        $statut = $request->string('statut')->toString();

        $messages = MessageCure::query()
            ->with('user:id,name')
            ->when($statut !== '', fn ($query) => $query->where('statut', $statut))
            ->orderByDesc('created_at')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (MessageCure $message): array => [
                'id' => $message->id,
                'message' => $message->message,
                'anonyme' => $message->anonyme,
                'auteur' => $message->anonyme ? 'Anonyme' : ($message->user?->name ?? 'Fidèle'),
                'peut_repondre' => ! $message->anonyme && $message->user_id !== null,
                'reponse' => $message->reponse,
                'repondu_le' => $message->repondu_le?->format('d/m/Y H:i'),
                'statut' => $message->statut,
                'date' => $message->created_at->format('d/m/Y H:i'),
            ]);

        return Inertia::render('Admin/MessageCure/Index', [
            'messages' => $messages,
            'statuts' => MessageCure::STATUTS,
            'filters' => ['statut' => $statut],
        ]);
    }

    public function marquerLu(MessageCure $messageCure): RedirectResponse
    {
        Gate::authorize('update', $messageCure);

        $messageCure->forceFill([
            'statut' => 'lu',
            'date_lecture' => Carbon::now('Africa/Porto-Novo'),
        ])->save();

        return back()->with('success', 'Message marqué comme lu.');
    }

    /**
     * Répond à un fidèle : la réponse apparaît dans son fil « Mes messages »,
     * avec une notification dans l'application et sur son téléphone.
     */
    public function repondre(RepondreMessageCureRequest $request, MessageCure $messageCure): RedirectResponse
    {
        Gate::authorize('update', $messageCure);

        if ($messageCure->anonyme || $messageCure->user_id === null) {
            return back()->with('error', 'Ce message est anonyme : il n\'est pas possible d\'y répondre.');
        }

        $messageCure->forceFill([
            'reponse' => $request->validated('reponse'),
            'repondu_le' => Carbon::now('Africa/Porto-Novo'),
            'statut' => 'traite',
            'date_lecture' => $messageCure->date_lecture ?? Carbon::now('Africa/Porto-Novo'),
        ])->save();

        $url = route('compte.messages');
        $notification = NotificationFidele::withoutEvents(fn () => NotificationFidele::create([
            'paroisse_id' => $messageCure->paroisse_id,
            'user_id' => $messageCure->user_id,
            'type' => 'message_cure_reponse',
            'titre' => 'Réponse du curé',
            'message' => Str::limit($request->validated('reponse'), 140),
            'donnees' => ['urls' => ['message' => $url]],
        ]));

        NotificationFideleCree::dispatch($notification);
        SendUserPush::dispatch(
            (int) $messageCure->user_id,
            'Réponse du curé',
            'Le curé a répondu à votre message.',
            $url,
            'message-cure-reponse-'.$messageCure->id
        );

        return back()->with('success', 'Votre réponse a été envoyée au fidèle.');
    }

    public function destroy(MessageCure $messageCure): RedirectResponse
    {
        Gate::authorize('delete', $messageCure);

        $messageCure->delete();

        return back()->with('success', 'Message supprimé.');
    }
}
