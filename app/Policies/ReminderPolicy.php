<?php

namespace App\Policies;

use App\Models\Reminder;
use App\Models\User;

class ReminderPolicy
{
    public function update(User $user, Reminder $reminder): bool
    {
        return (int) $user->id === (int) $reminder->user_id;
    }
}
