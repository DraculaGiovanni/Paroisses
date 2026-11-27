<?php

namespace Tests\Feature;

use App\Jobs\SendNotificationPush;
use App\Jobs\SendUserPush;
use App\Models\Conversation;
use App\Models\ConversationMessage;
use App\Models\NotificationFidele;
use App\Models\Paroisse;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

/**
 * Un fidèle écrit un seul message ; le curé l'accepte avant de répondre ; ensuite les échanges sont libres.
 */
class AcceptationConversationTest extends TestCase
{
    use RefreshDatabase;

    private Paroisse $paroisse;

    private User $cure;

    private User $fidele;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Bus::fake([SendNotificationPush::class, SendUserPush::class]);

        $this->paroisse = Paroisse::factory()->create();
        $this->cure = User::factory()->admin()->create(['paroisse_id' => $this->paroisse->id]);
        $this->fidele = User::factory()->fidele()->create(['paroisse_suivie_id' => null]);
    }

    private function ecrire(string $corps = 'Bonjour père'): TestResponse
    {
        return $this->actingAs($this->fidele)
            ->post(route('compte.messages.store', ['paroisse' => $this->paroisse->slug]), ['corps' => $corps]);
    }

    public function test_the_first_message_opens_a_pending_request(): void
    {
        $this->ecrire()->assertSessionHasNoErrors();

        $this->assertDatabaseHas('conversations', [
            'paroisse_id' => $this->paroisse->id,
            'fidele_id' => $this->fidele->id,
            'statut' => 'en_attente',
        ]);
        $this->assertSame($this->paroisse->id, $this->fidele->fresh()->paroisse_suivie_id);
    }

    public function test_a_second_message_is_refused_until_the_cure_accepts(): void
    {
        $this->ecrire()->assertSessionHasNoErrors();
        $this->ecrire('Et un deuxième ?')->assertSessionHasErrors('corps');

        $this->assertSame(1, ConversationMessage::count());

        $this->actingAs($this->fidele)->get(route('compte.messages', ['paroisse' => $this->paroisse->slug]))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('statut', 'en_attente')
                ->where('peut_ecrire', false));
    }

    public function test_the_cure_cannot_reply_before_accepting(): void
    {
        $this->ecrire();

        $this->actingAs($this->cure)
            ->post(route('admin.messagerie.store', $this->fidele->id), ['corps' => 'Bonjour'])
            ->assertSessionHasErrors('corps');

        $this->assertSame(1, ConversationMessage::count());
    }

    public function test_accepting_notifies_the_faithful_and_unlocks_free_exchanges(): void
    {
        $this->ecrire();

        $this->actingAs($this->cure)
            ->patch(route('admin.messagerie.decision', $this->fidele->id), ['decision' => 'accepter'])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('conversations', ['fidele_id' => $this->fidele->id, 'statut' => 'acceptee', 'decide_par' => $this->cure->id]);

        $notification = NotificationFidele::query()->where('user_id', $this->fidele->id)->where('type', 'message_cure_acceptation')->first();
        $this->assertNotNull($notification);
        Bus::assertDispatched(SendUserPush::class, fn ($job) => $job->userId === $this->fidele->id);

        $this->actingAs($this->cure)->post(route('admin.messagerie.store', $this->fidele->id), ['corps' => 'Bienvenue'])->assertSessionHasNoErrors();
        $this->ecrire('Merci père')->assertSessionHasNoErrors();
        $this->ecrire('Une autre question')->assertSessionHasNoErrors();

        $this->assertSame(4, ConversationMessage::count());
    }

    public function test_a_refused_request_stays_closed_and_notifies_the_faithful(): void
    {
        $this->ecrire();

        $this->actingAs($this->cure)
            ->patch(route('admin.messagerie.decision', $this->fidele->id), ['decision' => 'refuser'])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('conversations', ['fidele_id' => $this->fidele->id, 'statut' => 'refusee']);
        $this->assertDatabaseHas('notifications_fidele', ['user_id' => $this->fidele->id, 'type' => 'message_cure_refus']);

        $this->ecrire('Je réessaie')->assertSessionHasErrors('corps');
        $this->actingAs($this->cure)->post(route('admin.messagerie.store', $this->fidele->id), ['corps' => 'Bonjour'])->assertSessionHasErrors('corps');
    }

    public function test_a_request_can_only_be_decided_once_and_only_by_the_parish_team(): void
    {
        $this->ecrire();
        $autreCure = User::factory()->admin()->create(['paroisse_id' => Paroisse::factory()->create()->id]);

        $this->actingAs($autreCure)
            ->patch(route('admin.messagerie.decision', $this->fidele->id), ['decision' => 'accepter'])
            ->assertNotFound();
        $this->assertSame('en_attente', Conversation::first()->statut);

        $this->actingAs($this->cure)->patch(route('admin.messagerie.decision', $this->fidele->id), ['decision' => 'accepter']);
        $this->actingAs($this->cure)->patch(route('admin.messagerie.decision', $this->fidele->id), ['decision' => 'refuser'])
            ->assertSessionHasErrors('decision');
        $this->assertSame('acceptee', Conversation::first()->statut);

        $this->actingAs($this->fidele)
            ->patch(route('admin.messagerie.decision', $this->fidele->id), ['decision' => 'accepter'])
            ->assertForbidden();
    }

    public function test_the_team_list_flags_pending_requests(): void
    {
        $this->ecrire();

        $this->actingAs($this->cure)->get(route('admin.messagerie.index'))
            ->assertInertia(fn (AssertableInertia $page) => $page->where('conversations.data.0.statut', 'en_attente'));

        $this->actingAs($this->cure)->get(route('admin.messagerie.show', $this->fidele->id))
            ->assertInertia(fn (AssertableInertia $page) => $page->where('statut', 'en_attente')->where('peut_ecrire', false));
    }

    public function test_write_to_the_cure_link_leads_straight_to_the_conversation(): void
    {
        $this->actingAs($this->fidele)->get(route('paroisse.message-cure.create', $this->paroisse))
            ->assertRedirect(route('compte.messages', ['paroisse' => $this->paroisse->slug]));

        $this->get(route('compte.messages', ['paroisse' => $this->paroisse->slug]))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('paroisse_active.slug', $this->paroisse->slug)
                ->where('statut', null)
                ->where('peut_ecrire', true));
    }
}
