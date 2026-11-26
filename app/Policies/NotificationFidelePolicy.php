<?php

namespace App\Policies;

use App\Models\NotificationFidele;
use App\Models\User;

class NotificationFidelePolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, NotificationFidele $notification): bool
    {
        return $user->isSuperAdmin() || (int) $user->id === (int) $notification->user_id;
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, NotificationFidele $notification): bool
    {
        return $this->view($user, $notification);
    }

    public function delete(User $user, NotificationFidele $notification): bool
    {
        return false;
    }
}
