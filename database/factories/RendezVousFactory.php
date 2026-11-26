<?php

namespace Database\Factories;

use App\Models\Paroisse;
use App\Models\RendezVous;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RendezVous>
 */
class RendezVousFactory extends Factory
{
    public function definition(): array
    {
        return [
            'paroisse_id' => Paroisse::factory(),
            'creneau_id' => null,
            'user_id' => User::factory()->fidele(),
            'date_rdv' => now('Africa/Porto-Novo')->addDay()->toDateString(),
            'heure_debut' => '09:00',
            'heure_fin' => '10:00',
            'motif' => null,
            'statut' => 'en_attente',
        ];
    }

    public function valide(): static
    {
        return $this->state(fn (array $attributes) => [
            'statut' => 'valide',
        ]);
    }
}
