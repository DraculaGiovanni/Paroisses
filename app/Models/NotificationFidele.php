<?php

namespace App\Models;

use App\Models\Concerns\BelongsToParoisse;
use Database\Factories\NotificationFideleFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class NotificationFidele extends Model
{
    /** @use HasFactory<NotificationFideleFactory> */
    use BelongsToParoisse, HasFactory;

    protected $table = 'notifications_fidele';

    protected $fillable = [
        'paroisse_id',
        'user_id',
        'type',
        'titre',
        'message',
        'donnees',
        'read_at',
    ];

    protected function casts(): array
    {
        return [
            'donnees' => 'array',
            'read_at' => 'datetime',
        ];
    }

    /**
     * Un fidèle n'a pas de paroisse : ses notifications sont retrouvées par
     * utilisateur, toutes paroisses confondues, sans élargir l'accès des autres rôles.
     */
    public function scopePourUtilisateur(Builder $query, int $userId): Builder
    {
        return $query->withoutGlobalScope('paroisse')
            ->where($query->getModel()->qualifyColumn('user_id'), $userId);
    }

    public function scopeNonLues(Builder $query): Builder
    {
        return $query->whereNull('read_at');
    }

    public function marquerLue(): void
    {
        if ($this->read_at === null) {
            $this->forceFill(['read_at' => Carbon::now('Africa/Porto-Novo')])->save();
        }
    }
}
