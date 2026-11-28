<?php

namespace App\Http\Controllers\Super;

use App\Http\Controllers\Controller;
use App\Http\Requests\Super\StoreSupportRequest;
use App\Models\User;
use App\Services\AuditSupport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Inertia\Inertia;
use Inertia\Response;

class SupportCompteController extends Controller
{
    public function index(Request $request): Response
    {
        $this->exigerAcces($request);

        return Inertia::render('Super/Supports/Index', [
            'supports' => User::query()
                ->where('role', 'support')
                ->whereNull('compte_test_de')
                ->orderBy('name')
                ->get(['id', 'name', 'email', 'actif', 'must_change_password', 'totp_confirme_le', 'last_login_at']),
        ]);
    }

    public function store(StoreSupportRequest $request, AuditSupport $audit): RedirectResponse
    {
        $donnees = $request->validated();

        $support = new User([
            'name' => $donnees['name'],
            'email' => $donnees['email'],
            'password' => Hash::make($donnees['password']),
            'role' => 'support',
            'paroisse_id' => null,
            'actif' => true,
            'must_change_password' => true,
            'permissions' => [],
        ]);
        $support->email_verified_at = now();
        $support->save();

        $audit->enregistrer('support.cree', $support, [], ['name' => $support->name, 'email' => $support->email], 'Création depuis l’espace super admin');

        return back()->with('success', 'Compte support créé. Il devra changer son mot de passe puis activer la 2FA à sa première connexion.');
    }

    public function basculer(Request $request, User $utilisateur, AuditSupport $audit): RedirectResponse
    {
        $this->exigerAcces($request);

        abort_unless($utilisateur->role === 'support' && $utilisateur->compte_test_de === null, 404);

        $avant = $utilisateur->actif;
        $utilisateur->forceFill(['actif' => ! $avant])->save();

        $audit->enregistrer(
            $utilisateur->actif ? 'support.reactive' : 'support.desactive',
            $utilisateur,
            ['actif' => $avant],
            ['actif' => $utilisateur->actif],
        );

        return back()->with('success', $utilisateur->actif ? 'Compte support réactivé.' : 'Compte support désactivé.');
    }

    private function exigerAcces(Request $request): void
    {
        abort_unless(Gate::forUser($request->user())->allows('gerer-supports'), 404);
    }
}
