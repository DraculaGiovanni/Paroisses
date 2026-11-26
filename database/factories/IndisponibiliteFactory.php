<?php

namespace Database\Factories;

use App\Models\Indisponibilite;
use App\Models\Paroisse;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Indisponibilite>
 */
class IndisponibiliteFactory extends Factory
{
    public function definition(): array
    {
        return [
            'paroisse_id' => Paroisse::factory(),
            'user_id' => null,
            'date' => now('Africa/Porto-Novo')->addDay()->toDateString(),
            'heure_debut' => '09:00',
            'heure_fin' => '10:00',
            'motif' => null,
        ];
    }
}
