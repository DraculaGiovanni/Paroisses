<?php

namespace Database\Factories;

use App\Models\LiturgicalDay;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LiturgicalDay>
 */
class LiturgicalDayFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'date' => fake()->unique()->dateTimeBetween('2026-01-01', '2028-12-31')->format('Y-m-d'),
            'season' => 'ordinaire',
            'season_label' => 'Temps ordinaire',
            'season_week' => 12,
            'color' => 'vert',
            'rank' => 'ferie',
            'celebrations' => [[
                'name' => 'Mardi de la douzième semaine du Temps Ordinaire',
                'rank' => 'ferie',
                'rank_label' => 'Férie',
                'color' => 'vert',
                'optional' => false,
                'holy_day_of_obligation' => false,
            ]],
            'cycles' => ['sunday' => 'A', 'weekday' => '2', 'psalter' => '4'],
        ];
    }
}
