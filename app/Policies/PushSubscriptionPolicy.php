<?php

namespace App\Policies;

use App\Models\PushSubscription;
use App\Models\User;

class PushSubscriptionPolicy
{
    /**
     * Les abonnements ne sont jamais créés depuis l'administration :
     * ils le sont uniquement depuis la page publique d'installation.
     */
    public function create(User $user): bool
    {
        return false;
    }

    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin() || ($user->isAdmin() && $user->paroisse_id !== null);
    }

    public function view(User $user, PushSubscription $pushSubscription): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        return $user->isAdmin()
            && $user->paroisse_id !== null
            && $user->paroisse_id === $pushSubscription->paroisse_id;
    }

    public function update(User $user, PushSubscription $pushSubscription): bool
    {
        return false;
    }

    public function delete(User $user, PushSubscription $pushSubscription): bool
    {
        return $this->view($user, $pushSubscription);
    }

    public function restore(User $user, PushSubscription $pushSubscription): bool
    {
        return false;
    }

    public function forceDelete(User $user, PushSubscription $pushSubscription): bool
    {
        return false;
    }
}
