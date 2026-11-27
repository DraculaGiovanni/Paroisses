<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Redirect;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form in its role-specific space.
     */
    public function edit(Request $request): Response|RedirectResponse
    {
        // Chaque rôle reste dans son espace : /super pour le super admin, /admin pour l'équipe.
        $routeName = $request->route()?->getName();
        $profileRouteName = $this->profileRouteName($request);

        if ($routeName !== $profileRouteName) {
            return Redirect::route($profileRouteName);
        }

        return Inertia::render('Profile/Edit', [
            'mustVerifyEmail' => $request->user() instanceof MustVerifyEmail,
            'status' => session('status'),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $data = $request->validated();

        // Seul le curé (admin de la paroisse) peut renseigner son lien WhatsApp.
        if (! $request->user()->isAdmin()) {
            unset($data['whatsapp_cure_url']);
        }

        $request->user()->fill($data);

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        // Le lien WhatsApp du curé est affiché sur la page publique : on invalide sa copie en cache.
        if ($request->user()->isAdmin() && $request->user()->paroisse_id !== null) {
            Cache::forget('paroisse:'.$request->user()->paroisse_id.':cure-whatsapp');
        }

        return Redirect::route($this->profileRouteName($request))->with('success', 'Votre profil a été mis à jour.');
    }

    /**
     * The canonical profile URL depends on the role: super admins stay in /super.
     */
    private function profileRouteName(Request $request): string
    {
        return match ($request->user()->role) {
            'super_admin' => 'super.profile.edit',
            'fidele' => 'compte.edit',
            default => 'admin.profile.edit',
        };
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validate([
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/')->with('success', 'Votre compte a été supprimé.');
    }
}
