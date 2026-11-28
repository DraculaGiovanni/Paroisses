<?php

namespace App\Policies;

use App\Models\Activite;
use App\Models\User;
use App\Support\Permission;

class ActivitePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin() || ($user->paroisse_id !== null && ($user->isAdmin() || $user->hasPermission(Permission::JournalVoir)));
    }

    public function view(User $user, Activite $activite): bool
    {
        return $user->isSuperAdmin()
            || ($user->paroisse_id !== null
                && $user->paroisse_id === $activite->paroisse_id
                && ($user->isAdmin() || $user->hasPermission(Permission::JournalVoir)));
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Activite $activite): bool
    {
        return false;
    }

    public function delete(User $user, Activite $activite): bool
    {
        return false;
    }
}
