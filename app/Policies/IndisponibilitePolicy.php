<?php

namespace App\Policies;

use App\Models\Indisponibilite;
use App\Models\User;
use App\Support\Permission;

class IndisponibilitePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin()
            || ($user->paroisse_id !== null
                && ($user->isAdmin() || $user->hasPermission(Permission::RendezVousGerer)));
    }

    public function view(User $user, Indisponibilite $indisponibilite): bool
    {
        return $user->isSuperAdmin()
            || ($user->paroisse_id !== null
                && $user->paroisse_id === $indisponibilite->paroisse_id
                && ($user->isAdmin() || $user->hasPermission(Permission::RendezVousGerer)));
    }

    public function create(User $user): bool
    {
        return $user->paroisse_id !== null
            && ($user->isAdmin() || $user->hasPermission(Permission::RendezVousGerer));
    }

    public function update(User $user, Indisponibilite $indisponibilite): bool
    {
        return $this->view($user, $indisponibilite);
    }

    public function delete(User $user, Indisponibilite $indisponibilite): bool
    {
        return $user->isAdmin() && $user->paroisse_id === $indisponibilite->paroisse_id;
    }
}
