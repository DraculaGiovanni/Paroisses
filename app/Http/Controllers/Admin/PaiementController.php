<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\IntentionMesse;
use App\Models\MoyenPaiement;
use App\Models\TarifIntention;
use App\Models\TypeMesse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Tarifs des demandes de messe et moyens de paiement de la paroisse
 * (numéros Mobile Money, compte bancaire).
 */
class PaiementController extends Controller
{
    public function index(Request $request): Response
    {
        $this->autoriser($request);

        $paroisseId = (int) $request->user()->paroisse_id;
        $tarifs = TarifIntention::query()->pluck('montant', 'type');

        $types = collect(IntentionMesse::TYPES + TypeMesse::optionsPourParoisse($paroisseId))
            ->map(fn (string $label, string|int $cle): array => [
                'cle' => (string) $cle,
                'label' => $label,
                'montant' => $tarifs[(string) $cle] ?? null,
            ])
            ->values()
            ->all();

        return Inertia::render('Admin/Paiements/Index', [
            'types' => $types,
            'moyens' => MoyenPaiement::query()->orderBy('ordre')->orderBy('id')->get(),
            'types_moyens' => MoyenPaiement::TYPES,
        ]);
    }

    public function updateTarifs(Request $request): RedirectResponse
    {
        $this->autoriser($request);

        $autorises = array_map('strval', array_keys(
            IntentionMesse::TYPES + TypeMesse::optionsPourParoisse((int) $request->user()->paroisse_id)
        ));

        $donnees = $request->validate([
            'tarifs' => ['required', 'array'],
            'tarifs.*' => ['nullable', 'integer', 'min:0', 'max:10000000'],
        ], [
            'tarifs.*.integer' => 'Le tarif doit être un nombre entier en FCFA.',
            'tarifs.*.min' => 'Le tarif ne peut pas être négatif.',
        ]);

        foreach ($donnees['tarifs'] as $type => $montant) {
            if (! in_array((string) $type, $autorises, true)) {
                continue;
            }

            if ($montant === null || (int) $montant === 0) {
                TarifIntention::query()->where('type', (string) $type)->delete();

                continue;
            }

            TarifIntention::query()->updateOrCreate(['type' => (string) $type], ['montant' => (int) $montant]);
        }

        return back()->with('success', 'Tarifs enregistrés.');
    }

    public function storeMoyen(Request $request): RedirectResponse
    {
        $this->autoriser($request);

        MoyenPaiement::create($this->validerMoyen($request) + [
            'ordre' => (int) MoyenPaiement::query()->max('ordre') + 1,
        ]);

        return back()->with('success', 'Moyen de paiement ajouté.');
    }

    public function updateMoyen(Request $request, MoyenPaiement $moyen): RedirectResponse
    {
        $this->autoriser($request);

        $moyen->update($this->validerMoyen($request));

        return back()->with('success', 'Moyen de paiement mis à jour.');
    }

    public function destroyMoyen(Request $request, MoyenPaiement $moyen): RedirectResponse
    {
        $this->autoriser($request);

        $moyen->delete();

        return back()->with('success', 'Moyen de paiement supprimé.');
    }

    private function autoriser(Request $request): void
    {
        abort_unless($request->user()->paroisse_id !== null, 403);
        Gate::authorize('viewAny', IntentionMesse::class);
    }

    /**
     * @return array{type: string, titulaire: string, numero: string, note: ?string, actif: bool}
     */
    private function validerMoyen(Request $request): array
    {
        $donnees = $request->validate([
            'type' => ['required', Rule::in(array_keys(MoyenPaiement::TYPES))],
            'titulaire' => ['required', 'string', 'max:100', 'not_regex:/<[^>]*>/'],
            'numero' => ['required', 'string', 'max:60', 'not_regex:/<[^>]*>/'],
            'note' => ['nullable', 'string', 'max:150', 'not_regex:/<[^>]*>/'],
            'actif' => ['sometimes', 'boolean'],
        ]);

        $donnees['actif'] = (bool) ($donnees['actif'] ?? true);

        return $donnees;
    }
}
