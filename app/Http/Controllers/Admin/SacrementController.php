<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DemandeSacrement;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Suivi des demandes de sacrements reçues par la paroisse.
 */
class SacrementController extends Controller
{
    public function index(Request $request): Response
    {
        $this->autoriser($request);

        $statut = $request->string('statut')->toString();
        $type = $request->string('type')->toString();

        $demandes = DemandeSacrement::query()
            ->when(array_key_exists($statut, DemandeSacrement::STATUTS), fn ($requete) => $requete->where('statut', $statut))
            ->when(array_key_exists($type, DemandeSacrement::TYPES), fn ($requete) => $requete->where('type', $type))
            ->orderByRaw("case statut when 'recue' then 0 when 'en_preparation' then 1 when 'programmee' then 2 else 3 end")
            ->orderByDesc('created_at')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (DemandeSacrement $demande): array => [
                'id' => $demande->id,
                'type' => $demande->type,
                'type_label' => DemandeSacrement::TYPES[$demande->type] ?? $demande->type,
                'nom_demandeur' => $demande->nom_demandeur,
                'telephone' => $demande->telephone,
                'nom_concerne' => $demande->nom_concerne,
                'date_souhaitee' => $demande->date_souhaitee?->toDateString(),
                'message' => $demande->message,
                'statut' => $demande->statut,
                'statut_label' => DemandeSacrement::STATUTS[$demande->statut] ?? $demande->statut,
                'date_programmee' => $demande->date_programmee?->toDateString(),
                'motif_refus' => $demande->motif_refus,
                'recue_le' => $demande->created_at?->toIso8601String(),
            ]);

        return Inertia::render('Admin/Sacrements/Index', [
            'demandes' => $demandes,
            'types' => DemandeSacrement::TYPES,
            'statuts' => DemandeSacrement::STATUTS,
            'filtres' => ['statut' => $statut, 'type' => $type],
            'nouvelles' => DemandeSacrement::query()->where('statut', 'recue')->count(),
            'aujourdhui' => CarbonImmutable::today('Africa/Porto-Novo')->toDateString(),
        ]);
    }

    public function update(Request $request, DemandeSacrement $demande): RedirectResponse
    {
        Gate::authorize('update', $demande);

        $programmee = $request->input('statut') === 'programmee';
        $refusee = $request->input('statut') === 'refusee';

        $donnees = $request->validate([
            'statut' => ['required', Rule::in(array_keys(DemandeSacrement::STATUTS))],
            'date_programmee' => [Rule::requiredIf($programmee), 'nullable', 'date_format:Y-m-d'],
            'motif_refus' => [Rule::requiredIf($refusee), 'nullable', 'string', 'max:200'],
        ], [
            'date_programmee.required' => 'Indiquez la date de la célébration.',
            'motif_refus.required' => 'Indiquez le motif du refus.',
        ]);

        $demande->update([
            'statut' => $donnees['statut'],
            'date_programmee' => $programmee || $donnees['statut'] === 'celebree' ? ($donnees['date_programmee'] ?? $demande->date_programmee) : null,
            'motif_refus' => $refusee ? $donnees['motif_refus'] : null,
            'traitee_par' => $request->user()->id,
        ]);

        return back()->with('success', 'Demande mise à jour.');
    }

    private function autoriser(Request $request): void
    {
        abort_unless($request->user()->paroisse_id !== null, 403);
        Gate::authorize('viewAny', DemandeSacrement::class);
    }
}
