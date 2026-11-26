<?php

namespace App\Policies;

use App\Models\Creneau;
use App\Models\User;
use App\Support\Permission;

class CreneauPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin()
            || ($user->paroisse_id !== null
                && ($user->isAdmin() || $user->hasPermission(Permission::RendezVousGerer)));
    }

    public function view(User $user, Creneau $creneau): bool
    {
        return $user->isSuperAdmin()
            || ($user->paroisse_id !== null
                && $user->paroisse_id === $creneau->paroisse_id
                && ($user->isAdmin() || $user->hasPermission(Permission::RendezVousGerer)));
    }

    public function create(User $user): bool
    {
        return $user->paroisse_id !== null
            && ($user->isAdmin() || $user->hasPermission(Permission::RendezVousGerer));
    }

    public function update(User $user, Creneau $creneau): bool
    {
        return $this->view($user, $creneau);
    }

    public function delete(User $user, Creneau $creneau): bool
    {
        return $user->isAdmin() && $user->paroisse_id === $creneau->paroisse_id;
    }
}
