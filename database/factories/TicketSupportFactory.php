<?php

namespace Database\Factories;

use App\Models\TicketSupport;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TicketSupport>
 */
class TicketSupportFactory extends Factory
{
    public function definition(): array
    {
        return [
            'reference' => TicketSupport::genererReference(),
            'user_id' => User::factory()->fidele(),
            'role_demandeur' => 'fidele',
            'categorie' => 'question',
            'priorite' => 'normale',
            'sujet' => fake()->sentence(4),
            'description' => fake()->paragraph(),
            'statut' => 'ouvert',
            'derniere_activite_le' => now(),
        ];
    }
}
