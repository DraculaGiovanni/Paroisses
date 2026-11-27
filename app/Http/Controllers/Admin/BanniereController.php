<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Paroisse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Bannières supplémentaires du défilement de la page de la paroisse.
 * La bannière principale reste gérée dans les réglages de la paroisse.
 */
class BanniereController extends Controller
{
    public const MAX_SUPPLEMENTAIRES = 5;

    public function store(Request $request): RedirectResponse
    {
        $paroisse = $this->paroisse($request);

        $donnees = $request->validate([
            'images' => ['required', 'array', 'min:1', 'max:'.self::MAX_SUPPLEMENTAIRES],
            'images.*' => ['file', 'mimes:jpeg,png,webp', 'max:5120'],
        ], [
            'images.required' => 'Choisissez au moins une image.',
            'images.max' => 'Vous pouvez ajouter '.self::MAX_SUPPLEMENTAIRES.' images à la fois au maximum.',
            'images.*.mimes' => 'Chaque bannière doit être une image JPEG, PNG ou WebP.',
            'images.*.max' => 'Chaque image doit faire 5 Mo au maximum.',
            'images.*.uploaded' => 'Une image n’a pas pu être envoyée (5 Mo maximum).',
        ]);

        $bannieres = $paroisse->bannieres ?? [];

        if (count($bannieres) + count($donnees['images']) > self::MAX_SUPPLEMENTAIRES) {
            throw ValidationException::withMessages([
                'images' => 'Vous pouvez avoir '.self::MAX_SUPPLEMENTAIRES.' bannières supplémentaires au maximum. Supprimez-en une avant d’en ajouter.',
            ]);
        }

        foreach ($donnees['images'] as $image) {
            $extension = strtolower($image->getClientOriginalExtension() ?: $image->guessExtension());
            $identifiant = (string) Str::uuid();

            $bannieres[] = [
                'id' => $identifiant,
                'chemin' => $image->storeAs("paroisses/{$paroisse->id}/bannieres", "{$identifiant}.{$extension}", 'public'),
                'position' => 50,
            ];
        }

        $paroisse->update(['bannieres' => array_values($bannieres)]);

        return back()->with('success', 'Bannière(s) ajoutée(s).');
    }

    public function update(Request $request, string $banniere): RedirectResponse
    {
        $paroisse = $this->paroisse($request);

        $donnees = $request->validate([
            'position' => ['required', 'integer', 'between:0,100'],
        ]);

        $bannieres = collect($paroisse->bannieres ?? []);
        abort_unless($bannieres->contains('id', $banniere), 404);

        $paroisse->update([
            'bannieres' => $bannieres
                ->map(fn (array $element): array => $element['id'] === $banniere ? [...$element, 'position' => (int) $donnees['position']] : $element)
                ->values()
                ->all(),
        ]);

        return back()->with('success', 'Cadrage enregistré.');
    }

    public function destroy(Request $request, string $banniere): RedirectResponse
    {
        $paroisse = $this->paroisse($request);

        $bannieres = collect($paroisse->bannieres ?? []);
        $element = $bannieres->firstWhere('id', $banniere);
        abort_if($element === null, 404);

        Storage::disk('public')->delete($element['chemin']);
        $paroisse->update(['bannieres' => $bannieres->reject(fn (array $b): bool => $b['id'] === $banniere)->values()->all()]);

        return back()->with('success', 'Bannière supprimée.');
    }

    private function paroisse(Request $request): Paroisse
    {
        abort_unless($request->user()->paroisse_id !== null, 403);

        $paroisse = $request->user()->paroisse;
        Gate::authorize('update', $paroisse);

        return $paroisse;
    }
}
