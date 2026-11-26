<?php

namespace App\Models;

use App\Models\Concerns\BelongsToParoisse;
use Database\Factories\IndisponibiliteFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Indisponibilite extends Model
{
    /** @use HasFactory<IndisponibiliteFactory> */
    use BelongsToParoisse, HasFactory;

    protected $fillable = [
        'paroisse_id',
        'user_id',
        'date',
        'heure_debut',
        'heure_fin',
        'motif',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function couvre(string $date, string $heureDebut, string $heureFin): bool
    {
        if ($this->date->toDateString() !== $date) {
            return false;
        }

        if ($this->heure_debut === null && $this->heure_fin === null) {
            return true;
        }

        $debut = $this->heure_debut ?? '00:00';
        $fin = $this->heure_fin ?? '23:59';

        return $heureDebut < $fin && $heureFin > $debut;
    }
}
