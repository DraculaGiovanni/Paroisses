<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Requests\Public\StoreDemandeSacrementRequest;
use App\Http\Resources\PublicParoisseResource;
use App\Jobs\SendNotificationPush;
use App\Models\DemandeSacrement;
use App\Models\Paroisse;
use App\Support\PublicFormToken;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Demande d'un sacrement : formulaire public, traité ensuite par l'équipe de la paroisse.
 */
class SacrementController extends Controller
{
    public function show(Request $request, Paroisse $paroisse): Response
    {
        return Inertia::render('Public/Sacrements/Nouvelle', [
            'paroisse' => PublicParoisseResource::make($paroisse)->resolve($request),
            'types' => DemandeSacrement::TYPES,
            'type_choisi' => array_key_exists($request->string('type')->toString(), DemandeSacrement::TYPES) ? $request->string('type')->toString() : null,
            'date_min' => CarbonImmutable::today('Africa/Porto-Novo')->toDateString(),
            'form_token' => PublicFormToken::issue(),
            'merci' => (bool) $request->session()->get('sacrement_demande', false),
        ]);
    }

    public function store(StoreDemandeSacrementRequest $request, Paroisse $paroisse): RedirectResponse
    {
        $donnees = $request->validated();

        // La personne peut être connectée sans paroisse : la paroisse est fournie explicitement.
        $demande = DemandeSacrement::withoutEvents(fn () => DemandeSacrement::create([
            'paroisse_id' => $paroisse->id,
            'type' => $donnees['type'],
            'nom_demandeur' => $donnees['nom_demandeur'],
            'telephone' => $donnees['telephone'],
            'nom_concerne' => $donnees['nom_concerne'] ?? null,
            'date_souhaitee' => $donnees['date_souhaitee'] ?? null,
            'message' => $donnees['message'] ?? null,
            'statut' => 'recue',
        ]));

        SendNotificationPush::dispatch(
            $paroisse->id,
            'Nouvelle demande de sacrement',
            'Une demande vient d’être envoyée.',
            route('admin.sacrements.index'),
            'sacrement-'.$demande->id
        );

        return redirect()
            ->route('paroisse.sacrements.index', $paroisse)
            ->with('success', 'Votre demande a bien été envoyée. La paroisse vous contactera.')
            ->with('sacrement_demande', true);
    }
}
