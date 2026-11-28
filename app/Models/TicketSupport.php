<?php

namespace App\Models;

use Database\Factories\TicketSupportFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * Demande d'aide adressée au support. Volontairement sans portée de paroisse :
 * le demandeur ne voit que SES tickets, le support voit tous les tickets.
 */
class TicketSupport extends Model
{
    /** @use HasFactory<TicketSupportFactory> */
    use HasFactory;

    protected $table = 'tickets_support';

    protected $fillable = [
        'reference',
        'user_id',
        'paroisse_id',
        'role_demandeur',
        'categorie',
        'priorite',
        'sujet',
        'description',
        'statut',
        'contexte',
        'assigne_a',
        'reponse_non_lue',
        'derniere_activite_le',
        'resolu_le',
    ];

    protected function casts(): array
    {
        return [
            'contexte' => 'array',
            'reponse_non_lue' => 'boolean',
            'derniere_activite_le' => 'datetime',
            'resolu_le' => 'datetime',
        ];
    }

    public static function genererReference(): string
    {
        do {
            $reference = 'TS-'.Str::upper(Str::random(6));
        } while (self::query()->where('reference', $reference)->exists());

        return $reference;
    }

    public function estTermine(): bool
    {
        return in_array($this->statut, ['resolu', 'ferme'], true);
    }

    public function demandeur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function paroisse(): BelongsTo
    {
        return $this->belongsTo(Paroisse::class)->withoutGlobalScopes();
    }

    public function assigne(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigne_a');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(TicketMessage::class, 'ticket_id');
    }

    public function piecesJointes(): HasMany
    {
        return $this->hasMany(TicketPieceJointe::class, 'ticket_id');
    }
}
