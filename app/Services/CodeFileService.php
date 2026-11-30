<?php

namespace App\Services;

/**
 * Accès aux fichiers du projet pour l'éditeur de code. Aucun chemin n'est jamais utilisé
 * tel que reçu : il est normalisé, rattaché à un niveau (A, B ou C) puis vérifié sur le disque.
 */
class CodeFileService
{
    public const NIVEAU_A = 'A';

    public const NIVEAU_B = 'B';

    public const NIVEAU_C = 'C';

    public const NIVEAU_L = 'L';

    /**
     * Normalise un chemin relatif et refuse tout ce qui sort du projet.
     */
    public function normaliser(string $chemin): string
    {
        if ($chemin === '' || str_contains($chemin, "\0") || str_contains($chemin, '%') || str_contains($chemin, '\\')
            || str_starts_with($chemin, '/') || preg_match('/^[A-Za-z]:/', $chemin) === 1) {
            throw new CodeException('Fichier introuvable.', 404);
        }

        $morceaux = [];

        foreach (explode('/', $chemin) as $morceau) {
            if ($morceau === '' || $morceau === '.') {
                continue;
            }

            if ($morceau === '..' || preg_match('/[\x00-\x1F<>:"|?*]/', $morceau) === 1) {
                throw new CodeException('Fichier introuvable.', 404);
            }

            $morceaux[] = $morceau;
        }

        if ($morceaux === []) {
            throw new CodeException('Fichier introuvable.', 404);
        }

        return implode('/', $morceaux);
    }

    /**
     * Niveau d'un chemin normalisé. Le niveau C l'emporte toujours ; hors A et B, c'est C.
     */
    public function niveau(string $cheminNormalise): string
    {
        $chemin = strtolower($cheminNormalise);

        foreach (config('support-code.niveau_c') as $motif) {
            if ($this->correspond($chemin, $motif)) {
                return self::NIVEAU_C;
            }
        }

        foreach (config('support-code.niveau_l', []) as $motif) {
            if ($this->correspond($chemin, $motif)) {
                return self::NIVEAU_L;
            }
        }

        foreach (config('support-code.niveau_a') as $motif) {
            if ($this->correspond($chemin, $motif)) {
                return self::NIVEAU_A;
            }
        }

        foreach (config('support-code.niveau_b') as $motif) {
            if ($this->correspond($chemin, $motif)) {
                return self::NIVEAU_B;
            }
        }

        return self::NIVEAU_C;
    }

    /** Racine du projet (configurable pour les tests, jamais modifiable depuis une requête). */
    public function racine(): string
    {
        return realpath((string) (config('support-code.racine') ?: base_path())) ?: base_path();
    }

    public function extensionPermise(string $chemin): bool
    {
        $extension = strtolower(pathinfo($chemin, PATHINFO_EXTENSION));

        return in_array($extension, config('support-code.extensions'), true);
    }

    /**
     * Chemin absolu d'un fichier ou dossier EXISTANT, garanti sous la racine du projet et sans lien symbolique.
     */
    public function resoudre(string $chemin): string
    {
        $relatif = $this->normaliser($chemin);
        $racine = $this->racine();
        $absolu = $racine.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $relatif);

        $courant = $racine;

        foreach (explode('/', $relatif) as $morceau) {
            $courant .= DIRECTORY_SEPARATOR.$morceau;

            if (is_link($courant)) {
                throw new CodeException('Fichier introuvable.', 404);
            }
        }

        $reel = realpath($absolu);

        if ($reel === false) {
            throw new CodeException('Fichier introuvable.', 404);
        }

        if ($reel !== $racine && ! str_starts_with($reel, $racine.DIRECTORY_SEPARATOR)) {
            throw new CodeException('Fichier introuvable.', 404);
        }

        return $reel;
    }

    /**
     * @return list<array{nom: string, chemin: string, type: string, niveau: string, ouvrable: bool}>
     */
    public function lister(string $dossier): array
    {
        $relatif = $dossier === '' ? '' : $this->normaliser($dossier);

        if ($relatif !== '' && $this->niveau($relatif) === self::NIVEAU_C && ! $this->contientDuNiveauAB($relatif)) {
            throw new CodeException('Fichier introuvable.', 404);
        }

        $absolu = $relatif === '' ? $this->racine() : $this->resoudre($relatif);

        if (! is_dir($absolu)) {
            throw new CodeException('Ce n’est pas un dossier.', 404);
        }

        $elements = [];

        foreach (scandir($absolu) ?: [] as $nom) {
            if ($nom === '.' || $nom === '..' || is_link($absolu.DIRECTORY_SEPARATOR.$nom)) {
                continue;
            }

            $chemin = ltrim($relatif.'/'.$nom, '/');
            $estDossier = is_dir($absolu.DIRECTORY_SEPARATOR.$nom);

            if (! $estDossier && ! $this->extensionPermise($nom)) {
                continue;
            }

            if ($this->niveau($chemin.($estDossier ? '/' : '')) === self::NIVEAU_C && ! ($estDossier && $this->contientDuNiveauAB($chemin))) {
                continue;
            }

            $elements[] = [
                'nom' => $nom,
                'chemin' => $chemin,
                'type' => $estDossier ? 'dossier' : 'fichier',
                'niveau' => $this->niveau($chemin.($estDossier ? '/' : '')),
                'ouvrable' => ! $estDossier || $this->niveau($chemin.'/') !== self::NIVEAU_C || $this->contientDuNiveauAB($chemin),
            ];
        }

        usort($elements, fn (array $a, array $b): int => [$a['type'] === 'fichier', strtolower($a['nom'])] <=> [$b['type'] === 'fichier', strtolower($b['nom'])]);

        return $elements;
    }

    /**
     * @return array{chemin: string, contenu: string, hash: string, niveau: string, taille: int, langage: string, modifiable: bool}
     */
    public function lire(string $chemin): array
    {
        $relatif = $this->normaliser($chemin);
        $niveau = $this->niveau($relatif);

        if ($niveau === self::NIVEAU_C || ! $this->extensionPermise($relatif)) {
            throw new CodeException('Fichier introuvable.', 404);
        }

        $absolu = $this->resoudre($relatif);

        if (! is_file($absolu)) {
            throw new CodeException('Fichier introuvable.', 404);
        }

        $taille = (int) filesize($absolu);

        if ($taille > config('support-code.taille_max_octets')) {
            throw new CodeException('Fichier trop volumineux (512 Ko au plus).', 413);
        }

        $contenu = (string) file_get_contents($absolu);

        return [
            'chemin' => $relatif,
            'contenu' => $contenu,
            'hash' => hash('sha256', $contenu),
            'niveau' => $niveau,
            'taille' => $taille,
            'langage' => $this->langage($relatif),
            'modifiable' => $niveau === self::NIVEAU_A,
        ];
    }

    /**
     * Recherche par nom ou par contenu dans les niveaux A et B uniquement.
     *
     * @return list<array{chemin: string, niveau: string, ligne: ?int, extrait: ?string}>
     */
    public function rechercher(string $terme, bool $dansLeContenu): array
    {
        $terme = trim($terme);

        if (mb_strlen($terme) < 2) {
            return [];
        }

        $racine = $this->racine();
        $resultats = [];
        $racinesDeRecherche = config('support-code.racines_recherche');

        foreach ($racinesDeRecherche as $depart) {
            $chemin = rtrim($depart, '/');
            $absolu = $racine.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $chemin);

            if (! file_exists($absolu) || is_link($absolu)) {
                continue;
            }

            $fichiers = is_file($absolu)
                ? [new \SplFileInfo($absolu)]
                : new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($absolu, \FilesystemIterator::SKIP_DOTS));

            foreach ($fichiers as $fichier) {
                if (count($resultats) >= 200) {
                    return $resultats;
                }

                if (! $fichier->isFile() || $fichier->isLink()) {
                    continue;
                }

                $relatif = str_replace(DIRECTORY_SEPARATOR, '/', substr($fichier->getPathname(), strlen($racine) + 1));
                $niveau = $this->niveau($relatif);

                if ($niveau === self::NIVEAU_C || ! $this->extensionPermise($relatif) || $fichier->getSize() > config('support-code.taille_max_octets')) {
                    continue;
                }

                if (! $dansLeContenu) {
                    if (stripos($fichier->getFilename(), $terme) !== false) {
                        $resultats[] = ['chemin' => $relatif, 'niveau' => $niveau, 'ligne' => null, 'extrait' => null];
                    }

                    continue;
                }

                foreach (preg_split('/\R/', (string) file_get_contents($fichier->getPathname())) ?: [] as $numero => $ligne) {
                    if (stripos($ligne, $terme) !== false) {
                        $resultats[] = ['chemin' => $relatif, 'niveau' => $niveau, 'ligne' => $numero + 1, 'extrait' => mb_substr(trim($ligne), 0, 160)];

                        break;
                    }
                }
            }
        }

        return $resultats;
    }

    public function langage(string $chemin): string
    {
        return match (strtolower(pathinfo($chemin, PATHINFO_EXTENSION))) {
            'php' => str_ends_with(strtolower($chemin), '.blade.php') ? 'html' : 'php',
            'js' => 'javascript',
            'vue' => 'html',
            'css' => 'css',
            'json' => 'json',
            'md' => 'markdown',
            default => 'plaintext',
        };
    }

    private function correspond(string $chemin, string $motif): bool
    {
        if (str_contains($motif, '*')) {
            return fnmatch($motif, $chemin);
        }

        return str_ends_with($motif, '/') ? str_starts_with($chemin.'/', $motif) : $chemin === $motif;
    }

    /** Un dossier de niveau C (ex. app) peut être listé s'il est l'ancêtre d'une racine A ou B (ex. app/Http/Controllers). */
    private function contientDuNiveauAB(string $dossier): bool
    {
        $base = strtolower($dossier).'/';

        foreach (array_merge(config('support-code.niveau_a'), config('support-code.niveau_b'), config('support-code.niveau_l', [])) as $motif) {
            if (str_starts_with($motif, $base)) {
                return true;
            }
        }

        return false;
    }
}
