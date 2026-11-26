<?php

namespace Database\Factories;

use App\Models\Paroisse;
use App\Models\TypeMesse;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TypeMesse>
 */
class TypeMesseFactory extends Factory
{
    public function definition(): array
    {
        return [
            'paroisse_id' => Paroisse::factory(),
            'nom' => 'Messe '.fake()->unique()->word(),
            'description' => fake()->optional()->sentence(6),
            'offrande' => fake()->optional()->randomFloat(2, 5, 100),
            'actif' => true,
        ];
    }

    public function inactif(): static
    {
        return $this->state(fn (array $attributes) => [
            'actif' => false,
        ]);
    }
}
