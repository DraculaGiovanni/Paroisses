<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTacheRequest;
use App\Models\Tache;
use App\Services\AgendaService;
use App\Services\RappelService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

/**
 * « Mon agenda » : calendrier personnel, tâches privées et rappels,
 * accessible à tous les profils connectés.
 */
class AgendaController extends Controller
{
    public function index(Request $request, AgendaService $agenda): Response
    {
        $vue = in_array($request->query('vue'), AgendaService::VUES, true) ? $request->query('vue') : 'mois';
        $date = $this->dateDemandee($request->query('date'));
        [$debut, $fin] = $agenda->plage($vue, $date);

        return Inertia::render('Agenda/Index', [
            'vue' => $vue,
            'date' => $date->toDateString(),
            'aujourdhui' => Carbon::now(Tache::TIMEZONE)->toDateString(),
            'debut' => $debut->toDateString(),
            'fin' => $fin->toDateString(),
            'evenements' => $agenda->evenements($request->user(), $debut, $fin),
            'options' => [
                'couleurs' => Tache::COULEURS,
                'recurrences' => Tache::RECURRENCES,
                'rappels' => Tache::RAPPELS_MINUTES,
            ],
        ]);
    }

    public function store(StoreTacheRequest $request, RappelService $rappels): RedirectResponse
    {
        $tache = Tache::create($request->validated() + ['user_id' => $request->user()->id]);
        $rappels->synchroniserTache($tache);

        return back()->with('success', 'Tâche ajoutée à votre agenda.');
    }

    public function update(StoreTacheRequest $request, Tache $tache, RappelService $rappels): RedirectResponse
    {
        Gate::authorize('update', $tache);

        $tache->update($request->validated());
        $rappels->synchroniserTache($tache);

        return back()->with('success', 'Tâche mise à jour.');
    }

    public function destroy(Tache $tache): RedirectResponse
    {
        Gate::authorize('delete', $tache);

        $tache->delete();

        return back()->with('success', 'Tâche supprimée.');
    }

    public function basculer(Request $request, Tache $tache, RappelService $rappels): RedirectResponse
    {
        Gate::authorize('update', $tache);

        $date = $this->dateDemandee($request->input('date', $tache->date->toDateString()))->toDateString();
        $faite = ! $tache->estFaitePour($date);

        $tache->definirFaite($date, $faite);
        $tache->rappels()
            ->whereNull('acquitte_le')
            ->whereDate('evenement_le', $date)
            ->update(['acquitte_le' => $rappels->maintenant()]);
        $rappels->synchroniserTache($tache);

        return back()->with('success', $faite ? 'Tâche terminée.' : 'Tâche remise à faire.');
    }

    private function dateDemandee(mixed $valeur): Carbon
    {
        try {
            if (is_string($valeur) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $valeur) === 1) {
                return Carbon::createFromFormat('!Y-m-d', $valeur, Tache::TIMEZONE);
            }
        } catch (Throwable) {
            // Date illisible : on retombe sur aujourd'hui.
        }

        return Carbon::now(Tache::TIMEZONE)->startOfDay();
    }
}
