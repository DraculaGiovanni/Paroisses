<?php

namespace App\Policies;

use App\Models\Tache;
use App\Models\User;

/**
 * Les tâches sont strictement privées : aucun rôle (super admin compris)
 * ne peut lire ou modifier la tâche d'un autre utilisateur.
 */
class TachePolicy
{
    public function view(User $user, Tache $tache): bool
    {
        return (int) $user->id === (int) $tache->user_id;
    }

    public function update(User $user, Tache $tache): bool
    {
        return $this->view($user, $tache);
    }

    public function delete(User $user, Tache $tache): bool
    {
        return $this->view($user, $tache);
    }
}
