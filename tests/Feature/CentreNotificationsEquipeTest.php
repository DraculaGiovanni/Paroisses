<?php

namespace Tests\Feature;

use App\Models\Conversation;
use App\Models\ConversationMessage;
use App\Models\DemandeSacrement;
use App\Models\Don;
use App\Models\IntentionMesse;
use App\Models\Paroisse;
use App\Models\User;
use App\Support\IntentionCode;
use App\Support\Permission;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

/**
 * Le centre de notifications de l'équipe s'appuie sur ces compteurs : chacun doit être
 * exact et réservé à la personne qui a le droit d'agir.
 */
class CentreNotificationsEquipeTest extends TestCase
{
    use RefreshDatabase;

    private Paroisse $paroisse;

    private User $cure;

    protected function setUp(): void
    {
        parent::setUp();

        $this->paroisse = Paroisse::factory()->create();
        $this->cure = User::factory()->admin()->create(['paroisse_id' => $this->paroisse->id]);

        $fidele = User::factory()->fidele()->create();
        Conversation::create(['paroisse_id' => $this->paroisse->id, 'fidele_id' => $fidele->id, 'statut' => 'en_attente']);
        ConversationMessage::create([
            'paroisse_id' => $this->paroisse->id, 'fidele_id' => $fidele->id, 'auteur_id' => $fidele->id,
            'sens' => 'fidele', 'type' => 'texte', 'corps' => 'Bonjour',
        ]);

        IntentionMesse::create([
            'paroisse_id' => $this->paroisse->id, 'code_suivi' => IntentionCode::generate(), 'nom_demandeur' => 'Jean',
            'type' => 'defunt', 'intention' => 'Pour Marie', 'statut' => 'recue', 'montant' => 2000, 'paiement_statut' => 'preuve_envoyee',
        ]);
        Don::factory()->create(['paroisse_id' => $this->paroisse->id]);
        DemandeSacrement::factory()->count(2)->create(['paroisse_id' => $this->paroisse->id]);
    }

    public function test_the_cure_sees_every_pending_item_with_its_exact_count(): void
    {
        $this->actingAs($this->cure)->get(route('admin.dashboard'))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('menu.intentions_nouvelles', 1)
                ->where('menu.paiements_a_verifier', 1)
                ->where('menu.contacts_a_accepter', 1)
                ->where('menu.messages_cure_nouveaux', 1)
                ->where('menu.dons_a_verifier', 1)
                ->where('menu.sacrements_nouveaux', 2));
    }

    public function test_a_secretary_only_sees_what_her_permissions_allow(): void
    {
        $secretaire = User::factory()->create([
            'paroisse_id' => $this->paroisse->id,
            'permissions' => [Permission::SacrementsGerer->value],
        ]);

        $this->actingAs($secretaire)->get(route('admin.dashboard'))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('menu.sacrements_nouveaux', 2)
                ->where('menu.dons_a_verifier', 0)
                ->where('menu.paiements_a_verifier', 0)
                ->where('menu.contacts_a_accepter', 0)
                ->where('menu.intentions_nouvelles', 0));
    }

    public function test_counters_are_isolated_between_parishes(): void
    {
        $autre = User::factory()->admin()->create(['paroisse_id' => Paroisse::factory()->create()->id]);

        $this->actingAs($autre)->get(route('admin.dashboard'))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('menu.dons_a_verifier', 0)
                ->where('menu.sacrements_nouveaux', 0)
                ->where('menu.contacts_a_accepter', 0));
    }
}
