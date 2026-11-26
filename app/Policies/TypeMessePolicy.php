<?php

namespace App\Policies;

use App\Models\TypeMesse;
use App\Models\User;
use App\Support\Permission;

class TypeMessePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin()
            || ($user->paroisse_id !== null
                && ($user->isAdmin() || $user->hasPermission(Permission::TypesMesseGerer)));
    }

    public function view(User $user, TypeMesse $typeMesse): bool
    {
        return $user->isSuperAdmin()
            || ($user->paroisse_id !== null
                && $user->paroisse_id === $typeMesse->paroisse_id
                && ($user->isAdmin() || $user->hasPermission(Permission::TypesMesseGerer)));
    }

    public function create(User $user): bool
    {
        return $user->paroisse_id !== null
            && ($user->isAdmin() || $user->hasPermission(Permission::TypesMesseGerer));
    }

    public function update(User $user, TypeMesse $typeMesse): bool
    {
        return $this->view($user, $typeMesse);
    }

    public function delete(User $user, TypeMesse $typeMesse): bool
    {
        return $user->isAdmin() && $user->paroisse_id === $typeMesse->paroisse_id;
    }
}
