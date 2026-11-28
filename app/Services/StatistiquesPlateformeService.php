<?php

namespace App\Services;

use App\Models\Paroisse;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Statistiques d'utilisation de la plateforme pour le super admin.
 *
 * Règles : AUCUNE donnée financière (dons, quêtes, paiements, cotisations), aucun nom, e-mail ou
 * téléphone dans les résultats. Le support, les comptes de test et les paroisses de test sont exclus.
 * Les regroupements se font en PHP à partir de requêtes simples et indexées, pour rester identiques
 * sur MySQL (production) et SQLite (tests).
 */
class StatistiquesPlateformeService
{
    public const PERIODES = [30, 90, 365];

    private const LIBELLES_ROLES = [
        'fidele' => 'Fidèles',
        'secretariat' => 'Secrétariat',
        'admin' => 'Administrateurs',
        'super_admin' => 'Super administrateurs',
    ];

    /**
     * @return array<string, mixed>
     */
    public function pour(int $periode, bool $rafraichir = false): array
    {
        $periode = in_array($periode, self::PERIODES, true) ? $periode : 30;
        $cle = "stats:plateforme:{$periode}";

        if ($rafraichir) {
            Cache::forget($cle);
        }

        return Cache::remember($cle, 600, fn (): array => $this->calculer($periode));
    }

    /**
     * @return array<string, mixed>
     */
    public function calculer(int $periode): array
    {
        $aujourdhui = CarbonImmutable::now(config('statistiques.fuseau'))->startOfDay();
        $debut = $aujourdhui->subDays($periode - 1);

        return [
            'periode' => $periode,
            'genere_le' => CarbonImmutable::now(config('statistiques.fuseau'))->format('d/m/Y H:i'),
            'kpis' => $this->kpis($aujourdhui, $debut),
            'evolution_utilisateurs' => $this->evolutionUtilisateurs($debut, $aujourdhui),
            'inscrits' => $this->inscrits($aujourdhui),
            'roles' => $this->roles(),
            'paroisses_utilisateurs' => $this->paroissesUtilisateurs(),
            'activite' => $this->activite($aujourdhui, $debut),
            'connexions_par_jour' => $this->connexionsParJour($debut, $aujourdhui),
            'heatmap' => $this->heatmap($debut, $aujourdhui),
            'paroisses_actives' => $this->paroissesActives($aujourdhui),
            'fonctionnalites' => $this->fonctionnalites($debut, $aujourdhui),
        ];
    }

    /**
     * Utilisateurs réels : ni support, ni compte de test, ni rattaché à une paroisse de test.
     *
     * @return Builder<User>
     */
    private function utilisateurs(): Builder
    {
        $paroissesTest = Paroisse::query()->where('est_test', true)->select('id');

        return User::query()
            ->where('role', '<>', 'support')
            ->whereNull('compte_test_de')
            ->where(fn (Builder $q) => $q->whereNull('paroisse_id')->orWhereNotIn('paroisse_id', $paroissesTest))
            ->where(fn (Builder $q) => $q->whereNull('paroisse_suivie_id')->orWhereNotIn('paroisse_suivie_id', clone $paroissesTest));
    }

    /**
     * @return array<string, int>
     */
    private function kpis(CarbonImmutable $aujourdhui, CarbonImmutable $debut): array
    {
        return [
            'utilisateurs_total' => $this->utilisateurs()->count(),
            'nouveaux_sur_periode' => $this->utilisateurs()->where('created_at', '>=', $debut->format('Y-m-d H:i:s'))->count(),
            'dau' => $this->actifs($aujourdhui, $aujourdhui),
            'wau' => $this->actifs($aujourdhui->subDays(6), $aujourdhui),
            'mau' => $this->actifs($aujourdhui->subDays(29), $aujourdhui),
            'connexions_sur_periode' => DB::table('connexions')->where('connecte_le', '>=', $debut->format('Y-m-d H:i:s'))->count(),
        ];
    }

    private function actifs(CarbonImmutable $du, CarbonImmutable $au): int
    {
        return (int) DB::table('activite_horaire')->whereBetween('jour', [$du->toDateString(), $au->toDateString()])->distinct()->count('user_id');
    }

    /**
     * @return array{labels: list<string>, valeurs: list<int>}
     */
    private function evolutionUtilisateurs(CarbonImmutable $debut, CarbonImmutable $fin): array
    {
        $cumul = $this->utilisateurs()->where('created_at', '<', $debut->format('Y-m-d H:i:s'))->count();
        $parJour = $this->inscriptionsParJour($debut, $fin);
        $labels = [];
        $valeurs = [];

        for ($jour = $debut; $jour <= $fin; $jour = $jour->addDay()) {
            $cumul += $parJour[$jour->toDateString()] ?? 0;
            $labels[] = $jour->toDateString();
            $valeurs[] = $cumul;
        }

        return ['labels' => $labels, 'valeurs' => $valeurs];
    }

    /**
     * @return array<string, int>
     */
    private function inscriptionsParJour(CarbonImmutable $debut, CarbonImmutable $fin): array
    {
        return $this->utilisateurs()
            ->whereBetween('created_at', [$debut->format('Y-m-d H:i:s'), $fin->endOfDay()->format('Y-m-d H:i:s')])
            ->selectRaw('date(created_at) as jour, count(*) as n')
            ->groupBy('jour')
            ->pluck('n', 'jour')
            ->map(fn ($n): int => (int) $n)
            ->all();
    }

    /**
     * @return array{jour: array{labels: list<string>, valeurs: list<int>}, semaine: array{labels: list<string>, valeurs: list<int>}, mois: array{labels: list<string>, valeurs: list<int>}}
     */
    private function inscrits(CarbonImmutable $aujourdhui): array
    {
        $debutMois = $aujourdhui->startOfMonth()->subMonths(11);
        $parJour = $this->inscriptionsParJour($debutMois, $aujourdhui);

        $jours = ['labels' => [], 'valeurs' => []];
        for ($jour = $aujourdhui->subDays(29); $jour <= $aujourdhui; $jour = $jour->addDay()) {
            $jours['labels'][] = $jour->toDateString();
            $jours['valeurs'][] = $parJour[$jour->toDateString()] ?? 0;
        }

        $semaines = ['labels' => [], 'valeurs' => []];
        $debutSemaine = $aujourdhui->startOfWeek()->subWeeks(11);
        for ($i = 0; $i < 12; $i++) {
            $d = $debutSemaine->addWeeks($i);
            $semaines['labels'][] = $d->toDateString();
            $semaines['valeurs'][] = $this->sommeJours($parJour, $d, $d->addDays(6));
        }

        $mois = ['labels' => [], 'valeurs' => []];
        for ($i = 0; $i < 12; $i++) {
            $d = $debutMois->addMonths($i);
            $mois['labels'][] = $d->format('Y-m');
            $mois['valeurs'][] = $this->sommeJours($parJour, $d, $d->endOfMonth());
        }

        return ['jour' => $jours, 'semaine' => $semaines, 'mois' => $mois];
    }

    /**
     * @param  array<string, int>  $parJour
     */
    private function sommeJours(array $parJour, CarbonImmutable $du, CarbonImmutable $au): int
    {
        $somme = 0;
        for ($jour = $du->startOfDay(); $jour <= $au; $jour = $jour->addDay()) {
            $somme += $parJour[$jour->toDateString()] ?? 0;
        }

        return $somme;
    }

    /**
     * @return list<array{libelle: string, valeur: int}>
     */
    private function roles(): array
    {
        $comptes = $this->utilisateurs()->selectRaw('role, count(*) as n')->groupBy('role')->pluck('n', 'role');

        return collect(self::LIBELLES_ROLES)
            ->map(fn (string $libelle, string $role): array => ['libelle' => $libelle, 'valeur' => (int) ($comptes[$role] ?? 0)])
            ->values()
            ->all();
    }

    /**
     * @return list<array{libelle: string, valeur: int}>
     */
    private function paroissesUtilisateurs(): array
    {
        $parParoisse = $this->utilisateurs()
            ->selectRaw('coalesce(paroisse_id, paroisse_suivie_id) as pid, count(*) as n')
            ->groupBy('pid')
            ->get()
            ->filter(fn ($ligne) => $ligne->pid !== null)
            ->sortByDesc('n')
            ->values();

        return $this->topEtAutres($parParoisse, 'pid', 'n');
    }

    /**
     * @param  Collection<int, mixed>  $lignes
     * @return list<array{libelle: string, valeur: int}>
     */
    private function topEtAutres(Collection $lignes, string $cle, string $valeur, int $limite = 10): array
    {
        $noms = Paroisse::query()->whereIn('id', $lignes->pluck($cle))->pluck('nom', 'id');
        $resultat = $lignes->take($limite)->map(fn ($ligne): array => [
            'libelle' => (string) ($noms[$ligne->{$cle}] ?? 'Paroisse'),
            'valeur' => (int) $ligne->{$valeur},
        ])->values()->all();

        $autres = (int) $lignes->slice($limite)->sum($valeur);
        if ($autres > 0) {
            $resultat[] = ['libelle' => 'Autres', 'valeur' => $autres];
        }

        return $resultat;
    }

    /**
     * @return array{dau: array{labels: list<string>, valeurs: list<int>}, wau: array{labels: list<string>, valeurs: list<int>}, mau: array{labels: list<string>, valeurs: list<int>}}
     */
    private function activite(CarbonImmutable $aujourdhui, CarbonImmutable $debut): array
    {
        $parJour = DB::table('activite_horaire')
            ->whereBetween('jour', [$debut->toDateString(), $aujourdhui->toDateString()])
            ->selectRaw('jour, count(distinct user_id) as n')
            ->groupBy('jour')
            ->pluck('n', 'jour');

        $dau = ['labels' => [], 'valeurs' => []];
        for ($jour = $debut; $jour <= $aujourdhui; $jour = $jour->addDay()) {
            $dau['labels'][] = $jour->toDateString();
            $dau['valeurs'][] = (int) ($parJour[$jour->toDateString()] ?? 0);
        }

        $wau = ['labels' => [], 'valeurs' => []];
        $debutSemaine = $aujourdhui->startOfWeek()->subWeeks(11);
        for ($i = 0; $i < 12; $i++) {
            $d = $debutSemaine->addWeeks($i);
            $wau['labels'][] = $d->toDateString();
            $wau['valeurs'][] = $this->actifs($d, $d->addDays(6));
        }

        $mau = ['labels' => [], 'valeurs' => []];
        $debutMois = $aujourdhui->startOfMonth()->subMonths(11);
        for ($i = 0; $i < 12; $i++) {
            $d = $debutMois->addMonths($i);
            $mau['labels'][] = $d->format('Y-m');
            $mau['valeurs'][] = $this->actifs($d, $d->endOfMonth());
        }

        return ['dau' => $dau, 'wau' => $wau, 'mau' => $mau];
    }

    /**
     * @return array{labels: list<string>, valeurs: list<int>}
     */
    private function connexionsParJour(CarbonImmutable $debut, CarbonImmutable $fin): array
    {
        $parJour = DB::table('connexions')
            ->whereBetween('connecte_le', [$debut->format('Y-m-d H:i:s'), $fin->endOfDay()->format('Y-m-d H:i:s')])
            ->selectRaw('date(connecte_le) as jour, count(*) as n')
            ->groupBy('jour')
            ->pluck('n', 'jour');

        $resultat = ['labels' => [], 'valeurs' => []];
        for ($jour = $debut; $jour <= $fin; $jour = $jour->addDay()) {
            $resultat['labels'][] = $jour->toDateString();
            $resultat['valeurs'][] = (int) ($parJour[$jour->toDateString()] ?? 0);
        }

        return $resultat;
    }

    /**
     * Moyenne d'utilisateurs distincts par créneau (jour de la semaine × heure) : lundi = 0.
     *
     * @return array{matrice: list<list<float>>, max: float}
     */
    private function heatmap(CarbonImmutable $debut, CarbonImmutable $fin): array
    {
        $somme = array_fill(0, 7, array_fill(0, 24, 0));
        $occurrences = array_fill(0, 7, 0);

        for ($jour = $debut; $jour <= $fin; $jour = $jour->addDay()) {
            $occurrences[$jour->dayOfWeekIso - 1]++;
        }

        // Une ligne par utilisateur et par heure : le nombre de lignes = le nombre d'utilisateurs distincts.
        DB::table('activite_horaire')
            ->whereBetween('jour', [$debut->toDateString(), $fin->toDateString()])
            ->selectRaw('jour, heure, count(*) as n')
            ->groupBy('jour', 'heure')
            ->get()
            ->each(function ($ligne) use (&$somme): void {
                $indice = CarbonImmutable::parse($ligne->jour)->dayOfWeekIso - 1;
                $somme[$indice][(int) $ligne->heure] += (int) $ligne->n;
            });

        $max = 0.0;
        $matrice = [];
        foreach ($somme as $indice => $heures) {
            $matrice[$indice] = array_map(function (int $total) use ($occurrences, $indice, &$max): float {
                $moyenne = $occurrences[$indice] > 0 ? round($total / $occurrences[$indice], 1) : 0.0;
                $max = max($max, $moyenne);

                return $moyenne;
            }, $heures);
        }

        return ['matrice' => $matrice, 'max' => $max];
    }

    /**
     * @return list<array{nom: string, actifs: int, nouveaux: int}>
     */
    private function paroissesActives(CarbonImmutable $aujourdhui): array
    {
        $du = $aujourdhui->subDays(29);
        $paroissesTest = Paroisse::query()->where('est_test', true)->pluck('id');

        $actifs = DB::table('activite_horaire')
            ->whereBetween('jour', [$du->toDateString(), $aujourdhui->toDateString()])
            ->whereNotNull('paroisse_id')
            ->whereNotIn('paroisse_id', $paroissesTest)
            ->selectRaw('paroisse_id, count(distinct user_id) as n')
            ->groupBy('paroisse_id')
            ->orderByDesc('n')
            ->limit(10)
            ->get();

        $noms = Paroisse::query()->whereIn('id', $actifs->pluck('paroisse_id'))->pluck('nom', 'id');
        $nouveaux = $this->utilisateurs()
            ->where('created_at', '>=', $du->format('Y-m-d H:i:s'))
            ->selectRaw('coalesce(paroisse_id, paroisse_suivie_id) as pid, count(*) as n')
            ->groupBy('pid')
            ->pluck('n', 'pid');

        return $actifs->map(fn ($ligne): array => [
            'nom' => (string) ($noms[$ligne->paroisse_id] ?? 'Paroisse'),
            'actifs' => (int) $ligne->n,
            'nouveaux' => (int) ($nouveaux[$ligne->paroisse_id] ?? 0),
        ])->values()->all();
    }

    /**
     * Utilisateurs distincts par fonctionnalité, hors fonctionnalités financières (jamais montrées au super admin).
     *
     * @return list<array{libelle: string, valeur: int}>
     */
    private function fonctionnalites(CarbonImmutable $debut, CarbonImmutable $fin): array
    {
        $definitions = collect((array) config('statistiques.fonctionnalites'))->reject(fn (array $d): bool => $d['financier']);

        return DB::table('usage_fonctionnalites')
            ->whereBetween('jour', [$debut->toDateString(), $fin->toDateString()])
            ->whereIn('fonctionnalite', $definitions->keys())
            ->selectRaw('fonctionnalite, count(distinct user_id) as n')
            ->groupBy('fonctionnalite')
            ->orderByDesc('n')
            ->get()
            ->map(fn ($ligne): array => ['libelle' => (string) $definitions[$ligne->fonctionnalite]['label'], 'valeur' => (int) $ligne->n])
            ->values()
            ->all();
    }
}
