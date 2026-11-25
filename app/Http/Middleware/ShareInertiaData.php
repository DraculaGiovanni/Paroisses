<?php

namespace App\Http\Middleware;

use App\Models\IntentionMesse;
use App\Support\AccentColor;
use App\Support\AccentColors;
use App\Support\Permission;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

class ShareInertiaData
{
    public function handle(Request $request, Closure $next)
    {
        Inertia::share([
            'auth' => [
                'user' => $request->user() ? [
                    'id' => $request->user()->id,
                    'name' => $request->user()->name,
                    'email' => $request->user()->email,
                    'role' => $request->user()->role,
                    'paroisse_id' => $request->user()->paroisse_id,
                    'permissions' => $request->user()->effectivePermissions(),
                ] : null,
            ],
            'paroisse' => function () use ($request) {
                $user = $request->user();
                if ($user && $user->paroisse_id) {
                    $paroisse = $user->paroisse;

                    return $paroisse ? [
                        'id' => $paroisse->id,
                        'nom' => $paroisse->nom,
                        'slug' => $paroisse->slug,
                        'couleur_principale' => $paroisse->couleur_principale,
                        'logo_url' => $paroisse->logo_path ? Storage::url($paroisse->logo_path) : null,
                        'couleur_vars' => AccentColor::vars($paroisse->couleur_principale),
                    ] : null;
                }

                return null;
            },
            // Une seule source de vérité pour la palette, côté serveur comme côté JS.
            'accent_colors' => fn () => AccentColors::all(),
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
                'temporary_password' => fn () => $request->session()->get('temporary_password'),
            ],
            'menu' => [
                'intentions_nouvelles' => function () use ($request): int {
                    $user = $request->user();

                    if ($user === null || $user->paroisse_id === null) {
                        return 0;
                    }

                    if (! $user->isAdmin() && ! $user->hasPermission(Permission::IntentionsGerer)) {
                        return 0;
                    }

                    return IntentionMesse::query()
                        ->where('paroisse_id', $user->paroisse_id)
                        ->where('statut', 'recue')
                        ->count();
                },
            ],
        ]);

        return $next($request);
    }
}
