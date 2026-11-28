<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateParoisseRequest;
use App\Models\Activite;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

class ParoisseSettingsController extends Controller
{
    public function edit(Request $request)
    {
        abort_unless($request->user()->paroisse !== null && $request->user()->can('update', $request->user()->paroisse), 403);
        abort_unless($request->user()->paroisse_id, 403);

        $paroisse = $request->user()->paroisse;

        return Inertia::render('Admin/Paroisse/Edit', [
            'paroisse' => array_merge($paroisse->toArray(), [
                'logo_url' => $paroisse->logo_path ? Storage::url($paroisse->logo_path) : null,
                'banniere_url' => $paroisse->banniere_path ? Storage::url($paroisse->banniere_path) : null,
                'bannieres' => collect($paroisse->bannieres ?? [])
                    ->map(fn (array $banniere): array => [
                        'id' => $banniere['id'],
                        'url' => Storage::url($banniere['chemin']),
                        'position' => (int) ($banniere['position'] ?? 50),
                    ])
                    ->values()
                    ->all(),
            ]),
        ]);
    }

    public function update(UpdateParoisseRequest $request)
    {
        $paroisse = $request->user()->paroisse;
        $data = $request->validated();

        // Les fichiers ne sont pas des colonnes de la table : Inertia envoie
        // une chaîne vide quand aucun fichier n'est sélectionné (forceFormData).
        unset($data['logo'], $data['banniere'], $data['localisation']);

        // Un Plus Code saisi remplace l'adresse, la ville et les coordonnées.
        $data = $request->colonnesLocalisation() + $data;

        // Un seul dossier par paroisse et un nom de fichier prévisible :
        // storage/app/public/paroisses/{id}/logo.* et banniere.*
        foreach (['logo' => 'logo', 'banniere' => 'banniere'] as $champ => $nomFichier) {
            if (! $request->hasFile($champ)) {
                continue;
            }

            if ($paroisse->{$champ.'_path'}) {
                Storage::disk('public')->delete($paroisse->{$champ.'_path'});
            }

            $fichier = $request->file($champ);
            $extension = strtolower($fichier->getClientOriginalExtension() ?: $fichier->guessExtension());

            $data[$champ.'_path'] = $fichier->storeAs(
                'paroisses/'.$paroisse->id,
                $nomFichier.'.'.$extension,
                'public',
            );
        }

        $paroisse->update($data);

        Activite::create([
            'paroisse_id' => $paroisse->id,
            'user_id' => $request->user()->id,
            'action' => 'paroisse.modifiee',
            'cible_type' => 'Paroisse',
            'cible_id' => $paroisse->id,
        ]);

        return back()->with('success', 'Paramètres enregistrés.');
    }

    /**
     * QR code du lien public de la paroisse, au format SVG.
     */
    public function qrCode(Request $request): Response
    {
        abort_unless($request->user()->paroisse !== null && $request->user()->can('update', $request->user()->paroisse), 403);
        abort_unless($request->user()->paroisse_id, 403);

        $paroisse = $request->user()->paroisse;
        $url = route('paroisse.show', $paroisse);

        $renderer = new ImageRenderer(
            new RendererStyle(320, 2),
            new SvgImageBackEnd,
        );

        $svg = (new Writer($renderer))->writeString($url);

        return response($svg, 200)->header('Content-Type', 'image/svg+xml');
    }

    /**
     * QR code du lien d'installation de l'application, au format SVG.
     */
    public function qrCodeApp(Request $request): Response
    {
        abort_unless($request->user()->paroisse !== null && $request->user()->can('update', $request->user()->paroisse), 403);
        abort_unless($request->user()->paroisse_id, 403);

        $paroisse = $request->user()->paroisse;
        $url = route('paroisse.app.install', $paroisse);

        $renderer = new ImageRenderer(
            new RendererStyle(320, 2),
            new SvgImageBackEnd,
        );

        $svg = (new Writer($renderer))->writeString($url);

        return response($svg, 200)->header('Content-Type', 'image/svg+xml');
    }
}
