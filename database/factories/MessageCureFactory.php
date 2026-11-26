<?php

namespace Database\Factories;

use App\Models\MessageCure;
use App\Models\Paroisse;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MessageCure>
 */
class MessageCureFactory extends Factory
{
    public function definition(): array
    {
        return [
            'paroisse_id' => Paroisse::factory(),
            'user_id' => User::factory()->fidele(),
            'destinataire_id' => null,
            'anonyme' => false,
            'message' => fake()->sentence(12),
            'statut' => 'nouveau',
        ];
    }

    public function anonyme(): static
    {
        return $this->state(fn (array $attributes) => [
            'user_id' => null,
            'anonyme' => true,
        ]);
    }
}
