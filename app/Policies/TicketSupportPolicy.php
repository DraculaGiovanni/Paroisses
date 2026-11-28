<?php

namespace App\Policies;

use App\Models\TicketSupport;
use App\Models\User;

/**
 * Un demandeur ne voit que ses propres tickets ; le support les voit tous.
 * Le compte support n'ouvre pas de ticket : il y répond depuis sa console.
 */
class TicketSupportPolicy
{
    public function creer(User $user): bool
    {
        return ! $user->isSupport();
    }

    public function voir(User $user, TicketSupport $ticket): bool
    {
        return $user->isSupport() || $ticket->user_id === $user->id;
    }

    public function repondreEnTantQueDemandeur(User $user, TicketSupport $ticket): bool
    {
        return ! $user->isSupport() && $ticket->user_id === $user->id && $ticket->statut !== 'ferme';
    }

    public function gerer(User $user): bool
    {
        return $user->isSupport();
    }
}
