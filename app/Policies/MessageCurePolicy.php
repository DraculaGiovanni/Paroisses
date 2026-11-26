<?php

namespace App\Policies;

use App\Models\MessageCure;
use App\Models\User;
use App\Support\Permission;

class MessageCurePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSuperAdmin()
            || ($user->paroisse_id !== null
                && ($user->isAdmin() || $user->hasPermission(Permission::MessagesLire)));
    }

    public function view(User $user, MessageCure $message): bool
    {
        return $user->isSuperAdmin()
            || ($user->paroisse_id !== null
                && $user->paroisse_id === $message->paroisse_id
                && ($user->isAdmin() || $user->hasPermission(Permission::MessagesLire)));
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, MessageCure $message): bool
    {
        return $this->view($user, $message);
    }

    public function delete(User $user, MessageCure $message): bool
    {
        return $user->isAdmin() && $user->paroisse_id === $message->paroisse_id;
    }
}
