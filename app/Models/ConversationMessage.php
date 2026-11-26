<?php

namespace App\Models;

use App\Casts\ChiffreTolerant;
use Database\Factories\ConversationMessageFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Message d'une conversation fidèle ↔ curé. L'isolation se fait explicitement
 * par paroisse_id et fidele_id (voir MessagerieService), sans scope global :
 * le fidèle n'a pas de paroisse d'équipe.
 */
class ConversationMessage extends Model
{
    /** @use HasFactory<ConversationMessageFactory> */
    use HasFactory;

    public const SENS_FIDELE = 'fidele';

    public const SENS_CURE = 'cure';

    protected $fillable = [
        'paroisse_id',
        'fidele_id',
        'auteur_id',
        'sens',
        'type',
        'corps',
        'reponse_a_id',
        'fichier_chemin',
        'fichier_nom',
        'fichier_mime',
        'fichier_taille',
        'fichier_chiffre',
        'duree',
        'lu_le',
        'supprime_le',
    ];

    protected function casts(): array
    {
        return [
            'corps' => ChiffreTolerant::class,
            'fichier_nom' => ChiffreTolerant::class,
            'fichier_chiffre' => 'boolean',
            'lu_le' => 'datetime',
            'supprime_le' => 'datetime',
            'fichier_taille' => 'integer',
            'duree' => 'integer',
        ];
    }

    public function scopeConversation(Builder $query, int $paroisseId, int $fideleId): Builder
    {
        return $query->where('paroisse_id', $paroisseId)->where('fidele_id', $fideleId);
    }

    public function reponseA(): BelongsTo
    {
        return $this->belongsTo(self::class, 'reponse_a_id');
    }

    public function fidele(): BelongsTo
    {
        return $this->belongsTo(User::class, 'fidele_id');
    }

    public function auteur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'auteur_id');
    }

    public function paroisse(): BelongsTo
    {
        return $this->belongsTo(Paroisse::class);
    }

    public function estSupprime(): bool
    {
        return $this->supprime_le !== null;
    }

    public function aUnFichier(): bool
    {
        return $this->fichier_chemin !== null && ! $this->estSupprime();
    }
}
