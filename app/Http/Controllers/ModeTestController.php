<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AuditSupport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Sortie du mode test : reconnecte le membre du support d'origine, à condition que le
 * compte actuel soit bien SON compte de test.
 */
class ModeTestController extends Controller
{
    public function quitter(Request $request, AuditSupport $audit): RedirectResponse
    {
        $origine = User::query()->find($request->session()->get('support_origine_id'));
        $courant = $request->user();

        if ($origine === null || ! $origine->isSupport() || $courant->compte_test_de !== $origine->id) {
            $request->session()->forget('support_origine_id');

            return redirect()->route('welcome');
        }

        $audit->enregistrer('compte_test.quitter', $courant, acteur: $origine);

        $request->session()->forget('support_origine_id');
        Auth::login($origine);
        $request->session()->regenerate();

        return redirect()->route('support.compte-test.index');
    }
}
