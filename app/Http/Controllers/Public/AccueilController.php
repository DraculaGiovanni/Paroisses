<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Paroisse;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class AccueilController extends Controller
{
    /**
     * Page d'accueil : visuel cliquable vers la paroisse de l'utilisateur.
     */
    public function index(): Response
    {
        // Aucune requête en base ici : la page d'accueil reste servie même si
        // la base n'est pas encore migrée (installation, tests, maintenance).
        $user = auth()->user();
        $accesEquipe = match (true) {
            $user === null => 'connexion',
            $user->isFidele() => 'fidele',
            $user->isAdmin() || $user->isSuperAdmin() => 'administration',
            default => 'equipe',
        };

        return Inertia::render('Welcome', [
            'acces_equipe' => $accesEquipe,
        ]);
    }

    /**
     * Page de choix de la paroisse quand aucune paroisse n'est mémorisée sur l'appareil.
     */
    public function choisirParoisse(): Response
    {
        $paroisses = Paroisse::query()
            ->publiques()
            ->orderBy('nom')
            ->get(['id', 'nom', 'diocese', 'slug', 'logo_path', 'couleur_principale'])
            ->map(static fn (Paroisse $paroisse): array => [
                'slug' => $paroisse->slug,
                'nom' => $paroisse->nom,
                'diocese' => $paroisse->diocese,
                'couleur_principale' => $paroisse->couleur_principale ?: '#1E40AF',
                'logo_url' => $paroisse->logo_path ? Storage::url($paroisse->logo_path) : null,
            ])
            ->all();

        return Inertia::render('Public/ChoisirParoisse', [
            'paroisses' => $paroisses,
        ]);
    }
}
