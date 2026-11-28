<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Capture d'écran jointe à un ticket : stockée chiffrée, hors du dossier public.
 */
class TicketPieceJointe extends Model
{
    protected $table = 'ticket_pieces_jointes';

    protected $fillable = ['ticket_id', 'ticket_message_id', 'chemin', 'nom', 'taille'];

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(TicketSupport::class, 'ticket_id');
    }
}
