<?php

namespace Database\Factories;

use App\Models\MoyenPaiement;
use App\Models\Paroisse;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MoyenPaiement>
 */
class MoyenPaiementFactory extends Factory
{
    public function definition(): array
    {
        return [
            'paroisse_id' => Paroisse::factory(),
            'type' => 'mtn_momo',
            'titulaire' => fake()->name(),
            'numero' => '+22997'.fake()->numerify('######'),
            'note' => null,
            'actif' => true,
            'ordre' => 0,
        ];
    }
}
