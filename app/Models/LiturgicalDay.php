<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Jour liturgique général (commun à toutes les paroisses), importé depuis romcal.
 * Pas de paroisse_id : les exceptions locales vivent dans CouleurExceptionnelle.
 */
class LiturgicalDay extends Model
{
    use HasFactory;

    /** @var array<int, string> */
    protected $fillable = [
        'date',
        'season',
        'season_label',
        'season_week',
        'color',
        'rank',
        'celebrations',
        'cycles',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date' => 'date',
            'season_week' => 'integer',
            'celebrations' => 'array',
            'cycles' => 'array',
        ];
    }
}
