<?php

namespace App\Models;

use App\Models\Concerns\BelongsToParoisse;
use Database\Factories\MoyenPaiementFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Numéro Mobile Money ou compte bancaire sur lequel la paroisse reçoit
 * les offrandes de messe et les dons.
 */
class MoyenPaiement extends Model
{
    /** @use HasFactory<MoyenPaiementFactory> */
    use BelongsToParoisse, HasFactory;

    public const TYPES = [
        'mtn_momo' => 'MTN MoMo',
        'moov_money' => 'Moov Money',
        'celtiis_cash' => 'Celtiis Cash',
        'banque' => 'Compte bancaire',
        'autre' => 'Autre',
    ];

    protected $table = 'moyens_paiement';

    protected $fillable = ['paroisse_id', 'type', 'titulaire', 'numero', 'note', 'actif', 'ordre'];

    protected function casts(): array
    {
        return ['actif' => 'boolean'];
    }

    /**
     * Moyens affichés aux fidèles (lecture publique : la paroisse est explicite).
     *
     * @return list<array{id: int, type: string, type_label: string, titulaire: string, numero: string, note: ?string}>
     */
    public static function publicsPourParoisse(int $paroisseId): array
    {
        return static::forParoisse($paroisseId)
            ->where('actif', true)
            ->orderBy('ordre')
            ->orderBy('id')
            ->get()
            ->map(fn (self $moyen): array => [
                'id' => $moyen->id,
                'type' => $moyen->type,
                'type_label' => self::TYPES[$moyen->type] ?? $moyen->type,
                'titulaire' => $moyen->titulaire,
                'numero' => $moyen->numero,
                'note' => $moyen->note,
            ])
            ->all();
    }
}
