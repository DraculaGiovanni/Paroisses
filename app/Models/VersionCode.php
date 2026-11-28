<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Instantané d'un fichier modifié en ligne. L'historique n'est jamais écrasé :
 * une restauration crée une nouvelle version.
 */
class VersionCode extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'versions_code';

    protected $fillable = [
        'chemin', 'user_id', 'origine', 'message', 'hash', 'taille', 'contenu',
        'github_statut', 'github_commit', 'github_message',
    ];

    public function auteur(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
