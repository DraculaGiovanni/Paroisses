<?php

namespace App\Services;

use App\Models\RendezVous;
use App\Models\Tache;
use App\Models\User;
use App\Support\Permission;
use Illuminate\Support\Carbon;

/**
 * Assemble les événements de l'agenda d'un utilisateur : ses tâches privées
 * et les rendez-vous qui le concernent, en lecture seule.
 */
class AgendaService
{
    public const VUES = ['mois', 'semaine', 'jour'];

    /**
     * Plage de jours affichée pour une vue : semaines complètes, lundi en premier.
     *
     * @return array{0: Carbon, 1: Carbon}
     */
    public function plage(string $vue, Carbon $date): array
    {
        return match ($vue) {
            'jour' => [$date->copy()->startOfDay(), $date->copy()->startOfDay()],
            'semaine' => [
                $date->copy()->startOfWeek(Carbon::MONDAY),
                $date->copy()->endOfWeek(Carbon::SUNDAY)->startOfDay(),
            ],
            default => [
                $date->copy()->startOfMonth()->startOfWeek(Carbon::MONDAY),
                $date->copy()->endOfMonth()->endOfWeek(Carbon::SUNDAY)->startOfDay(),
            ],
        };
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function evenements(User $user, Carbon $debut, Carbon $fin): array
    {
        $evenements = [...$this->taches($user, $debut, $fin), ...$this->rendezVous($user, $debut, $fin)];

        usort($evenements, fn (array $a, array $b): int => [$a['date'], $a['debut']] <=> [$b['date'], $b['debut']]);

        return $evenements;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function taches(User $user, Carbon $debut, Carbon $fin): array
    {
        $evenements = [];

        $taches = Tache::query()
            ->where('user_id', $user->id)
            ->where('date', '<=', $fin->toDateString())
            ->get();

        foreach ($taches as $tache) {
            foreach ($tache->datesEntre($debut, $fin) as $date) {
                $evenements[] = [
                    'cle' => 'tache-'.$tache->id.'-'.$date,
                    'type' => 'tache',
                    'id' => $tache->id,
                    'titre' => $tache->titre,
                    'description' => $tache->description,
                    'date' => $date,
                    'debut' => $tache->heure,
                    'fin' => $tache->duree_minutes
                        ? $tache->debutLe($date)->addMinutes($tache->duree_minutes)->format('H:i')
                        : null,
                    'couleur' => $tache->couleur,
                    'fait' => $tache->estFaitePour($date),
                    'recurrence' => $tache->recurrence,
                    'rappel_minutes' => $tache->rappel_minutes,
                    'duree_minutes' => $tache->duree_minutes,
                    'date_origine' => $tache->date->toDateString(),
                    'lien' => null,
                ];
            }
        }

        return $evenements;
    }

    /**
     * Fidèle : ses propres rendez-vous. Curé, admin et secrétariat habilité :
     * les rendez-vous validés de leur paroisse. Super admin : aucun.
     *
     * @return list<array<string, mixed>>
     */
    private function rendezVous(User $user, Carbon $debut, Carbon $fin): array
    {
        $requete = RendezVous::query()->withoutGlobalScope('paroisse')
            ->whereBetween('date_rdv', [$debut->toDateString(), $fin->toDateString()]);

        if ($user->isFidele()) {
            $requete->where('user_id', $user->id)
                ->whereIn('statut', ['en_attente', ...RappelService::STATUTS_RENDEZ_VOUS_ACTIFS])
                ->with('paroisse:id,slug');
        } elseif ($user->paroisse_id !== null && $user->hasPermission(Permission::RendezVousGerer) && ! $user->isSuperAdmin()) {
            $requete->where('paroisse_id', $user->paroisse_id)
                ->whereIn('statut', RappelService::STATUTS_RENDEZ_VOUS_ACTIFS)
                ->with('user:id,name');
        } else {
            return [];
        }

        return $requete->get()->map(function (RendezVous $rendezVous) use ($user): array {
            return [
                'cle' => 'rdv-'.$rendezVous->id,
                'type' => 'rendez_vous',
                'id' => $rendezVous->id,
                'titre' => $user->isFidele()
                    ? 'Rendez-vous avec le curé'
                    : 'Rendez-vous : '.($rendezVous->user?->name ?? 'Fidèle'),
                'description' => $rendezVous->motif,
                'date' => $rendezVous->date_rdv->toDateString(),
                'debut' => substr((string) $rendezVous->heure_debut, 0, 5),
                'fin' => $rendezVous->heure_fin ? substr((string) $rendezVous->heure_fin, 0, 5) : null,
                'couleur' => '#b45309',
                'fait' => false,
                'statut' => $rendezVous->statut,
                'statut_label' => RendezVous::STATUTS[$rendezVous->statut] ?? $rendezVous->statut,
                'lien' => $user->isFidele()
                    ? ($rendezVous->paroisse ? route('paroisse.rendezvous.index', $rendezVous->paroisse->slug) : null)
                    : route('admin.rendezvous.index'),
            ];
        })->all();
    }
}
