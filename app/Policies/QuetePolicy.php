<?php

namespace App\Policies;

use App\Models\Quete;
use App\Models\User;
use App\Support\Permission;

/**
 * Registre des quêtes : le curé et le secrétariat autorisé, dans leur paroisse uniquement.
 */
class QuetePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->paroisse_id !== null
            && ($user->isAdmin() || $user->hasPermission(Permission::QuetesGerer));
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, Quete $quete): bool
    {
        return $this->viewAny($user) && $user->paroisse_id === $quete->paroisse_id;
    }

    public function delete(User $user, Quete $quete): bool
    {
        return $this->update($user, $quete);
    }
}
