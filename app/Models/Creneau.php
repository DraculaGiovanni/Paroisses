<?php

namespace App\Models;

use App\Models\Concerns\BelongsToParoisse;
use Database\Factories\CreneauFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Creneau extends Model
{
    /** @use HasFactory<CreneauFactory> */
    use BelongsToParoisse, HasFactory;

    protected $table = 'creneaux';

    protected $fillable = [
        'paroisse_id',
        'user_id',
        'date',
        'jour_semaine',
        'heure_debut',
        'heure_fin',
        'lieu',
        'note',
        'actif',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'actif' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function rendezVous(): HasMany
    {
        return $this->hasMany(RendezVous::class);
    }

    public function estRecurrent(): bool
    {
        return $this->jour_semaine !== null;
    }
}
