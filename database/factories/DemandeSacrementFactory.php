<?php

namespace Database\Factories;

use App\Models\DemandeSacrement;
use App\Models\Paroisse;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DemandeSacrement>
 */
class DemandeSacrementFactory extends Factory
{
    public function definition(): array
    {
        return [
            'paroisse_id' => Paroisse::factory(),
            'type' => 'bapteme',
            'nom_demandeur' => fake()->name(),
            'telephone' => '+22997000001',
            'nom_concerne' => fake()->firstName(),
            'statut' => 'recue',
        ];
    }
}
