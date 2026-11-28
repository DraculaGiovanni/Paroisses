<?php

namespace Tests\Feature;

use App\Models\CauseDon;
use App\Models\Don;
use App\Models\IntentionMesse;
use App\Models\Paroisse;
use App\Models\Quete;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Recette finale : qui peut ouvrir quoi, ce que le super admin ne reçoit jamais,
 * en-têtes de sécurité, et coût du suivi d'activité.
 */
class RecetteSecuriteTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, User|null> */
    private function acteurs(): array
    {
        $paroisse = Paroisse::factory()->create();

        return [
            'visiteur' => null,
            'fidele' => User::factory()->fidele()->create(),
            'secretariat_sans_finances' => User::factory()->create(['paroisse_id' => $paroisse->id, 'role' => 'secretariat', 'permissions' => ['annonces.gerer']]),
            'secretariat_finances' => User::factory()->create(['paroisse_id' => $paroisse->id, 'role' => 'secretariat', 'permissions' => ['finances.voir']]),
            'admin' => User::factory()->admin()->create(['paroisse_id' => $paroisse->id]),
            'super_admin' => User::factory()->superAdmin()->create(),
            'support' => User::factory()->avecDeuxFacteurs()->create(),
        ];
    }

    /** @return array<string, array<string, int>> route => [acteur => statut attendu] */
    private function matrice(): array
    {
        $tous403 = fn (array $surcharge): array => array_merge([
            'visiteur' => 302, 'fidele' => 403, 'secretariat_sans_finances' => 403, 'secretariat_finances' => 403,
            'admin' => 403, 'super_admin' => 403, 'support' => 403,
        ], $surcharge);
        $tous404 = fn (array $surcharge): array => array_merge([
            'visiteur' => 302, 'fidele' => 404, 'secretariat_sans_finances' => 404, 'secretariat_finances' => 404,
            'admin' => 404, 'super_admin' => 404, 'support' => 404,
        ], $surcharge);

        return [
            'admin.finances.index' => $tous403(['secretariat_finances' => 200, 'admin' => 200]),
            'admin.dons.index' => $tous403(['admin' => 200]),
            'admin.quetes.index' => $tous403(['admin' => 200]),
            'support.bdd.index' => $tous404(['support' => 200]),
            'support.editeur' => $tous404(['support' => 200]),
            'support.tickets.index' => $tous404(['support' => 200]),
            'support.compte-test.index' => $tous404(['support' => 200]),
            'support.audit.index' => $tous404(['support' => 200]),
            'super.supports.index' => $tous404(['super_admin' => 200]),
            'super.statistiques.index' => $tous403(['super_admin' => 200]),
            'super.audit-support.index' => $tous403(['super_admin' => 200]),
            'aide.tickets.index' => [
                'visiteur' => 302, 'fidele' => 200, 'secretariat_sans_finances' => 200, 'secretariat_finances' => 200,
                'admin' => 200, 'super_admin' => 200, 'support' => 200,
            ],
        ];
    }

    public function test_matrice_role_par_route(): void
    {
        $acteurs = $this->acteurs();
        $ecarts = [];

        foreach ($this->matrice() as $route => $attendus) {
            foreach ($attendus as $nom => $statutAttendu) {
                $utilisateur = $acteurs[$nom];
                $this->app['auth']->forgetGuards();
                $requete = $utilisateur === null ? $this : ($nom === 'support' ? $this->actingAsSupport($utilisateur) : $this->actingAs($utilisateur));
                $statut = $requete->get(route($route))->getStatusCode();

                if ($statut !== $statutAttendu) {
                    $ecarts[] = "{$route} pour {$nom} : attendu {$statutAttendu}, reçu {$statut}";
                }
            }
        }

        $this->assertSame([], $ecarts, "Écarts de la matrice :\n".implode("\n", $ecarts));
    }

    public function test_le_super_admin_ne_recoit_aucune_donnee_financiere(): void
    {
        $paroisse = Paroisse::factory()->create();
        $cause = CauseDon::factory()->create(['paroisse_id' => $paroisse->id, 'titre' => 'Toiture']);
        Don::factory()->create(['paroisse_id' => $paroisse->id, 'cause_don_id' => $cause->id, 'montant' => 987654, 'statut' => 'confirme', 'reference_paiement' => 'MPREFSECRETE1']);
        Quete::factory()->create(['paroisse_id' => $paroisse->id, 'montant' => 987655, 'date' => now()->toDateString()]);
        IntentionMesse::create([
            'paroisse_id' => $paroisse->id, 'code_suivi' => 'REC000001', 'nom_demandeur' => 'Demandeur', 'type' => 'defunt', 'intention' => 'Prière',
            'date_souhaitee' => now()->toDateString(), 'statut' => 'recue', 'montant' => 987656, 'paiement_statut' => 'valide', 'reference_paiement' => 'MPREFSECRETE2',
        ]);
        User::factory()->admin()->create(['paroisse_id' => $paroisse->id]);

        $super = User::factory()->superAdmin()->create();
        $partages = array_flip(['auth', 'flash', 'menu', 'paroisse', 'errors', 'mode_test', 'ziggy', 'locale']);
        $verifier = function (string $nom, array $proprietes): void {
            $cles = [];
            $parcourir = function (mixed $valeur) use (&$parcourir, &$cles): void {
                foreach ((array) $valeur as $cle => $sous) {
                    if (is_string($cle)) {
                        $cles[] = $cle;
                    }
                    if (is_array($sous)) {
                        $parcourir($sous);
                    }
                }
            };
            $parcourir($proprietes);

            foreach ($cles as $cle) {
                $this->assertDoesNotMatchRegularExpression('/montant|cotisation|preuve|reference_paiement|^dons?$|^quetes?$|finance/i', $cle, "La page {$nom} expose la clé financière « {$cle} » au super admin.");
            }

            $this->assertDoesNotMatchRegularExpression('/98765[456]|MPREFSECRETE/', json_encode($proprietes), "La page {$nom} expose un montant ou une référence de paiement.");
        };
        $pages = 0;

        foreach (Route::getRoutes() as $route) {
            $nom = (string) $route->getName();

            if (! str_starts_with($nom, 'super.') || ! in_array('GET', $route->methods(), true) || $route->parameterNames() !== []) {
                continue;
            }

            $reponse = $this->actingAs($super)->get(route($nom));

            if ($reponse->getStatusCode() !== 200 || ! is_array($reponse->viewData('page') ?? null)) {
                continue;
            }

            $pages++;
            $proprietes = array_diff_key($reponse->viewData('page')['props'], $partages);
            $verifier($nom, $proprietes);
        }

        foreach ([30, 90, 365] as $periode) {
            $reponse = $this->actingAs($super)->get(route('super.statistiques.index', ['periode' => $periode]))->assertOk();
            $proprietes = array_diff_key($reponse->viewData('page')['props'], $partages);
            $verifier('statistiques', $proprietes);
            $pages++;
        }

        $this->assertGreaterThanOrEqual(5, $pages, 'La recette doit avoir parcouru les pages du super admin.');
    }

    public function test_en_tetes_de_securite_et_cdn_limite_a_l_editeur(): void
    {
        $accueil = $this->get(route('welcome'));
        $accueil->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $accueil->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $accueil->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString('geolocation=(self)', $accueil->headers->get('Permissions-Policy'));

        $csp = $accueil->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("default-src 'self'", $csp);
        $this->assertStringContainsString("object-src 'none'", $csp);
        $this->assertStringContainsString("frame-ancestors 'self'", $csp);
        $this->assertStringNotContainsString('jsdelivr', $csp);

        $this->actingAsSupport()->get(route('support.tickets.index'))
            ->assertHeader('Content-Security-Policy');
        $this->assertStringNotContainsString('jsdelivr', $this->actingAsSupport()->get(route('support.tickets.index'))->headers->get('Content-Security-Policy'));

        $editeur = $this->actingAsSupport()->get(route('support.editeur'))->headers->get('Content-Security-Policy');
        $this->assertStringContainsString('https://cdn.jsdelivr.net', $editeur);
        $this->assertStringContainsString("worker-src 'self' blob:", $editeur);
    }

    public function test_le_suivi_d_activite_ecrit_au_plus_une_fois_par_utilisateur_et_par_heure(): void
    {
        config(['statistiques.suivi_actif' => true]);
        Carbon::setTestNow(Carbon::parse('2026-11-28 10:15:00', 'Africa/Porto-Novo'));

        $paroisse = Paroisse::factory()->create();
        $admin = User::factory()->admin()->create(['paroisse_id' => $paroisse->id]);

        $ecritures = 0;
        DB::listen(function ($requete) use (&$ecritures): void {
            if (str_contains($requete->sql, 'activite_horaire') && str_contains(strtolower($requete->sql), 'insert')) {
                $ecritures++;
            }
        });

        for ($i = 0; $i < 300; $i++) {
            $this->actingAs($admin)->get(route('admin.annonces.index'))->assertOk();
        }

        $this->assertSame(1, $ecritures, '300 requêtes dans la même heure ne doivent faire qu\'une écriture.');
        $this->assertSame(1, DB::table('activite_horaire')->count());

        Carbon::setTestNow(Carbon::parse('2026-11-28 11:05:00', 'Africa/Porto-Novo'));
        $this->actingAs($admin)->get(route('admin.annonces.index'))->assertOk();
        $this->assertSame(2, DB::table('activite_horaire')->count(), 'L\'heure suivante, une nouvelle ligne est écrite.');

        Carbon::setTestNow();
    }
}
