<?php

namespace App\Policies;

use App\Models\DemandeSacrement;
use App\Models\User;
use App\Support\Permission;

/**
 * Demandes de sacrements : le curé et le secrétariat autorisé, dans leur paroisse uniquement.
 */
class DemandeSacrementPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->paroisse_id !== null
            && ($user->isAdmin() || $user->hasPermission(Permission::SacrementsGerer));
    }

    public function update(User $user, DemandeSacrement $demande): bool
    {
        return $this->viewAny($user) && $user->paroisse_id === $demande->paroisse_id;
    }
}
