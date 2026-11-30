<?php

namespace App\Models;

use App\Models\Concerns\BelongsToParoisse;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IntentionMesse extends Model
{
    use BelongsToParoisse, HasFactory;

    public const TYPES = [
        'defunt' => 'Défunt',
        'action_de_grace' => 'Action de grâce',
        'sante' => 'Santé',
        'anniversaire_deces' => 'Anniversaire de décès',
        'autre' => 'Autre',
    ];

    public const STATUTS = [
        'recue' => 'Reçue',
        'confirmee' => 'Confirmée',
        'programmee' => 'Programmée',
        'celebree' => 'Célébrée',
        'refusee' => 'Refusée',
        'annulee' => 'Annulée',
    ];

    /**
     * Transitions autorisées entre statuts.
     *
     * @var array<string, list<string>>
     */
    public const TRANSITIONS = [
        'recue' => ['confirmee', 'programmee', 'refusee', 'annulee'],
        'confirmee' => ['programmee', 'refusee', 'annulee'],
        'programmee' => ['celebree', 'annulee'],
        'celebree' => [],
        'refusee' => [],
        'annulee' => [],
    ];

    public const PAIEMENT_STATUTS = [
        'non_requis' => 'Aucune offrande demandée',
        'en_attente' => 'Paiement attendu',
        'preuve_envoyee' => 'Preuve à vérifier',
        'valide' => 'Paiement validé',
        'refuse' => 'Preuve refusée',
    ];

    public const NOM_ANONYME = 'Demandeur anonymisé';

    protected $table = 'intentions_messe';

    protected $fillable = [
        'paroisse_id',
        'code_suivi',
        'nom_demandeur',
        'telephone',
        'type',
        'intention',
        'montant',
        'paiement_statut',
        'preuve_chemin',
        'reference_paiement',
        'numero_payeur',
        'sms_paiement',
        'preuve_hash',
        'preuve_envoyee_le',
        'paiement_verifie_le',
        'paiement_verifie_par',
        'paiement_motif_refus',
        'date_souhaitee',
        'horaire_id',
        'statut',
        'date_programmee',
        'horaire_programme_id',
        'motif_refus',
        'traitee_par',
    ];

    protected function casts(): array
    {
        return [
            'date_souhaitee' => 'date',
            'date_programmee' => 'date',
            'montant' => 'integer',
            'sms_paiement' => 'encrypted',
            'preuve_envoyee_le' => 'datetime',
            'paiement_verifie_le' => 'datetime',
        ];
    }

    public function horaire(): BelongsTo
    {
        return $this->belongsTo(Horaire::class);
    }

    public function horaireProgramme(): BelongsTo
    {
        return $this->belongsTo(Horaire::class, 'horaire_programme_id');
    }

    public function traiteePar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'traitee_par');
    }

    /**
     * @return list<string>
     */
    public function transitionsDisponibles(): array
    {
        return self::TRANSITIONS[$this->statut] ?? [];
    }

    public function peutPasserA(string $statut): bool
    {
        return in_array($statut, $this->transitionsDisponibles(), true);
    }

    public function typeLabel(): string
    {
        if (array_key_exists($this->type, self::TYPES)) {
            return self::TYPES[$this->type];
        }

        $type = TypeMesse::forParoisse($this->paroisse_id)->find($this->type);

        return $type?->nom ?? $this->type;
    }
}
