<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\MessageCure;
use App\Support\PublicFormToken;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class MessageFideleController extends Controller
{
    /**
     * Fil des messages écrits par le fidèle connecté, avec les réponses du curé.
     * Les messages anonymes n'ont aucun lien avec le compte : ils n'apparaissent pas ici.
     */
    public function index(Request $request): Response
    {
        $messages = MessageCure::query()
            ->withoutGlobalScope('paroisse')
            ->with('paroisse:id,nom,slug')
            ->where('user_id', $request->user()->id)
            ->orderByDesc('created_at')
            ->paginate(20)
            ->through(fn (MessageCure $message): array => [
                'id' => $message->id,
                'message' => $message->message,
                'date' => $message->created_at->format('d/m/Y H:i'),
                'reponse' => $message->reponse,
                'repondu_le' => $message->repondu_le?->format('d/m/Y H:i'),
                'paroisse' => $message->paroisse ? [
                    'nom' => $message->paroisse->nom,
                    'slug' => $message->paroisse->slug,
                ] : null,
            ]);

        $paroisse = $request->user()->paroisseSuivie;

        return Inertia::render('Fidele/Messages', [
            'messages' => $messages,
            'paroisse_suivie' => $paroisse ? ['nom' => $paroisse->nom, 'slug' => $paroisse->slug] : null,
            'form_token' => PublicFormToken::issue(),
        ]);
    }
}
