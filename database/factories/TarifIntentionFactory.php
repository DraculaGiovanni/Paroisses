<?php

namespace Database\Factories;

use App\Models\Paroisse;
use App\Models\TarifIntention;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TarifIntention>
 */
class TarifIntentionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'paroisse_id' => Paroisse::factory(),
            'type' => 'defunt',
            'montant' => 2000,
        ];
    }
}
