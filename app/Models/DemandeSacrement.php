<?php

namespace App\Models;

use App\Models\Concerns\BelongsToParoisse;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Demande d'un sacrement (baptême, mariage...) adressée à la paroisse par un fidèle.
 */
class DemandeSacrement extends Model
{
    use BelongsToParoisse, HasFactory;

    public const TYPES = [
        'bapteme' => 'Baptême',
        'premiere_communion' => 'Première communion',
        'confirmation' => 'Confirmation',
        'mariage' => 'Mariage',
        'onction_malades' => 'Onction des malades',
        'funerailles' => 'Funérailles',
    ];

    public const STATUTS = [
        'recue' => 'Reçue',
        'en_preparation' => 'En préparation',
        'programmee' => 'Programmée',
        'celebree' => 'Célébrée',
        'refusee' => 'Refusée',
    ];

    protected $table = 'demandes_sacrement';

    protected $fillable = [
        'paroisse_id',
        'type',
        'nom_demandeur',
        'telephone',
        'nom_concerne',
        'date_souhaitee',
        'message',
        'statut',
        'date_programmee',
        'motif_refus',
        'traitee_par',
    ];

    protected function casts(): array
    {
        return ['date_souhaitee' => 'date', 'date_programmee' => 'date'];
    }
}
