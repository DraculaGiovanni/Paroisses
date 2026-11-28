<?php

namespace App\Policies;

use App\Models\Avis;
use App\Models\User;
use App\Support\Permission;

class AvisPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin() || ($user->paroisse_id !== null && ($user->isAdmin() || $user->hasPermission(Permission::AvisModerer)));
    }

    public function view(User $user, Avis $avis): bool
    {
        return $user->isSuperAdmin()
            || ($user->paroisse_id !== null
                && $user->paroisse_id === $avis->paroisse_id
                && ($user->isAdmin() || $user->hasPermission(Permission::AvisModerer)));
    }

    public function update(User $user, Avis $avis): bool
    {
        return $this->view($user, $avis);
    }

    public function delete(User $user, Avis $avis): bool
    {
        return $this->view($user, $avis);
    }
}
