<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\TypeMesse\StoreTypeMesseRequest;
use App\Http\Requests\Admin\TypeMesse\UpdateTypeMesseRequest;
use App\Models\TypeMesse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class TypeMesseController extends Controller
{
    public function index(): Response
    {
        Gate::authorize('viewAny', TypeMesse::class);

        return Inertia::render('Admin/TypesMesse/Index', [
            'types' => TypeMesse::orderBy('actif', 'desc')->orderBy('nom')->get(),
        ]);
    }

    public function store(StoreTypeMesseRequest $request): RedirectResponse
    {
        Gate::authorize('create', TypeMesse::class);

        $data = $request->validated();
        $data['actif'] = (bool) ($data['actif'] ?? true);

        TypeMesse::create($data);

        return back()->with('success', 'Type de messe ajouté.');
    }

    public function update(UpdateTypeMesseRequest $request, TypeMesse $typeMesse): RedirectResponse
    {
        Gate::authorize('update', $typeMesse);

        $typeMesse->update($request->validated());

        return back()->with('success', 'Type de messe mis à jour.');
    }

    public function destroy(TypeMesse $typeMesse): RedirectResponse
    {
        Gate::authorize('delete', $typeMesse);

        $typeMesse->delete();

        return back()->with('success', 'Type de messe supprimé.');
    }
}
