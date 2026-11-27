<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * État d'une conversation fidèle ↔ curé : le premier message d'un fidèle ouvre une
 * demande « en attente » ; le curé l'accepte (échanges libres) ou la refuse.
 * L'isolation se fait explicitement par paroisse_id et fidele_id (voir MessagerieService).
 */
class Conversation extends Model
{
    public const EN_ATTENTE = 'en_attente';

    public const ACCEPTEE = 'acceptee';

    public const REFUSEE = 'refusee';

    protected $fillable = ['paroisse_id', 'fidele_id', 'statut', 'decide_le', 'decide_par'];

    protected function casts(): array
    {
        return ['decide_le' => 'datetime'];
    }
}
