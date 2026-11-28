<?php

namespace App\Policies;

use App\Models\User;
use App\Support\Permission;

/**
 * Vue financière de la paroisse : le curé (admin) et le secrétariat muni de « finances.voir ».
 * Le super admin, le support et les fidèles n'y ont jamais accès.
 */
class FinancesPolicy
{
    public function voir(User $user): bool
    {
        if ($user->isSuperAdmin() || $user->isSupport() || $user->paroisse_id === null) {
            return false;
        }

        return $user->isAdmin() || $user->hasPermission(Permission::FinancesVoir);
    }
}
