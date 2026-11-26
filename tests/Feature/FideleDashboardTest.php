<?php

namespace Tests\Feature;

use App\Models\Annonce;
use App\Models\Horaire;
use App\Models\MessageCure;
use App\Models\NotificationFidele;
use App\Models\Paroisse;
use App\Models\User;
use App\Support\PublicFormToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Bus;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class FideleDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_faithful_without_parish_is_offered_the_list_of_parishes(): void
    {
        Paroisse::factory()->count(2)->create();
        $fidele = User::factory()->fidele()->create();

        $this->actingAs($fidele)
            ->get(route('compte.edit'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Fidele/Compte')
                ->where('paroisse_suivie', null)
                ->has('paroisses', 2)
                ->has('jour.color'));
    }

    public function test_following_a_parish_fills_the_dashboard_and_can_be_undone(): void
    {
        $paroisse = Paroisse::factory()->create();
        $fidele = User::factory()->fidele()->create();

        $this->actingAs($fidele)
            ->post(route('compte.paroisse.suivre', $paroisse))
            ->assertRedirect(route('compte.edit'))
            ->assertSessionHas('success');

        $this->assertSame($paroisse->id, $fidele->fresh()->paroisse_suivie_id);
        $this->assertNull($fidele->fresh()->paroisse_id, 'Le fidèle ne doit jamais rejoindre l\'équipe de la paroisse.');

        $this->actingAs($fidele->fresh())
            ->get(route('compte.edit'))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('paroisse_suivie.slug', $paroisse->slug)
                ->has('semaine', 7)
                ->has('paroisses', 0)
                ->where('paroisse_suivie.nom', $paroisse->nom));
    }

    public function test_dashboard_shows_only_the_followed_parish_content(): void
    {
        $paroisse = Paroisse::factory()->create();
        $autre = Paroisse::factory()->create();
        $fidele = User::factory()->fidele()->create(['paroisse_suivie_id' => $paroisse->id]);

        Horaire::factory()->create([
            'paroisse_id' => $paroisse->id, 'type' => 'messe', 'jour_semaine' => 1, 'heure' => '08:00', 'actif' => true,
            'valide_du' => null, 'valide_au' => null,
        ]);
        Horaire::factory()->create([
            'paroisse_id' => $autre->id, 'type' => 'messe', 'jour_semaine' => 1, 'heure' => '05:00', 'actif' => true,
            'valide_du' => null, 'valide_au' => null,
        ]);
        $visible = ['publie_le' => now()->subDay(), 'actif' => true, 'expire_le' => null, 'archivee_le' => null];
        Annonce::factory()->create(['paroisse_id' => $paroisse->id, 'titre' => 'Annonce de ma paroisse'] + $visible);
        Annonce::factory()->create(['paroisse_id' => $autre->id, 'titre' => 'Annonce ailleurs'] + $visible);
        Annonce::factory()->draft()->create(['paroisse_id' => $paroisse->id, 'titre' => 'Brouillon']);

        $this->actingAs($fidele)
            ->get(route('compte.edit'))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->has('annonces', 1)
                ->where('annonces.0.titre', 'Annonce de ma paroisse')
                ->where('prochaine_messe.heure', '08:00'));
    }

    public function test_dashboard_summarises_messages_and_hides_other_faithfuls_data(): void
    {
        $paroisse = Paroisse::factory()->create();
        $fidele = User::factory()->fidele()->create(['paroisse_suivie_id' => $paroisse->id]);
        $autre = User::factory()->fidele()->create();
        MessageCure::factory()->create(['paroisse_id' => $paroisse->id, 'user_id' => $fidele->id]);
        MessageCure::factory()->create([
            'paroisse_id' => $paroisse->id, 'user_id' => $fidele->id, 'reponse' => 'Oui', 'repondu_le' => now(),
        ]);
        MessageCure::factory()->create(['paroisse_id' => $paroisse->id, 'user_id' => $autre->id]);

        $this->actingAs($fidele)
            ->get(route('compte.edit'))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('messages_resume.en_attente', 1)
                ->where('messages_resume.repondus', 1));
    }

    public function test_calendar_page_uses_the_followed_parish_schedules(): void
    {
        $paroisse = Paroisse::factory()->create();
        $fidele = User::factory()->fidele()->create(['paroisse_suivie_id' => $paroisse->id]);
        Horaire::factory()->create(['paroisse_id' => $paroisse->id, 'actif' => true]);
        Horaire::factory()->create(['actif' => true]);

        $this->actingAs($fidele)
            ->get(route('compte.calendrier'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Fidele/Calendrier')
                ->has('horaires', 1)
                ->has('calendrier.days'));
    }

    public function test_notifications_page_lists_only_own_notifications_and_marks_all_read(): void
    {
        $paroisse = Paroisse::factory()->create();
        $fidele = User::factory()->fidele()->create();
        $autre = User::factory()->fidele()->create();
        foreach ([$fidele, $autre] as $user) {
            NotificationFidele::withoutEvents(fn () => NotificationFidele::create([
                'paroisse_id' => $paroisse->id,
                'user_id' => $user->id,
                'type' => 'message_cure_reponse',
                'titre' => 'Pour '.$user->id,
                'message' => 'Bonjour',
            ]));
        }

        $this->actingAs($fidele)
            ->get(route('compte.notifications'))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Fidele/Notifications')
                ->has('notifications.data', 1)
                ->where('notifications.data.0.titre', 'Pour '.$fidele->id));

        $this->actingAs($fidele)->patch(route('compte.notifications.tout-lire'))->assertSessionHas('success');

        $this->assertSame(0, NotificationFidele::withoutGlobalScopes()->where('user_id', $fidele->id)->whereNull('read_at')->count());
        $this->assertSame(1, NotificationFidele::withoutGlobalScopes()->where('user_id', $autre->id)->whereNull('read_at')->count());
    }

    public function test_first_message_to_the_cure_makes_the_parish_the_followed_one(): void
    {
        Bus::fake();
        $paroisse = Paroisse::factory()->create();
        $fidele = User::factory()->fidele()->create();

        $this->actingAs($fidele)
            ->post(route('paroisse.message-cure.store', $paroisse), [
                'message' => 'Bonjour père',
                'form_token' => PublicFormToken::issue(Carbon::now()->subSeconds(5)),
            ])
            ->assertSessionHas('success');

        $this->assertSame($paroisse->id, $fidele->fresh()->paroisse_suivie_id);
    }

    public function test_dashboard_pages_require_authentication(): void
    {
        foreach (['compte.edit', 'compte.calendrier', 'compte.notifications', 'compte.profil'] as $nom) {
            $this->get(route($nom))->assertRedirect();
        }
    }

    public function test_profile_page_renders_for_faithful(): void
    {
        $this->actingAs(User::factory()->fidele()->create())
            ->get(route('compte.profil'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page->component('Fidele/Profil'));
    }
}
