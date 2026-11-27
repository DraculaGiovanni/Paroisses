<?php

namespace App\Models;

use App\Models\Concerns\BelongsToParoisse;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Offrande demandée (en FCFA) pour un type de demande de messe.
 */
class TarifIntention extends Model
{
    use BelongsToParoisse, HasFactory;

    protected $table = 'tarifs_intention';

    protected $fillable = ['paroisse_id', 'type', 'montant'];

    protected function casts(): array
    {
        return ['montant' => 'integer'];
    }

    /**
     * @return array<string, int> type => montant, uniquement les montants positifs
     */
    public static function parTypePourParoisse(int $paroisseId): array
    {
        return static::forParoisse($paroisseId)
            ->where('montant', '>', 0)
            ->pluck('montant', 'type')
            ->map(fn ($montant): int => (int) $montant)
            ->all();
    }
}
