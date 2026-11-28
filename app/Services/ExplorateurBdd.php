<?php

namespace App\Services;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Lecture et modification encadrées de la base, pour le support. Uniquement le Query Builder :
 * les noms de tables et de colonnes viennent TOUJOURS de la configuration et du schéma, jamais de la saisie.
 */
class ExplorateurBdd
{
    public const MASQUE = '••••';

    public const OPERATEURS = ['=' => 'égal à', 'contient' => 'contient', 'commence' => 'commence par'];

    /**
     * @return array{nom: string, etat: string, masquees: list<string>, secretes: list<string>, partielles: list<string>, modifiables: array<string, list<string>|null>, colonnes: list<string>, cle_primaire: bool}|null
     */
    public function table(string $nom): ?array
    {
        $config = config("support-bdd.tables.{$nom}");

        if (! is_array($config) || ! preg_match('/^[a-z_]+$/', $nom) || ! Schema::hasTable($nom)) {
            return null;
        }

        $colonnes = Schema::getColumnListing($nom);
        $garder = fn (array $liste): array => array_values(array_intersect($liste, $colonnes));

        return [
            'nom' => $nom,
            'etat' => $config['etat'] ?? 'visible',
            'masquees' => $garder($config['masquees'] ?? []),
            'secretes' => $garder($config['secretes'] ?? []),
            'partielles' => $garder($config['partielles'] ?? []),
            'modifiables' => array_intersect_key($config['modifiables'] ?? [], array_flip($colonnes)),
            'colonnes' => $colonnes,
            'cle_primaire' => in_array('id', $colonnes, true),
        ];
    }

    /**
     * @return list<array{nom: string, etat: string, modifiable: bool}>
     */
    public function tables(): array
    {
        $liste = [];

        foreach (array_keys(config('support-bdd.tables')) as $nom) {
            $table = $this->table($nom);

            if ($table !== null) {
                $liste[] = ['nom' => $nom, 'etat' => $table['etat'], 'modifiable' => $table['modifiables'] !== [] && $table['cle_primaire']];
            }
        }

        usort($liste, fn (array $a, array $b): int => [$a['etat'] === 'cachee', $a['nom']] <=> [$b['etat'] === 'cachee', $b['nom']]);

        return $liste;
    }

    /**
     * @param  array{nom: string, masquees: list<string>, partielles: list<string>, colonnes: list<string>}  $table
     * @return list<string>
     */
    public function colonnesLisibles(array $table): array
    {
        return array_values(array_diff($table['colonnes'], $table['masquees']));
    }

    /**
     * @param  array<string, mixed>  $table
     * @param  array{tri?: ?string, sens?: ?string, colonne?: ?string, operateur?: ?string, valeur?: ?string}  $options
     */
    public function lignes(array $table, array $options, int $page): LengthAwarePaginator
    {
        $lisibles = $this->colonnesLisibles($table);
        // Trier ou filtrer sur une colonne masquée ou partielle révélerait son contenu : refusé.
        $filtrables = array_values(array_diff($lisibles, $table['partielles']));

        $requete = DB::table($table['nom'])->select($lisibles);

        $colonne = $options['colonne'] ?? null;
        $valeur = $options['valeur'] ?? null;

        if ($colonne !== null && $colonne !== '' && $valeur !== null && $valeur !== '') {
            if (! in_array($colonne, $filtrables, true) || ! array_key_exists($options['operateur'] ?? '=', self::OPERATEURS)) {
                throw ValidationException::withMessages(['colonne' => 'Filtre non autorisé.']);
            }

            $this->filtrer($requete, $colonne, $options['operateur'] ?? '=', (string) $valeur);
        }

        $tri = $options['tri'] ?? null;

        if ($tri !== null && $tri !== '') {
            if (! in_array($tri, $filtrables, true)) {
                throw ValidationException::withMessages(['tri' => 'Tri non autorisé.']);
            }

            $requete->orderBy($tri, ($options['sens'] ?? 'asc') === 'desc' ? 'desc' : 'asc');
        } elseif ($table['cle_primaire']) {
            $requete->orderByDesc('id');
        }

        $pagination = $requete->paginate(config('support-bdd.lignes_par_page'), page: $page);
        $pagination->setCollection($pagination->getCollection()->map(fn (object $ligne): array => $this->presenter($table, (array) $ligne)));

        return $pagination;
    }

    /**
     * @param  array<string, mixed>  $table
     * @return array<string, mixed>|null
     */
    public function ligne(array $table, int $id): ?array
    {
        if (! $table['cle_primaire']) {
            return null;
        }

        $ligne = DB::table($table['nom'])->select($this->colonnesLisibles($table))->where('id', $id)->first();

        return $ligne === null ? null : $this->presenter($table, (array) $ligne);
    }

    /**
     * Valeur d'UNE cellule masquée, jamais mise en cache.
     *
     * @param  array<string, mixed>  $table
     */
    public function reveler(array $table, int $id, string $colonne): mixed
    {
        if (! $table['cle_primaire'] || ! in_array($colonne, $table['masquees'], true) || in_array($colonne, $table['secretes'], true)) {
            abort(403, 'Cette colonne ne peut pas être révélée.');
        }

        $existe = DB::table($table['nom'])->where('id', $id)->exists();
        abort_unless($existe, 404);

        return DB::table($table['nom'])->where('id', $id)->value($colonne);
    }

    /**
     * @param  array<string, mixed>  $table
     * @param  array<string, mixed>  $donnees
     * @return array{avant: array<string, mixed>, apres: array<string, mixed>}
     */
    public function modifier(array $table, int $id, array $donnees): array
    {
        if (! $table['cle_primaire'] || $table['modifiables'] === []) {
            abort(403, 'Cette table est en lecture seule.');
        }

        $inconnues = array_diff(array_keys($donnees), array_keys($table['modifiables']));

        if ($inconnues !== []) {
            throw ValidationException::withMessages(['colonne' => 'Colonne non modifiable : '.implode(', ', $inconnues)]);
        }

        $types = collect(Schema::getColumns($table['nom']))->keyBy('name');
        $propres = [];

        foreach ($donnees as $colonne => $valeur) {
            $propres[$colonne] = $this->valider($colonne, $valeur, $table['modifiables'][$colonne], (string) ($types[$colonne]['type_name'] ?? ''), (string) ($types[$colonne]['type'] ?? ''));
        }

        if ($propres === []) {
            throw ValidationException::withMessages(['colonne' => 'Rien à modifier.']);
        }

        return DB::transaction(function () use ($table, $id, $propres): array {
            $actuelle = DB::table($table['nom'])->where('id', $id)->lockForUpdate()->first();
            abort_if($actuelle === null, 404);

            $avant = array_intersect_key((array) $actuelle, $propres);
            DB::table($table['nom'])->where('id', $id)->update($propres);

            return ['avant' => $avant, 'apres' => $propres];
        });
    }

    /**
     * @param  array<string, mixed>  $table
     * @param  array{tri?: ?string, sens?: ?string, colonne?: ?string, operateur?: ?string, valeur?: ?string}  $options
     * @return \Generator<int, array<int, string>>
     */
    public function exporter(array $table, array $options): \Generator
    {
        $colonnes = $this->colonnesLisibles($table);

        yield $colonnes;

        $requete = DB::table($table['nom'])->select($colonnes);

        if ($table['cle_primaire']) {
            $requete->orderBy('id');
        }

        foreach ($requete->limit(config('support-bdd.export_max'))->cursor() as $ligne) {
            $presentee = $this->presenter($table, (array) $ligne);

            yield array_map(fn (string $colonne): string => $this->neutraliserCsv($presentee[$colonne]), $colonnes);
        }
    }

    public function nombreExportable(array $table): int
    {
        return min((int) DB::table($table['nom'])->count(), (int) config('support-bdd.export_max'));
    }

    /**
     * @param  array<string, mixed>  $table
     * @param  array<string, mixed>  $ligne
     * @return array<string, mixed>
     */
    public function presenter(array $table, array $ligne): array
    {
        foreach ($table['partielles'] as $colonne) {
            if (array_key_exists($colonne, $ligne)) {
                $ligne[$colonne] = $this->masquerEnPartie($ligne[$colonne]);
            }
        }

        foreach ($table['masquees'] as $colonne) {
            $ligne[$colonne] = self::MASQUE;
        }

        return $ligne;
    }

    public function masquerEnPartie(mixed $valeur): ?string
    {
        if ($valeur === null || $valeur === '') {
            return null;
        }

        $texte = (string) $valeur;

        if (str_contains($texte, '@')) {
            [$local, $domaine] = explode('@', $texte, 2);

            return Str::substr($local, 0, 1).self::MASQUE.'@'.$domaine;
        }

        return Str::substr($texte, 0, 1).self::MASQUE.Str::substr($texte, -2);
    }

    private function filtrer(Builder $requete, string $colonne, string $operateur, string $valeur): void
    {
        $echappee = addcslashes($valeur, '%_\\');

        match ($operateur) {
            'contient' => $requete->where($colonne, 'like', "%{$echappee}%"),
            'commence' => $requete->where($colonne, 'like', "{$echappee}%"),
            default => $requete->where($colonne, '=', $valeur),
        };
    }

    /**
     * @param  list<string>|null  $permises
     */
    private function valider(string $colonne, mixed $valeur, ?array $permises, string $typeNom, string $type): mixed
    {
        if ($permises !== null) {
            if (! in_array((string) $valeur, $permises, true)) {
                throw ValidationException::withMessages([$colonne => 'Valeur non permise.']);
            }

            return (string) $valeur;
        }

        $booleen = in_array($typeNom, ['bool', 'boolean'], true) || str_starts_with($type, 'tinyint(1)');

        if ($booleen) {
            $converti = filter_var($valeur, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);

            if ($converti === null) {
                throw ValidationException::withMessages([$colonne => 'Valeur oui/non attendue.']);
            }

            return $converti ? 1 : 0;
        }

        if (in_array($typeNom, ['int', 'integer', 'bigint', 'smallint', 'mediumint', 'tinyint'], true)) {
            if (filter_var($valeur, FILTER_VALIDATE_INT) === false) {
                throw ValidationException::withMessages([$colonne => 'Nombre entier attendu.']);
            }

            return (int) $valeur;
        }

        if (! is_scalar($valeur) || mb_strlen((string) $valeur) > 255) {
            throw ValidationException::withMessages([$colonne => 'Texte de 255 caractères au plus.']);
        }

        return (string) $valeur;
    }

    /** Un tableur interprète « =... », « +... », « @... » comme une formule : on la désamorce. */
    private function neutraliserCsv(mixed $valeur): string
    {
        $texte = $valeur === null ? '' : (is_scalar($valeur) ? (string) $valeur : json_encode($valeur));

        return preg_match('/^[=+\-@\t\r]/', $texte) === 1 ? "'".$texte : $texte;
    }
}
