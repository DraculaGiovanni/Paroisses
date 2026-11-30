<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Requests\Public\StoreDonRequest;
use App\Http\Resources\PublicParoisseResource;
use App\Jobs\SendNotificationPush;
use App\Models\CauseDon;
use App\Models\Don;
use App\Models\MoyenPaiement;
use App\Models\Paroisse;
use App\Support\PreuvePaiement;
use App\Support\PublicFormToken;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Dons : le donateur choisit une cause ouverte par la paroisse, paie par Mobile Money
 * ou virement, et peut joindre sa capture d'écran. Il peut rester anonyme.
 */
class DonController extends Controller
{
    public function show(Request $request, Paroisse $paroisse): Response
    {
        $causes = CauseDon::query()
            ->withoutGlobalScope('paroisse')
            ->where('paroisse_id', $paroisse->id)
            ->where('actif', true)
            ->withSum(['dons as total_confirme' => fn ($query) => $query->where('statut', 'confirme')], 'montant')
            ->orderBy('titre')
            ->get()
            ->map(fn (CauseDon $cause): array => [
                'id' => $cause->id,
                'titre' => $cause->titre,
                'description' => $cause->description,
                'objectif' => $cause->objectif,
                'total_confirme' => (int) $cause->total_confirme,
            ])
            ->all();

        return Inertia::render('Public/Dons/Index', [
            'paroisse' => PublicParoisseResource::make($paroisse)->resolve($request),
            'causes' => $causes,
            'moyens' => MoyenPaiement::publicsPourParoisse($paroisse->id),
            'types_moyens' => MoyenPaiement::TYPES,
            'cause_choisie' => $request->integer('cause') ?: null,
            'form_token' => PublicFormToken::issue(),
            'merci' => (bool) $request->session()->get('don_enregistre', false),
        ]);
    }

    public function store(StoreDonRequest $request, Paroisse $paroisse): RedirectResponse
    {
        $donnees = $request->validated();
        $anonyme = (bool) ($donnees['anonyme'] ?? false);

        $chemin = PreuvePaiement::enregistrer($request->file('preuve'), $paroisse->id, 'dons');

        // Le donateur peut être connecté sans paroisse : la paroisse est fournie explicitement.
        $don = Don::withoutEvents(fn () => Don::create([
            'paroisse_id' => $paroisse->id,
            'user_id' => $request->user()?->id,
            'cause_don_id' => $donnees['cause_don_id'],
            'montant' => $donnees['montant'],
            'anonyme' => $anonyme,
            'nom_donateur' => $anonyme ? null : ($donnees['nom_donateur'] ?? null),
            'moyen_paiement' => $donnees['moyen_paiement'],
            'preuve_chemin' => $chemin,
            'reference_paiement' => PreuvePaiement::normaliserReference($donnees['reference_paiement']),
            'numero_payeur' => $donnees['numero_payeur'] ?? null,
            'sms_paiement' => $donnees['sms_paiement'] ?? null,
            'preuve_hash' => PreuvePaiement::empreinte($request->file('preuve')),
            'statut' => 'en_attente',
        ]));

        SendNotificationPush::dispatch(
            $paroisse->id,
            'Nouveau don',
            'Un don avec preuve de paiement est à vérifier.',
            route('admin.dons.index'),
            'don-'.$don->id
        );

        return redirect()
            ->route('paroisse.dons.index', $paroisse)
            ->with('success', 'Merci pour votre don ! Il sera confirmé après vérification du paiement.')
            ->with('don_enregistre', true);
    }
}
