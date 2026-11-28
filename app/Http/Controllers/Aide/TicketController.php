<?php

namespace App\Http\Controllers\Aide;

use App\Http\Controllers\Controller;
use App\Http\Requests\Aide\ReponseTicketRequest;
use App\Http\Requests\Aide\StoreTicketRequest;
use App\Models\TicketPieceJointe;
use App\Models\TicketSupport;
use App\Services\TicketsSupportService;
use App\Support\PreuvePaiement;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * « Contacter le support » : tout utilisateur connecté (fidèle, secrétariat, curé, super admin)
 * ouvre un ticket et suit les réponses ici. Il ne voit jamais les tickets des autres.
 */
class TicketController extends Controller
{
    public function index(Request $request): Response
    {
        $tickets = TicketSupport::query()
            ->where('user_id', $request->user()->id)
            ->orderByDesc('derniere_activite_le')
            ->paginate(15)
            ->through(fn (TicketSupport $ticket): array => [
                'id' => $ticket->id,
                'reference' => $ticket->reference,
                'sujet' => $ticket->sujet,
                'categorie' => config('support.categories')[$ticket->categorie] ?? $ticket->categorie,
                'statut' => $ticket->statut,
                'statut_label' => config('support.statuts')[$ticket->statut] ?? $ticket->statut,
                'reponse_non_lue' => $ticket->reponse_non_lue,
                'date' => $ticket->derniere_activite_le?->timezone('Africa/Porto-Novo')->format('d/m/Y H:i'),
            ]);

        return Inertia::render('Aide/Tickets/Index', ['tickets' => $tickets]);
    }

    public function create(Request $request, TicketsSupportService $service): Response
    {
        Gate::authorize('creer', TicketSupport::class);

        $page = $service->pageInterne($request->query('depuis'));

        return Inertia::render('Aide/Tickets/Create', [
            'categories' => config('support.categories'),
            'priorites' => config('support.priorites'),
            'depuis' => $page,
            'captures_max' => config('support.captures_max'),
            'whatsapp_url' => $this->lienWhatsApp($page),
        ]);
    }

    public function store(StoreTicketRequest $request, TicketsSupportService $service): RedirectResponse
    {
        $donnees = $request->safe()->only(['categorie', 'priorite', 'sujet', 'description']);

        $ticket = $service->creer(
            $request->user(),
            $donnees,
            $request->file('captures', []),
            $service->contexte($request->user(), $service->pageInterne($request->input('depuis')), $request->userAgent()),
        );

        return redirect()
            ->route('aide.tickets.show', $ticket)
            ->with('success', "Votre demande {$ticket->reference} est envoyée. Nous vous répondons ici.");
    }

    public function show(Request $request, TicketSupport $ticket): Response
    {
        Gate::authorize('voir', $ticket);

        if ($ticket->reponse_non_lue) {
            $ticket->forceFill(['reponse_non_lue' => false])->saveQuietly();
        }

        $messages = $ticket->messages()
            ->where('interne', false)
            ->with(['piecesJointes:id,ticket_message_id,nom', 'auteurUtilisateur:id,name'])
            ->orderBy('id')
            ->get();

        return Inertia::render('Aide/Tickets/Show', [
            'ticket' => [
                'id' => $ticket->id,
                'reference' => $ticket->reference,
                'sujet' => $ticket->sujet,
                'description' => $ticket->description,
                'categorie' => config('support.categories')[$ticket->categorie] ?? $ticket->categorie,
                'statut' => $ticket->statut,
                'statut_label' => config('support.statuts')[$ticket->statut] ?? $ticket->statut,
                'date' => $ticket->created_at->timezone('Africa/Porto-Novo')->format('d/m/Y H:i'),
                'peut_repondre' => $request->user()->can('repondreEnTantQueDemandeur', $ticket),
                'pieces_jointes' => $ticket->piecesJointes()->whereNull('ticket_message_id')->get(['id', 'nom'])
                    ->map(fn (TicketPieceJointe $piece): array => ['id' => $piece->id, 'nom' => $piece->nom, 'url' => route('aide.tickets.piece', [$ticket, $piece])])->all(),
            ],
            'messages' => $messages->map(fn ($message): array => [
                'id' => $message->id,
                'auteur' => $message->auteur,
                'nom' => $message->auteur === 'support' ? 'Le support' : 'Vous',
                'message' => $message->message,
                'date' => $message->created_at->timezone('Africa/Porto-Novo')->format('d/m/Y H:i'),
                'pieces_jointes' => $message->piecesJointes->map(fn (TicketPieceJointe $piece): array => ['id' => $piece->id, 'nom' => $piece->nom, 'url' => route('aide.tickets.piece', [$ticket, $piece])])->all(),
            ])->all(),
        ]);
    }

    public function repondre(ReponseTicketRequest $request, TicketSupport $ticket, TicketsSupportService $service): RedirectResponse
    {
        Gate::authorize('repondreEnTantQueDemandeur', $ticket);

        $service->repondre($ticket, $request->user(), $request->validated('message'), $request->file('captures', []));

        return back()->with('success', 'Votre message est envoyé.');
    }

    public function fermer(Request $request, TicketSupport $ticket): RedirectResponse
    {
        Gate::authorize('repondreEnTantQueDemandeur', $ticket);

        $ticket->forceFill(['statut' => 'ferme', 'resolu_le' => now(), 'derniere_activite_le' => now()])->save();

        return back()->with('success', 'Demande fermée. Merci de nous avoir écrit.');
    }

    public function piece(TicketSupport $ticket, TicketPieceJointe $piece): HttpResponse
    {
        Gate::authorize('voir', $ticket);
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

    private function lienWhatsApp(?string $page): ?string
    {
        $numero = preg_replace('/\D/', '', (string) config('support.whatsapp'));

        if ($numero === '' || $numero === null) {
            return null;
        }

        $texte = 'Bonjour, j’ai besoin d’aide'.($page ? " (page {$page})" : '').'.';

        return "https://wa.me/{$numero}?text=".rawurlencode($texte);
    }
}
