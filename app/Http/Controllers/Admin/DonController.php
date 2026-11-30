<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CauseDon;
use App\Models\Don;
use App\Models\MoyenPaiement;
use App\Support\PreuvePaiement;
use App\Support\SmsMobileMoney;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Causes de dons créées par la paroisse, et suivi des dons reçus.
 */
class DonController extends Controller
{
    public function index(Request $request): Response
    {
        $this->autoriser($request);

        $statut = $request->string('statut')->toString();
        $cause = $request->integer('cause');

        $moyens = MoyenPaiement::query()->get(['id', 'paroisse_id', 'numero', 'titulaire']);

        $dons = Don::query()
            ->with('cause:id,titre')
            ->when(array_key_exists($statut, Don::STATUTS), fn ($query) => $query->where('statut', $statut))
            ->when($cause > 0, fn ($query) => $query->where('cause_don_id', $cause))
            ->orderByDesc('created_at')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (Don $don): array => [
                'sms' => $don->sms_paiement,
                'verification_sms' => $don->sms_paiement !== null
                    ? SmsMobileMoney::verifier($don->sms_paiement, $don->montant, $moyens, $don->reference_paiement, $don->created_at ?? now())
                    : null,
                'id' => $don->id,
                'cause' => $don->cause?->titre,
                'montant' => $don->montant,
                'donateur' => $don->anonyme ? Don::NOM_ANONYME : ($don->nom_donateur ?: 'Non précisé'),
                'anonyme' => $don->anonyme,
                'moyen' => MoyenPaiement::TYPES[$don->moyen_paiement] ?? null,
                'a_preuve' => $don->preuve_chemin !== null,
                'reference' => $don->reference_paiement,
                'numero_payeur' => $don->numero_payeur,
                'statut' => $don->statut,
                'statut_label' => Don::STATUTS[$don->statut] ?? $don->statut,
                'motif_refus' => $don->motif_refus,
                'created_at' => $don->created_at?->toIso8601String(),
            ]);

        $causes = CauseDon::query()
            ->withSum(['dons as total_confirme' => fn ($query) => $query->where('statut', 'confirme')], 'montant')
            ->withCount(['dons as en_attente' => fn ($query) => $query->where('statut', 'en_attente')])
            ->orderByDesc('actif')
            ->orderBy('titre')
            ->get()
            ->map(fn (CauseDon $cause): array => [
                'id' => $cause->id,
                'titre' => $cause->titre,
                'description' => $cause->description,
                'objectif' => $cause->objectif,
                'actif' => $cause->actif,
                'total_confirme' => (int) $cause->total_confirme,
                'en_attente' => (int) $cause->en_attente,
            ]);

        return Inertia::render('Admin/Dons/Index', [
            'causes' => $causes,
            'dons' => $dons,
            'filtres' => ['statut' => $statut, 'cause' => $cause > 0 ? $cause : ''],
            'statuts' => Don::STATUTS,
            'total_confirme' => (int) Don::query()->where('statut', 'confirme')->sum('montant'),
        ]);
    }

    public function storeCause(Request $request): RedirectResponse
    {
        $this->autoriser($request);

        CauseDon::create($this->validerCause($request));

        return back()->with('success', 'Cause ajoutée.');
    }

    public function updateCause(Request $request, CauseDon $cause): RedirectResponse
    {
        Gate::authorize('update', $cause);

        $cause->update($this->validerCause($request));

        return back()->with('success', 'Cause mise à jour.');
    }

    public function destroyCause(CauseDon $cause): RedirectResponse
    {
        Gate::authorize('delete', $cause);

        if ($cause->dons()->exists()) {
            throw ValidationException::withMessages([
                'cause' => 'Cette cause a déjà reçu des dons : désactivez-la plutôt que de la supprimer.',
            ]);
        }

        $cause->delete();

        return back()->with('success', 'Cause supprimée.');
    }

    public function decision(Request $request, Don $don): RedirectResponse
    {
        Gate::authorize('update', $don);

        $donnees = $request->validate([
            'decision' => ['required', Rule::in(['confirmer', 'refuser'])],
            'motif_refus' => ['nullable', 'required_if:decision,refuser', 'string', 'max:200'],
            'releve_verifie' => $request->input('decision') === 'confirmer' ? ['required', 'accepted'] : ['nullable'],
        ], [
            'motif_refus.required_if' => 'Indiquez le motif du refus.',
            'releve_verifie.required' => 'Confirmez que vous avez retrouvé cette transaction sur le relevé de la paroisse.',
            'releve_verifie.accepted' => 'Confirmez que vous avez retrouvé cette transaction sur le relevé de la paroisse.',
        ]);

        $confirme = $donnees['decision'] === 'confirmer';

        $don->update([
            'statut' => $confirme ? 'confirme' : 'refuse',
            'motif_refus' => $confirme ? null : $donnees['motif_refus'],
            'verifie_le' => now(),
            'verifie_par' => $request->user()->id,
        ]);

        return back()->with('success', $confirme ? 'Don confirmé.' : 'Don refusé.');
    }

    public function preuve(Don $don): HttpResponse
    {
        Gate::authorize('view', $don);

        $preuve = PreuvePaiement::lire($don->preuve_chemin);
        abort_if($preuve === null, 404);

        return response($preuve['contenu'], 200, [
            'Content-Type' => $preuve['mime'],
            'Content-Disposition' => 'inline',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function autoriser(Request $request): void
    {
        abort_unless($request->user()->paroisse_id !== null, 403);
        Gate::authorize('viewAny', Don::class);
    }

    /**
     * @return array{titre: string, description: ?string, objectif: ?int, actif: bool}
     */
    private function validerCause(Request $request): array
    {
        $donnees = $request->validate([
            'titre' => ['required', 'string', 'max:120', 'not_regex:/<[^>]*>/'],
            'description' => ['nullable', 'string', 'max:1000', 'not_regex:/<[^>]*>/'],
            'objectif' => ['nullable', 'integer', 'min:1', 'max:1000000000'],
            'actif' => ['sometimes', 'boolean'],
        ]);

        $donnees['actif'] = (bool) ($donnees['actif'] ?? true);

        return $donnees;
    }
}
