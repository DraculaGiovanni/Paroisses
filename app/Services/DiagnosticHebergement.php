<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use ParseError;
use Throwable;

/**
 * Mesure ce que l'hébergement autorise réellement. Aucun test destructif : les seuls fichiers et tables créés
 * sont temporaires et supprimés aussitôt. Aucune valeur d'environnement (.env) n'est lue ni affichée.
 */
class DiagnosticHebergement
{
    public const OK = 'ok';

    public const KO = 'ko';

    public const INCONNU = 'inconnu';

    /**
     * @return list<array{titre: string, tests: list<array{libelle: string, statut: string, valeur: string}>}>
     */
    public function executer(): array
    {
        return [
            ['titre' => 'PHP', 'tests' => $this->php()],
            ['titre' => 'Fichiers', 'tests' => $this->fichiers()],
            ['titre' => 'OPcache', 'tests' => $this->opcache()],
            ['titre' => 'Réseau sortant', 'tests' => $this->reseau()],
            ['titre' => 'Base de données', 'tests' => $this->base()],
            ['titre' => 'Contrôle de syntaxe PHP', 'tests' => $this->syntaxe()],
            ['titre' => 'Heure', 'tests' => $this->heure()],
        ];
    }

    /**
     * @param  list<array{titre: string, tests: list<array{libelle: string, statut: string, valeur: string}>}>  $sections
     */
    public function texte(array $sections): string
    {
        $lignes = ['Diagnostic d\'hébergement — '.now('Africa/Porto-Novo')->format('d/m/Y H:i')];

        foreach ($sections as $section) {
            $lignes[] = '';
            $lignes[] = '## '.$section['titre'];

            foreach ($section['tests'] as $test) {
                $lignes[] = sprintf('[%s] %s : %s', strtoupper($test['statut']), $test['libelle'], $test['valeur']);
            }
        }

        return implode("\n", $lignes);
    }

    /**
     * @return list<array{libelle: string, statut: string, valeur: string}>
     */
    private function php(): array
    {
        $tests = [$this->test('Version de PHP', self::OK, PHP_VERSION)];

        foreach (['openssl', 'mbstring', 'curl', 'json', 'tokenizer', 'pdo_mysql', 'fileinfo', 'gd'] as $extension) {
            $tests[] = $this->test("Extension {$extension}", extension_loaded($extension) ? self::OK : self::KO, extension_loaded($extension) ? 'chargée' : 'absente');
        }

        foreach (['memory_limit', 'max_execution_time', 'upload_max_filesize', 'post_max_size', 'allow_url_fopen'] as $reglage) {
            $tests[] = $this->test($reglage, self::INCONNU, (string) (ini_get($reglage) ?: 'non défini'));
        }

        $desactivees = trim((string) ini_get('disable_functions'));
        $tests[] = $this->test('disable_functions', self::INCONNU, $desactivees !== '' ? $desactivees : 'aucune fonction désactivée');

        return $tests;
    }

    /**
     * @return list<array{libelle: string, statut: string, valeur: string}>
     */
    private function fichiers(): array
    {
        $tests = [];

        foreach (['app', 'resources/views', 'routes', 'config', 'storage', 'bootstrap/cache'] as $dossier) {
            $inscriptible = is_writable(base_path($dossier));
            $tests[] = $this->test("Écriture dans {$dossier}/", $inscriptible ? self::OK : self::KO, $inscriptible ? 'autorisée' : 'refusée');
        }

        $dossier = storage_path('app/support-diagnostic');

        try {
            File::ensureDirectoryExists($dossier);
            $fichier = $dossier.'/essai.txt';
            file_put_contents($fichier, 'essai');
            $relu = file_get_contents($fichier);
            @unlink($fichier);
            $tests[] = $this->test('Écriture, lecture et suppression d\'un fichier (storage)', $relu === 'essai' ? self::OK : self::KO, $relu === 'essai' ? 'complet' : 'lecture incorrecte');
        } catch (Throwable $e) {
            $tests[] = $this->test('Écriture, lecture et suppression d\'un fichier (storage)', self::KO, $e::class);
        }

        return $tests;
    }

    /**
     * @return list<array{libelle: string, statut: string, valeur: string}>
     */
    private function opcache(): array
    {
        $tests = [];
        $etat = function_exists('opcache_get_status') ? @opcache_get_status(false) : false;

        if (! is_array($etat)) {
            $tests[] = $this->test('OPcache', self::INCONNU, 'indisponible ou désactivé');
        } else {
            $tests[] = $this->test('OPcache activé', self::OK, ($etat['opcache_enabled'] ?? false) ? 'oui' : 'non');
            $tests[] = $this->test('validate_timestamps', self::INCONNU, (string) ini_get('opcache.validate_timestamps'));
            $tests[] = $this->test('revalidate_freq (secondes)', self::INCONNU, (string) ini_get('opcache.revalidate_freq'));
        }

        try {
            $dossier = storage_path('app/support-diagnostic');
            File::ensureDirectoryExists($dossier);
            $fichier = $dossier.'/opcache-essai.php';

            file_put_contents($fichier, '<?php return 1;');
            $premiere = include $fichier;
            file_put_contents($fichier, '<?php return 2;');
            clearstatcache(true, $fichier);
            $seconde = include $fichier;
            @unlink($fichier);

            $tests[] = $this->test(
                'Un fichier PHP modifié est pris en compte immédiatement',
                $seconde === 2 ? self::OK : self::KO,
                $seconde === 2 ? 'oui (version 2 lue juste après l\'écriture)' : 'non : l\'ancienne version a été servie, prévoir un délai après chaque correction',
            );
            unset($premiere);
        } catch (Throwable $e) {
            $tests[] = $this->test('Un fichier PHP modifié est pris en compte immédiatement', self::INCONNU, $e::class);
        }

        return $tests;
    }

    /**
     * @return list<array{libelle: string, statut: string, valeur: string}>
     */
    private function reseau(): array
    {
        try {
            $reponse = Http::timeout(5)->withHeaders(['User-Agent' => 'paroisses-diagnostic'])->get('https://api.github.com/zen');

            return [$this->test('HTTPS vers api.github.com', $reponse->successful() ? self::OK : self::KO, 'code HTTP '.$reponse->status())];
        } catch (Throwable $e) {
            return [$this->test('HTTPS vers api.github.com', self::KO, 'échec ('.class_basename($e).')')];
        }
    }

    /**
     * @return list<array{libelle: string, statut: string, valeur: string}>
     */
    private function base(): array
    {
        $tests = [];
        $pilote = DB::connection()->getDriverName();

        try {
            $tests[] = $this->test('Moteur', self::OK, $pilote === 'mysql' ? 'MySQL '.DB::selectOne('select version() as v')->v : $pilote);
        } catch (Throwable $e) {
            return [$this->test('Connexion', self::KO, class_basename($e))];
        }

        if ($pilote === 'mysql') {
            try {
                $taille = DB::selectOne('select round(sum(data_length + index_length) / 1024 / 1024, 1) as mo from information_schema.tables where table_schema = database()');
                $tests[] = $this->test('Taille approximative de la base', self::INCONNU, ($taille->mo ?? '?').' Mo');
                $paquet = DB::selectOne("show variables like 'max_allowed_packet'");
                $tests[] = $this->test('max_allowed_packet', self::INCONNU, round(((int) ($paquet->Value ?? 0)) / 1048576, 1).' Mo');
            } catch (Throwable $e) {
                $tests[] = $this->test('Informations MySQL', self::INCONNU, class_basename($e));
            }
        }

        // Stockage des versions de code : un LONGTEXT de 2 Mo doit passer.
        $table = 'support_diagnostic_tmp';

        try {
            Schema::dropIfExists($table);
            Schema::create($table, function ($t): void {
                $t->id();
                $t->longText('contenu');
            });
            DB::table($table)->insert(['contenu' => str_repeat('a', 2 * 1024 * 1024)]);
            $longueur = (int) DB::table($table)->selectRaw('length(contenu) as n')->value('n');
            $tests[] = $this->test('Stockage de 2 Mo dans un LONGTEXT', $longueur >= 2 * 1024 * 1024 ? self::OK : self::KO, $longueur.' octets relus');
        } catch (Throwable $e) {
            $tests[] = $this->test('Stockage de 2 Mo dans un LONGTEXT', self::KO, class_basename($e));
        } finally {
            try {
                Schema::dropIfExists($table);
            } catch (Throwable) {
                // Rien à faire : la table temporaire sera supprimée au prochain passage.
            }
        }

        return $tests;
    }

    /**
     * @return list<array{libelle: string, statut: string, valeur: string}>
     */
    private function syntaxe(): array
    {
        $tests = [];

        try {
            token_get_all('<?php echo 1;', TOKEN_PARSE);
            $tests[] = $this->test('Code valide accepté', self::OK, 'token_get_all(TOKEN_PARSE)');
        } catch (Throwable $e) {
            $tests[] = $this->test('Code valide accepté', self::KO, class_basename($e));
        }

        try {
            token_get_all('<?php echo ;', TOKEN_PARSE);
            $tests[] = $this->test('Erreur de syntaxe détectée', self::KO, 'aucune erreur levée : le contrôle ne protège pas');
        } catch (ParseError $e) {
            $tests[] = $this->test('Erreur de syntaxe détectée', self::OK, 'ParseError ligne '.$e->getLine());
        }

        return $tests;
    }

    /**
     * @return list<array{libelle: string, statut: string, valeur: string}>
     */
    private function heure(): array
    {
        return [
            $this->test('Fuseau de PHP', self::INCONNU, date_default_timezone_get()),
            $this->test('Heure Africa/Porto-Novo', self::OK, now('Africa/Porto-Novo')->format('d/m/Y H:i:s')),
        ];
    }

    /**
     * @return array{libelle: string, statut: string, valeur: string}
     */
    private function test(string $libelle, string $statut, string $valeur): array
    {
        return ['libelle' => $libelle, 'statut' => $statut, 'valeur' => $valeur];
    }
}
