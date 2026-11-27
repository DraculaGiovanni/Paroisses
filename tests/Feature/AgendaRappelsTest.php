<?php

namespace Tests\Feature;

use App\Actions\RendezVous\DeplacerRendezVous;
use App\Events\RappelDeclenche;
use App\Jobs\SendUserPush;
use App\Models\Creneau;
use App\Models\NotificationFidele;
use App\Models\Paroisse;
use App\Models\Reminder;
use App\Models\RendezVous;
use App\Models\Tache;
use App\Models\User;
use App\Services\RappelService;
use App\Support\Permission;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class AgendaRappelsTest extends TestCase
{
    use RefreshDatabase;

    protected Paroisse $paroisse;

    protected User $admin;

    protected User $fidele;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-11-26 08:00:00', 'Africa/Porto-Novo'));

        $this->paroisse = Paroisse::factory()->create();
        $this->admin = User::factory()->admin()->create(['paroisse_id' => $this->paroisse->id]);
        $this->fidele = User::factory()->fidele()->create();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    /** @param array<string, mixed> $attributs */
    private function tache(User $user, array $attributs = []): Tache
    {
        $tache = Tache::factory()->create($attributs + [
            'user_id' => $user->id,
            'date' => '2026-11-26',
            'heure' => '09:00',
        ]);
        app(RappelService::class)->synchroniserTache($tache);

        return $tache;
    }

    private function rendezVous(string $statut = 'valide', string $date = '2026-11-26', string $heure = '10:00'): RendezVous
    {
        return RendezVous::factory()->create([
            'paroisse_id' => $this->paroisse->id,
            'user_id' => $this->fidele->id,
            'statut' => $statut,
            'date_rdv' => $date,
            'heure_debut' => $heure,
            'heure_fin' => '11:00',
        ]);
    }

    // --- Isolation des tâches ---------------------------------------------

    public function test_task_cannot_be_read_changed_or_deleted_by_another_user_or_super_admin(): void
    {
        $tache = $this->tache($this->fidele);
        $autres = [
            User::factory()->fidele()->create(),
            User::factory()->admin()->create(['paroisse_id' => Paroisse::factory()->create()->id]),
            $this->admin,
            User::factory()->superAdmin()->create(),
        ];
        $donnees = [
            'titre' => 'Piraté', 'date' => '2026-11-26', 'heure' => '09:00', 'couleur' => '#7c3aed',
            'recurrence' => 'aucune', 'rappel_minutes' => 15,
        ];

        foreach ($autres as $autre) {
            $this->actingAs($autre)->put(route('agenda.taches.update', $tache), $donnees)->assertForbidden();
            $this->actingAs($autre)->delete(route('agenda.taches.destroy', $tache))->assertForbidden();
            $this->actingAs($autre)->patch(route('agenda.taches.basculer', $tache))->assertForbidden();
            $this->assertFalse($autre->can('view', $tache));
        }

        $this->assertDatabaseHas('taches', ['id' => $tache->id, 'titre' => $tache->titre, 'statut' => 'a_faire']);
    }

    public function test_agenda_only_lists_own_tasks_and_no_foreign_data(): void
    {
        $this->tache($this->fidele, ['titre' => 'Secret du fidèle']);
        $this->tache($this->admin, ['titre' => 'Tâche du curé']);
        $autreParoisse = Paroisse::factory()->create();
        $autreCure = User::factory()->admin()->create(['paroisse_id' => $autreParoisse->id]);
        $this->rendezVous();

        $this->actingAs($autreCure)->get(route('agenda.index', ['date' => '2026-11-26']))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page->has('evenements', 0));

        $this->actingAs($this->admin)->get(route('agenda.index', ['date' => '2026-11-26']))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->has('evenements', 2)
                ->where('evenements', fn ($evenements) => ! str_contains(json_encode($evenements), 'Secret du fidèle')));

        $this->actingAs(User::factory()->superAdmin()->create())->get(route('agenda.index', ['date' => '2026-11-26']))
            ->assertInertia(fn (AssertableInertia $page) => $page->has('evenements', 0));
    }

    public function test_user_can_create_update_complete_and_delete_own_task(): void
    {
        $donnees = [
            'titre' => 'Préparer la lecture', 'date' => '2026-11-27', 'heure' => '18:30', 'couleur' => '#2563eb',
            'recurrence' => 'hebdomadaire', 'rappel_minutes' => 30, 'duree_minutes' => 45,
        ];

        $this->actingAs($this->fidele)->post(route('agenda.taches.store'), $donnees)->assertRedirect();
        $tache = Tache::firstOrFail();
        $this->assertSame($this->fidele->id, $tache->user_id);

        $this->actingAs($this->fidele)->put(route('agenda.taches.update', $tache), ['titre' => 'Lecture'] + $donnees)->assertRedirect();
        $this->assertSame('Lecture', $tache->fresh()->titre);

        $this->actingAs($this->fidele)->patch(route('agenda.taches.basculer', $tache), ['date' => '2026-11-27'])->assertRedirect();
        $this->assertTrue($tache->fresh()->estFaitePour('2026-11-27'));
        $this->assertFalse($tache->fresh()->estFaitePour('2026-12-04'));

        $this->actingAs($this->fidele)->delete(route('agenda.taches.destroy', $tache))->assertRedirect();
        $this->assertDatabaseCount('taches', 0);
    }

    public function test_task_validation_rejects_invalid_values(): void
    {
        $this->actingAs($this->fidele)->post(route('agenda.taches.store'), [
            'titre' => '', 'date' => 'demain', 'heure' => '25h', 'couleur' => 'rouge',
            'recurrence' => 'annuelle', 'rappel_minutes' => 7,
        ])->assertSessionHasErrors(['titre', 'date', 'heure', 'couleur', 'recurrence', 'rappel_minutes']);
    }

    public function test_agenda_requires_authentication(): void
    {
        $this->get(route('agenda.index'))->assertRedirect(route('login'));
    }

    // --- Calcul des rappels -----------------------------------------------

    public function test_task_gets_before_reminder_and_alarm_at_chosen_delay(): void
    {
        $tache = $this->tache($this->fidele, ['heure' => '09:00', 'rappel_minutes' => 30]);

        $rappels = $tache->rappels()->orderBy('declenche_le')->get();
        $this->assertCount(2, $rappels);
        $this->assertSame(['avant', 'alarme'], $rappels->pluck('type')->all());
        $this->assertSame('08:30', $rappels[0]->declenche_le->format('H:i'));
        $this->assertSame('09:00', $rappels[1]->declenche_le->format('H:i'));
    }

    public function test_task_without_reminder_delay_only_gets_the_alarm(): void
    {
        $tache = $this->tache($this->fidele, ['rappel_minutes' => 0]);

        $this->assertSame(['alarme'], $tache->rappels()->pluck('type')->all());
    }

    public function test_editing_completing_and_deleting_a_task_recomputes_reminders(): void
    {
        $tache = $this->tache($this->fidele);

        $tache->update(['heure' => '11:00']);
        app(RappelService::class)->synchroniserTache($tache);
        $this->assertSame(['10:45', '11:00'], $tache->rappels()->orderBy('declenche_le')->get()
            ->map(fn (Reminder $r) => $r->declenche_le->format('H:i'))->all());

        $tache->definirFaite('2026-11-26', true);
        app(RappelService::class)->synchroniserTache($tache);
        $this->assertSame(0, $tache->rappels()->count());

        $tache->definirFaite('2026-11-26', false);
        app(RappelService::class)->synchroniserTache($tache);
        $this->assertSame(2, $tache->rappels()->count());

        $tache->delete();
        $this->assertDatabaseCount('reminders', 0);
    }

    public function test_recalculating_never_duplicates_reminders(): void
    {
        $tache = $this->tache($this->fidele);

        app(RappelService::class)->synchroniserTache($tache);
        app(RappelService::class)->synchroniserTache($tache);

        $this->assertSame(2, Reminder::count());
    }

    public function test_validated_appointment_creates_reminders_for_faithful_and_authorised_team_only(): void
    {
        $secretaire = User::factory()->create(['paroisse_id' => $this->paroisse->id, 'permissions' => [Permission::RendezVousGerer->value]]);
        $sansDroit = User::factory()->create(['paroisse_id' => $this->paroisse->id, 'permissions' => []]);
        $autreCure = User::factory()->admin()->create(['paroisse_id' => Paroisse::factory()->create()->id]);

        $rendezVous = $this->rendezVous('valide');

        $destinataires = Reminder::where('rendez_vous_id', $rendezVous->id)->pluck('user_id')->unique()->sort()->values()->all();
        $this->assertSame(collect([$this->fidele->id, $this->admin->id, $secretaire->id])->sort()->values()->all(), $destinataires);
        $this->assertNotContains($sansDroit->id, $destinataires);
        $this->assertNotContains($autreCure->id, $destinataires);
        $this->assertSame(6, Reminder::count());
        $this->assertTrue(Reminder::where('rendez_vous_id', $rendezVous->id)->where('type', 'avant')->get()
            ->every(fn (Reminder $r) => $r->declenche_le->format('H:i') === '09:45'));
    }

    public function test_pending_appointment_has_no_reminder(): void
    {
        $this->rendezVous('en_attente');

        $this->assertDatabaseCount('reminders', 0);
    }

    public function test_moving_an_appointment_recomputes_its_reminders(): void
    {
        $rendezVous = $this->rendezVous('valide');
        $creneau = Creneau::factory()->create([
            'paroisse_id' => $this->paroisse->id, 'jour_semaine' => 6, 'heure_debut' => '15:00', 'heure_fin' => '16:00',
        ]);

        (new DeplacerRendezVous)->execute($rendezVous, $creneau, '2026-11-28', $this->admin);

        $rappels = Reminder::where('rendez_vous_id', $rendezVous->id)->get();
        $this->assertCount(4, $rappels);
        $this->assertTrue($rappels->every(fn (Reminder $r) => $r->evenement_le->format('Y-m-d H:i') === '2026-11-28 15:00'));
    }

    public function test_cancelling_an_appointment_removes_pending_reminders(): void
    {
        $rendezVous = $this->rendezVous('valide');
        $this->assertSame(4, Reminder::count());

        $rendezVous->forceFill(['statut' => 'annule'])->save();

        $this->assertDatabaseCount('reminders', 0);
    }

    public function test_agenda_shows_appointments_by_profile_and_follows_moves_and_cancellations(): void
    {
        $rendezVous = $this->rendezVous('valide');
        $enAttente = $this->rendezVous('en_attente', '2026-11-26', '14:00');

        $this->actingAs($this->fidele)->get(route('agenda.index', ['date' => '2026-11-26']))
            ->assertInertia(fn (AssertableInertia $page) => $page->has('evenements', 2));
        $this->actingAs($this->admin)->get(route('agenda.index', ['date' => '2026-11-26']))
            ->assertInertia(fn (AssertableInertia $page) => $page->has('evenements', 1)->where('evenements.0.type', 'rendez_vous'));

        $rendezVous->forceFill(['statut' => 'annule'])->save();

        $this->actingAs($this->admin)->get(route('agenda.index', ['date' => '2026-11-26']))
            ->assertInertia(fn (AssertableInertia $page) => $page->has('evenements', 0));
        $this->assertNotNull($enAttente->id);
    }

    // --- Distribution ------------------------------------------------------

    public function test_dispatch_sends_due_reminders_once_even_when_run_twice(): void
    {
        Bus::fake([SendUserPush::class]);
        Event::fake([RappelDeclenche::class]);
        $this->tache($this->fidele, ['heure' => '08:30', 'rappel_minutes' => 30]);
        Carbon::setTestNow(Carbon::parse('2026-11-26 08:00:30', 'Africa/Porto-Novo'));

        $this->artisan('reminders:dispatch')->assertSuccessful();
        $this->artisan('reminders:dispatch')->assertSuccessful();

        $this->assertSame(1, Reminder::whereNotNull('envoye_le')->count());
        $this->assertSame(1, NotificationFidele::where('type', 'rappel')->count());
        Bus::assertDispatchedTimes(SendUserPush::class, 1);
        Event::assertDispatchedTimes(RappelDeclenche::class, 1);
    }

    public function test_dispatch_broadcasts_on_the_private_user_channel_only_and_pushes_with_vibration(): void
    {
        Bus::fake([SendUserPush::class]);
        $this->tache($this->fidele, ['heure' => '08:00', 'rappel_minutes' => 0]);

        $this->artisan('reminders:dispatch')->assertSuccessful();

        Bus::assertDispatched(SendUserPush::class, fn (SendUserPush $job): bool => $job->userId === $this->fidele->id
            && $job->options['requireInteraction'] === true
            && $job->options['vibrate'] !== []);

        $evenement = new RappelDeclenche(Reminder::firstOrFail(), 't', 'm', 'u');
        $this->assertSame(['private-user.'.$this->fidele->id], array_map(fn ($canal) => $canal->name, $evenement->broadcastOn()));
    }

    public function test_dispatch_catches_up_missed_reminders_of_the_last_ten_minutes_only(): void
    {
        Bus::fake([SendUserPush::class]);
        $recent = $this->tache($this->fidele, ['heure' => '08:00', 'rappel_minutes' => 0]);
        $ancien = $this->tache($this->fidele, ['heure' => '07:50', 'rappel_minutes' => 0]);
        Reminder::query()->where('tache_id', $ancien->id)->delete();
        Reminder::factory()->create([
            'user_id' => $this->fidele->id, 'tache_id' => $ancien->id,
            'declenche_le' => '2026-11-26 07:50:00', 'evenement_le' => '2026-11-26 07:50:00', 'cle' => 'ancien',
        ]);
        Carbon::setTestNow(Carbon::parse('2026-11-26 08:08:00', 'Africa/Porto-Novo'));

        $this->artisan('reminders:dispatch')->assertSuccessful();

        $this->assertNotNull(Reminder::where('tache_id', $recent->id)->first()->envoye_le);
        $this->assertNull(Reminder::where('cle', 'ancien')->first()->envoye_le);
    }

    public function test_dispatch_skips_a_reminder_when_another_run_holds_the_lock(): void
    {
        $this->tache($this->fidele, ['heure' => '08:00', 'rappel_minutes' => 0]);
        $verrou = Cache::lock('reminders:dispatch', 60);
        $this->assertTrue($verrou->get());

        $this->artisan('reminders:dispatch')->expectsOutputToContain('déjà en cours')->assertSuccessful();

        $this->assertNull(Reminder::first()->envoye_le);
        $verrou->release();
    }

    public function test_dispatch_does_not_send_a_reminder_for_a_task_completed_meanwhile(): void
    {
        Bus::fake([SendUserPush::class]);
        $tache = $this->tache($this->fidele, ['heure' => '08:00', 'rappel_minutes' => 0]);
        $tache->update(['statut' => 'fait']);

        $this->artisan('reminders:dispatch')->assertSuccessful();

        Bus::assertNotDispatched(SendUserPush::class);
        $this->assertDatabaseCount('notifications_fidele', 0);
    }

    public function test_recurring_task_schedules_its_next_occurrence_after_dispatch(): void
    {
        Bus::fake([SendUserPush::class]);
        $tache = $this->tache($this->fidele, ['heure' => '08:00', 'rappel_minutes' => 0, 'recurrence' => 'quotidienne']);

        $this->artisan('reminders:dispatch')->assertSuccessful();

        $this->assertTrue(Reminder::where('tache_id', $tache->id)->whereNull('envoye_le')
            ->where('evenement_le', '2026-11-27 08:00:00')->exists());
    }

    public function test_snooze_schedules_a_new_alarm_five_minutes_later_without_duplicates(): void
    {
        $tache = $this->tache($this->fidele, ['heure' => '08:00', 'rappel_minutes' => 0]);
        $reminder = $tache->rappels()->firstOrFail();

        $this->actingAs($this->fidele)->postJson(route('agenda.rappels.reporter', $reminder))->assertOk();
        $this->actingAs($this->fidele)->postJson(route('agenda.rappels.reporter', $reminder))->assertOk();

        $this->assertNotNull($reminder->fresh()->acquitte_le);
        $report = Reminder::whereNull('acquitte_le')->where('tache_id', $tache->id)->get();
        $this->assertCount(1, $report);
        $this->assertSame('08:05', $report[0]->declenche_le->format('H:i'));
    }

    public function test_reminder_endpoints_are_private(): void
    {
        $tache = $this->tache($this->fidele, ['heure' => '08:00', 'rappel_minutes' => 0]);
        $reminder = $tache->rappels()->firstOrFail();
        $autre = User::factory()->fidele()->create();

        $this->actingAs($autre)->postJson(route('agenda.rappels.reporter', $reminder))->assertForbidden();
        $this->actingAs($autre)->postJson(route('agenda.rappels.terminer', $reminder))->assertForbidden();
        $this->actingAs($autre)->getJson(route('agenda.rappels.index'))->assertOk()->assertJsonCount(0, 'rappels');
        $this->actingAs($this->fidele)->getJson(route('agenda.rappels.index'))->assertOk()->assertJsonCount(1, 'rappels');

        $this->actingAs($this->fidele)->postJson(route('agenda.rappels.terminer', $reminder))->assertOk();
        $this->assertTrue($tache->fresh()->estFaitePour('2026-11-26'));
    }

    // --- Route cron --------------------------------------------------------

    public function test_cron_route_rejects_missing_or_invalid_tokens(): void
    {
        config(['reminders.cron_token' => 'secret-token-value']);

        $this->get(route('rappels.cron'))->assertForbidden();
        $this->get(route('rappels.cron', ['token' => 'mauvais']))->assertForbidden();
        $this->withHeader('Authorization', 'Bearer mauvais')->get(route('rappels.cron'))->assertForbidden();
    }

    public function test_cron_route_is_disabled_without_configured_token(): void
    {
        config(['reminders.cron_token' => '']);

        $this->get(route('rappels.cron'))->assertForbidden();
        $this->get(route('rappels.cron', ['token' => '']))->assertForbidden();
    }

    public function test_cron_route_with_valid_token_dispatches_reminders(): void
    {
        Bus::fake([SendUserPush::class]);
        config(['reminders.cron_token' => 'secret-token-value']);
        $this->tache($this->fidele, ['heure' => '08:00', 'rappel_minutes' => 0]);

        $this->withHeader('Authorization', 'Bearer secret-token-value')->get(route('rappels.cron'))
            ->assertOk()
            ->assertJson(['envoyes' => 1, 'verrouille' => false])
            ->assertCookieMissing(config('session.cookie'));
        $this->get(route('rappels.cron', ['token' => 'secret-token-value']))->assertOk()->assertJson(['envoyes' => 0]);
    }

    public function test_cron_route_is_rate_limited(): void
    {
        config(['reminders.cron_token' => 'secret-token-value']);

        for ($i = 0; $i < 20; $i++) {
            $this->get(route('rappels.cron', ['token' => 'mauvais']))->assertForbidden();
        }

        $this->get(route('rappels.cron', ['token' => 'secret-token-value']))->assertStatus(429);
    }
}
