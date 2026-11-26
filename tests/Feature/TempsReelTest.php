<?php

namespace Tests\Feature;

use App\Events\IntentionMesseCree;
use App\Events\MessageCureEnvoye;
use App\Events\RendezVousCree;
use App\Events\RendezVousValide;
use App\Models\Creneau;
use App\Models\Paroisse;
use App\Models\RendezVous;
use App\Models\User;
use App\Support\BroadcastConfig;
use App\Support\PublicFormToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Event;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Tests\TestCase;

class TempsReelTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-11-26 08:00:00', 'Africa/Porto-Novo'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_default_driver_needs_no_external_service(): void
    {
        config()->set('broadcasting.default', 'log');

        $configuration = BroadcastConfig::client();

        $this->assertFalse($configuration['enabled']);
        $this->assertSame('log', $configuration['driver']);
        $this->assertNull($configuration['key']);
    }

    public function test_pusher_and_reverb_share_the_same_abstract_driver(): void
    {
        config()->set('broadcasting.default', 'pusher');
        config()->set('broadcasting.connections.pusher.key', 'cle-publique');
        config()->set('broadcasting.connections.pusher.options.cluster', 'eu');

        $pusher = BroadcastConfig::client();
        $this->assertTrue($pusher['enabled']);
        $this->assertSame('cle-publique', $pusher['key']);
        $this->assertSame('eu', $pusher['cluster']);

        config()->set('broadcasting.default', 'reverb');
        config()->set('broadcasting.connections.reverb.key', 'cle-reverb');
        config()->set('broadcasting.connections.reverb.options.host', 'reverb.local');

        $reverb = BroadcastConfig::client();
        $this->assertTrue($reverb['enabled']);
        $this->assertSame('cle-reverb', $reverb['key']);
        $this->assertSame('reverb.local', $reverb['host']);
    }

    public function test_user_and_parish_channels_are_authorized_by_policies(): void
    {
        // Les drivers log/null court-circuitent l'autorisation : on teste avec Pusher.
        config()->set('broadcasting.default', 'pusher');
        config()->set('broadcasting.connections.pusher.key', 'cle-publique');
        config()->set('broadcasting.connections.pusher.secret', 'secret-de-test');
        config()->set('broadcasting.connections.pusher.app_id', '1');
        // Les canaux ont été enregistrés au démarrage sur le driver par défaut
        // (`null` en tests) : on les réenregistre sur le driver Pusher.
        Broadcast::forgetDrivers();
        require base_path('routes/channels.php');

        $paroisse = Paroisse::factory()->create();
        $admin = User::factory()->admin()->create(['paroisse_id' => $paroisse->id]);
        $autreParoisse = Paroisse::factory()->create();
        $autreAdmin = User::factory()->admin()->create(['paroisse_id' => $autreParoisse->id]);
        $fidele = User::factory()->fidele()->create();

        $this->assertTrue($this->canalAutorise($fidele, 'private-user.'.$fidele->id));
        $this->assertFalse($this->canalAutorise($fidele, 'private-user.'.$admin->id));
        $this->assertTrue($this->canalAutorise($admin, 'private-paroisse.'.$paroisse->id));
        $this->assertFalse($this->canalAutorise($admin, 'private-paroisse.'.$autreParoisse->id));
        $this->assertFalse($this->canalAutorise($fidele, 'private-paroisse.'.$paroisse->id));
        $this->assertTrue($this->canalAutorise($autreAdmin, 'private-paroisse.'.$autreParoisse->id));
    }

    public function test_broadcast_events_use_private_channels_without_personal_content(): void
    {
        $paroisse = Paroisse::factory()->create();
        $fidele = User::factory()->fidele()->create(['name' => 'Marie Secret']);
        $creneau = Creneau::factory()->create(['paroisse_id' => $paroisse->id]);
        $rdv = RendezVous::factory()->create([
            'paroisse_id' => $paroisse->id,
            'creneau_id' => $creneau->id,
            'user_id' => $fidele->id,
            'motif' => 'Motif très personnel',
        ]);

        $evenement = new RendezVousValide($rdv, [], 1);
        $canaux = array_map(static fn ($canal): string => $canal->name, $evenement->broadcastOn());

        $this->assertContains('private-user.'.$fidele->id, $canaux);
        $this->assertContains('private-paroisse.'.$paroisse->id, $canaux);

        $charge = json_encode($evenement->broadcastWith());
        $this->assertStringNotContainsString('Marie Secret', $charge);
        $this->assertStringNotContainsString('Motif très personnel', $charge);
    }

    public function test_creation_events_are_dispatched_for_public_requests(): void
    {
        Event::fake([
            RendezVousCree::class,
            IntentionMesseCree::class,
            MessageCureEnvoye::class,
        ]);

        $paroisse = Paroisse::factory()->create();
        $fidele = User::factory()->fidele()->create();
        $creneau = Creneau::factory()->create([
            'paroisse_id' => $paroisse->id,
            'jour_semaine' => 5,
        ]);

        $this->actingAs($fidele)->post(route('paroisse.rendezvous.store', $paroisse), [
            'creneau_id' => $creneau->id,
            'date_rdv' => Carbon::tomorrow('Africa/Porto-Novo')->toDateString(),
            'motif' => null,
            'form_token' => PublicFormToken::issue(Carbon::now()->subSeconds(5)),
        ])->assertRedirect();

        $this->actingAs($fidele)->post(route('paroisse.message-cure.store', $paroisse), [
            'message' => 'Un message privé',
            'anonyme' => true,
            'form_token' => PublicFormToken::issue(Carbon::now()->subSeconds(5)),
        ])->assertRedirect();

        $this->actingAs($fidele)->post(route('paroisse.intentions.store', $paroisse), [
            'nom_demandeur' => 'Jean',
            'type' => 'defunt',
            'intention' => 'Une intention',
            'date_souhaitee' => Carbon::today('Africa/Porto-Novo')->toDateString(),
            'form_token' => PublicFormToken::issue(Carbon::now()->subSeconds(5)),
        ])->assertRedirect();

        Event::assertDispatched(RendezVousCree::class);
        Event::assertDispatched(MessageCureEnvoye::class);
        Event::assertDispatched(IntentionMesseCree::class);
    }

    private function canalAutorise(User $user, string $canal): bool
    {
        $requete = Request::create('/broadcasting/auth', 'POST', [
            'channel_name' => $canal,
            'socket_id' => '1234.5678',
        ]);
        $requete->setUserResolver(static fn (): User => $user);

        try {
            Broadcast::auth($requete);

            return true;
        } catch (AccessDeniedHttpException) {
            return false;
        }
    }
}
