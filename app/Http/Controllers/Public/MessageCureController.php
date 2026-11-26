<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Requests\Public\StoreMessageCureRequest;
use App\Http\Resources\PublicParoisseResource;
use App\Models\ConversationMessage;
use App\Models\Paroisse;
use App\Services\MessagerieService;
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

    /**
     * Premier message : il ouvre la conversation du fidèle avec le curé de la paroisse.
     * Les messages anonymes n'existent plus : les retours anonymes passent par les avis.
     */
    public function store(StoreMessageCureRequest $request, Paroisse $paroisse): RedirectResponse
    {
        abort_unless($request->user()->isFidele(), 403);

        if ($request->user()->paroisse_suivie_id === null) {
            $request->user()->forceFill(['paroisse_suivie_id' => $paroisse->id])->save();
        }

        app(MessagerieService::class)->envoyer(
            $request->user(),
            $paroisse->id,
            $request->user()->id,
            ConversationMessage::SENS_FIDELE,
            $request->validated('message'),
        );

        return redirect()->route('compte.messages', ['paroisse' => $paroisse->slug])
            ->with('success', 'Votre message a été transmis au curé.');
    }
}
