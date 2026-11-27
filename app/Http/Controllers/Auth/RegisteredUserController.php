<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use App\Support\AuthRedirect;
use App\Support\PublicFormToken;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): Response
    {
        return Inertia::render('Auth/Register', [
            'form_token' => PublicFormToken::issue(),
        ]);
    }

    /**
     * Handle an incoming registration request.
     */
    public function store(RegisterRequest $request): RedirectResponse
    {
        $user = User::create([
            'name' => $request->validated('name'),
            'email' => $request->validated('email'),
            'telephone' => $request->validated('telephone'),
            'password' => $request->validated('password'),
            'paroisse_id' => null,
            'role' => 'fidele',
            'actif' => true,
            'must_change_password' => false,
            'permissions' => [],
        ]);

        event(new Registered($user));

        Auth::login($user);

        return redirect(AuthRedirect::destination($user))->with('success', 'Votre compte a été créé. Bienvenue !');
    }
}
