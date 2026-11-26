<?php

namespace Tests\Feature;

use App\Jobs\SendNotificationPush;
use App\Jobs\SendUserPush;
use App\Models\ConversationMessage;
use App\Models\NotificationFidele;
use App\Models\Paroisse;
use App\Models\PushSubscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class MessagerieCureTest extends TestCase
{
    use RefreshDatabase;

    public function test_faithful_only_sees_their_own_messages_with_replies(): void
    {
        $paroisse = Paroisse::factory()->create();
        $fidele = User::factory()->fidele()->create(['paroisse_suivie_id' => $paroisse->id]);
        $autre = User::factory()->fidele()->create();
        ConversationMessage::factory()->create(['paroisse_id' => $paroisse->id, 'fidele_id' => $fidele->id, 'corps' => 'Le mien']);
        ConversationMessage::factory()->duCure()->create(['paroisse_id' => $paroisse->id, 'fidele_id' => $fidele->id, 'corps' => 'Bien reçu']);
        ConversationMessage::factory()->create(['paroisse_id' => $paroisse->id, 'fidele_id' => $autre->id, 'corps' => 'Celui d\'un autre']);

        $this->actingAs($fidele)
            ->get(route('compte.messages'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Fidele/Messages')
                ->has('messages', 2)
                ->where('messages.0.corps', 'Le mien')
                ->where('messages.1.corps', 'Bien reçu'));
    }

    public function test_faithful_sees_the_curate_reply_even_without_a_followed_parish(): void
    {
        Bus::fake([SendUserPush::class]);
        $paroisse = Paroisse::factory()->create();
        $cure = User::factory()->admin()->create(['paroisse_id' => $paroisse->id]);
        $fidele = User::factory()->fidele()->create(['paroisse_suivie_id' => null]);
        ConversationMessage::factory()->create(['paroisse_id' => $paroisse->id, 'fidele_id' => $fidele->id, 'corps' => 'Question']);

        $this->actingAs($cure)->post(route('admin.messagerie.store', $fidele), ['corps' => 'Voici la réponse'])->assertSessionHasNoErrors();

        $notification = NotificationFidele::withoutGlobalScopes()->where('user_id', $fidele->id)->firstOrFail();
        $this->assertStringContainsString('paroisse='.$paroisse->slug, $notification->donnees['urls']['message']);
        $this->assertSame($paroisse->id, $fidele->fresh()->paroisse_suivie_id);

        $this->actingAs($fidele->fresh())->get($notification->donnees['urls']['message'])
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->has('messages', 2)
                ->where('messages.1.corps', 'Voici la réponse')
                ->where('messages.1.mine', false));
    }

    public function test_faithful_can_open_a_conversation_of_another_parish_than_the_followed_one(): void
    {
        $suivie = Paroisse::factory()->create();
        $autre = Paroisse::factory()->create();
        $fidele = User::factory()->fidele()->create(['paroisse_suivie_id' => $suivie->id]);
        ConversationMessage::factory()->duCure()->create(['paroisse_id' => $autre->id, 'fidele_id' => $fidele->id, 'corps' => 'Depuis l\'autre paroisse']);

        $this->actingAs($fidele)->get(route('compte.messages'))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->has('messages', 0)
                ->has('autres_conversations', 1)
                ->where('autres_conversations.0.non_lus', 1));

        $this->actingAs($fidele)->get(route('compte.messages', ['paroisse' => $autre->slug]))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->has('messages', 1)
                ->where('messages.0.corps', 'Depuis l\'autre paroisse'));
    }

    public function test_messages_and_file_names_are_encrypted_in_database_and_decrypted_for_the_view(): void
    {
        Storage::fake('local');
        Bus::fake([SendNotificationPush::class]);
        $paroisse = Paroisse::factory()->create();
        $fidele = User::factory()->fidele()->create(['paroisse_suivie_id' => $paroisse->id]);

        $this->actingAs($fidele)->post(route('compte.messages.store'), [
            'corps' => 'Confession très privée',
            'fichier' => UploadedFile::fake()->createWithContent('ordonnance-secrete.pdf', 'CONTENU-CONFIDENTIEL'),
        ])->assertSessionHasNoErrors();

        $brut = DB::table('conversation_messages')->first();
        $this->assertStringNotContainsString('Confession', $brut->corps);
        $this->assertStringNotContainsString('ordonnance', $brut->fichier_nom);
        $this->assertTrue((bool) $brut->fichier_chiffre);
        $this->assertStringNotContainsString('CONTENU-CONFIDENTIEL', Storage::disk('local')->get($brut->fichier_chemin));

        $this->actingAs($fidele)->get(route('compte.messages'))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('messages.0.corps', 'Confession très privée')
                ->where('messages.0.fichier.nom', 'ordonnance-secrete.pdf'));

        $reponse = $this->actingAs($fidele)->get(route('messagerie.fichier', $brut->id))->assertOk();
        $this->assertSame('CONTENU-CONFIDENTIEL', $reponse->getContent());
    }

    public function test_encrypted_attachment_supports_partial_reads_for_audio_and_video(): void
    {
        Storage::fake('local');
        Bus::fake([SendNotificationPush::class]);
        $paroisse = Paroisse::factory()->create();
        $fidele = User::factory()->fidele()->create(['paroisse_suivie_id' => $paroisse->id]);

        $this->actingAs($fidele)->post(route('compte.messages.store'), [
            'fichier' => UploadedFile::fake()->createWithContent('vocal.webm', '0123456789'),
            'vocal' => true,
            'duree' => 3,
        ]);
        $id = ConversationMessage::firstOrFail()->id;

        $partiel = $this->actingAs($fidele)->get(route('messagerie.fichier', $id), ['Range' => 'bytes=2-5'])->assertStatus(206);
        $this->assertSame('2345', $partiel->getContent());
        $partiel->assertHeader('Content-Range', 'bytes 2-5/10');

        $this->actingAs($fidele)->get(route('messagerie.fichier', $id), ['Range' => 'bytes=50-60'])->assertStatus(416);
    }

    public function test_curate_notification_never_contains_the_message_text(): void
    {
        Bus::fake([SendUserPush::class]);
        $paroisse = Paroisse::factory()->create();
        $cure = User::factory()->admin()->create(['paroisse_id' => $paroisse->id]);
        $fidele = User::factory()->fidele()->create();
        ConversationMessage::factory()->create(['paroisse_id' => $paroisse->id, 'fidele_id' => $fidele->id]);

        $this->actingAs($cure)->post(route('admin.messagerie.store', $fidele), ['corps' => 'Texte confidentiel du curé']);

        $notification = DB::table('notifications_fidele')->where('user_id', $fidele->id)->first();
        $this->assertStringNotContainsString('confidentiel', $notification->message);
    }

    public function test_a_legacy_plaintext_row_does_not_break_the_conversation_page(): void
    {
        $paroisse = Paroisse::factory()->create();
        $fidele = User::factory()->fidele()->create(['paroisse_suivie_id' => $paroisse->id]);
        DB::table('conversation_messages')->insert([
            'paroisse_id' => $paroisse->id, 'fidele_id' => $fidele->id, 'sens' => 'fidele', 'type' => 'texte',
            'corps' => 'Ancien message en clair', 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->actingAs($fidele)->get(route('compte.messages'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page->where('messages.0.corps', 'Ancien message en clair'));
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
            'titre' => 'Message du curé',
            'message' => 'Vous avez un nouveau message du curé.',
        ]));

        $this->actingAs($fidele)
            ->get(route('compte.edit'))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->has('notifications_popup', 1)
                ->where('notifications_popup.0.titre', 'Message du curé'));

        $admin = User::factory()->admin()->create(['paroisse_id' => $paroisse->id]);
        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertInertia(fn (AssertableInertia $page) => $page->has('notifications_popup', 0));
    }
}
