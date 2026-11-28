<?php

namespace Tests\Feature;

use App\Models\CauseDon;
use App\Models\Don;
use App\Models\Paroisse;
use App\Models\Quete;
use App\Models\User;
use App\Services\StatistiquesPlateformeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class StatistiquesPlateformeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['statistiques.suivi_actif' => true]);

        Cache::flush();
        Carbon::setTestNow(Carbon::parse('2026-11-28 12:00:00', 'Africa/Porto-Novo'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function stats(int $periode = 30): array
    {
        return app(StatistiquesPlateformeService::class)->calculer($periode);
    }

    private function activite(User $utilisateur, string $jour, int $heure, ?int $paroisseId = null): void
    {
        DB::table('activite_horaire')->insert(['user_id' => $utilisateur->id, 'jour' => $jour, 'heure' => $heure, 'role' => $utilisateur->role, 'paroisse_id' => $paroisseId]);
    }

    public function test_user_counts_roles_and_signups_are_exact_and_exclude_support_and_test_accounts(): void
    {
        $paroisse = Paroisse::factory()->create();
        User::factory()->count(3)->fidele()->create(['paroisse_suivie_id' => $paroisse->id, 'created_at' => '2026-11-27 10:00:00']);
        User::factory()->admin()->create(['paroisse_id' => $paroisse->id, 'created_at' => '2026-10-01 10:00:00']);
        User::factory()->create(['paroisse_id' => $paroisse->id, 'created_at' => '2026-11-28 08:00:00']);
        User::factory()->superAdmin()->create(['created_at' => '2025-01-01 10:00:00']);

        $support = User::factory()->support()->create();
        User::factory()->fidele()->create(['compte_test_de' => $support->id]);
        $paroisseTest = Paroisse::factory()->create(['est_test' => true]);
        User::factory()->create(['paroisse_id' => $paroisseTest->id]);

        $stats = $this->stats(30);

        $this->assertSame(6, $stats['kpis']['utilisateurs_total']);
        $this->assertSame(4, $stats['kpis']['nouveaux_sur_periode']);
        $this->assertSame(['Fidèles' => 3, 'Secrétariat' => 1, 'Administrateurs' => 1, 'Super administrateurs' => 1], collect($stats['roles'])->pluck('valeur', 'libelle')->all());

        $evolution = $stats['evolution_utilisateurs'];
        $this->assertCount(30, $evolution['labels']);
        $this->assertSame('2026-11-28', end($evolution['labels']));
        $this->assertSame(6, end($evolution['valeurs']));
        $this->assertSame(2, $evolution['valeurs'][0]);

        $inscrits = $stats['inscrits'];
        $this->assertSame(1, $inscrits['jour']['valeurs'][29]);
        $this->assertSame(3, $inscrits['jour']['valeurs'][28]);
        $this->assertSame(12, count($inscrits['semaine']['valeurs']));
        $this->assertSame(4, $inscrits['semaine']['valeurs'][11]);
        $this->assertSame(4, $inscrits['mois']['valeurs'][11]);
        $this->assertSame(1, $inscrits['mois']['valeurs'][10]);
    }

    public function test_users_by_parish_groups_team_and_followers_with_an_others_bucket(): void
    {
        foreach (range(1, 12) as $i) {
            $paroisse = Paroisse::factory()->create(['nom' => "Paroisse {$i}"]);
            User::factory()->count(13 - $i)->fidele()->create(['paroisse_suivie_id' => $paroisse->id]);
        }

        $liste = $this->stats()['paroisses_utilisateurs'];

        $this->assertCount(11, $liste);
        $this->assertSame(['libelle' => 'Paroisse 1', 'valeur' => 12], $liste[0]);
        $this->assertSame(['libelle' => 'Autres', 'valeur' => 2 + 1], end($liste));
    }

    public function test_dau_wau_mau_and_the_heatmap_come_from_distinct_users(): void
    {
        $paroisse = Paroisse::factory()->create();
        [$a, $b, $c] = User::factory()->count(3)->fidele()->create(['paroisse_suivie_id' => $paroisse->id]);

        $this->activite($a, '2026-11-28', 9, $paroisse->id);
        $this->activite($a, '2026-11-28', 10, $paroisse->id);
        $this->activite($b, '2026-11-28', 10, $paroisse->id);
        $this->activite($b, '2026-11-25', 18, $paroisse->id);
        $this->activite($c, '2026-11-10', 18, $paroisse->id);

        $stats = $this->stats(30);

        $this->assertSame(2, $stats['kpis']['dau']);
        $this->assertSame(2, $stats['kpis']['wau']);
        $this->assertSame(3, $stats['kpis']['mau']);
        $this->assertSame(2, end($stats['activite']['dau']['valeurs']));
        $this->assertSame(2, end($stats['activite']['wau']['valeurs']));
        $this->assertSame(3, end($stats['activite']['mau']['valeurs']));

        // 2026-11-28 est un samedi (indice 5) : 2 utilisateurs à 10 h ; la période de 30 jours compte 5 samedis.
        $this->assertSame(0.4, $stats['heatmap']['matrice'][5][10]);
        $this->assertSame(0.2, $stats['heatmap']['matrice'][5][9]);
        // Le mercredi 25 est l'indice 2 : 1 utilisateur à 18 h sur 4 mercredis.
        $this->assertSame(0.3, $stats['heatmap']['matrice'][2][18]);
        $this->assertSame(0.4, $stats['heatmap']['max']);
    }

    public function test_connections_per_day_and_the_ranking_of_active_parishes(): void
    {
        $grande = Paroisse::factory()->create(['nom' => 'Saint-Pierre']);
        $petite = Paroisse::factory()->create(['nom' => 'Sainte-Anne']);
        $utilisateurs = User::factory()->count(3)->fidele()->create(['paroisse_suivie_id' => $grande->id, 'created_at' => '2026-11-20 10:00:00']);
        $autre = User::factory()->fidele()->create(['paroisse_suivie_id' => $petite->id, 'created_at' => '2026-11-21 10:00:00']);

        foreach ($utilisateurs as $u) {
            $this->activite($u, '2026-11-27', 8, $grande->id);
            DB::table('connexions')->insert(['user_id' => $u->id, 'role' => 'fidele', 'appareil' => 'mobile', 'connecte_le' => '2026-11-27 08:00:00']);
        }
        $this->activite($autre, '2026-11-27', 8, $petite->id);

        $stats = $this->stats();

        $this->assertSame(3, $stats['connexions_par_jour']['valeurs'][28]);
        $this->assertSame(3, $stats['kpis']['connexions_sur_periode']);
        $this->assertSame([['nom' => 'Saint-Pierre', 'actifs' => 3, 'nouveaux' => 3], ['nom' => 'Sainte-Anne', 'actifs' => 1, 'nouveaux' => 1]], $stats['paroisses_actives']);
    }

    public function test_features_exclude_every_financial_feature(): void
    {
        $paroisse = Paroisse::factory()->create();
        [$a, $b] = User::factory()->count(2)->fidele()->create(['paroisse_suivie_id' => $paroisse->id]);

        foreach (['agenda', 'dons', 'quetes', 'paiements', 'intentions'] as $fonctionnalite) {
            DB::table('usage_fonctionnalites')->insert(['jour' => '2026-11-27', 'fonctionnalite' => $fonctionnalite, 'user_id' => $a->id]);
        }
        DB::table('usage_fonctionnalites')->insert(['jour' => '2026-11-27', 'fonctionnalite' => 'agenda', 'user_id' => $b->id]);

        $libelles = collect($this->stats()['fonctionnalites']);

        $this->assertSame(['Agenda personnel' => 2, 'Demandes de messe' => 1], $libelles->pluck('valeur', 'libelle')->all());
        $this->assertNotContains('Dons', $libelles->pluck('libelle')->all());
    }

    public function test_the_payload_contains_no_financial_data_even_when_donations_and_collections_exist(): void
    {
        $paroisse = Paroisse::factory()->create();
        $cause = CauseDon::factory()->create(['paroisse_id' => $paroisse->id, 'titre' => 'Toiture secrète']);
        Don::factory()->create(['paroisse_id' => $paroisse->id, 'cause_don_id' => $cause->id, 'montant' => 987654, 'statut' => 'confirme', 'nom_donateur' => 'Donateur Mystère']);
        Quete::factory()->create(['paroisse_id' => $paroisse->id, 'montant' => 123456, 'libelle' => 'Quête cachée']);

        $json = json_encode($this->stats(), JSON_UNESCAPED_UNICODE);

        foreach (['987654', '123456', 'Toiture', 'Donateur Mystère', 'Quête cachée', 'montant', 'cotisation', 'nom_donateur', 'preuve', 'reference_paiement'] as $interdit) {
            $this->assertStringNotContainsStringIgnoringCase($interdit, $json, $interdit);
        }
    }

    public function test_the_payload_contains_no_name_email_or_phone(): void
    {
        $paroisse = Paroisse::factory()->create();
        $fidele = User::factory()->fidele()->create(['name' => 'Prosper Zinsou', 'email' => 'prosper@example.com', 'telephone' => '+22997001122', 'paroisse_suivie_id' => $paroisse->id]);
        $this->activite($fidele, '2026-11-28', 9, $paroisse->id);

        $json = json_encode($this->stats(), JSON_UNESCAPED_UNICODE);

        foreach (['Prosper', 'Zinsou', 'prosper@example.com', '97001122'] as $interdit) {
            $this->assertStringNotContainsString($interdit, $json);
        }
    }

    public function test_only_the_super_admin_can_open_the_page(): void
    {
        $paroisse = Paroisse::factory()->create();

        $this->actingAs(User::factory()->superAdmin()->create())->get(route('super.statistiques.index', ['periode' => 90]))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Super/Statistiques')
                ->where('stats.periode', 90)
                ->has('stats.kpis')
                ->has('stats.heatmap.matrice', 7)
                ->has('stats.heatmap.matrice.0', 24));

        foreach ([
            User::factory()->admin()->create(['paroisse_id' => $paroisse->id]),
            User::factory()->create(['paroisse_id' => $paroisse->id, 'permissions' => ['dons.gerer', 'quetes.gerer']]),
            User::factory()->fidele()->create(),
            User::factory()->avecDeuxFacteurs()->create(),
        ] as $autre) {
            $this->actingAs($autre)->get(route('super.statistiques.index'))->assertForbidden();
        }

        auth()->logout();
        $this->get(route('super.statistiques.index'))->assertRedirect(route('login'));
    }

    public function test_an_unknown_period_falls_back_to_thirty_days_and_results_are_cached(): void
    {
        $super = User::factory()->superAdmin()->create();

        $this->actingAs($super)->get(route('super.statistiques.index', ['periode' => 7]))
            ->assertInertia(fn (AssertableInertia $page) => $page->where('stats.periode', 30));

        $avant = $this->stats()['kpis']['utilisateurs_total'];
        $this->actingAs($super)->get(route('super.statistiques.index'));
        User::factory()->fidele()->create();

        $this->actingAs($super)->get(route('super.statistiques.index'))
            ->assertInertia(fn (AssertableInertia $page) => $page->where('stats.kpis.utilisateurs_total', $avant));

        $this->actingAs($super)->get(route('super.statistiques.index', ['rafraichir' => 1]))
            ->assertInertia(fn (AssertableInertia $page) => $page->where('stats.kpis.utilisateurs_total', $avant + 1));
    }
}
