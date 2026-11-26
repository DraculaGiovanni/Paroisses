<?php

namespace Database\Factories;

use App\Models\Creneau;
use App\Models\Paroisse;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Creneau>
 */
class CreneauFactory extends Factory
{
    public function definition(): array
    {
        return [
            'paroisse_id' => Paroisse::factory(),
            'user_id' => null,
            'date' => null,
            'jour_semaine' => fake()->numberBetween(1, 7),
            'heure_debut' => '09:00',
            'heure_fin' => '10:00',
            'lieu' => 'Presbytère',
            'note' => null,
            'actif' => true,
        ];
    }

    public function ponctuel(): static
    {
        return $this->state(fn (array $attributes) => [
            'date' => now('Africa/Porto-Novo')->addDay()->toDateString(),
            'jour_semaine' => null,
        ]);
    }
}
