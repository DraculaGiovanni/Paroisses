<?php

namespace App\Policies;

use App\Models\CauseDon;
use App\Models\Don;
use App\Models\User;
use App\Support\Permission;

/**
 * Gestion des dons et de leurs causes : le curé et le secrétariat autorisé,
 * uniquement dans leur paroisse. Le super admin n'intervient pas dans les dons.
 */
class DonPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->paroisse_id !== null
            && ($user->isAdmin() || $user->hasPermission(Permission::DonsGerer));
    }

    public function view(User $user, Don|CauseDon $element): bool
    {
        return $this->viewAny($user) && $user->paroisse_id === $element->paroisse_id;
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, Don|CauseDon $element): bool
    {
        return $this->view($user, $element);
    }

    public function delete(User $user, Don|CauseDon $element): bool
    {
        return $this->view($user, $element);
    }
}
