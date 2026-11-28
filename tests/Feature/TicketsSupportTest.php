<?php

namespace Tests\Feature;

use App\Models\JournalAuditSupport;
use App\Models\Paroisse;
use App\Models\TicketMessage;
use App\Models\TicketSupport;
use App\Models\User;
use App\Support\PreuvePaiement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class TicketsSupportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake(PreuvePaiement::DISQUE);
    }

    /** @return array<string, mixed> */
    private function donnees(array $surcharge = []): array
    {
        return array_merge([
            'categorie' => 'bug',
            'priorite' => 'normale',
            'sujet' => 'Je ne vois plus mes rendez-vous',
            'description' => 'La liste reste vide depuis ce matin.',
            'depuis' => '/admin/rendezvous',
        ], $surcharge);
    }

    public function test_un_fidele_ouvre_un_ticket_avec_son_contexte_et_une_capture(): void
    {
        $fidele = User::factory()->fidele()->create();

        $this->actingAs($fidele)
            ->withHeader('User-Agent', 'Mozilla/5.0 (Linux; Android 13) Chrome/120.0 Mobile Safari/537.36')
            ->post(route('aide.tickets.store'), $this->donnees(['captures' => [UploadedFile::fake()->image('ecran.png')]]))
            ->assertSessionHasNoErrors();

        $ticket = TicketSupport::query()->firstOrFail();
        $this->assertSame($fidele->id, $ticket->user_id);
        $this->assertSame('ouvert', $ticket->statut);
        $this->assertMatchesRegularExpression('/^TS-[A-Z0-9]{6}$/', $ticket->reference);
        $this->assertSame('/admin/rendezvous', $ticket->contexte['page']);
        $this->assertSame('fidele', $ticket->contexte['role']);
        $this->assertSame('mobile', $ticket->contexte['appareil']);
        $this->assertStringContainsString('Android', $ticket->contexte['navigateur']);
        $this->assertSame(1, $ticket->piecesJointes()->count());
        Storage::disk(PreuvePaiement::DISQUE)->assertExists($ticket->piecesJointes()->first()->chemin);
    }

    public function test_la_page_d_origine_externe_est_ignoree(): void
    {
        $this->actingAs(User::factory()->fidele()->create())
            ->post(route('aide.tickets.store'), $this->donnees(['depuis' => 'https://pirate.example/x']))
            ->assertSessionHasNoErrors();

        $this->assertNull(TicketSupport::query()->firstOrFail()->contexte['page']);
    }

    public function test_les_champs_obligatoires_et_les_captures_sont_controles(): void
    {
        $this->actingAs(User::factory()->fidele()->create())
            ->post(route('aide.tickets.store'), ['categorie' => 'inconnue', 'sujet' => '', 'description' => 'court'])
            ->assertSessionHasErrors(['categorie', 'priorite', 'sujet', 'description']);

        $this->actingAs(User::factory()->fidele()->create())
            ->post(route('aide.tickets.store'), $this->donnees(['captures' => [
                UploadedFile::fake()->create('virus.exe', 10),
                UploadedFile::fake()->image('a.png'), UploadedFile::fake()->image('b.png'), UploadedFile::fake()->image('c.png'),
            ]]))
            ->assertSessionHasErrors('captures');

        $this->assertSame(0, TicketSupport::query()->count());
    }

    public function test_le_secretariat_est_rattache_a_sa_paroisse_et_le_support_ne_peut_pas_ouvrir_de_ticket(): void
    {
        $paroisse = Paroisse::factory()->create();

        $this->actingAsSecretariat($paroisse)->post(route('aide.tickets.store'), $this->donnees())->assertSessionHasNoErrors();
        $this->assertSame($paroisse->id, TicketSupport::query()->firstOrFail()->paroisse_id);

        $this->actingAsSupport()->post(route('aide.tickets.store'), $this->donnees())->assertForbidden();
    }

    public function test_un_demandeur_ne_voit_que_ses_tickets(): void
    {
        $proprietaire = User::factory()->fidele()->create();
        $autre = User::factory()->fidele()->create();
        $ticket = TicketSupport::factory()->create(['user_id' => $proprietaire->id]);
        TicketSupport::factory()->create(['user_id' => $autre->id]);

        $this->actingAs($proprietaire)->get(route('aide.tickets.index'))
            ->assertInertia(fn (AssertableInertia $page) => $page->has('tickets.data', 1));
        $this->actingAs($autre)->get(route('aide.tickets.show', $ticket))->assertForbidden();
        $this->actingAs($autre)->post(route('aide.tickets.repondre', $ticket), ['message' => 'Intrus'])->assertForbidden();
    }

    public function test_les_notes_internes_restent_invisibles_pour_le_demandeur(): void
    {
        $fidele = User::factory()->fidele()->create();
        $ticket = TicketSupport::factory()->create(['user_id' => $fidele->id]);
        TicketMessage::query()->create(['ticket_id' => $ticket->id, 'auteur' => 'support', 'interne' => true, 'message' => 'Note secrète']);
        TicketMessage::query()->create(['ticket_id' => $ticket->id, 'auteur' => 'support', 'interne' => false, 'message' => 'Réponse publique']);

        $this->actingAs($fidele)->get(route('aide.tickets.show', $ticket))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->has('messages', 1)
                ->where('messages.0.message', 'Réponse publique'));
    }

    public function test_le_support_repond_change_le_statut_et_tout_est_journalise(): void
    {
        $fidele = User::factory()->fidele()->create();
        $ticket = TicketSupport::factory()->create(['user_id' => $fidele->id]);

        $this->actingAsSupport()
            ->post(route('support.tickets.repondre', $ticket), ['message' => 'Bonjour, voici la solution.'])
            ->assertSessionHasNoErrors();

        $ticket->refresh();
        $this->assertSame('en_cours', $ticket->statut);
        $this->assertTrue($ticket->reponse_non_lue);
        $this->assertTrue(JournalAuditSupport::query()->where('action', 'ticket.reponse')->where('cible_id', $ticket->id)->exists());

        // Le demandeur voit le compteur, puis l'ouverture du ticket le remet à zéro.
        $this->actingAs($fidele)->get(route('aide.tickets.index'))
            ->assertInertia(fn (AssertableInertia $page) => $page->where('menu.tickets_a_voir', 1));
        $this->actingAs($fidele)->get(route('aide.tickets.show', $ticket))->assertOk();
        $this->assertFalse($ticket->fresh()->reponse_non_lue);

        $this->actingAsSupport()
            ->patch(route('support.tickets.update', $ticket), ['statut' => 'resolu', 'priorite' => 'haute', 'prendre' => true])
            ->assertSessionHasNoErrors();

        $ticket->refresh();
        $this->assertSame('resolu', $ticket->statut);
        $this->assertNotNull($ticket->resolu_le);
        $this->assertNotNull($ticket->assigne_a);
        $this->assertTrue(JournalAuditSupport::query()->where('action', 'ticket.modifie')->exists());
    }

    public function test_le_demandeur_peut_relancer_puis_fermer_mais_pas_ecrire_sur_un_ticket_ferme(): void
    {
        $fidele = User::factory()->fidele()->create();
        $ticket = TicketSupport::factory()->create(['user_id' => $fidele->id, 'statut' => 'resolu']);

        $this->actingAs($fidele)->post(route('aide.tickets.repondre', $ticket), ['message' => 'Ça ne marche toujours pas.'])->assertSessionHasNoErrors();
        $this->assertSame('ouvert', $ticket->fresh()->statut);

        $this->actingAs($fidele)->patch(route('aide.tickets.fermer', $ticket))->assertSessionHasNoErrors();
        $this->assertSame('ferme', $ticket->fresh()->statut);

        $this->actingAs($fidele)->post(route('aide.tickets.repondre', $ticket), ['message' => 'Encore une chose.'])->assertForbidden();
    }

    public function test_seul_le_support_accede_a_la_console(): void
    {
        $ticket = TicketSupport::factory()->create();
        $fidele = User::factory()->fidele()->create();
        $admin = User::factory()->admin()->create(['paroisse_id' => Paroisse::factory()->create()->id]);
        $super = User::factory()->superAdmin()->create();

        foreach ([$fidele, $admin, $super] as $utilisateur) {
            $this->actingAs($utilisateur)->get(route('support.tickets.index'))->assertNotFound();
            $this->actingAs($utilisateur)->post(route('support.tickets.repondre', $ticket), ['message' => 'Hop'])->assertNotFound();
        }

        $this->actingAsSupport()->get(route('support.tickets.index'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page->component('Support/Tickets/Index')->has('tickets.data', 1));
        $this->actingAsSupport()->get(route('support.tickets.show', $ticket))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page->component('Support/Tickets/Show'));
    }

    public function test_les_captures_ne_sont_lisibles_que_par_le_demandeur_et_le_support(): void
    {
        $fidele = User::factory()->fidele()->create();
        $this->actingAs($fidele)->post(route('aide.tickets.store'), $this->donnees(['captures' => [UploadedFile::fake()->image('ecran.png')]]));

        $ticket = TicketSupport::query()->firstOrFail();
        $piece = $ticket->piecesJointes()->firstOrFail();

        $this->actingAs($fidele)->get(route('aide.tickets.piece', [$ticket, $piece]))->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->actingAs(User::factory()->fidele()->create())->get(route('aide.tickets.piece', [$ticket, $piece]))->assertForbidden();
        $this->actingAsSupport()->get(route('support.tickets.piece', [$ticket, $piece]))->assertOk();
    }

    public function test_les_invites_sont_renvoyes_vers_la_connexion(): void
    {
        $this->get(route('aide.tickets.create'))->assertRedirect(route('login'));
        $this->post(route('aide.tickets.store'), $this->donnees())->assertRedirect(route('login'));
    }
}
