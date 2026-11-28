<?php

namespace Tests\Feature;

use App\Models\JournalAuditSupport;
use App\Models\Paroisse;
use App\Models\User;
use App\Services\StatistiquesPlateformeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class CompteTestSupportTest extends TestCase
{
    use RefreshDatabase;

    private function support(): User
    {
        return User::factory()->avecDeuxFacteurs()->create();
    }

    public function test_un_seul_compte_de_test_par_membre_du_support(): void
    {
        $support = $this->support();

        $this->actingAsSupport($support)->post(route('support.compte-test.creer'))->assertSessionHasNoErrors();
        $this->actingAsSupport($support)->post(route('support.compte-test.creer'))->assertSessionHasErrors('compte');

        $this->assertSame(1, User::query()->where('compte_test_de', $support->id)->count());
        $compte = User::query()->where('compte_test_de', $support->id)->firstOrFail();
        $this->assertSame("test+{$support->id}@support.invalid", $compte->email);
        $this->assertTrue(JournalAuditSupport::query()->where('action', 'compte_test.cree')->exists());

        // La paroisse de démonstration est marquée comme telle et possède des données d'essai.
        $paroisse = Paroisse::query()->where('est_test', true)->firstOrFail();
        $this->assertSame($paroisse->id, $compte->paroisse_suivie_id);
    }

    public function test_changer_de_role_rattache_le_compte_et_refuse_le_role_support(): void
    {
        $support = $this->support();
        $this->actingAsSupport($support)->post(route('support.compte-test.creer'));
        $compte = User::query()->where('compte_test_de', $support->id)->firstOrFail();
        $test = Paroisse::query()->where('est_test', true)->firstOrFail();

        $this->actingAsSupport($support)->patch(route('support.compte-test.role'), ['role' => 'admin'])->assertSessionHasNoErrors();
        $compte->refresh();
        $this->assertSame('admin', $compte->role);
        $this->assertSame($test->id, $compte->paroisse_id);
        $this->assertNull($compte->paroisse_suivie_id);

        $this->actingAsSupport($support)->patch(route('support.compte-test.role'), ['role' => 'super_admin'])->assertSessionHasNoErrors();
        $this->assertNull($compte->fresh()->paroisse_id);

        $this->actingAsSupport($support)->patch(route('support.compte-test.role'), ['role' => 'support'])->assertSessionHasErrors('role');
        $this->assertSame('super_admin', $compte->fresh()->role);

        $ligne = JournalAuditSupport::query()->where('action', 'compte_test.role')->orderBy('id')->firstOrFail();
        $this->assertSame('fidele', $ligne->avant['role']);
        $this->assertSame('admin', $ligne->apres['role']);
    }

    public function test_agir_en_tant_que_le_compte_de_test_puis_quitter(): void
    {
        $support = $this->support();
        $this->actingAsSupport($support)->post(route('support.compte-test.creer'));
        $this->actingAsSupport($support)->patch(route('support.compte-test.role'), ['role' => 'admin']);
        $compte = User::query()->where('compte_test_de', $support->id)->firstOrFail();

        $this->actingAsSupport($support)->post(route('support.compte-test.agir'))->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($compte);
        $this->assertSame($support->id, session('support_origine_id'));

        $this->get(route('admin.dashboard'))->assertOk()->assertInertia(fn (AssertableInertia $page) => $page->where('mode_test', true));

        // Le compte de test n'entre jamais dans l'espace support.
        $this->get(route('support.accueil'))->assertNotFound();

        // Une action qui modifie est journalisée au nom du support, via le mode test.
        $this->post(route('admin.annonces.store'), [])->assertSessionHasErrors();
        $this->assertTrue(JournalAuditSupport::query()->where('action', 'mode_test.requete')->where('acteur_id', $support->id)->where('via_test', true)->exists());

        $this->post(route('mode-test.quitter'))->assertRedirect(route('support.compte-test.index'));
        $this->assertAuthenticatedAs($support);
        $this->assertNull(session('support_origine_id'));
    }

    public function test_on_ne_peut_pas_quitter_le_mode_test_vers_un_autre_compte(): void
    {
        $support = $this->support();
        $pirate = User::factory()->fidele()->create();

        $this->actingAs($pirate)->withSession(['support_origine_id' => $support->id])
            ->post(route('mode-test.quitter'))->assertRedirect(route('welcome'));

        $this->assertAuthenticatedAs($pirate);
    }

    public function test_le_compte_inactif_depuis_7_jours_doit_etre_reactive(): void
    {
        $support = $this->support();
        $this->actingAsSupport($support)->post(route('support.compte-test.creer'));
        $compte = User::query()->where('compte_test_de', $support->id)->firstOrFail();
        $compte->forceFill(['last_login_at' => now()->subDays(8)])->save();

        $this->actingAsSupport($support)->post(route('support.compte-test.agir'))->assertSessionHas('error');
        $this->assertAuthenticatedAs($support);

        $this->actingAsSupport($support)->post(route('support.compte-test.reactiver'));
        $this->actingAsSupport($support)->post(route('support.compte-test.agir'))->assertRedirect();
        $this->assertAuthenticatedAs($compte);
    }

    public function test_la_paroisse_de_demonstration_reste_invisible_du_public_et_le_super_admin_test_ne_voit_qu_elle(): void
    {
        $reelle = Paroisse::factory()->create(['latitude' => 6.36, 'longitude' => 2.42]);
        $support = $this->support();
        $this->actingAsSupport($support)->post(route('support.compte-test.creer'));
        $this->actingAsSupport($support)->patch(route('support.compte-test.role'), ['role' => 'super_admin']);
        $test = Paroisse::query()->where('est_test', true)->firstOrFail();
        $test->forceFill(['latitude' => 6.37, 'longitude' => 2.43])->save();
        auth()->logout();

        $this->get(route('paroisses.choisir'))->assertInertia(fn (AssertableInertia $page) => $page->has('paroisses', 1)->where('paroisses.0.slug', $reelle->slug));
        $this->get(route('paroisses.proches'))->assertInertia(fn (AssertableInertia $page) => $page->has('annuaire', 1));

        $compte = User::query()->where('compte_test_de', $support->id)->firstOrFail();
        $this->actingAs($compte)->get(route('super.paroisses.index'))
            ->assertInertia(fn (AssertableInertia $page) => $page->has('paroisses', 1)->where('paroisses.0.id', $test->id));

        $vrai = User::factory()->superAdmin()->create();
        $this->actingAs($vrai)->get(route('super.paroisses.index'))
            ->assertInertia(fn (AssertableInertia $page) => $page->has('paroisses', 1)->where('paroisses.0.id', $reelle->id));
    }

    public function test_le_compte_de_test_est_exclu_des_statistiques(): void
    {
        $support = $this->support();
        $this->actingAsSupport($support)->post(route('support.compte-test.creer'));
        Cache::flush();

        $stats = app(StatistiquesPlateformeService::class)->calculer(30);

        $this->assertSame(0, $stats['kpis']['utilisateurs_total']);
    }

    public function test_seul_le_support_gere_un_compte_de_test(): void
    {
        $this->actingAs(User::factory()->fidele()->create())->post(route('support.compte-test.creer'))->assertNotFound();
        $this->actingAs(User::factory()->superAdmin()->create())->get(route('support.compte-test.index'))->assertNotFound();
    }

    public function test_agir_applique_le_role_choisi_dans_la_liste(): void
    {
        $support = $this->support();
        $this->actingAsSupport($support)->post(route('support.compte-test.creer'));

        $this->actingAsSupport($support)->post(route('support.compte-test.agir'), ['role' => 'super_admin'])
            ->assertRedirect(route('super.paroisses.index'));

        $compte = User::query()->where('compte_test_de', $support->id)->firstOrFail();
        $this->assertSame('super_admin', $compte->role);
        $this->assertAuthenticatedAs($compte);
        $this->assertTrue(JournalAuditSupport::query()->where('action', 'compte_test.role')->exists());
    }
}
