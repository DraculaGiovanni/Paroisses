<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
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
        $request->user()->fill($request->validated());

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        return Redirect::route($this->profileRouteName($request));
    }

    /**
     * The canonical profile URL depends on the role: super admins stay in /super.
     */
    private function profileRouteName(Request $request): string
    {
        return $request->user()->role === 'super_admin'
            ? 'super.profile.edit'
            : 'admin.profile.edit';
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

        return Redirect::to('/');
    }
}
