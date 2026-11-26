<?php

namespace Tests\Feature;

use App\Jobs\SendNotificationPush;
use App\Models\Creneau;
use App\Models\Paroisse;
use App\Models\RendezVous;
use App\Models\User;
use App\Support\PublicFormToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class RendezVousCorrectionsTest extends TestCase
{
    use RefreshDatabase;

    protected Paroisse $paroisse;

    protected User $admin;

    protected string $demain;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-11-26 08:00:00', 'Africa/Porto-Novo'));

        $this->paroisse = Paroisse::factory()->create();
        $this->admin = User::factory()->admin()->create(['paroisse_id' => $this->paroisse->id]);
        $this->demain = Carbon::tomorrow('Africa/Porto-Novo')->toDateString();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_reserved_slot_is_returned_as_unavailable_instead_of_hidden(): void
    {
        $creneau = Creneau::factory()->create([
            'paroisse_id' => $this->paroisse->id,
            'date' => $this->demain,
            'jour_semaine' => null,
        ]);
        RendezVous::factory()->create([
            'paroisse_id' => $this->paroisse->id,
            'creneau_id' => $creneau->id,
            'statut' => 'valide',
        ]);

        $this->get(route('paroisse.rendezvous.index', $this->paroisse))
            ->assertRedirect(route('login'));

        $props = $this->actingAs(User::factory()->fidele()->create())
            ->get(route('paroisse.rendezvous.index', $this->paroisse))
            ->viewData('page')['props'];

        $this->assertCount(1, $props['occurrences']);
        $this->assertFalse($props['occurrences'][0]['disponible']);
        $this->assertSame('reserve', $props['occurrences'][0]['raison']);
    }

    public function test_new_booking_notifies_the_priest_with_a_menu_counter_and_a_push(): void
    {
        Queue::fake();

        $creneau = Creneau::factory()->create([
            'paroisse_id' => $this->paroisse->id,
            'jour_semaine' => 5,
        ]);
        $fidele = User::factory()->fidele()->create();

        $this->actingAs($fidele)
            ->post(route('paroisse.rendezvous.store', $this->paroisse), [
                'creneau_id' => $creneau->id,
                'date_rdv' => $this->demain,
                'motif' => 'Une demande',
                'form_token' => PublicFormToken::issue(Carbon::now()->subSeconds(5)),
            ])->assertRedirect();

        $this->actingAs($this->admin)
            ->get(route('admin.rendezvous.index'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('menu.rendezvous_nouveaux', 1)
            );

        Queue::assertPushed(SendNotificationPush::class, fn (SendNotificationPush $job): bool => $job->paroisseId === $this->paroisse->id
            && $job->titre === 'Nouvelle demande de rendez-vous'
            && str_contains($job->url, '/admin/rendez-vous'));
    }

    public function test_moving_without_available_slot_creates_a_new_slot(): void
    {
        $ancienCreneau = Creneau::factory()->create([
            'paroisse_id' => $this->paroisse->id,
            'date' => $this->demain,
            'jour_semaine' => null,
        ]);
        $rendezVous = RendezVous::factory()->create([
            'paroisse_id' => $this->paroisse->id,
            'creneau_id' => $ancienCreneau->id,
            'statut' => 'valide',
        ]);
        $this->assertDatabaseCount('creneaux', 1);

        $this->actingAs($this->admin)
            ->patch(route('admin.rendezvous.deplacer', $rendezVous), [
                'nouveau_creneau' => true,
                'date_rdv' => Carbon::parse($this->demain)->addDay()->toDateString(),
                'heure_debut' => '15:00',
                'heure_fin' => '16:00',
            ])->assertRedirect();

        $this->assertDatabaseCount('creneaux', 2);
        $nouveauCreneau = Creneau::where('heure_debut', '15:00')->firstOrFail();
        $this->assertSame($this->admin->id, $nouveauCreneau->user_id);
        $this->assertNull($nouveauCreneau->jour_semaine);

        $rendezVous->refresh();
        $this->assertSame('deplace', $rendezVous->statut);
        $this->assertSame($nouveauCreneau->id, $rendezVous->creneau_id);
        $this->assertSame('15:00', $rendezVous->heure_debut);
    }

    public function test_new_slot_move_requires_a_start_time(): void
    {
        $creneau = Creneau::factory()->create([
            'paroisse_id' => $this->paroisse->id,
            'date' => $this->demain,
            'jour_semaine' => null,
        ]);
        $rendezVous = RendezVous::factory()->create([
            'paroisse_id' => $this->paroisse->id,
            'creneau_id' => $creneau->id,
        ]);

        $this->actingAs($this->admin)
            ->patch(route('admin.rendezvous.deplacer', $rendezVous), [
                'nouveau_creneau' => true,
                'date_rdv' => $this->demain,
            ])->assertSessionHasErrors('heure_debut');

        $this->assertDatabaseCount('creneaux', 1);
    }
}
