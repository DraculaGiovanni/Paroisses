<?php

namespace Database\Factories;

use App\Models\Reminder;
use App\Models\Tache;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Reminder>
 */
class ReminderFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $debut = now('Africa/Porto-Novo')->addHour();

        return [
            'user_id' => User::factory()->fidele(),
            'tache_id' => Tache::factory(),
            'rendez_vous_id' => null,
            'type' => Reminder::ALARME,
            'declenche_le' => $debut,
            'evenement_le' => $debut,
            'cle' => Str::random(24),
        ];
    }
}
