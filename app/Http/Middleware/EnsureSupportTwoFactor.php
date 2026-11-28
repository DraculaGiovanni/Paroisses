<?php

namespace App\Http\Middleware;

use App\Services\DeuxFacteursSupport;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Tout l'espace support exige la 2FA validée dans la session, et se referme après 30 minutes d'inactivité.
 */
class EnsureSupportTwoFactor
{
    public function handle(Request $request, Closure $next): Response
    {
        $utilisateur = $request->user();

        if ($utilisateur === null || ! $utilisateur->isSupport()) {
            return $next($request);
        }

        $derniere = session('support_derniere_activite');

        if (is_int($derniere) && (now()->timestamp - $derniere) >= DeuxFacteursSupport::INACTIVITE_MINUTES * 60) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with('error', 'Session fermée après 30 minutes d’inactivité. Reconnectez-vous.');
        }

        if ($utilisateur->totp_confirme_le === null) {
            return redirect()->route('support.2fa.activer');
        }

        if (! is_int(session('2fa_valide_le'))) {
            return redirect()->route('support.2fa.verifier');
        }

        session(['support_derniere_activite' => now()->timestamp]);

        return $next($request);
    }
}
