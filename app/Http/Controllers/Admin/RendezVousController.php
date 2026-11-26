<?php

namespace App\Http\Controllers\Admin;

use App\Actions\RendezVous\DeplacerRendezVous;
use App\Actions\RendezVous\ValiderRendezVous;
use App\Events\RendezVousAnnule;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RendezVous\DeplacerRendezVousRequest;
use App\Http\Requests\Admin\RendezVous\RefuserRendezVousRequest;
use App\Models\Creneau;
use App\Models\Horaire;
use App\Models\RendezVous;
use App\Models\User;
use App\Support\CreneauOccurrences;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class RendezVousController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', RendezVous::class);

        $statut = $request->string('statut')->toString();
        $date = $request->string('date')->toString();

        $demandes = RendezVous::query()
            ->with(['user:id,name', 'creneau:id,jour_semaine,date,heure_debut'])
            ->when($statut !== '', fn ($query) => $query->where('statut', $statut))
            ->when($date !== '', fn ($query) => $query->whereDate('date_rdv', $date))
            ->orderBy('date_rdv')
            ->orderBy('creneau_id')
            ->orderBy('created_at')
            ->limit(150)
            ->get();

        $groupes = $demandes
            ->groupBy(fn (RendezVous $rendezVous): string => ($rendezVous->creneau_id ?? '0').'|'.$rendezVous->date_rdv->toDateString())
            ->map(function ($groupe, string $cle): array {
                $premier = $groupe->first();

                return [
                    'cle' => $cle,
                    'date' => $premier->date_rdv->toDateString(),
                    'libelle' => $this->libelleCreneau($premier),
                    'demandes' => $groupe->map(fn (RendezVous $rendezVous): array => [
                        'id' => $rendezVous->id,
                        'demandeur' => $rendezVous->user?->name ?? 'Fidèle',
                        'motif' => $rendezVous->motif,
                        'statut' => $rendezVous->statut,
                        'statut_label' => RendezVous::STATUTS[$rendezVous->statut] ?? $rendezVous->statut,
                        'depose_le' => $rendezVous->created_at->format('d/m/Y H:i'),
                        'peut_valider' => $rendezVous->statut === 'en_attente',
                    ])->all(),
                ];
            })
            ->values()
            ->all();

        return Inertia::render('Admin/RendezVous/Index', [
            'groupes' => $groupes,
            'statuts' => RendezVous::STATUTS,
            'filters' => ['statut' => $statut, 'date' => $date],
            'occurrences' => array_values(array_filter(
                CreneauOccurrences::pourParoisse(
                    (int) $request->user()->paroisse_id,
                    Carbon::today('Africa/Porto-Novo'),
                    Carbon::today('Africa/Porto-Novo')->addDays(21)
                ),
                static fn (array $occurrence): bool => $occurrence['disponible']
            )),
        ]);
    }

    public function valider(RendezVous $rendezVous): RedirectResponse
    {
        Gate::authorize('update', $rendezVous);

        (new ValiderRendezVous)->execute($rendezVous, $this->admin());

        return back()->with('success', 'Rendez-vous validé. Les autres demandes sur ce créneau sont indisponibles.');
    }

    public function refuser(RefuserRendezVousRequest $request, RendezVous $rendezVous): RedirectResponse
    {
        if (! $rendezVous->peutPasserA('refuse')) {
            return back()->withErrors(['statut' => 'Cette demande ne peut plus être refusée.']);
        }

        $rendezVous->forceFill([
            'statut' => 'refuse',
            'motif_refus' => $request->validated('motif_refus'),
            'traitee_par' => $request->user()->id,
            'date_traitement' => Carbon::now('Africa/Porto-Novo'),
        ])->save();

        return back()->with('success', 'Demande refusée.');
    }

    public function annuler(RendezVous $rendezVous): RedirectResponse
    {
        Gate::authorize('update', $rendezVous);

        if (! $rendezVous->peutPasserA('annule')) {
            return back()->withErrors(['statut' => 'Ce rendez-vous ne peut plus être annulé.']);
        }

        $rendezVous->forceFill([
            'statut' => 'annule',
            'traitee_par' => $this->admin()->id,
            'date_traitement' => Carbon::now('Africa/Porto-Novo'),
        ])->save();

        RendezVousAnnule::dispatch($rendezVous);

        return back()->with('success', 'Rendez-vous annulé.');
    }

    public function deplacer(DeplacerRendezVousRequest $request, RendezVous $rendezVous): RedirectResponse
    {
        $date = $request->validated('date_rdv');

        if ($request->boolean('nouveau_creneau')) {
            // Aucun créneau libre : le curé fixe directement une nouvelle date et une plage horaire.
            $creneau = Creneau::create([
                'user_id' => $request->user()->id,
                'date' => $date,
                'jour_semaine' => null,
                'heure_debut' => $request->validated('heure_debut'),
                'heure_fin' => $request->validated('heure_fin'),
                'actif' => true,
            ]);
        } else {
            $creneau = Creneau::findOrFail($request->validated('creneau_id'));
        }

        (new DeplacerRendezVous)->execute(
            $rendezVous,
            $creneau,
            $request->validated('date_rdv'),
            $this->admin()
        );

        return back()->with('success', 'Rendez-vous déplacé.');
    }

    public function destroy(RendezVous $rendezVous): RedirectResponse
    {
        Gate::authorize('delete', $rendezVous);

        $rendezVous->delete();

        return back()->with('success', 'Rendez-vous supprimé.');
    }

    public function calendrier(Request $request): Response
    {
        Gate::authorize('viewAny', RendezVous::class);

        $vue = $request->string('vue')->toString();
        if (! in_array($vue, ['mois', 'semaine', 'jour'], true)) {
            $vue = 'mois';
        }

        $date = Carbon::parse($request->string('date')->toString(), 'Africa/Porto-Novo');
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $request->string('date')->toString())) {
            $date = Carbon::today('Africa/Porto-Novo');
        }

        [$debut, $fin] = match ($vue) {
            'semaine' => [$date->copy()->startOfWeek(), $date->copy()->endOfWeek()],
            'jour' => [$date->copy()->startOfDay(), $date->copy()->endOfDay()],
            default => [$date->copy()->startOfMonth(), $date->copy()->endOfMonth()],
        };

        $rendezVous = RendezVous::query()
            ->with('user:id,name')
            ->whereDate('date_rdv', '>=', $debut->toDateString())
            ->whereDate('date_rdv', '<=', $fin->toDateString())
            ->orderBy('date_rdv')
            ->orderBy('heure_debut')
            ->get()
            ->map(fn (RendezVous $rdv): array => [
                'id' => $rdv->id,
                'date' => $rdv->date_rdv->toDateString(),
                'heure' => $rdv->heure_debut,
                'statut' => $rdv->statut,
                'statut_label' => RendezVous::STATUTS[$rdv->statut] ?? $rdv->statut,
                'demandeur' => $rdv->user?->name ?? 'Fidèle',
                'motif' => $rdv->motif,
                'peut_annuler' => $rdv->peutPasserA('annule'),
            ])
            ->all();

        $occurrences = CreneauOccurrences::pourParoisse(
            (int) $request->user()->paroisse_id,
            Carbon::today('Africa/Porto-Novo'),
            Carbon::today('Africa/Porto-Novo')->addDays(21)
        );

        return Inertia::render('Admin/RendezVous/Calendrier', [
            'vue' => $vue,
            'date' => $date->toDateString(),
            'rendez_vous' => $rendezVous,
            'statuts' => RendezVous::STATUTS,
            'occurrences' => array_values(array_filter(
                $occurrences,
                static fn (array $occurrence): bool => $occurrence['disponible']
            )),
        ]);
    }

    private function admin(): User
    {
        return auth()->user();
    }

    private function libelleCreneau(RendezVous $rendezVous): string
    {
        $jour = $rendezVous->creneau?->jour_semaine;

        return ($jour !== null ? (Horaire::JOURS[$jour] ?? '') : $rendezVous->date_rdv->format('d/m/Y'))
            .' — '.$rendezVous->heure_debut;
    }
}
