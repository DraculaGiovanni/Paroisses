<?php

namespace App\Models;

use App\Models\Concerns\BelongsToParoisse;
use Database\Factories\RendezVousFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class RendezVous extends Model
{
    /** @use HasFactory<RendezVousFactory> */
    use BelongsToParoisse, HasFactory;

    public const STATUTS = [
        'en_attente' => 'En attente',
        'valide' => 'Validé',
        'refuse' => 'Refusé',
        'annule' => 'Annulé',
        'deplace' => 'Déplacé',
        'creneau_indisponible' => 'Créneau indisponible',
    ];

    protected $table = 'rendez_vous';

    /** @var array<string, list<string>> */
    public const TRANSITIONS = [
        'en_attente' => ['valide', 'refuse', 'annule', 'deplace', 'creneau_indisponible'],
        'creneau_indisponible' => ['annule'],
        'valide' => ['annule', 'deplace'],
        'refuse' => [],
        'annule' => [],
        'deplace' => ['annule'],
    ];

    protected $fillable = [
        'paroisse_id',
        'creneau_id',
        'user_id',
        'date_rdv',
        'heure_debut',
        'heure_fin',
        'motif',
        'statut',
        'traitee_par',
        'date_traitement',
        'motif_refus',
    ];

    protected function casts(): array
    {
        return [
            'date_rdv' => 'date',
            'date_traitement' => 'datetime',
        ];
    }

    public function creneau(): BelongsTo
    {
        return $this->belongsTo(Creneau::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function traiteePar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'traitee_par');
    }

    /** @return list<string> */
    public function transitionsDisponibles(): array
    {
        return self::TRANSITIONS[$this->statut] ?? [];
    }

    public function peutPasserA(string $statut): bool
    {
        return in_array($statut, $this->transitionsDisponibles(), true);
    }

    public function scopeFuturs(Builder $query): Builder
    {
        return $query->whereDate('date_rdv', '>=', Carbon::today('Africa/Porto-Novo')->toDateString());
    }
}
