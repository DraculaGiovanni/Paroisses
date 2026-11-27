<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Quete;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Registre des quêtes de la paroisse : saisie, totaux du mois et de l'année.
 */
class QueteController extends Controller
{
    public function index(Request $request): Response
    {
        $this->autoriser($request);

        $mois = $this->mois($request->string('mois')->toString());
        $debut = $mois->startOfMonth();
        $fin = $mois->endOfMonth();

        $quetes = Quete::query()
            ->whereBetween('date', [$debut->toDateString(), $fin->toDateString()])
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->get();

        return Inertia::render('Admin/Quetes/Index', [
            'quetes' => $quetes->map(fn (Quete $quete): array => [
                'id' => $quete->id,
                'date' => $quete->date->toDateString(),
                'type' => $quete->type,
                'type_label' => Quete::TYPES[$quete->type] ?? $quete->type,
                'libelle' => $quete->libelle,
                'montant' => $quete->montant,
                'note' => $quete->note,
            ])->values(),
            'types' => Quete::TYPES,
            'mois' => $mois->format('Y-m'),
            'mois_precedent' => $mois->subMonth()->format('Y-m'),
            'mois_suivant' => $mois->addMonth()->format('Y-m'),
            'total_mois' => (int) $quetes->sum('montant'),
            'total_annee' => (int) Quete::query()
                ->whereBetween('date', [$mois->startOfYear()->toDateString(), $mois->endOfYear()->toDateString()])
                ->sum('montant'),
            'par_type' => $quetes->groupBy('type')
                ->map(fn ($groupe, string $type): array => [
                    'type' => Quete::TYPES[$type] ?? $type,
                    'montant' => (int) $groupe->sum('montant'),
                ])
                ->values(),
            'aujourdhui' => CarbonImmutable::today('Africa/Porto-Novo')->toDateString(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->autoriser($request);

        Quete::create($this->valider($request) + ['saisi_par' => $request->user()->id]);

        return back()->with('success', 'Quête enregistrée.');
    }

    public function update(Request $request, Quete $quete): RedirectResponse
    {
        Gate::authorize('update', $quete);

        $quete->update($this->valider($request));

        return back()->with('success', 'Quête modifiée.');
    }

    public function destroy(Quete $quete): RedirectResponse
    {
        Gate::authorize('delete', $quete);

        $quete->delete();

        return back()->with('success', 'Quête supprimée.');
    }

    private function autoriser(Request $request): void
    {
        abort_unless($request->user()->paroisse_id !== null, 403);
        Gate::authorize('viewAny', Quete::class);
    }

    private function mois(string $valeur): CarbonImmutable
    {
        return preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $valeur) === 1
            ? CarbonImmutable::createFromFormat('!Y-m', $valeur, 'Africa/Porto-Novo')
            : CarbonImmutable::now('Africa/Porto-Novo')->startOfMonth();
    }

    /**
     * @return array{date: string, type: string, libelle: string, montant: int, note: ?string}
     */
    private function valider(Request $request): array
    {
        return $request->validate([
            'date' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.CarbonImmutable::today('Africa/Porto-Novo')->toDateString()],
            'type' => ['required', Rule::in(array_keys(Quete::TYPES))],
            'libelle' => ['required', 'string', 'max:120', 'not_regex:/<[^>]*>/'],
            'montant' => ['required', 'integer', 'min:1', 'max:1000000000'],
            'note' => ['nullable', 'string', 'max:255', 'not_regex:/<[^>]*>/'],
        ], [
            'date.before_or_equal' => 'La date d’une quête ne peut pas être dans le futur.',
            'montant.min' => 'Le montant doit être supérieur à 0.',
            'montant.integer' => 'Le montant doit être un nombre entier en FCFA.',
        ]);
    }
}
