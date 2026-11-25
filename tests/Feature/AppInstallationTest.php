<?php

namespace Tests\Feature;

use App\Models\Paroisse;
use App\Models\PushSubscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class AppInstallationTest extends TestCase
{
    use RefreshDatabase;

    public function test_install_page_renders_the_parish_without_authentication(): void
    {
        $paroisse = Paroisse::factory()->create(['couleur_principale' => '#DC2626']);

        $this->get(route('paroisse.app.install', $paroisse))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Public/AppInstall')
                ->where('paroisse.slug', $paroisse->slug)
                ->where('paroisse.nom', $paroisse->nom)
            );
    }

    public function test_manifest_uses_the_parish_name_and_color(): void
    {
        $paroisse = Paroisse::factory()->create([
            'nom' => 'Saint-Marc',
            'couleur_principale' => '#059669',
        ]);

        $response = $this->get(route('paroisse.app.manifest', $paroisse));

        $response->assertOk()->assertJson([
            'name' => 'Saint-Marc — Application',
            'theme_color' => '#059669',
            'display' => 'standalone',
            'lang' => 'fr',
            'scope' => '/',
        ]);
        $this->assertCount(3, $response->json('icons'));
    }

    public function test_manifest_uses_the_parish_logo_as_its_icon(): void
    {
        Storage::fake('public');

        $paroisse = Paroisse::factory()->create([
            'couleur_principale' => '#047857',
            'logo_path' => 'paroisses/1/logo.png',
        ]);
        Storage::disk('public')->put($paroisse->logo_path, 'logo');

        $response = $this->get(route('paroisse.app.manifest', $paroisse));
        $icons = $response->json('icons');

        $response->assertOk()->assertJson(['theme_color' => '#047857']);
        $this->assertCount(4, $icons);
        $this->assertSame(Storage::url($paroisse->logo_path), $icons[0]['src']);
        $this->assertSame('any', $icons[0]['sizes']);
        $this->assertStringContainsString('maskable', $icons[0]['purpose']);
    }

    public function test_guest_subscription_is_persisted_for_the_requested_parish(): void
    {
        $paroisse = Paroisse::factory()->create();
        $payload = $this->subscriptionPayload();

        $this->postJson(route('paroisse.app.subscribe', $paroisse), $payload)
            ->assertOk()
            ->assertJson(['ok' => true]);

        $this->assertDatabaseHas('push_subscriptions', [
            'paroisse_id' => $paroisse->id,
            'device_id' => $payload['device_id'],
            'endpoint' => $payload['endpoint'],
            'p256dh_key' => $payload['p256dh'],
            'auth_token' => $payload['auth'],
        ]);
    }

    public function test_rejects_a_push_endpoint_outside_known_services(): void
    {
        $paroisse = Paroisse::factory()->create();

        $this->postJson(route('paroisse.app.subscribe', $paroisse), $this->subscriptionPayload([
            'endpoint' => 'https://intranet.local/push',
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('endpoint');

        $this->assertDatabaseCount('push_subscriptions', 0);
    }

    public function test_rejects_an_insecure_push_endpoint_with_a_french_message(): void
    {
        $paroisse = Paroisse::factory()->create();

        $this->postJson(route('paroisse.app.subscribe', $paroisse), $this->subscriptionPayload([
            'endpoint' => 'http://fcm.googleapis.com/fcm/send/abc',
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('endpoint');

        $this->assertDatabaseCount('push_subscriptions', 0);
    }

    public function test_rejects_an_empty_subscription_payload(): void
    {
        $paroisse = Paroisse::factory()->create();

        $this->postJson(route('paroisse.app.subscribe', $paroisse), [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['device_id', 'endpoint', 'p256dh', 'auth']);
    }

    public function test_resubscribing_the_same_device_replaces_its_old_endpoint(): void
    {
        $paroisse = Paroisse::factory()->create();
        $payload = $this->subscriptionPayload();

        $this->postJson(route('paroisse.app.subscribe', $paroisse), $payload)->assertOk();

        $nouveauPayload = $this->subscriptionPayload([
            'endpoint' => 'https://fcm.googleapis.com/fcm/send/un-autre-jeton-0123456789abcdefgh',
        ]);

        $this->postJson(route('paroisse.app.subscribe', $paroisse), $nouveauPayload)->assertOk();

        $this->assertDatabaseCount('push_subscriptions', 1);
        $this->assertDatabaseMissing('push_subscriptions', ['endpoint' => $payload['endpoint']]);
        $this->assertDatabaseHas('push_subscriptions', ['endpoint' => $nouveauPayload['endpoint']]);
    }

    public function test_unsubscribe_only_removes_the_device_of_the_requested_parish(): void
    {
        $paroisseA = Paroisse::factory()->create();
        $paroisseB = Paroisse::factory()->create();
        $deviceId = 'device-partage-12345';

        $abonnementA = PushSubscription::factory()->for($paroisseA)->create(['device_id' => $deviceId]);
        $abonnementB = PushSubscription::factory()->for($paroisseB)->create(['device_id' => $deviceId]);

        $this->deleteJson(route('paroisse.app.unsubscribe', $paroisseA), ['device_id' => $deviceId])
            ->assertOk()
            ->assertJson(['ok' => true]);

        $this->assertDatabaseMissing('push_subscriptions', ['id' => $abonnementA->id]);
        $this->assertDatabaseHas('push_subscriptions', ['id' => $abonnementB->id]);
    }

    public function test_policy_limits_subscription_visibility_by_parish_and_role(): void
    {
        $paroisseA = Paroisse::factory()->create();
        $paroisseB = Paroisse::factory()->create();
        $abonnementA = PushSubscription::factory()->for($paroisseA)->create();
        $abonnementB = PushSubscription::factory()->for($paroisseB)->create();

        $adminA = User::factory()->admin()->create(['paroisse_id' => $paroisseA->id]);
        $secretariatA = User::factory()->create(['paroisse_id' => $paroisseA->id]);
        $superAdmin = User::factory()->superAdmin()->create();

        $this->assertTrue($adminA->can('view', $abonnementA));
        $this->assertFalse($adminA->can('view', $abonnementB));
        $this->assertTrue($adminA->can('delete', $abonnementA));
        $this->assertFalse($adminA->can('delete', $abonnementB));
        $this->assertFalse($adminA->can('create', PushSubscription::class));

        $this->assertFalse($secretariatA->can('viewAny', PushSubscription::class));
        $this->assertFalse($secretariatA->can('view', $abonnementA));
        $this->assertFalse($secretariatA->can('delete', $abonnementA));

        $this->assertTrue($superAdmin->can('viewAny', PushSubscription::class));
        $this->assertTrue($superAdmin->can('view', $abonnementB));
    }

    public function test_global_scope_hides_other_parish_subscriptions_from_authenticated_users(): void
    {
        $paroisseA = Paroisse::factory()->create();
        $paroisseB = Paroisse::factory()->create();
        $abonnementA = PushSubscription::factory()->for($paroisseA)->create();
        $abonnementB = PushSubscription::factory()->for($paroisseB)->create();

        $this->actingAs(User::factory()->admin()->create(['paroisse_id' => $paroisseA->id]));

        $this->assertSame([$abonnementA->id], PushSubscription::all()->pluck('id')->all());
        $this->assertNull(PushSubscription::find($abonnementB->id));
        $this->assertNotNull(PushSubscription::forParoisse($paroisseB->id)->find($abonnementB->id));
    }

    /**
     * @param  array<string, string>  $overrides
     * @return array<string, string>
     */
    private function subscriptionPayload(array $overrides = []): array
    {
        return array_merge([
            'device_id' => 'device-abc123',
            'endpoint' => 'https://fcm.googleapis.com/fcm/send/jeton-0123456789abcdefghijklmnopqrst',
            'p256dh' => str_repeat('A', 87),
            'auth' => str_repeat('B', 22),
        ], $overrides);
    }
}
