<?php

namespace App\Services;

use App\Models\CauseDon;
use App\Models\Don;
use App\Models\IntentionMesse;
use App\Models\Quete;
use Carbon\CarbonImmutable;

/**
 * Chiffres financiers d'UNE paroisse (FCFA). Réservé à l'équipe de cette paroisse :
 * ni le super admin ni le support n'y ont accès. Seuls les montants confirmés comptent.
 */
class FinancesParoisseService
{
    public const SOURCES = [
        'quetes' => 'Quêtes',
        'denier' => 'Denier du culte',
        'dons' => 'Dons',
        'intentions' => 'Offrandes de messe',
    ];

    /**
     * @return array{
     *     mois: list<string>,
     *     series: array<string, list<int>>,
     *     totaux: array<string, int>,
     *     total: int,
     *     total_mois_courant: int,
     *     total_mois_precedent: int,
     *     objectifs: list<array{id: int, titre: string, objectif: int, collecte: int, pourcentage: int}>,
     *     a_verifier: array{dons: int, intentions: int},
     *     genere_le: string
     * }
     */
    public function pour(int $paroisseId, int $nombreDeMois = 12, ?CarbonImmutable $maintenant = null): array
    {
        $maintenant ??= CarbonImmutable::now('Africa/Porto-Novo');
        $debut = $maintenant->startOfMonth()->subMonths($nombreDeMois - 1);

        $mois = [];
        for ($i = 0; $i < $nombreDeMois; $i++) {
            $mois[] = $debut->addMonths($i)->format('Y-m');
        }

        $series = array_fill_keys(array_keys(self::SOURCES), array_fill(0, $nombreDeMois, 0));
        $placer = function (string $source, ?string $date, int $montant) use (&$series, $mois): void {
            $index = $date === null ? false : array_search(substr($date, 0, 7), $mois, true);

            if ($index !== false) {
                $series[$source][$index] += $montant;
            }
        };

        Quete::query()->where('paroisse_id', $paroisseId)
            ->whereDate('date', '>=', $debut->toDateString())
            ->get(['date', 'type', 'montant'])
            ->each(fn (Quete $quete) => $placer($quete->type === 'denier' ? 'denier' : 'quetes', $quete->date->toDateString(), $quete->montant));

        Don::query()->where('paroisse_id', $paroisseId)->where('statut', 'confirme')
            ->where('created_at', '>=', $debut)
            ->get(['created_at', 'montant'])
            ->each(fn (Don $don) => $placer('dons', $don->created_at->toDateString(), $don->montant));

        IntentionMesse::query()->where('paroisse_id', $paroisseId)->where('paiement_statut', 'valide')
            ->where('created_at', '>=', $debut)
            ->get(['created_at', 'montant'])
            ->each(fn (IntentionMesse $intention) => $placer('intentions', $intention->created_at->toDateString(), (int) $intention->montant));

        $totaux = array_map('array_sum', $series);
        $parMois = array_map(fn (int $i): int => array_sum(array_column($series, $i)), array_keys($mois));

        return [
            'mois' => $mois,
            'series' => $series,
            'totaux' => $totaux,
            'total' => array_sum($totaux),
            'total_mois_courant' => $parMois[$nombreDeMois - 1] ?? 0,
            'total_mois_precedent' => $parMois[$nombreDeMois - 2] ?? 0,
            'objectifs' => $this->objectifs($paroisseId),
            'a_verifier' => [
                'dons' => Don::query()->where('paroisse_id', $paroisseId)->where('statut', 'en_attente')->count(),
                'intentions' => IntentionMesse::query()->where('paroisse_id', $paroisseId)->where('paiement_statut', 'preuve_envoyee')->count(),
            ],
            'genere_le' => $maintenant->format('d/m/Y H:i'),
        ];
    }

    /**
     * @return list<array{id: int, titre: string, objectif: int, collecte: int, pourcentage: int}>
     */
    private function objectifs(int $paroisseId): array
    {
        $collectes = Don::query()->where('paroisse_id', $paroisseId)->where('statut', 'confirme')
            ->selectRaw('cause_don_id, sum(montant) as total')->groupBy('cause_don_id')
            ->pluck('total', 'cause_don_id');

        return CauseDon::query()->where('paroisse_id', $paroisseId)->where('actif', true)
            ->whereNotNull('objectif')->where('objectif', '>', 0)
            ->orderBy('titre')->get(['id', 'titre', 'objectif'])
            ->map(fn (CauseDon $cause): array => [
                'id' => $cause->id,
                'titre' => $cause->titre,
                'objectif' => $cause->objectif,
                'collecte' => (int) ($collectes[$cause->id] ?? 0),
                'pourcentage' => min(100, (int) round(((int) ($collectes[$cause->id] ?? 0)) / $cause->objectif * 100)),
            ])->all();
    }
}
