<?php

namespace App\Support;

use App\Models\User;

class AuthRedirect
{
    /**
     * Destination après connexion ou inscription, selon le rôle.
     * Les fidèles n'ont pas d'espace d'administration : ils reviennent à l'accueil public.
     */
    public static function destination(User $user): string
    {
        return route($user->isFidele() ? 'welcome' : 'admin.dashboard', absolute: false);
    }
}
