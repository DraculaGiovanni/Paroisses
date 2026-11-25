<?php

namespace Tests\Feature;

use App\Jobs\SendAnnoncePushNotification;
use App\Models\Annonce;
use App\Models\Paroisse;
use App\Services\PushNotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class AnnoncePushNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_publishing_an_announcement_dispatches_the_push_job(): void
    {
        Queue::fake([SendAnnoncePushNotification::class]);
        $paroisse = Paroisse::factory()->create();

        $this->actingAsAdmin($paroisse)->post(route('admin.annonces.store'), [
            'titre' => 'Messe solennelle',
            'contenu' => 'Rassemblement de toute la paroisse dimanche.',
            'categorie' => 'evenements',
            'publier' => true,
            'notifier' => true,
            'actif' => true,
        ])->assertRedirect(route('admin.annonces.index'));

        Queue::assertPushed(SendAnnoncePushNotification::class, 1);
    }

    public function test_a_draft_announcement_does_not_dispatch_the_push_job(): void
    {
        Queue::fake([SendAnnoncePushNotification::class]);
        $paroisse = Paroisse::factory()->create();

        $this->actingAsAdmin($paroisse)->post(route('admin.annonces.store'), [
            'titre' => 'Brouillon',
            'contenu' => 'Annonce non publiée.',
            'publier' => false,
            'notifier' => true,
        ])->assertRedirect(route('admin.annonces.index'));

        Queue::assertNotPushed(SendAnnoncePushNotification::class);
    }

    public function test_an_announcement_without_notification_does_not_dispatch_the_push_job(): void
    {
        Queue::fake([SendAnnoncePushNotification::class]);
        $paroisse = Paroisse::factory()->create();

        $this->actingAsAdmin($paroisse)->post(route('admin.annonces.store'), [
            'titre' => 'Sans notification',
            'contenu' => 'Annonce publiée sans envoi.',
            'publier' => true,
            'notifier' => false,
        ])->assertRedirect(route('admin.annonces.index'));

        Queue::assertNotPushed(SendAnnoncePushNotification::class);
    }

    public function test_a_scheduled_announcement_dispatches_a_delayed_push_job(): void
    {
        $this->freezeTime();
        Queue::fake([SendAnnoncePushNotification::class]);
        $paroisse = Paroisse::factory()->create();
        $publication = now()->addDay()->startOfMinute();

        $this->actingAsAdmin($paroisse)->post(route('admin.annonces.store'), [
            'titre' => 'Annonce programmée',
            'contenu' => 'Publication demain.',
            'publier' => true,
            'publie_le' => $publication->format('Y-m-d H:i:s'),
            'notifier' => true,
        ])->assertRedirect(route('admin.annonces.index'));

        Queue::assertPushed(SendAnnoncePushNotification::class, function (SendAnnoncePushNotification $job) use ($publication): bool {
            return $job->annonce->titre === 'Annonce programmée'
                && $job->delay->equalTo($publication);
        });
    }

    public function test_the_job_skips_an_archived_announcement(): void
    {
        $paroisse = Paroisse::factory()->create();
        $annonce = Annonce::factory()->for($paroisse)->create([
            'publie_le' => now()->subHour(),
            'notifier' => true,
            'actif' => true,
            'archivee_le' => now(),
        ]);

        $service = $this->mock(PushNotificationService::class);
        $service->shouldNotReceive('notifyAnnonce');

        (new SendAnnoncePushNotification($annonce))->handle($service);
    }

    public function test_the_job_skips_an_announcement_that_is_no_longer_published(): void
    {
        $paroisse = Paroisse::factory()->create();
        $annonce = Annonce::factory()->for($paroisse)->create([
            'publie_le' => now()->addDay(),
            'notifier' => true,
            'actif' => true,
            'archivee_le' => null,
        ]);

        $service = $this->mock(PushNotificationService::class);
        $service->shouldNotReceive('notifyAnnonce');

        (new SendAnnoncePushNotification($annonce))->handle($service);
    }

    public function test_the_job_sends_a_published_announcement(): void
    {
        $paroisse = Paroisse::factory()->create();
        $annonce = Annonce::factory()->for($paroisse)->create([
            'publie_le' => now()->subHour(),
            'notifier' => true,
            'actif' => true,
            'archivee_le' => null,
        ]);

        $service = $this->mock(PushNotificationService::class);
        $service->shouldReceive('notifyAnnonce')->once()->withArgs(
            fn (Annonce $recue): bool => $recue->id === $annonce->id
        );

        (new SendAnnoncePushNotification($annonce))->handle($service);
    }

    public function test_the_service_is_disabled_when_vapid_keys_are_missing(): void
    {
        config([
            'webpush.vapid.public_key' => '',
            'webpush.vapid.private_key' => '',
        ]);

        $this->assertFalse(app(PushNotificationService::class)->isConfigured());
    }

    public function test_the_service_sends_nothing_when_the_parish_has_no_subscriber(): void
    {
        config([
            'webpush.vapid.public_key' => str_repeat('A', 88),
            'webpush.vapid.private_key' => str_repeat('B', 44),
        ]);

        $paroisse = Paroisse::factory()->create();
        $annonce = Annonce::factory()->for($paroisse)->create([
            'publie_le' => now()->subHour(),
            'notifier' => true,
        ]);

        $this->assertSame(
            ['envoyees' => 0, 'expirees' => 0],
            app(PushNotificationService::class)->notifyAnnonce($annonce)
        );
    }
}
