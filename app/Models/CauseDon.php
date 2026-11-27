<?php

namespace App\Models;

use App\Models\Concerns\BelongsToParoisse;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Raison d'un appel aux dons, créée par l'administration (toiture, charité...).
 */
class CauseDon extends Model
{
    use BelongsToParoisse, HasFactory;

    protected $table = 'causes_don';

    protected $fillable = ['paroisse_id', 'titre', 'description', 'objectif', 'actif'];

    protected function casts(): array
    {
        return ['actif' => 'boolean', 'objectif' => 'integer'];
    }

    public function dons(): HasMany
    {
        return $this->hasMany(Don::class);
    }
}
