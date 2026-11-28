<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Message d'un ticket. Une note « interne » n'est jamais montrée au demandeur.
 */
class TicketMessage extends Model
{
    protected $table = 'ticket_messages';

    protected $fillable = ['ticket_id', 'user_id', 'auteur', 'interne', 'message'];

    protected function casts(): array
    {
        return ['interne' => 'boolean'];
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(TicketSupport::class, 'ticket_id');
    }

    public function auteurUtilisateur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function piecesJointes(): HasMany
    {
        return $this->hasMany(TicketPieceJointe::class, 'ticket_message_id');
    }
}
