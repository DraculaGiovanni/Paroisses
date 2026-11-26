<?php

namespace Tests\Feature;

use App\Actions\RendezVous\DeplacerRendezVous;
use App\Actions\RendezVous\ValiderRendezVous;
use App\Models\Creneau;
use App\Models\Indisponibilite;
use App\Models\Paroisse;
use App\Models\RendezVous;
use App\Models\User;
use App\Support\CreneauOccurrences;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class RendezVousDomaineTest extends TestCase
{
    use RefreshDatabase;

    protected Paroisse $paroisse;

    protected Paroisse $autreParoisse;

    protected User $admin;

    protected string $demain;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-11-26 08:00:00', 'Africa/Porto-Novo'));

        $this->paroisse = Paroisse::factory()->create();
        $this->autreParoisse = Paroisse::factory()->create();
        $this->admin = User::factory()->admin()->create(['paroisse_id' => $this->paroisse->id]);
        $this->demain = Carbon::tomorrow('Africa/Porto-Novo')->toDateString();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_occurrences_include_weekly_and_one_off_slots_but_skip_past_hours(): void
    {
        Creneau::factory()->create([
            'paroisse_id' => $this->paroisse->id,
            'jour_semaine' => 4,
            'heure_debut' => '09:00',
        ]);
        Creneau::factory()->ponctuel()->create([
            'paroisse_id' => $this->paroisse->id,
            'heure_debut' => '11:30',
            'heure_fin' => '12:30',
        ]);
        Creneau::factory()->create([
            'paroisse_id' => $this->paroisse->id,
            'jour_semaine' => 4,
            'heure_debut' => '07:00',
        ]);

        $occurrences = CreneauOccurrences::pourParoisse(
            $this->paroisse->id,
            Carbon::today('Africa/Porto-Novo'),
            Carbon::today('Africa/Porto-Novo')->addDay()
        );

        $this->assertCount(2, $occurrences);
        $this->assertSame('09:00', $occurrences[0]['heure_debut']);
        $this->assertSame('11:30', $occurrences[1]['heure_debut']);
        $this->assertSame('12:30', $occurrences[1]['heure_fin']);
        $this->assertTrue($occurrences[0]['disponible']);
    }

    public function test_exceptions_and_validated_bookings_block_an_occurrence(): void
    {
        $creneau = Creneau::factory()->create([
            'paroisse_id' => $this->paroisse->id,
            'jour_semaine' => 5,
        ]);
        $indisponibilite = Indisponibilite::factory()->create([
            'paroisse_id' => $this->paroisse->id,
            'date' => $this->demain,
            'heure_debut' => '09:00',
            'heure_fin' => '10:00',
        ]);

        $occurrences = CreneauOccurrences::pourParoisse(
            $this->paroisse->id,
            Carbon::parse($this->demain),
            Carbon::parse($this->demain)
        );
        $this->assertSame('indisponibilite', $occurrences[0]['raison']);

        $indisponibilite->delete();

        $this->createRendezVous($this->paroisse, $creneau, 'valide');

        $occurrences = CreneauOccurrences::pourParoisse(
            $this->paroisse->id,
            Carbon::parse($this->demain),
            Carbon::parse($this->demain)
        );
        $this->assertSame('reserve', $occurrences[0]['raison']);
        $this->assertFalse(CreneauOccurrences::estDisponible($creneau, $this->demain));
    }

    public function test_several_faithful_can_request_the_same_slot_and_only_the_first_is_validated(): void
    {
        $creneau = Creneau::factory()->create([
            'paroisse_id' => $this->paroisse->id,
            'jour_semaine' => 5,
        ]);

        $premier = $this->createRendezVous($this->paroisse, $creneau, 'en_attente', '2026-11-26 09:00:00');
        $deuxieme = $this->createRendezVous($this->paroisse, $creneau, 'en_attente', '2026-11-26 09:05:00');
        $troisieme = $this->createRendezVous($this->paroisse, $creneau, 'en_attente', '2026-11-26 09:10:00');

        $this->assertDatabaseCount('rendez_vous', 3);

        $this->actingAs($this->admin);
        (new ValiderRendezVous)->execute($premier, $this->admin);

        $this->assertSame('valide', $premier->fresh()->statut);
        $this->assertSame('creneau_indisponible', $deuxieme->fresh()->statut);
        $this->assertSame('creneau_indisponible', $troisieme->fresh()->statut);
        $this->assertSame($this->admin->id, $premier->fresh()->traitee_par);

        $this->assertDatabaseHas('activites', [
            'paroisse_id' => $this->paroisse->id,
            'user_id' => $this->admin->id,
            'action' => 'rendezvous.modifie',
            'cible_type' => 'RendezVous',
            'cible_id' => $premier->id,
        ]);
    }

    public function test_validating_a_slot_does_not_touch_another_parish(): void
    {
        $creneauA = Creneau::factory()->create([
            'paroisse_id' => $this->paroisse->id,
            'jour_semaine' => 5,
        ]);
        $creneauB = Creneau::factory()->create([
            'paroisse_id' => $this->autreParoisse->id,
            'jour_semaine' => 5,
        ]);

        $demandeA = $this->createRendezVous($this->paroisse, $creneauA);
        $demandeB = $this->createRendezVous($this->autreParoisse, $creneauB);

        $this->actingAs($this->admin);
        (new ValiderRendezVous)->execute($demandeA, $this->admin);

        $this->assertSame('en_attente', $demandeB->fresh()->statut);
    }

    public function test_terminal_statuses_cannot_be_changed(): void
    {
        $creneau = Creneau::factory()->create([
            'paroisse_id' => $this->paroisse->id,
            'jour_semaine' => 5,
        ]);
        $annule = $this->createRendezVous($this->paroisse, $creneau, 'annule');

        $this->assertFalse($annule->peutPasserA('deplace'));

        $this->expectException(ValidationException::class);
        (new ValiderRendezVous)->execute($annule, $this->admin);
    }

    public function test_a_validated_booking_can_be_moved_to_another_available_slot(): void
    {
        $creneauA = Creneau::factory()->create([
            'paroisse_id' => $this->paroisse->id,
            'jour_semaine' => 5,
            'heure_debut' => '09:00',
        ]);
        $creneauB = Creneau::factory()->create([
            'paroisse_id' => $this->paroisse->id,
            'jour_semaine' => 6,
            'heure_debut' => '14:00',
        ]);
        $rendezVous = $this->createRendezVous($this->paroisse, $creneauA, 'valide');
        $nouvelleDate = Carbon::parse($this->demain)->addDay()->toDateString();

        $this->actingAs($this->admin);
        (new DeplacerRendezVous)->execute($rendezVous, $creneauB, $nouvelleDate, $this->admin);

        $rendezVous->refresh();
        $this->assertSame('deplace', $rendezVous->statut);
        $this->assertSame($creneauB->id, $rendezVous->creneau_id);
        $this->assertSame($nouvelleDate, $rendezVous->date_rdv->toDateString());
        $this->assertSame('14:00', $rendezVous->heure_debut);
    }

    public function test_a_booking_cannot_be_moved_to_a_blocked_slot(): void
    {
        $creneauA = Creneau::factory()->create([
            'paroisse_id' => $this->paroisse->id,
            'jour_semaine' => 5,
        ]);
        $creneauB = Creneau::factory()->create([
            'paroisse_id' => $this->paroisse->id,
            'jour_semaine' => 6,
        ]);
        $rendezVous = $this->createRendezVous($this->paroisse, $creneauA);
        Indisponibilite::factory()->create([
            'paroisse_id' => $this->paroisse->id,
            'date' => Carbon::parse($this->demain)->addDay()->toDateString(),
        ]);

        $this->expectException(ValidationException::class);
        (new DeplacerRendezVous)->execute(
            $rendezVous,
            $creneauB,
            Carbon::parse($this->demain)->addDay()->toDateString(),
            $this->admin
        );
    }

    public function test_parish_isolation_applies_to_bookings_and_policies(): void
    {
        $creneauB = Creneau::factory()->create([
            'paroisse_id' => $this->autreParoisse->id,
            'jour_semaine' => 5,
        ]);
        $rdvA = $this->createRendezVous($this->paroisse, null);
        $rdvB = $this->createRendezVous($this->autreParoisse, $creneauB);

        $this->actingAs($this->admin);

        $this->assertSame([$rdvA->id], RendezVous::all()->pluck('id')->all());
        $this->assertNull(RendezVous::find($rdvB->id));
        $this->assertNotNull(RendezVous::forParoisse($this->autreParoisse->id)->find($rdvB->id));
        $this->assertFalse($this->admin->can('update', $rdvB));
        $this->assertTrue($this->admin->can('update', $rdvA));
    }

    private function createRendezVous(
        Paroisse $paroisse,
        ?Creneau $creneau,
        string $statut = 'en_attente',
        ?string $createdAt = null
    ): RendezVous {
        $attributes = [
            'paroisse_id' => $paroisse->id,
            'creneau_id' => $creneau?->id,
            'user_id' => User::factory()->fidele()->create()->id,
            'date_rdv' => $this->demain,
            'statut' => $statut,
        ];

        if ($createdAt !== null) {
            $attributes['created_at'] = $createdAt;
            $attributes['updated_at'] = $createdAt;
        }

        return RendezVous::factory()->create($attributes);
    }
}
