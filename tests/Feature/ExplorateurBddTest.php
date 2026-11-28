<?php

namespace Tests\Feature;

use App\Models\JournalAuditSupport;
use App\Models\Paroisse;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class ExplorateurBddTest extends TestCase
{
    use RefreshDatabase;

    private function utilisateurCible(): User
    {
        return User::factory()->create(['email' => 'marie@example.org', 'telephone' => '+22997000011', 'role' => 'fidele']);
    }

    public function test_une_table_cachee_repond_404_puis_se_debloque_avec_un_motif(): void
    {
        $this->actingAsSupport()->get(route('support.bdd.table', 'dons'))->assertNotFound();

        $this->actingAsSupport()->post(route('support.bdd.debloquer', 'dons'), ['motif' => 'court'])->assertSessionHasErrors('motif');
        $this->get(route('support.bdd.table', 'dons'))->assertNotFound();

        $this->actingAsSupport()->post(route('support.bdd.debloquer', 'dons'), ['motif' => 'Vérifier un don signalé par un curé'])
            ->assertRedirect(route('support.bdd.table', 'dons'));
        $this->get(route('support.bdd.table', 'dons'))->assertOk();

        $debloque = JournalAuditSupport::query()->where('action', 'bdd.debloquer')->firstOrFail();
        $this->assertSame('Vérifier un don signalé par un curé', $debloque->motif);
        $this->assertTrue(JournalAuditSupport::query()->where('action', 'bdd.consulter_cachee')->where('cible_id', 'dons')->exists());

        // Le déblocage expire tout seul.
        $this->travel(16)->minutes();
        $this->withSession(['2fa_valide_le' => now()->timestamp, 'support_derniere_activite' => now()->timestamp])
            ->get(route('support.bdd.table', 'dons'))->assertNotFound();
    }

    public function test_les_tables_inconnues_ou_d_autres_bases_sont_introuvables(): void
    {
        foreach (['cache', 'password_reset_tokens', 'agriinfo.users', 'users;drop'] as $nom) {
            $this->actingAsSupport()->get('/support/bdd/'.$nom)->assertNotFound();
        }
    }

    public function test_les_colonnes_masquees_ne_sortent_jamais(): void
    {
        $cible = $this->utilisateurCible();
        $hash = $cible->password;

        $reponse = $this->actingAsSupport()->get(route('support.bdd.table', ['nom' => 'users', 'colonne' => 'name', 'operateur' => 'contient', 'valeur' => $cible->name]))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page->component('Support/Bdd/Table')->where('lignes.data.0.password', '••••'));

        $this->assertStringNotContainsString($hash, $reponse->getContent());
        $this->assertStringNotContainsString('marie@example.org', $reponse->getContent());
        $reponse->assertInertia(fn (AssertableInertia $page) => $page->where('lignes.data.0.email', 'm••••@example.org'));
    }

    public function test_trier_ou_filtrer_sur_une_colonne_masquee_ou_inventee_est_refuse(): void
    {
        foreach (['password', 'email', 'id; drop table users', 'id desc, (select 1)'] as $colonne) {
            $this->actingAsSupport()->get(route('support.bdd.table', ['nom' => 'users', 'tri' => $colonne]))->assertSessionHasErrors('tri');
            $this->actingAsSupport()->get(route('support.bdd.table', ['nom' => 'users', 'colonne' => $colonne, 'valeur' => 'x']))->assertSessionHasErrors('colonne');
        }

        $this->actingAsSupport()->get(route('support.bdd.table', ['nom' => 'users', 'operateur' => 'or 1=1', 'colonne' => 'name', 'valeur' => 'x']))->assertSessionHasErrors('operateur');
    }

    public function test_modifier_respecte_les_colonnes_permises_la_confirmation_et_l_audit(): void
    {
        $cible = $this->utilisateurCible();
        $phrase = "Je confirme modifier la ligne {$cible->id} de la table users";

        $this->actingAsSupport()->patch(route('support.bdd.modifier', ['nom' => 'users', 'id' => $cible->id]), ['valeurs' => ['name' => 'Pirate'], 'confirmation' => $phrase])
            ->assertSessionHasErrors('colonne');
        $this->actingAsSupport()->patch(route('support.bdd.modifier', ['nom' => 'users', 'id' => $cible->id]), ['valeurs' => ['role' => 'support'], 'confirmation' => $phrase])
            ->assertSessionHasErrors('role');
        $this->actingAsSupport()->patch(route('support.bdd.modifier', ['nom' => 'users', 'id' => $cible->id]), ['valeurs' => ['role' => 'admin'], 'confirmation' => 'oui'])
            ->assertSessionHasErrors('confirmation');
        $this->assertSame('fidele', $cible->fresh()->role);

        $this->actingAsSupport()->patch(route('support.bdd.modifier', ['nom' => 'users', 'id' => $cible->id]), ['valeurs' => ['role' => 'secretariat', 'actif' => '0'], 'confirmation' => $phrase])
            ->assertSessionHasNoErrors();

        $this->assertSame('secretariat', $cible->fresh()->role);
        $this->assertFalse((bool) $cible->fresh()->actif);

        $ligne = JournalAuditSupport::query()->where('action', 'bdd.modifier')->firstOrFail();
        $this->assertSame('fidele', $ligne->avant['role']);
        $this->assertSame('secretariat', $ligne->apres['role']);
    }

    public function test_une_table_en_lecture_seule_ne_se_modifie_pas(): void
    {
        $paroisse = Paroisse::factory()->create();

        $this->actingAsSupport()->patch(route('support.bdd.modifier', ['nom' => 'journal_audit_support', 'id' => 1]), ['valeurs' => ['action' => 'x'], 'confirmation' => 'Je confirme modifier la ligne 1 de la table journal_audit_support'])->assertForbidden();
        $this->actingAsSupport()->patch(route('support.bdd.modifier', ['nom' => 'paroisses', 'id' => $paroisse->id]), ['valeurs' => ['slug' => 'x'], 'confirmation' => "Je confirme modifier la ligne {$paroisse->id} de la table paroisses"])
            ->assertSessionHasErrors('colonne');
    }

    public function test_reveler_exige_motif_et_2fa_recente_et_ne_journalise_pas_la_valeur(): void
    {
        $cible = User::factory()->create(['permissions' => ['annonces.gerer'], 'role' => 'secretariat']);
        $url = route('support.bdd.reveler', ['nom' => 'users', 'id' => $cible->id]);

        $this->actingAsSupport()->postJson($url, ['colonne' => 'permissions', 'motif' => 'court'])->assertStatus(422);

        $this->actingAsSupport()->withSession(['2fa_valide_le' => now()->subMinutes(8)->timestamp])
            ->postJson($url, ['colonne' => 'permissions', 'motif' => 'Comprendre un accès refusé'])
            ->assertForbidden()->assertJson(['reauth_requise' => true]);

        $this->actingAsSupport()->postJson($url, ['colonne' => 'permissions', 'motif' => 'Comprendre un accès refusé'])
            ->assertOk()->assertHeader('Cache-Control')->assertJsonPath('valeur', json_encode(['annonces.gerer']));

        // Les colonnes secrètes ne se révèlent jamais.
        $this->actingAsSupport()->postJson($url, ['colonne' => 'password', 'motif' => 'Comprendre un accès refusé'])->assertForbidden();
        $this->actingAsSupport()->postJson($url, ['colonne' => 'name', 'motif' => 'Comprendre un accès refusé'])->assertForbidden();

        $ligne = JournalAuditSupport::query()->where('action', 'bdd.reveler')->firstOrFail();
        $this->assertSame('permissions', $ligne->apres['colonne']);
        $this->assertSame('Comprendre un accès refusé', $ligne->motif);
        $this->assertStringNotContainsString('annonces.gerer', json_encode($ligne->toArray()));
    }

    public function test_l_export_csv_exclut_les_colonnes_masquees_et_est_journalise(): void
    {
        $cible = $this->utilisateurCible();

        $reponse = $this->actingAsSupport()->get(route('support.bdd.export', 'users'));
        $reponse->assertOk()->assertDownload();
        $csv = $reponse->streamedContent();

        $this->assertStringContainsString('name', strtok($csv, "\n"));
        $entetes = explode(';', trim(str_replace("\xEF\xBB\xBF", '', (string) strtok($csv, "\n"))));
        $this->assertNotContains('password', $entetes);
        $this->assertNotContains('remember_token', $entetes);
        $this->assertNotContains('totp_secret', $entetes);
        $this->assertStringNotContainsString($cible->password, $csv);
        $this->assertStringNotContainsString('marie@example.org', $csv);
        $this->assertTrue(JournalAuditSupport::query()->where('action', 'bdd.export')->exists());
    }

    public function test_les_autres_roles_n_ont_aucun_acces(): void
    {
        foreach ([User::factory()->superAdmin()->create(), User::factory()->fidele()->create(), User::factory()->admin()->create(['paroisse_id' => Paroisse::factory()->create()->id])] as $utilisateur) {
            $this->actingAs($utilisateur)->get(route('support.bdd.index'))->assertNotFound();
            $this->actingAs($utilisateur)->get(route('support.bdd.table', 'users'))->assertNotFound();
            $this->actingAs($utilisateur)->get(route('support.bdd.export', 'users'))->assertNotFound();
        }
    }
}
