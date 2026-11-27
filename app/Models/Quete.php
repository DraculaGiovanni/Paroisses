<?php

namespace App\Models;

use App\Models\Concerns\BelongsToParoisse;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Quête recueillie pendant une célébration : registre de la paroisse (montant en FCFA).
 * Les quêtes ne sont jamais visibles du public.
 */
class Quete extends Model
{
    use BelongsToParoisse, HasFactory;

    public const TYPES = [
        'ordinaire' => 'Quête ordinaire',
        'imperee' => 'Quête impérée',
        'denier' => 'Denier du culte',
        'speciale' => 'Quête spéciale',
        'autre' => 'Autre',
    ];

    protected $fillable = ['paroisse_id', 'date', 'type', 'libelle', 'montant', 'note', 'saisi_par'];

    protected function casts(): array
    {
        return ['date' => 'date', 'montant' => 'integer'];
    }
}
