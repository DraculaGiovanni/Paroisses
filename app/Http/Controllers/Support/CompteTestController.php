<?php

namespace App\Http\Controllers\Support;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditSupport;
use App\Services\CompteTestService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Compte de test du support : créer, changer de rôle, réinitialiser, supprimer, puis « agir en tant que ».
 * Chaque action est journalisée ; le compte de test n'accède jamais à l'espace support.
 */
class CompteTestController extends Controller
{
    public function index(Request $request, CompteTestService $service): Response
    {
        $compte = $service->pour($request->user());

        return Inertia::render('Support/CompteTest', [
            'compte' => $compte === null ? null : [
                'email' => $compte->email,
                'role' => $compte->role,
                'role_label' => CompteTestService::ROLES[$compte->role] ?? $compte->role,
                'derniere_activite' => $compte->last_login_at?->timezone('Africa/Porto-Novo')->format('d/m/Y H:i'),
                'expire' => $service->estExpire($compte),
            ],
            'roles' => CompteTestService::ROLES,
            'inactivite_jours' => CompteTestService::INACTIVITE_JOURS,
            'mot_de_passe' => $request->session()->get('mot_de_passe_test'),
        ]);
    }

    public function creer(Request $request, CompteTestService $service, AuditSupport $audit): RedirectResponse
    {
        [$compte, $motDePasse] = $service->creer($request->user());

        $audit->enregistrer('compte_test.cree', $compte);

        return back()->with('mot_de_passe_test', $motDePasse)->with('success', 'Compte de test créé.');
    }

    public function changerRole(Request $request, CompteTestService $service, AuditSupport $audit): RedirectResponse
    {
        $role = $request->validate(['role' => ['required', Rule::in(array_keys(CompteTestService::ROLES))]])['role'];
        $compte = $this->compte($request, $service);

        $avant = ['role' => $compte->role];
        $service->changerRole($compte, $role);
        $audit->enregistrer('compte_test.role', $compte, $avant, ['role' => $role]);

        return back()->with('success', 'Rôle du compte de test modifié.');
    }

    public function reinitialiserMotDePasse(Request $request, CompteTestService $service, AuditSupport $audit): RedirectResponse
    {
        $compte = $this->compte($request, $service);
        $motDePasse = $service->reinitialiserMotDePasse($compte);
        $audit->enregistrer('compte_test.mot_de_passe', $compte);

        return back()->with('mot_de_passe_test', $motDePasse)->with('success', 'Nouveau mot de passe généré.');
    }

    public function reactiver(Request $request, CompteTestService $service, AuditSupport $audit): RedirectResponse
    {
        $compte = $this->compte($request, $service);
        $service->reactiver($compte);
        $audit->enregistrer('compte_test.reactive', $compte);

        return back()->with('success', 'Compte de test réactivé.');
    }

    public function supprimer(Request $request, CompteTestService $service, AuditSupport $audit): RedirectResponse
    {
        $compte = $this->compte($request, $service);
        $audit->enregistrer('compte_test.supprime', $compte);
        $service->supprimer($compte);

        return back()->with('success', 'Compte de test supprimé.');
    }

    public function agir(Request $request, CompteTestService $service, AuditSupport $audit): RedirectResponse
    {
        $compte = $this->compte($request, $service);

        // Le rôle choisi dans la liste est appliqué avant d'agir : plus besoin de cliquer d'abord sur « Changer de rôle ».
        $role = $request->validate(['role' => ['nullable', Rule::in(array_keys(CompteTestService::ROLES))]])['role'] ?? null;

        if ($role !== null && $role !== $compte->role) {
            $avant = ['role' => $compte->role];
            $service->changerRole($compte, $role);
            $audit->enregistrer('compte_test.role', $compte, $avant, ['role' => $role]);
            $compte->refresh();
        }

        if ($service->estExpire($compte)) {
            return back()->with('error', 'Le compte de test est inactif depuis plus de '.CompteTestService::INACTIVITE_JOURS.' jours : réactivez-le d’abord.');
        }

        $audit->enregistrer('compte_test.agir', $compte);
        $origine = $request->user()->id;

        Auth::login($compte);
        $request->session()->put('support_origine_id', $origine);
        $request->session()->regenerate();

        return redirect(Auth::user()->isSuperAdmin() ? route('super.paroisses.index') : (Auth::user()->isFidele() ? route('compte.edit') : route('admin.dashboard')));
    }

    private function compte(Request $request, CompteTestService $service): User
    {
        return $service->pour($request->user()) ?? abort(404);
    }
}
