<?php

namespace App\Http\Middleware;

use App\Services\DeuxFacteursSupport;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Actions sensibles : exige un code 2FA validé depuis moins de N minutes (paramètre du middleware).
 * Usage : ->middleware('reauth:10').
 */
class ReauthRecent
{
    public function __construct(private readonly DeuxFacteursSupport $deuxFacteurs) {}

    public function handle(Request $request, Closure $next, string $minutes = '10'): Response
    {
        if ($this->deuxFacteurs->sessionRecente((int) $minutes)) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Confirmez votre code 2FA pour continuer.', 'reauth_requise' => true], 403);
        }

        if ($request->isMethod('GET')) {
            return redirect()->route('support.2fa.verifier', ['retour' => $request->getRequestUri()]);
        }

        // Écriture : on ne perd pas la saisie, le client redemande le code puis renvoie l'action.
        return back()
            ->with('error', 'Confirmez votre code 2FA pour continuer.')
            ->with('reauth_requise', true);
    }
}
