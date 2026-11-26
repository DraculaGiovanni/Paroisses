<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Creneau\StoreCreneauRequest;
use App\Http\Requests\Admin\Creneau\StoreIndisponibiliteRequest;
use App\Http\Requests\Admin\Creneau\UpdateCreneauRequest;
use App\Models\Creneau;
use App\Models\Horaire;
use App\Models\Indisponibilite;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class CreneauController extends Controller
{
    public function index(): Response
    {
        Gate::authorize('viewAny', Creneau::class);

        return Inertia::render('Admin/Creneaux/Index', [
            'creneaux' => Creneau::orderBy('jour_semaine')->orderBy('heure_debut')->get(),
            'indisponibilites' => Indisponibilite::orderBy('date')->get(),
            'jours' => Horaire::JOURS,
        ]);
    }

    public function store(StoreCreneauRequest $request): RedirectResponse
    {
        Gate::authorize('create', Creneau::class);

        $data = $request->validated();
        $data['user_id'] = $request->user()->id;
        $data['actif'] = (bool) ($data['actif'] ?? true);

        Creneau::create($data);

        return back()->with('success', 'Créneau ajouté.');
    }

    public function update(UpdateCreneauRequest $request, Creneau $creneau): RedirectResponse
    {
        Gate::authorize('update', $creneau);

        $creneau->update($request->validated());

        return back()->with('success', 'Créneau mis à jour.');
    }

    public function destroy(Creneau $creneau): RedirectResponse
    {
        Gate::authorize('delete', $creneau);

        $creneau->delete();

        return back()->with('success', 'Créneau supprimé.');
    }

    public function storeIndisponibilite(StoreIndisponibiliteRequest $request): RedirectResponse
    {
        Gate::authorize('create', Indisponibilite::class);

        $data = $request->validated();
        $data['user_id'] = $request->user()->id;

        Indisponibilite::create($data);

        return back()->with('success', 'Indisponibilité enregistrée.');
    }

    public function destroyIndisponibilite(Indisponibilite $indisponibilite): RedirectResponse
    {
        Gate::authorize('delete', $indisponibilite);

        $indisponibilite->delete();

        return back()->with('success', 'Indisponibilité supprimée.');
    }
}
