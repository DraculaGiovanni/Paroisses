<?php

namespace App\Models;

use App\Models\Concerns\BelongsToParoisse;
use Database\Factories\MessageCureFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MessageCure extends Model
{
    /** @use HasFactory<MessageCureFactory> */
    use BelongsToParoisse, HasFactory;

    protected $table = 'messages_cure';

    public const STATUTS = [
        'nouveau' => 'Nouveau',
        'lu' => 'Lu',
        'traite' => 'Traité',
    ];

    protected $fillable = [
        'paroisse_id',
        'user_id',
        'destinataire_id',
        'anonyme',
        'message',
        'reponse',
        'repondu_le',
        'statut',
        'date_lecture',
    ];

    protected function casts(): array
    {
        return [
            'anonyme' => 'boolean',
            'date_lecture' => 'datetime',
            'repondu_le' => 'datetime',
        ];
    }

    public function scopeNouveaux(Builder $query): Builder
    {
        return $query->where('statut', 'nouveau');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function destinataire(): BelongsTo
    {
        return $this->belongsTo(User::class, 'destinataire_id');
    }
}
