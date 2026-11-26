<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Cache en base des lectures AELF, par date et par zone. Données communes à
 * toutes les paroisses, uniquement réaffichées sur la page du jour.
 */
class AelfReading extends Model
{
    /** @var array<int, string> */
    protected $fillable = ['date', 'zone', 'payload', 'fetched_at'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date' => 'date',
            'payload' => 'array',
            'fetched_at' => 'datetime',
        ];
    }
}
