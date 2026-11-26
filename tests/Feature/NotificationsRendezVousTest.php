<?php

namespace Tests\Feature;

use App\Actions\RendezVous\DeplacerRendezVous;
use App\Actions\RendezVous\ValiderRendezVous;
use App\Jobs\SendRendezVousPushNotification;
use App\Models\Creneau;
use App\Models\MessageCure;
use App\Models\NotificationFidele;
use App\Models\Paroisse;
use App\Models\RendezVous;
use App\Models\User;
use App\Services\PushNotificationService;
use App\Support\PublicFormToken;
use App\Support\WhatsAppUrl;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class NotificationsRendezVousTest extends TestCase
{
    use RefreshDatabase;

    protected Paroisse $paroisse;

    protected User $admin;

    protected User $fidele;

    protected Creneau $creneau;

    protected string $demain;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-11-26 08:00:00', 'Africa/Porto-Novo'));

        $this->paroisse = Paroisse::factory()->create([
            'whatsapp_channel_url' => 'https://wa.me/2290123456789',
        ]);
        $this->admin = User::factory()->admin()->create(['paroisse_id' => $this->paroisse->id]);
        $this->fidele = User::factory()->fidele()->create(['name' => 'Marie Fidele']);
        $this->creneau = Creneau::factory()->create([
            'paroisse_id' => $this->paroisse->id,
            'jour_semaine' => 5,
            'heure_debut' => '09:00',
        ]);
        $this->demain = Carbon::tomorrow('Africa/Porto-Novo')->toDateString();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_validation_notifies_the_other_faithful_and_dispatches_push(): void
    {
        Queue::fake();

        $premier = $this->createRendezVous($this->fidele, '2026-11-26 09:00:00');
        $deuxiemeFidele = User::factory()->fidele()->create(['name' => 'Paul Autre']);
        $deuxieme = $this->createRendezVous($deuxiemeFidele, '2026-11-26 09:05:00');

        $this->actingAs($this->admin);
        (new ValiderRendezVous)->execute($premier, $this->admin);

        $notification = NotificationFidele::pourUtilisateur($deuxiemeFidele->id)->firstOrFail();

        $this->assertSame('rendezvous.indisponible', $notification->type);
        $this->assertSame('Créneau indisponible', $notification->titre);
        $this->assertStringContainsString($this->creneau->heure_debut, $notification->message);
        $this->assertArrayHasKey('urls', $notification->donnees);
        $this->assertStringStartsWith('https://wa.me/2290123456789?text=', $notification->donnees['whatsapp_url']);
        $this->assertNull(NotificationFidele::pourUtilisateur($this->fidele->id)->first());
        $this->assertSame('creneau_indisponible', $deuxieme->fresh()->statut);

        Queue::assertPushed(SendRendezVousPushNotification::class, 1);
        Queue::assertPushed(SendRendezVousPushNotification::class, fn (SendRendezVousPushNotification $job): bool => $job->paroisseId === $this->paroisse->id
            && $job->titre === 'Créneau indisponible'
            && str_contains($job->url, '/p/'.$this->paroisse->slug.'/rendez-vous'));
    }

    public function test_moving_a_booking_notifies_the_faithful_with_both_links(): void
    {
        Queue::fake();

        $creneauB = Creneau::factory()->create([
            'paroisse_id' => $this->paroisse->id,
            'jour_semaine' => 6,
            'heure_debut' => '14:00',
        ]);
        $rendezVous = $this->createRendezVous($this->fidele);
        $rendezVous->forceFill(['statut' => 'valide'])->save();
        $nouvelleDate = Carbon::parse($this->demain)->addDay()->toDateString();

        $this->actingAs($this->admin);
        (new DeplacerRendezVous)->execute($rendezVous, $creneauB, $nouvelleDate, $this->admin);

        $notification = NotificationFidele::pourUtilisateur($this->fidele->id)->firstOrFail();

        $this->assertSame('rendezvous.deplace', $notification->type);
        $this->assertSame('Rendez-vous déplacé', $notification->titre);
        $this->assertStringContainsString('14:00', $notification->message);
        $this->assertStringContainsString('/rendez-vous', $notification->donnees['urls']['rendezvous']);
        $this->assertStringContainsString('/message-cure', $notification->donnees['urls']['message']);
        $this->assertStringContainsString('text=', $notification->donnees['whatsapp_url']);

        Queue::assertPushed(SendRendezVousPushNotification::class, fn (SendRendezVousPushNotification $job): bool => $job->titre === 'Rendez-vous déplacé');
    }

    public function test_faithful_sees_unread_count_and_can_mark_a_notification_as_read(): void
    {
        NotificationFidele::withoutEvents(fn () => NotificationFidele::create([
            'paroisse_id' => $this->paroisse->id,
            'user_id' => $this->fidele->id,
            'type' => 'rendezvous.deplace',
            'titre' => 'Rendez-vous déplacé',
            'message' => 'Votre rendez-vous a changé de créneau.',
        ]));

        $this->actingAs($this->fidele)
            ->get(route('compte.edit'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Fidele/Compte')
                ->where('menu.notifications_non_lues', 1)
                ->has('notifications', 1)
            );

        $notification = NotificationFidele::forParoisse($this->paroisse->id)->firstOrFail();

        $this->actingAs($this->fidele)
            ->patch(route('compte.notifications.lue', $notification->id))
            ->assertRedirect();

        $this->assertNotNull($notification->fresh()->read_at);
        $this->actingAs($this->fidele)
            ->get(route('compte.edit'))
            ->assertInertia(fn (AssertableInertia $page) => $page->where('menu.notifications_non_lues', 0));
    }

    public function test_a_faithful_cannot_mark_another_faithful_notification_as_read(): void
    {
        $autre = User::factory()->fidele()->create();
        $notification = NotificationFidele::withoutEvents(fn () => NotificationFidele::create([
            'paroisse_id' => $this->paroisse->id,
            'user_id' => $autre->id,
            'type' => 'rendezvous.deplace',
            'titre' => 'Test',
            'message' => 'Notification privée.',
        ]));

        $this->actingAs($this->fidele)
            ->patch(route('compte.notifications.lue', $notification->id))
            ->assertNotFound();

        $this->assertNull($notification->fresh()->read_at);
    }

    public function test_anonymous_message_keeps_no_link_to_its_author(): void
    {
        $this->actingAs($this->fidele)
            ->post(route('paroisse.message-cure.store', $this->paroisse), $this->messagePayload([
                'anonyme' => true,
                'message' => 'Une question sans identité.',
            ]))->assertRedirect();

        $this->assertDatabaseHas('messages_cure', [
            'paroisse_id' => $this->paroisse->id,
            'user_id' => null,
            'anonyme' => true,
            'message' => 'Une question sans identité.',
        ]);

        $this->actingAs($this->admin)
            ->get(route('admin.messages-cure.index'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Admin/MessageCure/Index')
                ->where('messages.data.0.auteur', 'Anonyme')
                ->where('messages.data.0.message', 'Une question sans identité.')
            );
    }

    public function test_identified_message_keeps_the_author_for_the_cure(): void
    {
        $this->actingAs($this->fidele)
            ->post(route('paroisse.message-cure.store', $this->paroisse), $this->messagePayload([
                'message' => 'Bonjour, une question.
Avec plusieurs lignes.',
            ]))->assertRedirect();

        $message = MessageCure::forParoisse($this->paroisse->id)->firstOrFail();
        $this->assertSame($this->fidele->id, $message->user_id);
        $this->assertFalse($message->anonyme);

        $this->actingAs($this->admin)
            ->patch(route('admin.messages-cure.marquer-lu', $message->id))
            ->assertRedirect();
        $this->assertSame('lu', $message->fresh()->statut);

        $this->actingAs($this->admin)
            ->get(route('admin.messages-cure.index'))
            ->assertInertia(fn (AssertableInertia $page) => $page->where('messages.data.0.auteur', 'Marie Fidele'));
    }

    public function test_message_page_requires_login_and_form_keeps_anti_spam_protections(): void
    {
        $this->get(route('paroisse.message-cure.create', $this->paroisse))
            ->assertRedirect(route('login'));

        $this->actingAs($this->fidele);
        $this->get(route('paroisse.message-cure.create', $this->paroisse))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page->component('Public/MessageCure/Create'));

        $this->post(route('paroisse.message-cure.store', $this->paroisse), $this->messagePayload(['reference_colis' => 'spam']))
            ->assertSessionHasErrors('reference_colis');
        $this->post(route('paroisse.message-cure.store', $this->paroisse), $this->messagePayload(['form_token' => 'faux.token']))
            ->assertSessionHasErrors('form_token');

        $this->assertDatabaseCount('messages_cure', 0);
    }

    public function test_messages_to_the_cure_are_rate_limited_to_three_per_hour(): void
    {
        $this->actingAs($this->fidele);

        for ($i = 0; $i < 3; $i++) {
            $this->post(route('paroisse.message-cure.store', $this->paroisse), $this->messagePayload([
                'message' => 'Message '.$i,
            ]))->assertRedirect();
        }

        $this->assertDatabaseCount('messages_cure', 3);

        $this->post(route('paroisse.message-cure.store', $this->paroisse), $this->messagePayload())
            ->assertSessionHasErrors([
                'rate_limit' => 'Trop de messages envoyés. Veuillez réessayer dans une heure.',
            ]);
    }

    public function test_admin_cannot_read_a_message_from_another_parish(): void
    {
        $autreParoisse = Paroisse::factory()->create();
        $message = MessageCure::factory()->create([
            'paroisse_id' => $autreParoisse->id,
            'user_id' => User::factory()->fidele()->create()->id,
        ]);

        $this->actingAs($this->admin)
            ->get(route('admin.messages-cure.index'))
            ->assertInertia(fn (AssertableInertia $page) => $page->has('messages.data', 0));

        $this->patch(route('admin.messages-cure.marquer-lu', $message->id))
            ->assertNotFound();
    }

    public function test_push_service_is_a_no_op_without_vapid_keys(): void
    {
        config()->set('webpush.vapid.public_key', null);

        $resultat = app(PushNotificationService::class)->notifyRendezVous(
            $this->paroisse->id,
            'Rendez-vous déplacé',
            'Votre rendez-vous a changé.',
            route('paroisse.rendezvous.index', $this->paroisse),
            'rendezvous-1'
        );

        $this->assertSame(['envoyees' => 0, 'expirees' => 0], $resultat);
    }

    public function test_whatsapp_links_are_limited_to_official_domains(): void
    {
        $this->assertSame(
            'https://wa.me/2290123456789?text=Bonjour',
            WhatsAppUrl::avecMessage('https://wa.me/2290123456789', 'Bonjour')
        );
        $this->assertSame(
            'https://chat.whatsapp.com/abc?text=Bonjour',
            WhatsAppUrl::avecMessage('https://chat.whatsapp.com/abc', 'Bonjour')
        );
        $this->assertNull(WhatsAppUrl::avecMessage('https://exemple.com', 'Bonjour'));
        $this->assertNull(WhatsAppUrl::avecMessage(null, 'Bonjour'));
    }

    /** @param array<string, mixed> $overrides */
    private function messagePayload(array $overrides = []): array
    {
        return array_merge([
            'message' => 'Bonjour, je voudrais parler au curé.',
            'anonyme' => false,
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
