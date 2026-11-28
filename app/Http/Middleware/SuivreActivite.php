<?php

namespace App\Http\Middleware;

use App\Services\SuiviUtilisation;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Enregistre l'activité APRÈS l'envoi de la réponse : aucun ralentissement pour l'utilisateur.
 */
class SuivreActivite
{
    public function __construct(private readonly SuiviUtilisation $suivi) {}

    public function handle(Request $request, Closure $next): Response
    {
        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        $utilisateur = $request->user();

        if (! config('statistiques.suivi_actif') || $utilisateur === null || $response->getStatusCode() >= 400) {
            return;
        }

        try {
            $this->suivi->enregistrerRequete($request, $utilisateur);
        } catch (\Throwable $exception) {
            // Une statistique manquée ne doit jamais perturber le site.
            report($exception);
        }
    }
}
