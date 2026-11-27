<?php

namespace Tests\Feature;

use App\Jobs\SendNotificationPush;
use App\Jobs\SendUserPush;
use App\Models\Conversation;
use App\Models\ConversationMessage;
use App\Models\NotificationFidele;
use App\Models\Paroisse;
use App\Models\User;
use App\Support\PublicFormToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class MessagerieConversationTest extends TestCase
{
    use RefreshDatabase;

    private Paroisse $paroisse;

    private User $fidele;

    private User $cure;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Bus::fake([SendNotificationPush::class, SendUserPush::class]);

        $this->paroisse = Paroisse::factory()->create();
        $this->cure = User::factory()->admin()->create(['paroisse_id' => $this->paroisse->id]);
        $this->fidele = User::factory()->fidele()->create(['paroisse_suivie_id' => $this->paroisse->id]);
    }

    public function test_faithful_sends_text_and_the_team_is_notified_without_content(): void
    {
        $this->actingAs($this->fidele)
            ->post(route('compte.messages.store'), ['corps' => 'Bonjour père'])
            ->assertSessionHasNoErrors();

        $message = ConversationMessage::first();
        $this->assertSame('fidele', $message->sens);
        $this->assertSame('texte', $message->type);
        $this->assertSame($this->paroisse->id, $message->paroisse_id);
        Bus::assertDispatched(SendNotificationPush::class, fn ($job) => $job->paroisseId === $this->paroisse->id
            && ! str_contains($job->message, 'Bonjour père'));
    }

    public function test_message_needs_text_or_file(): void
    {
        $this->actingAs($this->fidele)
            ->post(route('compte.messages.store'), ['corps' => '  '])
            ->assertSessionHasErrors('corps');
    }

    public function test_voice_message_is_stored_as_audio_with_duration(): void
    {
        $vocal = UploadedFile::fake()->create('vocal-1.webm', 40, 'video/webm');

        $this->actingAs($this->fidele)
            ->post(route('compte.messages.store'), ['fichier' => $vocal, 'vocal' => true, 'duree' => 12])
            ->assertSessionHasNoErrors();

        $message = ConversationMessage::first();
        $this->assertSame('audio', $message->type);
        $this->assertSame('audio/webm', $message->fichier_mime);
        $this->assertSame(12, $message->duree);
        Storage::disk('local')->assertExists($message->fichier_chemin);
    }

    public function test_documents_images_and_videos_are_accepted_with_the_right_type(): void
    {
        $cas = [
            ['rapport.pdf', 'pdf'.'', 'document'],
            ['photo.jpg', 'jpg', 'image'],
            ['clip.mp4', 'mp4', 'video'],
            ['budget.xlsx', 'xlsx', 'document'],
            ['archive.zip', 'zip', 'document'],
        ];

        Conversation::create(['paroisse_id' => $this->paroisse->id, 'fidele_id' => $this->fidele->id, 'statut' => 'acceptee']);

        foreach ($cas as [$nom]) {
            $this->actingAs($this->fidele)
                ->post(route('compte.messages.store'), ['fichier' => UploadedFile::fake()->create($nom, 20), 'corps' => 'Voir'])
                ->assertSessionHasNoErrors();
        }

        $this->assertSame(
            ['document', 'image', 'video', 'document', 'document'],
            ConversationMessage::orderBy('id')->pluck('type')->all(),
        );
    }

    public function test_executable_and_active_files_are_refused(): void
    {
        foreach (['virus.php', 'script.js', 'page.html', 'logo.svg', 'setup.exe', 'double.php.jpg'] as $nom) {
            $this->actingAs($this->fidele)
                ->post(route('compte.messages.store'), ['fichier' => UploadedFile::fake()->create($nom, 5)])
                ->assertSessionHasErrors('fichier');
        }

        $this->assertSame(0, ConversationMessage::count());
    }

    public function test_oversized_file_is_refused(): void
    {
        config(['messagerie.taille_max_ko' => 100]);

        $this->actingAs($this->fidele)
            ->post(route('compte.messages.store'), ['fichier' => UploadedFile::fake()->create('gros.pdf', 500)])
            ->assertSessionHasErrors('fichier');
    }

    public function test_reply_quotes_a_message_of_the_same_conversation_only(): void
    {
        $original = ConversationMessage::factory()->create([
            'paroisse_id' => $this->paroisse->id, 'fidele_id' => $this->fidele->id, 'corps' => 'Question',
        ]);
        $autre = ConversationMessage::factory()->create(['corps' => 'Ailleurs']);

        $this->actingAs($this->cure)
            ->post(route('admin.messagerie.store', $this->fidele), ['corps' => 'Réponse', 'reponse_a_id' => $original->id])
            ->assertSessionHasNoErrors();
        $this->assertSame($original->id, ConversationMessage::where('sens', 'cure')->value('reponse_a_id'));

        $this->actingAs($this->cure)
            ->post(route('admin.messagerie.store', $this->fidele), ['corps' => 'Intrus', 'reponse_a_id' => $autre->id])
            ->assertSessionHasErrors('reponse_a_id');
    }

    public function test_curate_message_notifies_the_faithful_once_in_app_and_by_push(): void
    {
        ConversationMessage::factory()->create(['paroisse_id' => $this->paroisse->id, 'fidele_id' => $this->fidele->id]);

        foreach (['Un', 'Deux'] as $texte) {
            $this->actingAs($this->cure)->post(route('admin.messagerie.store', $this->fidele), ['corps' => $texte]);
        }

        $this->assertSame(1, NotificationFidele::withoutGlobalScopes()->where('user_id', $this->fidele->id)->count());
        Bus::assertDispatchedTimes(SendUserPush::class, 2);
    }

    public function test_opening_the_conversation_marks_messages_read_on_both_sides(): void
    {
        ConversationMessage::factory()->create(['paroisse_id' => $this->paroisse->id, 'fidele_id' => $this->fidele->id]);
        ConversationMessage::factory()->duCure()->create(['paroisse_id' => $this->paroisse->id, 'fidele_id' => $this->fidele->id]);

        $this->actingAs($this->fidele)->get(route('compte.messages'))
            ->assertInertia(fn (AssertableInertia $page) => $page->component('Fidele/Messages')->has('messages', 2));
        $this->assertNotNull(ConversationMessage::where('sens', 'cure')->first()->lu_le);
        $this->assertNull(ConversationMessage::where('sens', 'fidele')->first()->lu_le);

        $this->actingAs($this->cure)->get(route('admin.messagerie.show', $this->fidele))->assertOk();
        $this->assertNotNull(ConversationMessage::where('sens', 'fidele')->first()->lu_le);
    }

    public function test_team_of_another_parish_cannot_read_or_write(): void
    {
        ConversationMessage::factory()->create(['paroisse_id' => $this->paroisse->id, 'fidele_id' => $this->fidele->id]);
        $intrus = User::factory()->admin()->create(['paroisse_id' => Paroisse::factory()->create()->id]);

        $this->actingAs($intrus)->get(route('admin.messagerie.show', $this->fidele))->assertNotFound();
        $this->actingAs($intrus)->post(route('admin.messagerie.store', $this->fidele), ['corps' => 'x'])->assertNotFound();
        $this->actingAs($intrus)->get(route('admin.messagerie.index'))
            ->assertInertia(fn (AssertableInertia $page) => $page->has('conversations.data', 0));
    }

    public function test_conversation_list_shows_unread_counts_for_the_team(): void
    {
        ConversationMessage::factory()->count(2)->create(['paroisse_id' => $this->paroisse->id, 'fidele_id' => $this->fidele->id]);

        $this->actingAs($this->cure)->get(route('admin.messagerie.index'))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->has('conversations.data', 1)
                ->where('conversations.data.0.non_lus', 2)
                ->where('menu.messages_cure_nouveaux', 2));
    }

    public function test_attachment_is_private_to_the_two_sides_of_the_conversation(): void
    {
        $this->actingAs($this->fidele)
            ->post(route('compte.messages.store'), ['fichier' => UploadedFile::fake()->create('secret.pdf', 20)]);
        $message = ConversationMessage::first();

        $this->actingAs($this->fidele)->get(route('messagerie.fichier', $message))
            ->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->actingAs($this->cure)->get(route('messagerie.fichier', $message))->assertOk();

        $autreFidele = User::factory()->fidele()->create();
        $autreCure = User::factory()->admin()->create(['paroisse_id' => Paroisse::factory()->create()->id]);
        $this->actingAs($autreFidele)->get(route('messagerie.fichier', $message))->assertNotFound();
        $this->actingAs($autreCure)->get(route('messagerie.fichier', $message))->assertNotFound();
        auth()->logout();
        $this->get(route('messagerie.fichier', $message))->assertRedirect();
    }

    public function test_document_is_downloaded_not_displayed(): void
    {
        $this->actingAs($this->fidele)
            ->post(route('compte.messages.store'), ['fichier' => UploadedFile::fake()->create('notes.docx', 20)]);

        $reponse = $this->actingAs($this->fidele)->get(route('messagerie.fichier', ConversationMessage::first()))->assertOk();

        $this->assertStringContainsString('attachment', $reponse->headers->get('Content-Disposition'));
        $this->assertSame('application/octet-stream', $reponse->headers->get('Content-Type'));
    }

    public function test_author_can_delete_their_message_for_everyone_but_not_the_other_sides(): void
    {
        $this->actingAs($this->fidele)
            ->post(route('compte.messages.store'), ['corps' => 'Oups', 'fichier' => UploadedFile::fake()->create('a.pdf', 10)]);
        $message = ConversationMessage::first();
        $chemin = $message->fichier_chemin;

        $this->actingAs($this->cure)->delete(route('admin.messagerie.supprimer', $message))->assertForbidden();
        $this->actingAs($this->fidele)->delete(route('compte.messages.supprimer', $message))->assertRedirect();

        $message->refresh();
        $this->assertTrue($message->estSupprime());
        $this->assertNull($message->corps);
        Storage::disk('local')->assertMissing($chemin);
    }

    public function test_named_message_from_the_old_form_joins_the_conversation(): void
    {
        $this->actingAs($this->fidele)
            ->post(route('paroisse.message-cure.store', $this->paroisse), [
                'message' => 'Via ancien formulaire',
                'form_token' => PublicFormToken::issue(now()->subSeconds(5)),
            ])
            ->assertRedirect(route('compte.messages', ['paroisse' => $this->paroisse->slug]));

        $this->assertSame('Via ancien formulaire', ConversationMessage::first()->corps);
    }
}
