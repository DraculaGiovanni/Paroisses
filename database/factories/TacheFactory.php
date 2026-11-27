<?php

namespace Database\Factories;

use App\Models\Tache;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Tache>
 */
class TacheFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->fidele(),
            'titre' => fake()->sentence(3),
            'description' => null,
            'date' => now('Africa/Porto-Novo')->toDateString(),
            'heure' => '10:00',
            'duree_minutes' => null,
            'couleur' => '#7c3aed',
            'recurrence' => 'aucune',
            'rappel_minutes' => 15,
            'statut' => 'a_faire',
        ];
    }

    public function quotidienne(): static
    {
        return $this->state(fn (array $attributes) => ['recurrence' => 'quotidienne']);
    }
}
