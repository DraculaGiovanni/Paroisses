<?php

namespace Database\Factories;

use App\Models\CauseDon;
use App\Models\Paroisse;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CauseDon>
 */
class CauseDonFactory extends Factory
{
    public function definition(): array
    {
        return [
            'paroisse_id' => Paroisse::factory(),
            'titre' => 'Réfection de '.fake()->word(),
            'description' => fake()->sentence(),
            'objectif' => 500000,
            'actif' => true,
        ];
    }
}
