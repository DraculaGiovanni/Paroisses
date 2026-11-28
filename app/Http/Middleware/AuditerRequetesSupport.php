<?php

namespace App\Http\Middleware;

use App\Services\AuditSupport;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Journalise chaque consultation des écrans sensibles du support (explorateur, éditeur, diagnostic).
 */
class AuditerRequetesSupport
{
    /** Préfixes de noms de routes dont chaque ouverture est enregistrée. */
    private const PREFIXES = ['support.bdd.', 'support.code.fichier', 'support.code.recherche', 'support.code.version', 'support.editeur', 'support.diagnostic', 'support.compte-test'];

    public function __construct(private readonly AuditSupport $audit) {}

    public function handle(Request $request, Closure $next): Response
    {
        $nom = (string) $request->route()?->getName();

        if ($request->isMethod('GET') && $request->user()?->isSupport() && $this->estSensible($nom)) {
            $this->audit->enregistrer('support.acces', ['type' => 'route', 'id' => $nom], apres: ['methode' => 'GET']);
        }

        return $next($request);
    }

    private function estSensible(string $nom): bool
    {
        foreach (self::PREFIXES as $prefixe) {
            if (str_starts_with($nom, $prefixe)) {
                return true;
            }
        }

        return false;
    }
}
