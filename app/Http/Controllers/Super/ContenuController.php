<?php

namespace App\Http\Controllers\Super;

use App\Http\Controllers\Controller;
use App\Http\Requests\Super\UpdateContenuRequest;
use App\Models\Contenu;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class ContenuController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Super/Contenus/Index', [
            'contenus' => Contenu::query()->orderBy('categorie')->orderBy('ordre')->get(['id', 'categorie', 'slug', 'titre', 'corps']),
            'categories' => Contenu::CATEGORIES,
        ]);
    }

    public function update(UpdateContenuRequest $request, Contenu $contenu): RedirectResponse
    {
        $contenu->update($request->validated());

        return back()->with('success', 'Contenu mis à jour.');
    }
}
