<?php

namespace App\Models;

use Database\Factories\TacheFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Tâche personnelle : strictement privée, rattachée à un seul utilisateur.
 * Pas de paroisse ni de scope partagé : l'accès passe par TachePolicy.
 */
class Tache extends Model
{
    /** @use HasFactory<TacheFactory> */
    use HasFactory;

    public const TIMEZONE = 'Africa/Porto-Novo';

    public const RECURRENCES = [
        'aucune' => 'Aucune',
        'quotidienne' => 'Quotidienne',
        'hebdomadaire' => 'Hebdomadaire',
    ];

    /** Délais de rappel proposés, en minutes (0 = aucun). */
    public const RAPPELS_MINUTES = [0, 5, 15, 30, 60];

    public const COULEURS = ['#7c3aed', '#2563eb', '#0f766e', '#b45309', '#be123c', '#475569'];

    protected $table = 'taches';

    protected $fillable = [
        'user_id',
        'titre',
        'description',
        'date',
        'heure',
        'duree_minutes',
        'couleur',
        'recurrence',
        'rappel_minutes',
        'statut',
        'occurrences_faites',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'duree_minutes' => 'integer',
            'rappel_minutes' => 'integer',
            'occurrences_faites' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function rappels(): HasMany
    {
        return $this->hasMany(Reminder::class);
    }

    public function estRecurrente(): bool
    {
        return $this->recurrence !== 'aucune';
    }

    /**
     * Dates (Y-m-d) des occurrences comprises entre deux jours inclus.
     *
     * @return list<string>
     */
    public function datesEntre(Carbon $debut, Carbon $fin): array
    {
        $premiere = $this->date->copy()->startOfDay();
        $debut = $debut->copy()->startOfDay();
        $fin = $fin->copy()->startOfDay();

        if (! $this->estRecurrente()) {
            return $premiere->betweenIncluded($debut, $fin) ? [$premiere->toDateString()] : [];
        }

        $pas = $this->recurrence === 'quotidienne' ? 1 : 7;
        $courante = $premiere->copy();

        if ($debut->greaterThan($premiere)) {
            $ecart = (int) $premiere->diffInDays($debut);
            $courante = $premiere->copy()->addDays((int) (ceil($ecart / $pas) * $pas));
        }

        $dates = [];

        while ($courante->lessThanOrEqualTo($fin)) {
            $dates[] = $courante->toDateString();
            $courante->addDays($pas);
        }

        return $dates;
    }

    public function debutLe(string $date): Carbon
    {
        return Carbon::parse($date.' '.$this->heure, self::TIMEZONE);
    }

    public function estFaitePour(string $date): bool
    {
        if (! $this->estRecurrente()) {
            return $this->statut === 'fait';
        }

        return in_array($date, $this->occurrences_faites ?? [], true);
    }

    public function definirFaite(string $date, bool $faite): void
    {
        if (! $this->estRecurrente()) {
            $this->statut = $faite ? 'fait' : 'a_faire';
            $this->save();

            return;
        }

        $faites = collect($this->occurrences_faites ?? [])->reject(fn (string $d): bool => $d === $date);

        if ($faite) {
            $faites->push($date);
        }

        $this->occurrences_faites = $faites->sort()->values()->take(-400)->all();
        $this->save();
    }

    /**
     * Prochaines occurrences non terminées dont le début n'est pas antérieur à `$depuis`.
     *
     * @return list<Carbon>
     */
    public function prochainesOccurrences(Carbon $depuis, int $nombre = 2): array
    {
        $jours = $this->datesEntre($depuis->copy()->startOfDay(), $depuis->copy()->addDays(8));
        $resultat = [];

        foreach ($jours as $jour) {
            $debut = $this->debutLe($jour);

            if ($debut->lessThan($depuis) || $this->estFaitePour($jour)) {
                continue;
            }

            $resultat[] = $debut;

            if (count($resultat) >= $nombre) {
                break;
            }
        }

        return $resultat;
    }
}
