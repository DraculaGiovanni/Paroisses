<?php

namespace App\Http\Controllers\Public;

use App\Events\MessageCureEnvoye;
use App\Http\Controllers\Controller;
use App\Http\Requests\Public\StoreMessageCureRequest;
use App\Http\Resources\PublicParoisseResource;
use App\Jobs\SendNotificationPush;
use App\Models\MessageCure;
use App\Models\Paroisse;
use App\Models\User;
use App\Support\CureContact;
use App\Support\PublicFormToken;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class MessageCureController extends Controller
{
    public function create(Request $request, Paroisse $paroisse): Response
    {
        return Inertia::render('Public/MessageCure/Create', [
            'paroisse' => PublicParoisseResource::make($paroisse)->resolve($request),
            'form_token' => PublicFormToken::issue(),
            'cure_whatsapp_url' => CureContact::whatsappUrl($paroisse->id),
        ]);
    }

    public function store(StoreMessageCureRequest $request, Paroisse $paroisse): RedirectResponse
    {
        $anonyme = $request->boolean('anonyme');
        $destinataire = User::query()
            ->where('paroisse_id', $paroisse->id)
            ->where('role', 'admin')
            ->where('actif', true)
            ->first();

        // Un message anonyme ne conserve aucun identifiant de l'auteur :
        // aucun lien lisible ne permet de remonter au fidèle.
        $message = MessageCure::withoutEvents(fn () => MessageCure::create([
            'paroisse_id' => $paroisse->id,
            'user_id' => $anonyme ? null : $request->user()->id,
            'destinataire_id' => $destinataire?->id,
            'anonyme' => $anonyme,
            'message' => $request->validated('message'),
            'statut' => 'nouveau',
        ]));

        $this->suivreSiAucune($request, $paroisse);

        MessageCureEnvoye::dispatch($message);
        SendNotificationPush::dispatch(
            $paroisse->id,
            'Nouveau message au curé',
            'Un fidèle a écrit au curé.',
            route('admin.messages-cure.index'),
            'message-cure-'.$message->id
        );

        return back()->with('success', $anonyme
            ? 'Votre message anonyme a été transmis au curé.'
            : 'Votre message a été transmis au curé.');
    }

    /** Premier contact : la paroisse devient celle du tableau de bord du fidèle. */
    private function suivreSiAucune(Request $request, Paroisse $paroisse): void
    {
        if ($request->user()->paroisse_suivie_id === null && $request->user()->isFidele()) {
            $request->user()->forceFill(['paroisse_suivie_id' => $paroisse->id])->save();
        }
    }
}
