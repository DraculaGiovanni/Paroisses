<?php

namespace App\Http\Controllers\Support;

use App\Http\Controllers\Controller;
use App\Http\Requests\Aide\ReponseTicketRequest;
use App\Models\TicketPieceJointe;
use App\Models\TicketSupport;
use App\Services\AuditSupport;
use App\Services\TicketsSupportService;
use App\Support\PreuvePaiement;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Console des tickets pour le support : file d'attente, réponses, notes internes, statuts.
 */
class TicketController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('gerer', TicketSupport::class);

        $statut = $request->string('statut')->toString();
        $categorie = $request->string('categorie')->toString();
        $recherche = trim($request->string('q')->toString());

        $tickets = TicketSupport::query()
            ->with(['demandeur:id,name', 'paroisse:id,nom'])
            ->when($statut === 'actifs' || $statut === '', fn ($query) => $query->whereNotIn('statut', ['resolu', 'ferme']))
            ->when(array_key_exists($statut, config('support.statuts')), fn ($query) => $query->where('statut', $statut))
            ->when(array_key_exists($categorie, config('support.categories')), fn ($query) => $query->where('categorie', $categorie))
            ->when($recherche !== '', fn ($query) => $query->where(fn ($sous) => $sous
                ->where('reference', 'like', '%'.addcslashes($recherche, '%_\\').'%')
                ->orWhere('sujet', 'like', '%'.addcslashes($recherche, '%_\\').'%')))
            ->orderByRaw("case priorite when 'haute' then 0 when 'normale' then 1 else 2 end")
            ->orderBy('derniere_activite_le')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (TicketSupport $ticket): array => [
                'id' => $ticket->id,
                'reference' => $ticket->reference,
                'sujet' => $ticket->sujet,
                'demandeur' => $ticket->demandeur?->name,
                'role' => $ticket->role_demandeur,
                'paroisse' => $ticket->paroisse?->nom,
                'categorie' => config('support.categories')[$ticket->categorie] ?? $ticket->categorie,
                'priorite' => $ticket->priorite,
                'priorite_label' => config('support.priorites')[$ticket->priorite] ?? $ticket->priorite,
                'statut' => $ticket->statut,
                'statut_label' => config('support.statuts')[$ticket->statut] ?? $ticket->statut,
                'date' => $ticket->derniere_activite_le?->timezone('Africa/Porto-Novo')->format('d/m/Y H:i'),
            ]);

        return Inertia::render('Support/Tickets/Index', [
            'tickets' => $tickets,
            'filtres' => ['statut' => $statut === '' ? 'actifs' : $statut, 'categorie' => $categorie, 'q' => $recherche],
            'statuts' => config('support.statuts'),
            'categories' => config('support.categories'),
        ]);
    }

    public function show(Request $request, TicketSupport $ticket): Response
    {
        Gate::authorize('gerer', TicketSupport::class);

        $ticket->load(['demandeur:id,name,role', 'paroisse:id,nom', 'assigne:id,name']);

        $lien = fn (TicketPieceJointe $piece): array => ['id' => $piece->id, 'nom' => $piece->nom, 'url' => route('support.tickets.piece', [$ticket, $piece])];

        return Inertia::render('Support/Tickets/Show', [
            'ticket' => [
                'id' => $ticket->id,
                'reference' => $ticket->reference,
                'sujet' => $ticket->sujet,
                'description' => $ticket->description,
                'categorie' => config('support.categories')[$ticket->categorie] ?? $ticket->categorie,
                'priorite' => $ticket->priorite,
                'statut' => $ticket->statut,
                'demandeur' => $ticket->demandeur?->name,
                'role' => $ticket->role_demandeur,
                'paroisse' => $ticket->paroisse?->nom,
                'assigne' => $ticket->assigne?->name,
                'assigne_a_moi' => $ticket->assigne_a === $request->user()->id,
                'contexte' => $ticket->contexte,
                'date' => $ticket->created_at->timezone('Africa/Porto-Novo')->format('d/m/Y H:i'),
                'pieces_jointes' => $ticket->piecesJointes()->whereNull('ticket_message_id')->get(['id', 'nom'])->map($lien)->all(),
            ],
            'messages' => $ticket->messages()->with('piecesJointes:id,ticket_message_id,nom')->orderBy('id')->get()
                ->map(fn ($message): array => [
                    'id' => $message->id,
                    'auteur' => $message->auteur,
                    'interne' => $message->interne,
                    'message' => $message->message,
                    'date' => $message->created_at->timezone('Africa/Porto-Novo')->format('d/m/Y H:i'),
                    'pieces_jointes' => $message->piecesJointes->map($lien)->all(),
                ])->all(),
            'statuts' => config('support.statuts'),
            'priorites' => config('support.priorites'),
        ]);
    }

    public function repondre(ReponseTicketRequest $request, TicketSupport $ticket, TicketsSupportService $service, AuditSupport $audit): RedirectResponse
    {
        Gate::authorize('gerer', TicketSupport::class);

        $interne = $request->boolean('interne');
        $service->repondre($ticket, $request->user(), $request->validated('message'), $request->file('captures', []), $interne);

        $audit->enregistrer($interne ? 'ticket.note_interne' : 'ticket.reponse', $ticket);

        return back()->with('success', $interne ? 'Note interne ajoutée.' : 'Réponse envoyée au demandeur.');
    }

    public function update(Request $request, TicketSupport $ticket, AuditSupport $audit): RedirectResponse
    {
        Gate::authorize('gerer', TicketSupport::class);

        $donnees = $request->validate([
            'statut' => ['required', Rule::in(array_keys(config('support.statuts')))],
            'priorite' => ['required', Rule::in(array_keys(config('support.priorites')))],
            'prendre' => ['sometimes', 'boolean'],
        ]);

        $avant = $ticket->only(['statut', 'priorite', 'assigne_a']);

        $ticket->forceFill([
            'statut' => $donnees['statut'],
            'priorite' => $donnees['priorite'],
            'assigne_a' => $request->boolean('prendre') ? $request->user()->id : $ticket->assigne_a,
            'resolu_le' => in_array($donnees['statut'], ['resolu', 'ferme'], true) ? ($ticket->resolu_le ?? now()) : null,
            'derniere_activite_le' => now(),
            'reponse_non_lue' => $ticket->reponse_non_lue || $avant['statut'] !== $donnees['statut'],
        ])->save();

        $audit->enregistrer('ticket.modifie', $ticket, $avant, $ticket->only(['statut', 'priorite', 'assigne_a']));

        return back()->with('success', 'Ticket mis à jour.');
    }

    public function piece(TicketSupport $ticket, TicketPieceJointe $piece): HttpResponse
    {
        Gate::authorize('gerer', TicketSupport::class);
        abort_unless($piece->ticket_id === $ticket->id, 404);

        $fichier = PreuvePaiement::lire($piece->chemin);
        abort_if($fichier === null, 404);

        return response($fichier['contenu'], 200, [
            'Content-Type' => $fichier['mime'],
            'Content-Disposition' => 'inline',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
