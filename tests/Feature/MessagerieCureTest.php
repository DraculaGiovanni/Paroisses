<?php

namespace Tests\Feature;

use App\Jobs\SendUserPush;
use App\Models\MessageCure;
use App\Models\NotificationFidele;
use App\Models\Paroisse;
use App\Models\PushSubscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class MessagerieCureTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_reply_is_saved_and_notifies_the_faithful_in_app_and_by_push(): void
    {
        Bus::fake([SendUserPush::class]);
        $paroisse = Paroisse::factory()->create();
        $admin = User::factory()->admin()->create(['paroisse_id' => $paroisse->id]);
        $fidele = User::factory()->fidele()->create();
        $message = MessageCure::factory()->create(['paroisse_id' => $paroisse->id, 'user_id' => $fidele->id]);

        $this->actingAs($admin)
            ->patch(route('admin.messages-cure.repondre', $message), ['reponse' => 'Passez au presbytère mardi.'])
            ->assertRedirect()
            ->assertSessionHas('success');

        $message->refresh();
        $this->assertSame('Passez au presbytère mardi.', $message->reponse);
        $this->assertSame('traite', $message->statut);
        $this->assertNotNull($message->repondu_le);

        $notification = NotificationFidele::withoutGlobalScopes()->where('user_id', $fidele->id)->first();
        $this->assertSame('message_cure_reponse', $notification->type);
        Bus::assertDispatched(SendUserPush::class, fn (SendUserPush $job) => $job->userId === $fidele->id);
    }

    public function test_anonymous_message_cannot_receive_a_reply(): void
    {
        Bus::fake([SendUserPush::class]);
        $paroisse = Paroisse::factory()->create();
        $admin = User::factory()->admin()->create(['paroisse_id' => $paroisse->id]);
        $message = MessageCure::factory()->anonyme()->create(['paroisse_id' => $paroisse->id]);

        $this->actingAs($admin)
            ->patch(route('admin.messages-cure.repondre', $message), ['reponse' => 'Bonjour'])
            ->assertSessionHas('error');

        $this->assertNull($message->fresh()->reponse);
        Bus::assertNotDispatched(SendUserPush::class);
    }

    public function test_reply_requires_text_and_the_right_parish(): void
    {
        $paroisse = Paroisse::factory()->create();
        $autre = Paroisse::factory()->create();
        $message = MessageCure::factory()->create(['paroisse_id' => $paroisse->id]);

        $this->actingAs(User::factory()->admin()->create(['paroisse_id' => $paroisse->id]))
            ->patch(route('admin.messages-cure.repondre', $message), ['reponse' => ''])
            ->assertSessionHasErrors('reponse');

        $this->actingAs(User::factory()->admin()->create(['paroisse_id' => $autre->id]))
            ->patch(route('admin.messages-cure.repondre', $message), ['reponse' => 'Intrus'])
            ->assertNotFound();

        $this->assertNull($message->fresh()->reponse);
    }

    public function test_faithful_only_sees_their_own_messages_with_replies(): void
    {
        $paroisse = Paroisse::factory()->create();
        $fidele = User::factory()->fidele()->create();
        $autre = User::factory()->fidele()->create();
        MessageCure::factory()->create([
            'paroisse_id' => $paroisse->id,
            'user_id' => $fidele->id,
            'message' => 'Le mien',
            'reponse' => 'Bien reçu',
            'repondu_le' => now(),
        ]);
        MessageCure::factory()->create(['paroisse_id' => $paroisse->id, 'user_id' => $autre->id, 'message' => 'Celui d\'un autre']);
        MessageCure::factory()->anonyme()->create(['paroisse_id' => $paroisse->id]);

        $this->actingAs($fidele)
            ->get(route('compte.messages'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Fidele/Messages')
                ->has('messages.data', 1)
                ->where('messages.data.0.message', 'Le mien')
                ->where('messages.data.0.reponse', 'Bien reçu'));
    }

    public function test_messages_page_requires_authentication(): void
    {
        $this->get(route('compte.messages'))->assertRedirect();
    }

    public function test_push_subscription_is_linked_to_the_logged_in_user(): void
    {
        $paroisse = Paroisse::factory()->create();
        $fidele = User::factory()->fidele()->create();
        $payload = [
            'device_id' => 'device-xyz987',
            'endpoint' => 'https://fcm.googleapis.com/fcm/send/jeton-abcdefghijklmnopqrstuvwxyz012345',
            'p256dh' => str_repeat('A', 87),
            'auth' => str_repeat('B', 22),
        ];

        $this->actingAs($fidele)->postJson(route('paroisse.app.subscribe', $paroisse), $payload)->assertOk();

        $this->assertSame($fidele->id, PushSubscription::withoutGlobalScopes()->first()->user_id);
    }

    public function test_faithful_popup_data_lists_unread_notifications_only_for_faithful(): void
    {
        $paroisse = Paroisse::factory()->create();
        $fidele = User::factory()->fidele()->create();
        NotificationFidele::withoutEvents(fn () => NotificationFidele::create([
            'paroisse_id' => $paroisse->id,
            'user_id' => $fidele->id,
            'type' => 'message_cure_reponse',
            'titre' => 'Réponse du curé',
            'message' => 'Bien reçu',
        ]));

        $this->actingAs($fidele)
            ->get(route('compte.edit'))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->has('notifications_popup', 1)
                ->where('notifications_popup.0.titre', 'Réponse du curé'));

        $admin = User::factory()->admin()->create(['paroisse_id' => $paroisse->id]);
        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertInertia(fn (AssertableInertia $page) => $page->has('notifications_popup', 0));
    }
}
