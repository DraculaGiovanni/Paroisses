<?php

namespace App\Http\Controllers\Super;

use App\Http\Controllers\Controller;
use App\Http\Requests\Super\StoreContenuRequest;
use App\Http\Requests\Super\UpdateContenuRequest;
use App\Models\Contenu;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ContenuController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Super/Contenus/Index', [
            'contenus' => Contenu::query()
                ->orderBy('categorie')
                ->orderBy('ordre')
                ->get(['id', 'categorie', 'slug', 'titre', 'corps'])
                ->each(fn (Contenu $contenu) => $contenu->setAttribute('supprimable', ! $contenu->estProtege())),
            'categories' => Contenu::CATEGORIES,
            'categories_creables' => Contenu::CATEGORIES_CREABLES,
        ]);
    }

    public function store(StoreContenuRequest $request): RedirectResponse
    {
        $donnees = $request->validated();

        Contenu::create($donnees + [
            'slug' => $this->slugUnique($donnees['titre']),
            'ordre' => (int) Contenu::where('categorie', $donnees['categorie'])->max('ordre') + 1,
        ]);

        return back()->with('success', 'Contenu ajouté.');
    }

    public function update(UpdateContenuRequest $request, Contenu $contenu): RedirectResponse
    {
        $contenu->update($request->validated());

        return back()->with('success', 'Contenu mis à jour.');
    }

    public function destroy(Contenu $contenu): RedirectResponse
    {
        abort_unless(request()->user()?->isSuperAdmin(), 403);

        if ($contenu->estProtege()) {
            throw ValidationException::withMessages([
                'contenu' => 'Ce contenu est utilisé par le chapelet : il peut être modifié, pas supprimé.',
            ]);
        }

        $contenu->delete();

        return back()->with('success', 'Contenu supprimé.');
    }

    private function slugUnique(string $titre): string
    {
        $base = Str::slug($titre) ?: 'contenu';
        $base = Str::limit($base, 50, '');
        $slug = $base;

        for ($i = 2; Contenu::where('slug', $slug)->exists(); $i++) {
            $slug = "{$base}-{$i}";
        }

        return $slug;
    }
}
