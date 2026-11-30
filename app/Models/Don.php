<?php

namespace App\Models;

use App\Models\Concerns\BelongsToParoisse;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Don d'un fidèle ou d'un visiteur, anonyme s'il le souhaite. Le montant
 * ne compte dans la cagnotte qu'une fois confirmé par la paroisse.
 */
class Don extends Model
{
    use BelongsToParoisse, HasFactory;

    public const STATUTS = [
        'en_attente' => 'En attente',
        'confirme' => 'Confirmé',
        'refuse' => 'Refusé',
    ];

    public const NOM_ANONYME = 'Anonyme';

    protected $table = 'dons';

    protected $fillable = [
        'paroisse_id',
        'user_id',
        'cause_don_id',
        'montant',
        'anonyme',
        'nom_donateur',
        'moyen_paiement',
        'preuve_chemin',
        'reference_paiement',
        'numero_payeur',
        'sms_paiement',
        'preuve_hash',
        'statut',
        'verifie_le',
        'verifie_par',
        'motif_refus',
    ];

    protected function casts(): array
    {
        return [
            'montant' => 'integer',
            'sms_paiement' => 'encrypted',
            'anonyme' => 'boolean',
            'verifie_le' => 'datetime',
        ];
    }

    public function cause(): BelongsTo
    {
        return $this->belongsTo(CauseDon::class, 'cause_don_id');
    }

    public function verifiePar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verifie_par');
    }
}
