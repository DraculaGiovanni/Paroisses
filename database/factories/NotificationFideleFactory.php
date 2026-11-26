<?php

namespace Database\Factories;

use App\Models\NotificationFidele;
use App\Models\Paroisse;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<NotificationFidele>
 */
class NotificationFideleFactory extends Factory
{
    public function definition(): array
    {
        return [
            'paroisse_id' => Paroisse::factory(),
            'user_id' => User::factory()->fidele(),
            'type' => 'rendezvous.deplace',
            'titre' => 'Rendez-vous déplacé',
            'message' => 'Votre rendez-vous a été déplacé.',
            'donnees' => null,
            'read_at' => null,
        ];
    }
}
