<?php

namespace App\Models;

use Database\Factories\ReminderFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Reminder extends Model
{
    /** @use HasFactory<ReminderFactory> */
    use HasFactory;

    public const AVANT = 'avant';

    public const ALARME = 'alarme';

    /** Fenêtre de rattrapage des rappels manqués, en minutes. */
    public const RATTRAPAGE_MINUTES = 10;

    protected $fillable = [
        'user_id',
        'tache_id',
        'rendez_vous_id',
        'type',
        'declenche_le',
        'evenement_le',
        'cle',
        'envoye_le',
        'acquitte_le',
    ];

    protected function casts(): array
    {
        return [
            'declenche_le' => 'datetime',
            'evenement_le' => 'datetime',
            'envoye_le' => 'datetime',
            'acquitte_le' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function tache(): BelongsTo
    {
        return $this->belongsTo(Tache::class);
    }

    public function rendezVous(): BelongsTo
    {
        return $this->belongsTo(RendezVous::class, 'rendez_vous_id');
    }
}
