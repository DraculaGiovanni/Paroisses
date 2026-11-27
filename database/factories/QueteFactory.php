<?php

namespace Database\Factories;

use App\Models\Paroisse;
use App\Models\Quete;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Quete>
 */
class QueteFactory extends Factory
{
    public function definition(): array
    {
        return [
            'paroisse_id' => Paroisse::factory(),
            'date' => now()->toDateString(),
            'type' => 'ordinaire',
            'libelle' => 'Messe de 10h',
            'montant' => 25000,
            'note' => null,
        ];
    }
}
