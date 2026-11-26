<?php

namespace App\Policies;

use App\Models\RendezVous;
use App\Models\User;
use App\Support\Permission;

class RendezVousPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin()
            || ($user->paroisse_id !== null
                && ($user->isAdmin() || $user->hasPermission(Permission::RendezVousGerer)));
    }

    public function view(User $user, RendezVous $rendezVous): bool
    {
        return $user->isSuperAdmin()
            || ($user->paroisse_id !== null
                && $user->paroisse_id === $rendezVous->paroisse_id
                && ($user->isAdmin() || $user->hasPermission(Permission::RendezVousGerer)));
    }

    public function create(User $user): bool
    {
        return $user->paroisse_id !== null
            && ($user->isAdmin() || $user->hasPermission(Permission::RendezVousGerer));
    }

    public function update(User $user, RendezVous $rendezVous): bool
    {
        return $this->view($user, $rendezVous);
    }

    public function delete(User $user, RendezVous $rendezVous): bool
    {
        return $user->isAdmin() && $user->paroisse_id === $rendezVous->paroisse_id;
    }
}
