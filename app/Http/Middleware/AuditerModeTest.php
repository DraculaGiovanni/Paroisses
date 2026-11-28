<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\AuditSupport;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * En mode test, toute requête qui modifie quelque chose est inscrite au journal d'audit
 * du support d'origine (via_test = true). Aucun contenu de formulaire n'est enregistré.
 */
class AuditerModeTest
{
    public function __construct(private readonly AuditSupport $audit) {}

    public function handle(Request $request, Closure $next): Response
    {
        $reponse = $next($request);

        $origineId = $request->hasSession() ? $request->session()->get('support_origine_id') : null;

        if ($origineId !== null && ! $request->isMethodSafe() && $request->route()?->getName() !== 'mode-test.quitter') {
            $origine = User::query()->find($origineId);

            if ($origine !== null) {
                $this->audit->enregistrer(
                    'mode_test.requete',
                    null,
                    [],
                    ['methode' => $request->method(), 'route' => $request->route()?->getName(), 'statut' => $reponse->getStatusCode()],
                    acteur: $origine,
                );
            }
        }

        return $reponse;
    }
}
