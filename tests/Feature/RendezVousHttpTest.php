<?php

namespace Tests\Feature;

use App\Models\Creneau;
use App\Models\Paroisse;
use App\Models\RendezVous;
use App\Models\User;
use App\Support\Permission;
use App\Support\PublicFormToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class RendezVousHttpTest extends TestCase
{
    use RefreshDatabase;

    protected Paroisse $paroisse;

    protected Paroisse $autreParoisse;

    protected User $admin;

    protected User $fidele;

    protected Creneau $creneau;

    protected string $demain;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-11-26 08:00:00', 'Africa/Porto-Novo'));

        $this->paroisse = Paroisse::factory()->create();
        $this->autreParoisse = Paroisse::factory()->create();
        $this->admin = User::factory()->admin()->create(['paroisse_id' => $this->paroisse->id]);
        $this->fidele = User::factory()->fidele()->create(['name' => 'Marie Premier']);
        $this->demain = Carbon::tomorrow('Africa/Porto-Novo')->toDateString();
        $this->creneau = Creneau::factory()->create([
            'paroisse_id' => $this->paroisse->id,
            'jour_semaine' => 5,
            'heure_debut' => '09:00',
            'heure_fin' => '10:00',
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_public_booking_page_requires_a_faithful_account(): void
    {
        $this->get(route('paroisse.rendezvous.index', $this->paroisse))
            ->assertRedirect(route('login'));

        $this->actingAs($this->fidele)
            ->get(route('paroisse.rendezvous.index', $this->paroisse))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Public/RendezVous/Index')
                ->has('occurrences')
                ->where('occurrences.0.date', $this->demain)
            );
    }

    public function test_a_faithful_can_book_a_slot_and_sees_only_their_requests(): void
    {
        $autreFidele = User::factory()->fidele()->create(['name' => 'Paul Autre']);
        RendezVous::factory()->create([
            'paroisse_id' => $this->paroisse->id,
            'creneau_id' => $this->creneau->id,
            'user_id' => $autreFidele->id,
        ]);

        $this->actingAs($this->fidele)
            ->post(route('paroisse.rendezvous.store', $this->paroisse), $this->payload())
            ->assertRedirect();

        $this->assertDatabaseHas('rendez_vous', [
            'paroisse_id' => $this->paroisse->id,
            'creneau_id' => $this->creneau->id,
            'user_id' => $this->fidele->id,
            'date_rdv' => $this->demain.' 00:00:00',
            'statut' => 'en_attente',
        ]);

        $this->actingAs($this->fidele)
            ->get(route('paroisse.rendezvous.index', $this->paroisse))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->has('mes_demandes', 1)
                ->where('mes_demandes.0.statut', 'en_attente')
            );
    }

    public function test_booking_validation_rejects_foreign_slots_honeypot_and_bad_token(): void
    {
        $creneauB = Creneau::factory()->create([
            'paroisse_id' => $this->autreParoisse->id,
            'jour_semaine' => 5,
        ]);

        $this->actingAs($this->fidele);
        $this->post(route('paroisse.rendezvous.store', $this->paroisse), $this->payload(['creneau_id' => $creneauB->id]))
            ->assertNotFound();
        $this->post(route('paroisse.rendezvous.store', $this->paroisse), $this->payload(['reference_colis' => 'spam']))
            ->assertSessionHasErrors('reference_colis');
        $this->post(route('paroisse.rendezvous.store', $this->paroisse), $this->payload(['form_token' => 'faux.token']))
            ->assertSessionHasErrors('form_token');

        $this->assertDatabaseCount('rendez_vous', 0);
    }

    public function test_bookings_are_rate_limited(): void
    {
        $this->actingAs($this->fidele);

        for ($tentative = 1; $tentative <= 5; $tentative++) {
            $this->post(route('paroisse.rendezvous.store', $this->paroisse), $this->payload(['motif' => 'Motif '.$tentative]))
                ->assertRedirect();
        }

        $this->assertDatabaseCount('rendez_vous', 5);

        $this->post(route('paroisse.rendezvous.store', $this->paroisse), $this->payload())
            ->assertSessionHasErrors([
                'rate_limit' => 'Trop de demandes de rendez-vous. Veuillez réessayer dans une heure.',
            ]);

        $this->assertDatabaseCount('rendez_vous', 5);
    }

    public function test_admin_can_manage_slots_and_secretariat_is_denied_by_default(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.creneaux.store'), [
                'date' => $this->demain,
                'heure_debut' => '14:00',
                'heure_fin' => '15:00',
                'lieu' => 'Salle paroissiale',
                'actif' => true,
            ])->assertRedirect();

        $this->assertDatabaseHas('creneaux', [
            'paroisse_id' => $this->paroisse->id,
            'date' => $this->demain.' 00:00:00',
            'heure_debut' => '14:00',
            'user_id' => $this->admin->id,
        ]);

        $this->actingAs($this->admin)
            ->post(route('admin.creneaux.indisponibilites.store'), [
                'date' => $this->demain,
                'heure_debut' => '09:00',
                'heure_fin' => '10:00',
            ])->assertRedirect();

        $this->assertDatabaseHas('indisponibilites', ['paroisse_id' => $this->paroisse->id]);

        $secretariat = User::factory()->create([
            'paroisse_id' => $this->paroisse->id,
            'permissions' => Permission::defaultForSecretariat(),
        ]);

        $this->actingAs($secretariat)
            ->get(route('admin.creneaux.index'))
            ->assertForbidden();
    }

    public function test_only_one_request_is_validated_and_first_in_line_is_shown_first(): void
    {
        $premier = $this->createRendezVous($this->fidele, '2026-11-26 09:00:00');
        $deuxieme = $this->createRendezVous(
            User::factory()->fidele()->create(['name' => 'Paul Second']),
            '2026-11-26 09:05:00'
        );

        $this->actingAs($this->admin)
            ->get(route('admin.rendezvous.index'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Admin/RendezVous/Index')
                ->where('groupes.0.demandes.0.demandeur', 'Marie Premier')
                ->where('groupes.0.demandes.1.demandeur', 'Paul Second')
            );

        $this->actingAs($this->admin)
            ->patch(route('admin.rendezvous.valider', $premier))
            ->assertRedirect();

        $this->assertSame('valide', $premier->fresh()->statut);
        $this->assertSame('creneau_indisponible', $deuxieme->fresh()->statut);
        $this->assertDatabaseHas('activites', [
            'action' => 'rendezvous.modifie',
            'cible_id' => $premier->id,
            'paroisse_id' => $this->paroisse->id,
        ]);
    }

    public function test_admin_can_cancel_delete_and_move_a_booking(): void
    {
        $rendezVous = $this->createRendezVous($this->fidele);
        $creneauB = Creneau::factory()->create([
            'paroisse_id' => $this->paroisse->id,
            'jour_semaine' => 6,
            'heure_debut' => '14:00',
        ]);

        $this->actingAs($this->admin);

        $this->patch(route('admin.rendezvous.deplacer', $rendezVous), [
            'creneau_id' => $creneauB->id,
            'date_rdv' => Carbon::parse($this->demain)->addDay()->toDateString(),
        ])->assertRedirect();
        $this->assertSame('deplace', $rendezVous->fresh()->statut);

        $this->patch(route('admin.rendezvous.annuler', $rendezVous))->assertRedirect();
        $this->assertSame('annule', $rendezVous->fresh()->statut);

        $this->delete(route('admin.rendezvous.destroy', $rendezVous))->assertRedirect();
        $this->assertDatabaseMissing('rendez_vous', ['id' => $rendezVous->id]);
    }

    public function test_calendar_lists_upcoming_bookings_and_permissions_are_enforced(): void
    {
        $rendezVous = $this->createRendezVous($this->fidele);

        $this->actingAs($this->admin)
            ->get(route('admin.rendezvous.calendrier', ['vue' => 'mois', 'date' => $this->demain]))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Admin/RendezVous/Calendrier')
                ->where('vue', 'mois')
                ->has('rendez_vous', 1)
            );

        $this->actingAs($this->fidele)
            ->get(route('admin.rendezvous.index'))
            ->assertForbidden();

        $this->actingAs($this->fidele)
            ->get(route('admin.rendezvous.calendrier'))
            ->assertForbidden();
    }

    public function test_cross_parish_booking_is_invisible_to_admin_of_another_parish(): void
    {
        $rendezVous = RendezVous::factory()->create([
            'paroisse_id' => $this->autreParoisse->id,
            'user_id' => User::factory()->fidele()->create()->id,
        ]);

        $this->actingAs($this->admin)
            ->get(route('admin.rendezvous.index'))
            ->assertInertia(fn (AssertableInertia $page) => $page->has('groupes', 0)
            );

        $this->patch(route('admin.rendezvous.valider', $rendezVous))->assertNotFound();
    }

    /** @param array<string, mixed> $overrides */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'creneau_id' => $this->creneau->id,
            'date_rdv' => $this->demain,
            'motif' => 'Besoin de conseil',
            'reference_colis' => '',
            'form_token' => PublicFormToken::issue(Carbon::now()->subSeconds(5)),
        ], $overrides);
    }

    private function createRendezVous(User $fidele, ?string $createdAt = null): RendezVous
    {
        $attributes = [
            'paroisse_id' => $this->paroisse->id,
            'creneau_id' => $this->creneau->id,
            'user_id' => $fidele->id,
            'date_rdv' => $this->demain,
        ];

        if ($createdAt !== null) {
            $attributes['created_at'] = $createdAt;
            $attributes['updated_at'] = $createdAt;
        }

        return RendezVous::factory()->create($attributes);
    }
}
