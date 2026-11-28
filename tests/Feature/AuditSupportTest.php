<?php

namespace Tests\Feature;

use App\Models\JournalAuditSupport;
use App\Models\Paroisse;
use App\Models\User;
use App\Services\AuditSupport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia;
use LogicException;
use Tests\TestCase;

class AuditSupportTest extends TestCase
{
    use RefreshDatabase;

    private AuditSupport $audit;

    protected function setUp(): void
    {
        parent::setUp();

        $this->audit = app(AuditSupport::class);
    }

    public function test_the_chain_is_valid_after_several_writes(): void
    {
        $support = User::factory()->support()->create();

        foreach (range(1, 5) as $i) {
            $this->audit->enregistrer("test.action{$i}", $support, ['a' => $i], ['b' => $i * 2, 'liste' => [3, 1, 2]], "motif {$i}", $support);
        }

        $this->assertSame(5, JournalAuditSupport::count());
        $this->assertNull($this->audit->verifierChaine());
    }

    public function test_a_row_modified_directly_in_the_database_is_detected(): void
    {
        $support = User::factory()->support()->create();
        foreach (range(1, 4) as $i) {
            $this->audit->enregistrer('test.action', $support, [], ['n' => $i], null, $support);
        }

        $cible = JournalAuditSupport::query()->orderBy('id')->skip(1)->first();
        DB::table('journal_audit_support')->where('id', $cible->id)->update(['action' => 'test.falsifie']);

        $this->assertSame($cible->id, $this->audit->verifierChaine());
    }

    public function test_a_deleted_row_breaks_the_chain(): void
    {
        $support = User::factory()->support()->create();
        foreach (range(1, 4) as $i) {
            $this->audit->enregistrer('test.action', $support, [], ['n' => $i], null, $support);
        }

        $milieu = JournalAuditSupport::query()->orderBy('id')->skip(1)->first();
        DB::table('journal_audit_support')->where('id', $milieu->id)->delete();

        $this->assertNotNull($this->audit->verifierChaine());
    }

    public function test_the_application_cannot_update_or_delete_a_row(): void
    {
        $ligne = $this->audit->enregistrer('test.action', null, [], [], null, User::factory()->support()->create());

        try {
            $ligne->update(['action' => 'autre']);
            $this->fail('La modification aurait dû être refusée.');
        } catch (LogicException) {
            $this->addToAssertionCount(1);
        }

        try {
            $ligne->delete();
            $this->fail('La suppression aurait dû être refusée.');
        } catch (LogicException) {
            $this->addToAssertionCount(1);
        }

        $this->assertDatabaseHas('journal_audit_support', ['id' => $ligne->id, 'action' => 'test.action']);
    }

    public function test_sensitive_keys_are_masked_even_when_nested(): void
    {
        $support = User::factory()->support()->create();

        $ligne = $this->audit->enregistrer('test.masque', null, [
            'email' => 'a@b.c',
            'password' => 'secret123',
            'imbrique' => ['totp_secret' => 'JBSWY3DP', 'api_token' => 'abc', 'nom' => 'Paul'],
        ], ['codes_secours' => ['x'], 'corps' => 'Bonjour', 'numero_payeur' => '+229'], null, $support);

        $this->assertSame('a@b.c', $ligne->avant['email']);
        $this->assertSame('[masqué]', $ligne->avant['password']);
        $this->assertSame('[masqué]', $ligne->avant['imbrique']['totp_secret']);
        $this->assertSame('[masqué]', $ligne->avant['imbrique']['api_token']);
        $this->assertSame('Paul', $ligne->avant['imbrique']['nom']);
        $this->assertSame('[masqué]', $ligne->apres['codes_secours']);
        $this->assertSame('[masqué]', $ligne->apres['corps']);
        $this->assertSame('[masqué]', $ligne->apres['numero_payeur']);
        $this->assertStringNotContainsString('secret123', json_encode(JournalAuditSupport::all()->toArray()));
    }

    public function test_support_login_failure_and_logout_are_recorded(): void
    {
        $support = User::factory()->support()->create(['password' => 'un-mot-de-passe-long']);

        $this->post(route('login'), ['email' => $support->email, 'password' => 'mauvais']);
        $this->post(route('login'), ['email' => $support->email, 'password' => 'un-mot-de-passe-long']);
        $this->post(route('logout'));

        $actions = JournalAuditSupport::query()->orderBy('id')->pluck('action')->all();
        $this->assertSame(['support.echec_connexion', 'support.connexion', 'support.deconnexion'], $actions);
        $this->assertNull($this->audit->verifierChaine());
    }

    public function test_other_roles_are_not_audited_at_login(): void
    {
        $fidele = User::factory()->fidele()->create(['password' => 'un-mot-de-passe-long']);

        $this->post(route('login'), ['email' => $fidele->email, 'password' => 'un-mot-de-passe-long']);

        $this->assertSame(0, JournalAuditSupport::count());
    }

    public function test_support_reads_filters_verifies_and_exports_the_journal(): void
    {
        $support = User::factory()->avecDeuxFacteurs()->create();
        $this->audit->enregistrer('code.enregistrer', null, [], [], 'Correction', $support);
        $this->audit->enregistrer('bdd.reveler', null, [], [], 'Vérification', $support);

        $this->actingAsSupport($support)->get(route('support.audit.index', ['action' => 'bdd.reveler']))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Support/Audit')
                ->has('entrees.data', 1)
                ->where('lecture_seule', false));

        $this->actingAsSupport($support)->post(route('support.audit.verifier'))->assertSessionHas('success');

        $export = $this->actingAsSupport($support)->get(route('support.audit.export'));
        $export->assertOk();
        $this->assertStringContainsString('code.enregistrer', $export->streamedContent());
        $this->assertStringNotContainsString('avant', $export->streamedContent());
    }

    public function test_tampering_is_announced_to_the_reader(): void
    {
        $support = User::factory()->avecDeuxFacteurs()->create();
        $ligne = $this->audit->enregistrer('test.action', null, [], [], null, $support);
        DB::table('journal_audit_support')->where('id', $ligne->id)->update(['motif' => 'retouché']);

        $this->actingAsSupport($support)->post(route('support.audit.verifier'))
            ->assertSessionHas('error', fn ($message) => str_contains($message, (string) $ligne->id));
    }

    public function test_super_admin_reads_the_journal_without_any_other_support_access(): void
    {
        $super = User::factory()->superAdmin()->create();
        $this->audit->enregistrer('code.enregistrer', null, [], [], null, User::factory()->support()->create());

        $this->actingAs($super)->get(route('super.audit-support.index'))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Support/Audit')
                ->has('entrees.data', 1)
                ->where('lecture_seule', true)
                ->where('urls.export', null));

        $this->actingAs($super)->get(route('support.audit.index'))->assertNotFound();
        $this->actingAs($super)->get(route('support.audit.export'))->assertNotFound();
    }

    public function test_other_roles_cannot_read_the_journal(): void
    {
        $paroisse = Paroisse::factory()->create();

        foreach ([
            User::factory()->admin()->create(['paroisse_id' => $paroisse->id]),
            User::factory()->create(['paroisse_id' => $paroisse->id]),
            User::factory()->fidele()->create(),
        ] as $utilisateur) {
            $this->actingAs($utilisateur)->get(route('super.audit-support.index'))->assertForbidden();
            $this->actingAs($utilisateur)->get(route('support.audit.index'))->assertNotFound();
        }
    }
}
