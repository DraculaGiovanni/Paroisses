<?php

use App\Models\IntentionMesse;
use App\Models\MessageCure;
use App\Models\RendezVous;
use App\Models\User;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Gate;

/*
 * Canaux privés : un fidèle n'écoute que son propre canal, tandis que
 * l'équipe n'écoute que les événements de sa paroisse. Les autorisations
 * passent par les policies, source unique de vérité.
 */
Broadcast::channel('user.{id}', fn (User $user, int $id): bool => (int) $user->id === (int) $id);

Broadcast::channel('paroisse.{id}', function (User $user, int $id): bool {
    if ($user->isSuperAdmin()) {
        return true;
    }

    if ((int) $user->paroisse_id !== (int) $id) {
        return false;
    }

    if ($user->isAdmin()) {
        return true;
    }

    return Gate::forUser($user)->allows('viewAny', RendezVous::class)
        || Gate::forUser($user)->allows('viewAny', IntentionMesse::class)
        || Gate::forUser($user)->allows('viewAny', MessageCure::class);
});
