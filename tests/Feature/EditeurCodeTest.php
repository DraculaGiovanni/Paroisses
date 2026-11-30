<?php

namespace Tests\Feature;

use App\Http\Middleware\HandleInertiaRequests;
use App\Models\JournalAuditSupport;
use App\Models\User;
use App\Models\VersionCode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class EditeurCodeTest extends TestCase
{
    use RefreshDatabase;

    private string $racine;

    private int $statutCommit = 201;

    protected function setUp(): void
    {
        parent::setUp();

        $this->racine = sys_get_temp_dir().DIRECTORY_SEPARATOR.'editeur-test-'.bin2hex(random_bytes(4));

        $fichiers = [
            'app/Services/Calcul.php' => "<?php\n\nclass Calcul\n{\n    public function total(): int\n    {\n        return 1;\n    }\n}\n",
            'app/Http/Controllers/Support/Secret.php' => "<?php\n// module support\n",
            'resources/views/accueil.blade.php' => "<h1>{{ \$titre }}</h1>\n",
            'resources/js/Pages/Test.vue' => "<template><p>Bonjour</p></template>\n",
            'config/exemple.php' => "<?php\n\nreturn ['a' => 1];\n",
            'config/app.php' => "<?php\n\nreturn [];\n",
            'database/migrations/x.php' => "<?php\n",
            'vendor/lib/a.php' => "<?php\n",
            'storage/logs/x.php' => "<?php\n",
            '.env' => "APP_KEY=base64:secret\n",
            'app/Services/note.txt' => 'texte',
            'app/Services/Gros.php' => "<?php\n// ".str_repeat('x', 600 * 1024)."\n",
        ];

        foreach ($fichiers as $chemin => $contenu) {
            $absolu = $this->racine.'/'.$chemin;
            @mkdir(dirname($absolu), 0777, true);
            file_put_contents($absolu, $contenu);
        }

        config(['support-code.racine' => $this->racine, 'support-code.alerte_email' => null]);
    }

    protected function tearDown(): void
    {
        $this->supprimer($this->racine);
        parent::tearDown();
    }

    private function supprimer(string $chemin): void
    {
        if (is_link($chemin) || is_file($chemin)) {
            @unlink($chemin);

            return;
        }

        foreach (is_dir($chemin) ? (scandir($chemin) ?: []) : [] as $nom) {
            if ($nom !== '.' && $nom !== '..') {
                $this->supprimer($chemin.'/'.$nom);
            }
        }

        @rmdir($chemin);
    }

    private function lire(string $chemin): array
    {
        return $this->actingAsSupport()->getJson(route('support.code.fichier', ['chemin' => $chemin]))->assertOk()->json();
    }

    private function ecrire(string $chemin, string $contenu, ?string $hash = null, string $message = 'Correction du calcul du total'): TestResponse
    {
        return $this->actingAsSupport()->putJson(route('support.code.enregistrer'), [
            'chemin' => $chemin,
            'code' => $contenu,
            'hash_avant' => $hash ?? $this->lire($chemin)['hash'],
            'message' => $message,
        ]);
    }

    public function test_les_chemins_dangereux_sont_refuses(): void
    {
        foreach (['../.env', 'app/Services/../../.env', '%2e%2e/.env', '/etc/passwd', 'C:/Windows/win.ini', 'app\\Services\\Calcul.php', "app/Services/Calcul.php\0.txt", './', ''] as $chemin) {
            $reponse = $this->actingAsSupport()->getJson(route('support.code.fichier', ['chemin' => $chemin]));
            $this->assertContains($reponse->getStatusCode(), [403, 404, 422], "Chemin accepté : {$chemin}");
        }
    }

    public function test_un_lien_symbolique_est_refuse(): void
    {
        if (! @symlink($this->racine.'/.env', $this->racine.'/app/Services/lien.php')) {
            $this->markTestSkipped('Liens symboliques indisponibles sur cette machine.');
        }

        $this->actingAsSupport()->getJson(route('support.code.fichier', ['chemin' => 'app/Services/lien.php']))->assertNotFound();
    }

    public function test_les_fichiers_sensibles_et_les_extensions_interdites_sont_inaccessibles(): void
    {
        foreach (['.env', 'storage/logs/x.php', 'vendor/lib/a.php', 'app/Services/note.txt'] as $chemin) {
            $this->actingAsSupport()->getJson(route('support.code.fichier', ['chemin' => $chemin]))->assertNotFound();
        }

        $this->actingAsSupport()->getJson(route('support.code.arborescence', ['dossier' => 'vendor']))->assertNotFound();
        $this->actingAsSupport()->getJson(route('support.code.arborescence', ['dossier' => 'app/Services']))->assertOk()
            ->assertJsonMissing(['nom' => 'note.txt']);
        $this->actingAsSupport()->getJson(route('support.code.arborescence', ['dossier' => '']))->assertOk()
            ->assertJsonMissing(['nom' => '.env'])->assertJsonMissing(['nom' => 'vendor'])->assertJsonMissing(['nom' => 'storage']);
    }

    public function test_les_fichiers_proteges_se_lisent_sans_se_modifier(): void
    {
        foreach (['config/app.php', 'database/migrations/x.php', 'app/Http/Controllers/Support/Secret.php'] as $chemin) {
            $this->actingAsSupport()->getJson(route('support.code.fichier', ['chemin' => $chemin]))
                ->assertOk()->assertJsonPath('niveau', 'L')->assertJsonPath('modifiable', false);

            $this->actingAsSupport()->putJson(route('support.code.enregistrer'), [
                'chemin' => $chemin, 'code' => "<?php\n", 'hash_avant' => str_repeat('a', 64), 'message' => 'Modification interdite',
            ])->assertForbidden();
        }

        $this->actingAsSupport()->getJson(route('support.code.arborescence', ['dossier' => 'app/Http/Controllers/Support']))->assertOk()
            ->assertJsonFragment(['nom' => 'Secret.php', 'niveau' => 'L']);
        $this->assertSame("<?php\n\nreturn [];\n", file_get_contents($this->racine.'/config/app.php'));
    }

    public function test_les_fichiers_trop_gros_sont_refuses(): void
    {
        $this->actingAsSupport()->getJson(route('support.code.fichier', ['chemin' => 'app/Services/Gros.php']))->assertStatus(413);

        $lecture = $this->lire('app/Services/Calcul.php');
        $this->ecrire('app/Services/Calcul.php', "<?php\n// ".str_repeat('y', 600 * 1024), $lecture['hash'])->assertStatus(413);
    }

    public function test_un_php_invalide_est_refuse_avec_sa_ligne_et_rien_n_est_ecrit(): void
    {
        $avant = file_get_contents($this->racine.'/app/Services/Calcul.php');

        $this->ecrire('app/Services/Calcul.php', "<?php\n\nclass Calcul\n{\n    public function total(): int\n    {\n        return 1\n    }\n}\n")
            ->assertStatus(422)->assertJsonPath('ligne', 8);

        $this->assertSame($avant, file_get_contents($this->racine.'/app/Services/Calcul.php'));
        $this->assertSame(0, VersionCode::query()->count());

        $this->actingAsSupport()->postJson(route('support.code.verifier'), ['chemin' => 'app/Services/Calcul.php', 'code' => "<?php\nfunction ("])
            ->assertOk()->assertJsonPath('valide', false);
        $this->actingAsSupport()->postJson(route('support.code.verifier'), ['chemin' => 'app/Services/Calcul.php', 'code' => "<?php\nclass Calcul {}\n"])
            ->assertOk()->assertJsonPath('valide', true);
    }

    public function test_un_fichier_php_sans_sa_classe_est_refuse(): void
    {
        $this->ecrire('app/Services/Calcul.php', '<?php

class Autre
{
}
')->assertStatus(422);
        $this->ecrire('app/Services/Calcul.php', '<?php

class Calcul
{
    public function total(): int
    {
        return 2;
    }
}
')->assertOk();
        $this->ecrire('config/exemple.php', '<?php

$a = 1;
')->assertStatus(422);
    }

    public function test_blade_et_json_sont_controles(): void
    {
        $this->ecrire('resources/views/accueil.blade.php', "<h1>{{ \$titre }}</h1>\n@php \$x = ; @endphp\n")->assertStatus(422);
        $this->ecrire('resources/views/accueil.blade.php', "<h1>{{ \$titre }} !</h1>\n")->assertOk();
    }

    public function test_enregistrer_sauvegarde_avant_ecrit_atomiquement_et_journalise(): void
    {
        $original = file_get_contents($this->racine.'/app/Services/Calcul.php');
        $nouveau = str_replace('return 1;', 'return 2;', $original);

        $reponse = $this->ecrire('app/Services/Calcul.php', $nouveau)->assertOk();

        $this->assertSame($nouveau, file_get_contents($this->racine.'/app/Services/Calcul.php'));
        $this->assertSame([], glob($this->racine.'/app/Services/*.tmp-*'));
        $this->assertSame(['/up', '/'], $reponse->json('verification'));

        $versions = VersionCode::query()->orderBy('id')->get();
        $this->assertCount(2, $versions);
        $this->assertSame('origine', $versions[0]->origine);
        $this->assertSame($original, $versions[0]->contenu);
        $this->assertSame($nouveau, $versions[1]->contenu);
        $this->assertSame('sans', $versions[1]->github_statut);

        $audit = JournalAuditSupport::query()->where('action', 'code.enregistrer')->firstOrFail();
        $this->assertSame('app/Services/Calcul.php', $audit->cible_id);
        $this->assertSame('Correction du calcul du total', $audit->motif);
        $this->assertSame(hash('sha256', $original), $audit->avant['hash']);
        $this->assertStringNotContainsString('return 2', json_encode($audit->toArray()));
    }

    public function test_un_conflit_de_version_est_detecte(): void
    {
        $lecture = $this->lire('app/Services/Calcul.php');
        file_put_contents($this->racine.'/app/Services/Calcul.php', "<?php\n// modifié ailleurs\n");

        $this->ecrire('app/Services/Calcul.php', "<?php\nclass Calcul {}\n// ma version\n", $lecture['hash'])->assertStatus(409);
        $this->assertSame("<?php\n// modifié ailleurs\n", file_get_contents($this->racine.'/app/Services/Calcul.php'));
    }

    public function test_une_restauration_cree_une_nouvelle_version_sans_effacer_l_historique(): void
    {
        $original = file_get_contents($this->racine.'/app/Services/Calcul.php');
        $this->ecrire('app/Services/Calcul.php', str_replace('return 1;', 'return 2;', $original))->assertOk();
        $origine = VersionCode::query()->where('origine', 'origine')->firstOrFail();

        $hash = $this->lire('app/Services/Calcul.php')['hash'];
        $this->actingAsSupport()->postJson(route('support.code.restaurer', $origine->id), ['hash_avant' => $hash])->assertOk();

        $this->assertSame($original, file_get_contents($this->racine.'/app/Services/Calcul.php'));
        $this->assertSame(3, VersionCode::query()->count());
        $this->assertTrue(VersionCode::query()->where('origine', 'restauration')->exists());
        $this->assertTrue(JournalAuditSupport::query()->where('action', 'code.restaurer')->exists());
    }

    public function test_les_niveaux_b_et_c_ne_s_ecrivent_pas_en_ligne(): void
    {
        $this->actingAsSupport()->getJson(route('support.code.fichier', ['chemin' => 'resources/js/Pages/Test.vue']))
            ->assertOk()->assertJsonPath('modifiable', false)->assertJsonPath('niveau', 'B');

        $this->actingAsSupport()->putJson(route('support.code.enregistrer'), [
            'chemin' => 'resources/js/Pages/Test.vue', 'code' => 'x', 'hash_avant' => str_repeat('a', 64), 'message' => 'Modification interdite',
        ])->assertForbidden();

        foreach (['.env', 'vendor/lib/a.php', 'storage/logs/x.php'] as $chemin) {
            $this->actingAsSupport()->putJson(route('support.code.enregistrer'), [
                'chemin' => $chemin, 'code' => 'x', 'hash_avant' => str_repeat('a', 64), 'message' => 'Modification interdite',
            ])->assertNotFound();
        }

        $this->assertSame("APP_KEY=base64:secret\n", file_get_contents($this->racine.'/.env'));
    }

    public function test_message_et_2fa_recente_sont_obligatoires(): void
    {
        $lecture = $this->lire('app/Services/Calcul.php');
        $contenu = str_replace('return 1;', 'return 3;', $lecture['contenu']);

        $this->ecrire('app/Services/Calcul.php', $contenu, $lecture['hash'], 'court')->assertStatus(422);

        $this->actingAsSupport()->withSession(['2fa_valide_le' => now()->subMinutes(20)->timestamp])
            ->putJson(route('support.code.enregistrer'), ['chemin' => 'app/Services/Calcul.php', 'code' => $contenu, 'hash_avant' => $lecture['hash'], 'message' => 'Correction du calcul du total'])
            ->assertForbidden()->assertJson(['reauth_requise' => true]);

        $this->assertSame($lecture['contenu'], file_get_contents($this->racine.'/app/Services/Calcul.php'));
    }

    public function test_la_recherche_ne_voit_jamais_les_fichiers_caches(): void
    {
        $this->actingAsSupport()->getJson(route('support.code.recherche', ['q' => 'APP_KEY', 'type' => 'contenu']))->assertOk()->assertJsonCount(0, 'resultats');
        $this->actingAsSupport()->getJson(route('support.code.recherche', ['q' => 'Secret', 'type' => 'nom']))->assertOk()->assertJsonPath('resultats.0.niveau', 'L');
        $this->actingAsSupport()->getJson(route('support.code.recherche', ['q' => 'Calcul', 'type' => 'nom']))->assertOk()->assertJsonPath('resultats.0.chemin', 'app/Services/Calcul.php');
        $this->actingAsSupport()->getJson(route('support.code.recherche', ['q' => 'Bonjour', 'type' => 'contenu']))->assertOk()->assertJsonPath('resultats.0.niveau', 'B');
    }

    public function test_l_editeur_s_ouvre_toujours_en_page_complete_pour_autoriser_monaco(): void
    {
        $entetes = ['X-Inertia' => 'true', 'X-Inertia-Version' => app(HandleInertiaRequests::class)->version(request()) ?? ''];

        $this->actingAsSupport()->get(route('support.accueil'), $entetes)->assertOk();
        $this->actingAsSupport()->get(route('support.editeur'), $entetes)
            ->assertStatus(409)->assertHeader('X-Inertia-Location', route('support.editeur'));

        $politique = (string) $this->actingAsSupport()->get(route('support.editeur'))->assertOk()->headers->get('Content-Security-Policy');
        $this->assertStringContainsString('https://cdn.jsdelivr.net', $politique);
        $this->assertStringNotContainsString('cdn.jsdelivr.net', (string) $this->actingAsSupport()->get(route('support.accueil'))->headers->get('Content-Security-Policy'));
    }

    public function test_seul_le_support_accede_a_l_editeur(): void
    {
        foreach ([User::factory()->fidele()->create(), User::factory()->superAdmin()->create()] as $utilisateur) {
            $this->actingAs($utilisateur)->get(route('support.editeur'))->assertNotFound();
            $this->actingAs($utilisateur)->getJson(route('support.code.fichier', ['chemin' => 'app/Services/Calcul.php']))->assertNotFound();
            $this->actingAs($utilisateur)->putJson(route('support.code.enregistrer'), [])->assertNotFound();
        }

        $this->app['auth']->forgetGuards();
        $this->getJson(route('support.code.fichier', ['chemin' => 'app/Services/Calcul.php']))->assertUnauthorized();
    }

    private function fauxGithub(int $statutCommit = 201): void
    {
        $this->statutCommit = $statutCommit;
        config(['support.github.token' => 'ghp_secret_token_123', 'support.github.repo' => 'proprietaire/depot']);

        Http::fake(function (Request $requete) {
            $statutCommit = $this->statutCommit;

            $url = $requete->url();

            if (str_contains($url, '/git/ref/heads/')) {
                return Http::response(['object' => ['sha' => 'basesha']], 200);
            }

            if (str_contains($url, '/contents/')) {
                return $requete->method() === 'GET'
                    ? Http::response(['message' => 'Not Found'], 404)
                    : ($statutCommit === 201 ? Http::response(['commit' => ['sha' => 'abc123']], 201) : Http::response(['message' => 'sha does not match'], $statutCommit));
            }

            if ($requete->method() === 'GET' && str_contains($url, '/pulls')) {
                return Http::response([], 200);
            }

            return Http::response(['number' => 7], 201);
        });
    }

    public function test_chaque_enregistrement_est_commite_sur_github(): void
    {
        $this->fauxGithub();

        $this->ecrire('app/Services/Calcul.php', "<?php\nclass Calcul {}\n// v2\n")->assertOk()->assertJsonPath('version.github_statut', 'synchronise');

        $this->assertSame('abc123', VersionCode::query()->orderByDesc('id')->firstOrFail()->github_commit);
        Http::assertSent(fn (Request $requete): bool => $requete->method() === 'PUT'
            && str_contains($requete->url(), '/contents/app/Services/Calcul.php')
            && $requete['branch'] === 'support/hotfix'
            && str_starts_with($requete['message'], '[support] Calcul.php : '));
        Http::assertSent(fn (Request $requete): bool => $requete->method() === 'POST' && str_ends_with($requete->url(), '/pulls') && $requete['head'] === 'support/hotfix');
    }

    public function test_un_echec_github_garde_le_fichier_et_permet_de_reessayer_sans_fuite_du_jeton(): void
    {
        $this->fauxGithub(409);

        $reponse = $this->ecrire('app/Services/Calcul.php', "<?php\nclass Calcul {}\n// v2\n")->assertOk()->assertJsonPath('version.github_statut', 'echec')->assertJsonPath('non_synchronisees', 1);

        $this->assertSame("<?php\nclass Calcul {}\n// v2\n", file_get_contents($this->racine.'/app/Services/Calcul.php'));
        $this->assertStringNotContainsString('ghp_secret_token_123', $reponse->getContent());
        $this->assertStringNotContainsString('ghp_secret_token_123', json_encode(VersionCode::query()->get()->toArray()));
        $this->assertStringNotContainsString('ghp_secret_token_123', json_encode(JournalAuditSupport::query()->get()->toArray()));

        $this->statutCommit = 201;
        $this->actingAsSupport()->postJson(route('support.code.github.reessayer'))->assertOk()->assertJsonPath('non_synchronisees', 0);
        $this->assertSame('synchronise', VersionCode::query()->orderByDesc('id')->firstOrFail()->github_statut);
    }

    public function test_une_correction_de_niveau_b_n_ecrit_rien_sur_le_serveur(): void
    {
        $this->fauxGithub();
        $lecture = $this->lire('resources/js/Pages/Test.vue');

        $this->actingAsSupport()->postJson(route('support.code.proposer'), [
            'chemin' => 'resources/js/Pages/Test.vue', 'code' => '<template><p>Salut</p></template>', 'hash_avant' => $lecture['hash'], 'message' => 'Corriger le texte d’accueil',
        ])->assertOk()->assertJsonPath('commit', 'abc123');

        $this->assertSame($lecture['contenu'], file_get_contents($this->racine.'/resources/js/Pages/Test.vue'));
        $this->assertSame(0, VersionCode::query()->count());
        $this->assertTrue(JournalAuditSupport::query()->where('action', 'code.proposer')->exists());

        // Un fichier de niveau A ne passe pas par ce chemin.
        $this->actingAsSupport()->postJson(route('support.code.proposer'), [
            'chemin' => 'app/Services/Calcul.php', 'code' => 'x', 'hash_avant' => str_repeat('a', 64), 'message' => 'Corriger le calcul',
        ])->assertForbidden();
    }

    public function test_la_page_ecarts_compare_le_serveur_avec_github(): void
    {
        config(['support.github.token' => 'ghp_secret_token_123', 'support.github.repo' => 'proprietaire/depot']);
        $this->ecrire('app/Services/Calcul.php', '<?php
class Calcul {}
// v2
')->assertOk();

        $contenuGithub = '<?php
class Calcul {}
// v2
';
        Http::fake(function (Request $requete) use (&$contenuGithub) {
            return Http::response(['content' => base64_encode($contenuGithub)], 200);
        });

        $this->actingAsSupport()->getJson(route('support.code.ecarts'))->assertOk()
            ->assertJsonPath('ecarts.0.chemin', 'app/Services/Calcul.php')->assertJsonPath('ecarts.0.etat', 'identique');

        $contenuGithub = '<?php
// version ancienne
';
        $this->actingAsSupport()->getJson(route('support.code.ecarts'))->assertOk()->assertJsonPath('ecarts.0.etat', 'different');
    }

    public function test_l_historique_des_versions_s_exporte_en_csv_sans_le_contenu(): void
    {
        $this->ecrire('app/Services/Calcul.php', '<?php
class Calcul {}
// contenu confidentiel
')->assertOk();

        $csv = $this->actingAsSupport()->get(route('support.code.versions.export'))->assertOk()->assertDownload()->streamedContent();

        $this->assertStringContainsString('app/Services/Calcul.php', $csv);
        $this->assertStringNotContainsString('contenu confidentiel', $csv);
        $this->assertTrue(JournalAuditSupport::query()->where('action', 'code.export_versions')->exists());
    }
}
