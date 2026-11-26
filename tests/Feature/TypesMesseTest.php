<?php

namespace Tests\Feature;

use App\Models\Horaire;
use App\Models\IntentionMesse;
use App\Models\Paroisse;
use App\Models\TypeMesse;
use App\Models\User;
use App\Support\Permission;
use App\Support\PublicFormToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class TypesMesseTest extends TestCase
{
    use RefreshDatabase;

    protected Paroisse $paroisse;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-11-26 08:00:00', 'Africa/Porto-Novo'));

        $this->paroisse = Paroisse::factory()->create();
        $this->admin = User::factory()->admin()->create(['paroisse_id' => $this->paroisse->id]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_admin_creates_modifies_and_deactivates_a_custom_mass_type(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.types-messe.store'), [
                'nom' => 'Messe de guérison',
                'description' => 'Pour les malades',
                'offrande' => '25.50',
                'actif' => true,
            ])->assertRedirect();

        $type = TypeMesse::firstOrFail();
        $this->assertSame($this->paroisse->id, $type->paroisse_id);
        $this->assertSame('25.50', $type->offrande);
        $this->assertTrue($type->actif);

        $this->assertDatabaseHas('activites', [
            'action' => 'type.messe.cree',
            'cible_id' => $type->id,
        ]);

        $this->actingAs($this->admin)
            ->put(route('admin.types-messe.update', $type), [
                'nom' => 'Messe de guérison',
                'description' => 'Pour les malades et leur famille',
                'offrande' => '30',
                'actif' => false,
            ])->assertRedirect();

        $this->assertFalse($type->fresh()->actif);

        $this->actingAs($this->admin)
            ->get(route('admin.types-messe.index'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Admin/TypesMesse/Index')
                ->has('types', 1)
            );

        $this->actingAs($this->admin)
            ->delete(route('admin.types-messe.destroy', $type))
            ->assertRedirect();

        $this->assertDatabaseMissing('types_messe', ['id' => $type->id]);
    }

    public function test_custom_types_are_isolated_and_secretariat_is_denied_by_default(): void
    {
        $autreParoisse = Paroisse::factory()->create();
        $typeB = TypeMesse::factory()->create(['paroisse_id' => $autreParoisse->id]);
        $secretariat = User::factory()->create([
            'paroisse_id' => $this->paroisse->id,
            'permissions' => Permission::defaultForSecretariat(),
        ]);

        $this->actingAs($this->admin)
            ->get(route('admin.types-messe.index'))
            ->assertInertia(fn (AssertableInertia $page) => $page->has('types', 0));

        $this->put(route('admin.types-messe.update', $typeB), [
            'nom' => $typeB->nom,
            'actif' => true,
        ])->assertNotFound();

        $this->actingAs($secretariat)
            ->get(route('admin.types-messe.index'))
            ->assertForbidden();
    }

    public function test_public_intention_form_uses_only_active_custom_types(): void
    {
        $actif = TypeMesse::factory()->create(['paroisse_id' => $this->paroisse->id, 'nom' => 'Messe de guérison']);
        TypeMesse::factory()->inactif()->create(['paroisse_id' => $this->paroisse->id, 'nom' => 'Type masqué']);

        $props = $this->get(route('paroisse.intentions.nouvelle', $this->paroisse))
            ->viewData('page')['props'];

        $this->assertArrayHasKey('defunt', $props['types']);
        $this->assertSame('Messe de guérison', $props['types'][$actif->id]);
        $this->assertNotContains('Type masqué', $props['types']);

        $this->post(route('paroisse.intentions.store', $this->paroisse), $this->intentionPayload([
            'type' => (string) $actif->id,
        ]))->assertRedirect(route('paroisse.intentions.confirmation', $this->paroisse));

        $intention = IntentionMesse::firstOrFail();
        $this->assertSame((string) $actif->id, $intention->type);
        $this->assertSame('Messe de guérison', $intention->typeLabel());
    }

    public function test_inactive_custom_type_is_rejected_on_public_form(): void
    {
        $inactif = TypeMesse::factory()->inactif()->create(['paroisse_id' => $this->paroisse->id]);

        $this->post(route('paroisse.intentions.store', $this->paroisse), $this->intentionPayload([
            'type' => (string) $inactif->id,
        ]))->assertSessionHasErrors('type');
    }

    public function test_custom_type_is_available_in_horaires_and_exports(): void
    {
        $type = TypeMesse::factory()->create(['paroisse_id' => $this->paroisse->id, 'nom' => 'Messe de guérison']);

        $props = $this->actingAs($this->admin)
            ->get(route('admin.horaires.index'))
            ->viewData('page')['props'];
        $this->assertSame('Messe de guérison', $props['types'][$type->id]);

        $this->actingAs($this->admin)
            ->post(route('admin.horaires.store'), [
                'type' => (string) $type->id,
                'jour_semaine' => 5,
                'heure' => '09:00',
                'actif' => true,
            ])->assertRedirect();

        $horaire = Horaire::firstOrFail();
        $this->assertSame('Messe de guérison', $horaire->typeLabel());

        IntentionMesse::create([
            'paroisse_id' => $this->paroisse->id,
            'code_suivi' => 'CODE123456',
            'nom_demandeur' => 'Marie',
            'type' => (string) $type->id,
            'intention' => 'Pour la guérison',
            'statut' => 'recue',
        ]);

        $this->actingAs($this->admin)
            ->get(route('admin.intentions.export', [
                'format' => 'pdf',
                'type' => (string) $type->id,
            ]))->assertOk();
    }

    /** @param array<string, mixed> $overrides */
    private function intentionPayload(array $overrides = []): array
    {
        return array_merge([
            'nom_demandeur' => 'Jean Dupont',
            'telephone' => null,
            'type' => 'defunt',
            'intention' => 'Une intention',
            'date_souhaitee' => Carbon::today('Africa/Porto-Novo')->toDateString(),
            'reference_colis' => '',
            'form_token' => PublicFormToken::issue(Carbon::now()->subSeconds(5)),
        ], $overrides);
    }
}
