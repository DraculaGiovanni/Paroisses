<?php

namespace Database\Factories;

use App\Models\CauseDon;
use App\Models\Don;
use App\Models\Paroisse;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Don>
 */
class DonFactory extends Factory
{
    public function definition(): array
    {
        return [
            'paroisse_id' => Paroisse::factory(),
            'cause_don_id' => fn (array $attributs) => CauseDon::factory()->create(['paroisse_id' => $attributs['paroisse_id']])->id,
            'montant' => 5000,
            'anonyme' => false,
            'nom_donateur' => fake()->name(),
            'statut' => 'en_attente',
        ];
    }

    public function anonyme(): static
    {
        return $this->state(['anonyme' => true, 'nom_donateur' => null]);
    }
}
