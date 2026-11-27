<?php

namespace Tests\Feature;

use App\Jobs\SendNotificationPush;
use App\Models\DemandeSacrement;
use App\Models\Paroisse;
use App\Models\Quete;
use App\Models\User;
use App\Support\Permission;
use App\Support\PublicFormToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Bus;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class QuetesEtSacrementsTest extends TestCase
{
    use RefreshDatabase;

    private Paroisse $paroisse;

    private User $cure;

    protected function setUp(): void
    {
        parent::setUp();

        Bus::fake([SendNotificationPush::class]);
        Carbon::setTestNow(Carbon::parse('2026-11-27 10:00:00', 'Africa/Porto-Novo'));

        $this->paroisse = Paroisse::factory()->create();
        $this->cure = User::factory()->admin()->create(['paroisse_id' => $this->paroisse->id]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function secretaire(array $permissions): User
    {
        return User::factory()->create(['paroisse_id' => $this->paroisse->id, 'permissions' => $permissions]);
    }

    private function jeton(): string
    {
        $emis = Carbon::now();
        $jeton = PublicFormToken::issue($emis);
        Carbon::setTestNow($emis->copy()->addSeconds(4));

        return $jeton;
    }

    public function test_the_cure_records_edits_and_deletes_a_collection(): void
    {
        $this->actingAs($this->cure)->post(route('admin.quetes.store'), [
            'date' => '2026-11-22', 'type' => 'ordinaire', 'libelle' => 'Messe de 10h', 'montant' => 32500,
        ])->assertSessionHasNoErrors();

        $quete = Quete::firstOrFail();
        $this->assertSame($this->paroisse->id, $quete->paroisse_id);
        $this->assertSame($this->cure->id, $quete->saisi_par);

        $this->actingAs($this->cure)->put(route('admin.quetes.update', $quete), [
            'date' => '2026-11-22', 'type' => 'imperee', 'libelle' => 'Quête impérée', 'montant' => 40000,
        ])->assertSessionHasNoErrors();
        $this->assertSame(40000, $quete->fresh()->montant);

        $this->actingAs($this->cure)->delete(route('admin.quetes.destroy', $quete))->assertSessionHasNoErrors();
        $this->assertSame(0, Quete::count());
    }

    public function test_a_collection_needs_a_positive_amount_and_cannot_be_in_the_future(): void
    {
        $this->actingAs($this->cure)->post(route('admin.quetes.store'), [
            'date' => '2026-12-25', 'type' => 'ordinaire', 'libelle' => 'Noël', 'montant' => 0,
        ])->assertSessionHasErrors(['date', 'montant']);

        $this->assertSame(0, Quete::count());
    }

    public function test_monthly_and_yearly_totals_are_computed(): void
    {
        Quete::factory()->create(['paroisse_id' => $this->paroisse->id, 'date' => '2026-11-08', 'montant' => 10000]);
        Quete::factory()->create(['paroisse_id' => $this->paroisse->id, 'date' => '2026-11-15', 'montant' => 5000, 'type' => 'denier']);
        Quete::factory()->create(['paroisse_id' => $this->paroisse->id, 'date' => '2026-03-01', 'montant' => 7000]);
        Quete::factory()->create(['date' => '2026-11-10', 'montant' => 999999]);

        $this->actingAs($this->cure)->get(route('admin.quetes.index', ['mois' => '2026-11']))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('total_mois', 15000)
                ->where('total_annee', 22000)
                ->has('quetes', 2)
                ->where('mois_precedent', '2026-10'));
    }

    public function test_the_collections_permission_is_enforced(): void
    {
        $this->actingAs($this->secretaire([Permission::IntentionsGerer->value]))->get(route('admin.quetes.index'))->assertForbidden();
        $this->actingAs($this->secretaire([Permission::QuetesGerer->value]))->get(route('admin.quetes.index'))->assertOk();

        $autre = User::factory()->admin()->create(['paroisse_id' => Paroisse::factory()->create()->id]);
        $quete = Quete::factory()->create(['paroisse_id' => $this->paroisse->id]);
        $this->actingAs($autre)->delete(route('admin.quetes.destroy', $quete))->assertNotFound();
    }

    public function test_a_visitor_requests_a_sacrament_and_the_team_is_notified(): void
    {
        $this->post(route('paroisse.sacrements.store', $this->paroisse), [
            'type' => 'bapteme',
            'nom_demandeur' => 'Paul Houngbo',
            'telephone' => '+229 97 00 00 01',
            'nom_concerne' => 'Marie',
            'date_souhaitee' => '2026-12-20',
            'form_token' => $this->jeton(),
        ])->assertSessionHasNoErrors()->assertRedirect(route('paroisse.sacrements.index', $this->paroisse));

        $this->assertDatabaseHas('demandes_sacrement', ['paroisse_id' => $this->paroisse->id, 'type' => 'bapteme', 'statut' => 'recue']);
        Bus::assertDispatched(SendNotificationPush::class, fn ($job) => $job->paroisseId === $this->paroisse->id);
    }

    public function test_the_sacrament_form_is_validated_and_protected(): void
    {
        $this->post(route('paroisse.sacrements.store', $this->paroisse), [
            'type' => 'inconnu', 'nom_demandeur' => '', 'telephone' => 'abc', 'form_token' => $this->jeton(),
        ])->assertSessionHasErrors(['type', 'nom_demandeur', 'telephone']);

        $this->post(route('paroisse.sacrements.store', $this->paroisse), [
            'type' => 'mariage', 'nom_demandeur' => 'Paul', 'telephone' => '+22997000001', 'reference_colis' => 'spam', 'form_token' => $this->jeton(),
        ])->assertSessionHasErrors('reference_colis');

        $this->assertSame(0, DemandeSacrement::count());
    }

    public function test_the_team_processes_sacrament_requests(): void
    {
        $demande = DemandeSacrement::factory()->create(['paroisse_id' => $this->paroisse->id]);

        $this->actingAs($this->cure)->patch(route('admin.sacrements.update', $demande), ['statut' => 'programmee'])
            ->assertSessionHasErrors('date_programmee');

        $this->actingAs($this->cure)->patch(route('admin.sacrements.update', $demande), ['statut' => 'programmee', 'date_programmee' => '2026-12-20'])
            ->assertSessionHasNoErrors();
        $demande->refresh();
        $this->assertSame('programmee', $demande->statut);
        $this->assertSame('2026-12-20', $demande->date_programmee->toDateString());
        $this->assertSame($this->cure->id, $demande->traitee_par);

        $this->actingAs($this->cure)->patch(route('admin.sacrements.update', $demande), ['statut' => 'refusee'])
            ->assertSessionHasErrors('motif_refus');
        $this->actingAs($this->cure)->patch(route('admin.sacrements.update', $demande), ['statut' => 'refusee', 'motif_refus' => 'Dossier incomplet'])
            ->assertSessionHasNoErrors();
        $this->assertNull($demande->fresh()->date_programmee);
    }

    public function test_sacrament_requests_are_isolated_and_permission_protected(): void
    {
        $demande = DemandeSacrement::factory()->create(['paroisse_id' => $this->paroisse->id]);
        $autre = User::factory()->admin()->create(['paroisse_id' => Paroisse::factory()->create()->id]);

        $this->actingAs($autre)->patch(route('admin.sacrements.update', $demande), ['statut' => 'celebree'])->assertNotFound();

        $this->actingAs($this->secretaire([]))->get(route('admin.sacrements.index'))->assertForbidden();
        $this->actingAs($this->secretaire([Permission::SacrementsGerer->value]))->get(route('admin.sacrements.index'))
            ->assertInertia(fn (AssertableInertia $page) => $page->has('demandes.data', 1)->where('nouvelles', 1));
    }

    public function test_the_public_sacrament_page_lists_the_types(): void
    {
        $this->get(route('paroisse.sacrements.index', ['paroisse' => $this->paroisse, 'type' => 'mariage']))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Public/Sacrements/Nouvelle')
                ->has('types', 6)
                ->where('type_choisi', 'mariage'));
    }
}
