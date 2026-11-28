<?php

namespace Tests\Feature;

use App\Models\CauseDon;
use App\Models\Don;
use App\Models\IntentionMesse;
use App\Models\MoyenPaiement;
use App\Models\Paroisse;
use App\Models\TarifIntention;
use App\Models\User;
use App\Support\IntentionCode;
use App\Support\Permission;
use App\Support\PreuvePaiement;
use App\Support\PublicFormToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class PaiementsEtDonsTest extends TestCase
{
    use RefreshDatabase;

    private Paroisse $paroisse;

    private User $cure;

    private User $secretaire;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake(PreuvePaiement::DISQUE);
        Carbon::setTestNow(Carbon::parse('2026-11-27 10:00:00', 'Africa/Porto-Novo'));

        $this->paroisse = Paroisse::factory()->create();
        $this->cure = User::factory()->admin()->create(['paroisse_id' => $this->paroisse->id]);
        $this->secretaire = User::factory()->create([
            'paroisse_id' => $this->paroisse->id,
            'permissions' => [Permission::IntentionsGerer->value],
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function jeton(): string
    {
        $emis = Carbon::now();
        $jeton = PublicFormToken::issue($emis);
        Carbon::setTestNow($emis->copy()->addSeconds(4));

        return $jeton;
    }

    /** Image distincte à chaque appel : deux captures identiques auraient la même empreinte. */
    private function image(): UploadedFile
    {
        static $compteur = 0;
        $compteur++;

        return UploadedFile::fake()->image("capture{$compteur}.png", 100 + $compteur * 7, 300 + $compteur * 11);
    }

    /**
     * @param  array<string, mixed>  $surcharges
     * @return array<string, mixed>
     */
    private function preuve(array $surcharges = []): array
    {
        static $compteur = 0;
        $compteur++;

        return array_merge([
            'reference_paiement' => 'MP2411'.str_pad((string) $compteur, 6, '0', STR_PAD_LEFT),
            'numero_payeur' => '+22997000001',
            'preuve' => $this->image(),
        ], $surcharges);
    }

    private function creerIntention(array $surcharges = []): IntentionMesse
    {
        return IntentionMesse::create(array_merge([
            'paroisse_id' => $this->paroisse->id,
            'code_suivi' => IntentionCode::generate(),
            'nom_demandeur' => 'Jean Dupont',
            'type' => 'defunt',
            'intention' => 'Pour le repos de l’âme de Marie.',
            'statut' => 'recue',
            'montant' => 2000,
            'paiement_statut' => 'en_attente',
        ], $surcharges));
    }

    private function demande(array $surcharges = []): array
    {
        return array_merge([
            'nom_demandeur' => 'Jean Dupont',
            'type' => 'defunt',
            'intention' => str_repeat('Pour le repos de l’âme. ', 20),
            'form_token' => $this->jeton(),
        ], $surcharges);
    }

    public function test_a_priced_request_is_refused_without_payment_proof(): void
    {
        TarifIntention::create(['paroisse_id' => $this->paroisse->id, 'type' => 'defunt', 'montant' => 2000]);

        $this->post(route('paroisse.intentions.store', $this->paroisse), $this->demande())
            ->assertSessionHasErrors(['preuve', 'reference_paiement']);

        $this->assertSame(0, IntentionMesse::count());
    }

    public function test_a_priced_request_with_proof_is_recorded_ready_for_verification(): void
    {
        TarifIntention::create(['paroisse_id' => $this->paroisse->id, 'type' => 'defunt', 'montant' => 2000]);

        $this->post(route('paroisse.intentions.store', $this->paroisse), $this->demande($this->preuve(['reference_paiement' => 'mp 2411 abc'])))
            ->assertSessionHasNoErrors();

        $intention = IntentionMesse::firstOrFail();
        $this->assertSame(2000, $intention->montant);
        $this->assertSame('preuve_envoyee', $intention->paiement_statut);
        $this->assertSame('MP2411ABC', $intention->reference_paiement);
        $this->assertNotNull($intention->preuve_hash);
        $this->assertStringEndsWith('.enc', $intention->preuve_chemin);
        Storage::disk(PreuvePaiement::DISQUE)->assertExists($intention->preuve_chemin);
    }

    public function test_a_type_without_price_needs_no_proof(): void
    {
        $this->post(route('paroisse.intentions.store', $this->paroisse), $this->demande(['type' => 'sante']))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('intentions_messe', ['paiement_statut' => 'non_requis', 'montant' => null]);
    }

    public function test_a_transaction_reference_cannot_be_reused(): void
    {
        TarifIntention::create(['paroisse_id' => $this->paroisse->id, 'type' => 'defunt', 'montant' => 2000]);

        $this->post(route('paroisse.intentions.store', $this->paroisse), $this->demande($this->preuve(['reference_paiement' => 'MP2411AAA'])))
            ->assertSessionHasNoErrors();

        $this->post(route('paroisse.intentions.store', $this->paroisse), $this->demande($this->preuve(['reference_paiement' => 'mp2411 aaa'])))
            ->assertSessionHasErrors('reference_paiement');

        $this->assertSame(1, IntentionMesse::count());
    }

    public function test_the_same_screenshot_cannot_be_reused_for_another_request_or_a_donation(): void
    {
        TarifIntention::create(['paroisse_id' => $this->paroisse->id, 'type' => 'defunt', 'montant' => 2000]);
        $capture = UploadedFile::fake()->image('capture.png', 321, 654);

        $this->post(route('paroisse.intentions.store', $this->paroisse), $this->demande($this->preuve(['preuve' => $capture])))
            ->assertSessionHasNoErrors();

        $copie = UploadedFile::fake()->createWithContent('copie.png', file_get_contents($capture->getRealPath()));
        $cause = CauseDon::factory()->create(['paroisse_id' => $this->paroisse->id]);

        $this->post(route('paroisse.dons.store', $this->paroisse), [
            'cause_don_id' => $cause->id,
            'montant' => 5000,
            'moyen_paiement' => 'mtn_momo',
            'form_token' => $this->jeton(),
        ] + $this->preuve(['preuve' => $copie]))->assertSessionHasErrors('preuve');

        $this->assertSame(0, Don::count());
    }

    public function test_a_refused_payment_frees_its_reference_for_a_new_attempt(): void
    {
        $intention = $this->creerIntention([
            'paiement_statut' => 'refuse',
            'reference_paiement' => 'MP2411REFUSE',
        ]);

        $this->post(route('paroisse.intentions.preuve', $this->paroisse), [
            'code_suivi' => $intention->code_suivi,
            'form_token' => $this->jeton(),
        ] + $this->preuve(['reference_paiement' => 'MP2411REFUSE']))->assertSessionHasNoErrors();

        $this->assertSame('preuve_envoyee', $intention->fresh()->paiement_statut);
    }

    public function test_the_proof_must_be_a_small_image_and_a_payment_must_be_expected(): void
    {
        $intention = $this->creerIntention();

        $this->post(route('paroisse.intentions.preuve', $this->paroisse), [
            'code_suivi' => $intention->code_suivi,
            'form_token' => $this->jeton(),
        ] + $this->preuve(['preuve' => UploadedFile::fake()->create('virus.php', 10, 'text/x-php')]))->assertSessionHasErrors('preuve');

        $gratuite = $this->creerIntention(['montant' => null, 'paiement_statut' => 'non_requis']);
        $this->post(route('paroisse.intentions.preuve', $this->paroisse), [
            'code_suivi' => $gratuite->code_suivi,
            'form_token' => $this->jeton(),
        ] + $this->preuve())->assertSessionHasErrors('preuve');

        $this->assertNull($gratuite->fresh()->preuve_chemin);
    }

    public function test_confirmation_shows_the_amount_and_the_payment_methods(): void
    {
        MoyenPaiement::factory()->create(['paroisse_id' => $this->paroisse->id, 'numero' => '+22997000000']);
        MoyenPaiement::factory()->create(['paroisse_id' => $this->paroisse->id, 'numero' => '+22961111111', 'actif' => false]);
        $intention = $this->creerIntention();

        $this->withSession(['intention_code_suivi' => $intention->code_suivi])
            ->get(route('paroisse.intentions.confirmation', $this->paroisse))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('paiement.montant', 2000)
                ->has('paiement.moyens', 1)
                ->where('paiement.moyens.0.numero', '+22997000000'));

        $this->get(route('paroisse.intentions.nouvelle', $this->paroisse))
            ->assertInertia(fn (AssertableInertia $page) => $page->has('moyens_paiement', 1));
    }

    public function test_validating_a_payment_requires_the_statement_check(): void
    {
        $intention = $this->creerIntention([
            'paiement_statut' => 'preuve_envoyee',
            'reference_paiement' => 'MP2411XYZ',
            'preuve_chemin' => PreuvePaiement::enregistrer($this->image(), $this->paroisse->id, 'intentions'),
        ]);

        $this->actingAs($this->secretaire)->get(route('admin.intentions.preuve', $intention))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png');

        $this->actingAs($this->secretaire)
            ->patch(route('admin.intentions.paiement', $intention), ['decision' => 'valider'])
            ->assertSessionHasErrors('releve_verifie');
        $this->assertSame('preuve_envoyee', $intention->fresh()->paiement_statut);

        $this->actingAs($this->secretaire)
            ->patch(route('admin.intentions.paiement', $intention), ['decision' => 'valider', 'releve_verifie' => true])
            ->assertSessionHasNoErrors();

        $intention->refresh();
        $this->assertSame('valide', $intention->paiement_statut);
        $this->assertSame($this->secretaire->id, $intention->paiement_verifie_par);
    }

    public function test_a_cash_payment_can_be_validated_without_a_proof(): void
    {
        $intention = $this->creerIntention();

        $this->actingAs($this->secretaire)
            ->patch(route('admin.intentions.paiement', $intention), ['decision' => 'valider'])
            ->assertSessionHasNoErrors();

        $this->assertSame('valide', $intention->fresh()->paiement_statut);
    }

    public function test_a_request_cannot_be_confirmed_or_scheduled_before_payment_is_validated(): void
    {
        $intention = $this->creerIntention(['paiement_statut' => 'preuve_envoyee']);

        $this->actingAs($this->secretaire)
            ->patch(route('admin.intentions.statut', $intention), ['statut' => 'confirmee'])
            ->assertSessionHasErrors('statut');
        $this->assertSame('recue', $intention->fresh()->statut);

        $intention->update(['paiement_statut' => 'valide']);

        $this->actingAs($this->secretaire)
            ->patch(route('admin.intentions.statut', $intention), ['statut' => 'confirmee'])
            ->assertSessionHasNoErrors();
        $this->assertSame('confirmee', $intention->fresh()->statut);
    }

    public function test_a_refused_proof_lets_the_requester_send_another_one(): void
    {
        $intention = $this->creerIntention(['paiement_statut' => 'preuve_envoyee']);

        $this->actingAs($this->secretaire)
            ->patch(route('admin.intentions.paiement', $intention), ['decision' => 'refuser'])
            ->assertSessionHasErrors('motif_refus');

        $this->actingAs($this->secretaire)
            ->patch(route('admin.intentions.paiement', $intention), ['decision' => 'refuser', 'motif_refus' => 'Capture illisible'])
            ->assertSessionHasNoErrors();

        $this->assertSame('refuse', $intention->fresh()->paiement_statut);

        auth()->logout();
        $this->post(route('paroisse.intentions.preuve', $this->paroisse), [
            'code_suivi' => $intention->code_suivi,
            'form_token' => $this->jeton(),
        ] + $this->preuve())->assertSessionHasNoErrors();

        $this->assertSame('preuve_envoyee', $intention->fresh()->paiement_statut);
    }

    public function test_proofs_are_not_served_to_other_parishes_or_visitors(): void
    {
        $intention = $this->creerIntention([
            'paiement_statut' => 'preuve_envoyee',
            'preuve_chemin' => PreuvePaiement::enregistrer($this->image(), $this->paroisse->id, 'intentions'),
        ]);
        $autre = User::factory()->admin()->create(['paroisse_id' => Paroisse::factory()->create()->id]);

        $this->get(route('admin.intentions.preuve', $intention))->assertRedirect(route('login'));
        $this->actingAs($autre)->get(route('admin.intentions.preuve', $intention))->assertNotFound();
    }

    public function test_tarifs_and_payment_methods_are_managed_by_the_secretary(): void
    {
        $this->actingAs($this->secretaire)
            ->put(route('admin.paiements.tarifs'), ['tarifs' => ['defunt' => '2500', 'sante' => '', 'inconnu' => '999']])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('tarifs_intention', ['paroisse_id' => $this->paroisse->id, 'type' => 'defunt', 'montant' => 2500]);
        $this->assertDatabaseMissing('tarifs_intention', ['type' => 'inconnu']);

        $this->actingAs($this->secretaire)
            ->post(route('admin.paiements.moyens.store'), ['type' => 'mtn_momo', 'titulaire' => 'Paroisse', 'numero' => '+22997000000'])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('moyens_paiement', ['paroisse_id' => $this->paroisse->id, 'numero' => '+22997000000']);

        $this->actingAs($this->secretaire)
            ->put(route('admin.paiements.tarifs'), ['tarifs' => ['defunt' => '-5']])
            ->assertSessionHasErrors('tarifs.defunt');
    }

    public function test_a_secretary_without_the_permission_cannot_open_the_payment_pages(): void
    {
        $sansDroit = User::factory()->create(['paroisse_id' => $this->paroisse->id, 'permissions' => []]);

        $this->actingAs($sansDroit)->get(route('admin.paiements.index'))->assertForbidden();
        $this->actingAs($sansDroit)->get(route('admin.dons.index'))->assertForbidden();
    }

    public function test_a_donation_is_refused_without_proof_reference_or_method(): void
    {
        $cause = CauseDon::factory()->create(['paroisse_id' => $this->paroisse->id]);

        $this->post(route('paroisse.dons.store', $this->paroisse), [
            'cause_don_id' => $cause->id,
            'montant' => 5000,
            'anonyme' => true,
            'form_token' => $this->jeton(),
        ])->assertSessionHasErrors(['preuve', 'reference_paiement', 'moyen_paiement']);

        $this->assertSame(0, Don::count());
    }

    public function test_a_visitor_can_donate_anonymously_with_proof(): void
    {
        $cause = CauseDon::factory()->create(['paroisse_id' => $this->paroisse->id]);

        $this->post(route('paroisse.dons.store', $this->paroisse), [
            'cause_don_id' => $cause->id,
            'montant' => 5000,
            'anonyme' => true,
            'nom_donateur' => 'Marie Secrète',
            'moyen_paiement' => 'mtn_momo',
            'form_token' => $this->jeton(),
        ] + $this->preuve())->assertSessionHasNoErrors()->assertRedirect(route('paroisse.dons.index', $this->paroisse));

        $don = Don::firstOrFail();
        $this->assertTrue($don->anonyme);
        $this->assertNull($don->nom_donateur);
        $this->assertSame('en_attente', $don->statut);
        $this->assertNotNull($don->reference_paiement);
        Storage::disk(PreuvePaiement::DISQUE)->assertExists($don->preuve_chemin);
    }

    public function test_a_donation_requires_an_open_cause_of_this_parish_and_a_valid_amount(): void
    {
        $fermee = CauseDon::factory()->create(['paroisse_id' => $this->paroisse->id, 'actif' => false]);
        $autre = CauseDon::factory()->create();

        foreach ([$fermee->id, $autre->id] as $causeId) {
            $this->post(route('paroisse.dons.store', $this->paroisse), [
                'cause_don_id' => $causeId, 'montant' => 5000, 'moyen_paiement' => 'mtn_momo', 'form_token' => $this->jeton(),
            ] + $this->preuve())->assertSessionHasErrors('cause_don_id');
        }

        $ouverte = CauseDon::factory()->create(['paroisse_id' => $this->paroisse->id]);
        $this->post(route('paroisse.dons.store', $this->paroisse), [
            'cause_don_id' => $ouverte->id, 'montant' => 5, 'moyen_paiement' => 'mtn_momo', 'form_token' => $this->jeton(),
        ] + $this->preuve())->assertSessionHasErrors('montant');

        $this->assertSame(0, Don::count());
    }

    public function test_public_donation_page_lists_open_causes_with_confirmed_totals_only(): void
    {
        $cause = CauseDon::factory()->create(['paroisse_id' => $this->paroisse->id, 'objectif' => 100000]);
        CauseDon::factory()->create(['paroisse_id' => $this->paroisse->id, 'actif' => false]);
        Don::factory()->create(['paroisse_id' => $this->paroisse->id, 'cause_don_id' => $cause->id, 'montant' => 20000, 'statut' => 'confirme']);
        Don::factory()->create(['paroisse_id' => $this->paroisse->id, 'cause_don_id' => $cause->id, 'montant' => 50000, 'statut' => 'en_attente']);

        $this->get(route('paroisse.dons.index', $this->paroisse))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->has('causes', 1)
                ->where('causes.0.total_confirme', 20000));
    }

    public function test_admin_manages_causes_and_confirms_donations_after_checking_the_statement(): void
    {
        $this->actingAs($this->cure)
            ->post(route('admin.dons.causes.store'), ['titre' => 'Toiture', 'objectif' => 500000])
            ->assertSessionHasNoErrors();

        $cause = CauseDon::where('titre', 'Toiture')->firstOrFail();
        $this->assertSame($this->paroisse->id, $cause->paroisse_id);

        $don = Don::factory()->create(['paroisse_id' => $this->paroisse->id, 'cause_don_id' => $cause->id]);

        $this->actingAs($this->cure)->patch(route('admin.dons.decision', $don), ['decision' => 'confirmer'])
            ->assertSessionHasErrors('releve_verifie');
        $this->assertSame('en_attente', $don->fresh()->statut);

        $this->actingAs($this->cure)->patch(route('admin.dons.decision', $don), ['decision' => 'confirmer', 'releve_verifie' => true])
            ->assertSessionHasNoErrors();
        $this->assertSame('confirme', $don->fresh()->statut);

        $autre = Don::factory()->create(['paroisse_id' => $this->paroisse->id, 'cause_don_id' => $cause->id]);
        $this->actingAs($this->cure)->patch(route('admin.dons.decision', $autre), ['decision' => 'refuser'])->assertSessionHasErrors('motif_refus');
        $this->actingAs($this->cure)->patch(route('admin.dons.decision', $autre), ['decision' => 'refuser', 'motif_refus' => 'Paiement introuvable']);
        $this->assertSame('refuse', $autre->fresh()->statut);

        $this->actingAs($this->cure)->delete(route('admin.dons.causes.destroy', $cause))->assertSessionHasErrors('cause');
        $this->assertDatabaseHas('causes_don', ['id' => $cause->id]);

        $this->actingAs($this->cure)->get(route('admin.dons.index'))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('total_confirme', 5000)
                ->where('causes.0.total_confirme', 5000));
    }

    public function test_donations_are_isolated_between_parishes(): void
    {
        $autreParoisse = Paroisse::factory()->create();
        $donAutre = Don::factory()->create(['paroisse_id' => $autreParoisse->id]);

        $this->actingAs($this->cure)->patch(route('admin.dons.decision', $donAutre), ['decision' => 'confirmer', 'releve_verifie' => true])->assertNotFound();
        $this->actingAs($this->cure)->get(route('admin.dons.preuve', $donAutre))->assertNotFound();
        $this->assertSame('en_attente', $donAutre->fresh()->statut);
    }

    public function test_purge_removes_the_proof_files_of_closed_requests(): void
    {
        $intention = $this->creerIntention(['statut' => 'celebree', 'paiement_statut' => 'valide']);
        $chemin = PreuvePaiement::enregistrer($this->image(), $this->paroisse->id, 'intentions');
        $intention->forceFill(['preuve_chemin' => $chemin])->save();
        $intention->timestamps = false;
        $intention->forceFill(['updated_at' => now()->subDays(120)])->save();

        $this->artisan('intentions:purger')->assertSuccessful();

        Storage::disk(PreuvePaiement::DISQUE)->assertMissing($chemin);
        $this->assertNull($intention->fresh()->preuve_chemin);
    }

    public function test_a_logged_in_donor_sees_only_their_own_donations(): void
    {
        $cause = CauseDon::factory()->create(['paroisse_id' => $this->paroisse->id]);
        $fidele = User::factory()->fidele()->create();
        $autre = User::factory()->fidele()->create();

        $this->actingAs($fidele)->post(route('paroisse.dons.store', $this->paroisse), [
            'cause_don_id' => $cause->id,
            'montant' => 5000,
            'moyen_paiement' => 'mtn_momo',
            'form_token' => $this->jeton(),
        ] + $this->preuve())->assertSessionHasNoErrors();

        $this->assertSame($fidele->id, Don::query()->withoutGlobalScopes()->firstOrFail()->user_id);
        Don::query()->withoutGlobalScopes()->update(['statut' => 'confirme']);
        Don::withoutEvents(fn () => Don::factory()->create(['paroisse_id' => $this->paroisse->id, 'cause_don_id' => $cause->id, 'user_id' => $autre->id, 'montant' => 77000, 'statut' => 'confirme']));

        $this->actingAs($fidele)->get(route('compte.dons'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Fidele/MesDons')
                ->has('dons.data', 1)
                ->where('dons.data.0.montant', 5000)
                ->where('total_confirme', 5000));

        auth()->logout();
        $this->get(route('compte.dons'))->assertRedirect(route('login'));
    }
}
