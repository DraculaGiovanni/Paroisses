<?php

namespace Tests\Feature;

use App\Models\Contenu;
use App\Models\Paroisse;
use App\Models\User;
use App\Support\Chapelet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class ContenuCatholiqueTest extends TestCase
{
    use RefreshDatabase;

    public function test_default_content_is_seeded_by_the_migration(): void
    {
        $this->assertSame(6, Contenu::where('categorie', 'priere')->count());
        $this->assertSame(4, Contenu::where('categorie', 'chapelet')->count());
        $this->assertSame(4, Contenu::where('categorie', 'page')->count());
    }

    public function test_public_pages_render_without_authentication(): void
    {
        $paroisse = Paroisse::factory()->create();

        $this->get(route('paroisse.prieres', $paroisse))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page->component('Public/Contenu/Prieres')->has('prieres', 6));

        $this->get(route('paroisse.chapelet', $paroisse))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page->component('Public/Contenu/Chapelet')->has('mysteres', 4));

        $this->get(route('paroisse.decouvrir', [$paroisse, 'sept-sacrements']))->assertOk();
        $this->get(route('paroisse.decouvrir', [$paroisse, 'inconnue']))->assertNotFound();
        $this->get(route('paroisse.decouvrir', [$paroisse, 'notre-pere']))->assertNotFound();
    }

    public function test_rosary_mysteries_follow_the_day_of_the_week(): void
    {
        $attendus = [
            '2026-11-23' => 'mysteres-joyeux',
            '2026-11-24' => 'mysteres-douloureux',
            '2026-11-25' => 'mysteres-glorieux',
            '2026-11-26' => 'mysteres-lumineux',
            '2026-11-27' => 'mysteres-douloureux',
            '2026-11-28' => 'mysteres-joyeux',
            '2026-11-29' => 'mysteres-glorieux',
        ];

        foreach ($attendus as $date => $slug) {
            $this->assertSame($slug, Chapelet::slugDuJour(Carbon::parse($date)));
        }
    }

    public function test_only_super_admin_can_edit_content(): void
    {
        $contenu = Contenu::where('slug', 'credo')->firstOrFail();
        $payload = ['titre' => 'Credo modifié', 'corps' => 'Texte révisé'];

        $this->actingAs(User::factory()->admin()->create(['paroisse_id' => Paroisse::factory()->create()->id]))
            ->put(route('super.contenus.update', $contenu), $payload)
            ->assertForbidden();

        $this->actingAs(User::factory()->superAdmin()->create())
            ->put(route('super.contenus.update', $contenu), $payload)
            ->assertRedirect();

        $this->assertSame('Texte révisé', $contenu->fresh()->corps);
    }

    public function test_super_admin_can_create_a_prayer_and_it_appears_publicly(): void
    {
        $paroisse = Paroisse::factory()->create();

        $this->actingAs(User::factory()->superAdmin()->create())
            ->post(route('super.contenus.store'), ['categorie' => 'priere', 'titre' => 'Ange de Dieu', 'corps' => 'Ange de Dieu, mon gardien.'])
            ->assertRedirect();

        $this->assertDatabaseHas('contenus', ['categorie' => 'priere', 'slug' => 'ange-de-dieu', 'ordre' => 6]);

        $this->get(route('paroisse.prieres', $paroisse))
            ->assertInertia(fn (AssertableInertia $page) => $page->has('prieres', 7));
    }

    public function test_created_content_gets_a_unique_slug(): void
    {
        $super = User::factory()->superAdmin()->create();
        $payload = ['categorie' => 'page', 'titre' => 'Mon guide', 'corps' => 'Texte'];

        $this->actingAs($super)->post(route('super.contenus.store'), $payload);
        $this->actingAs($super)->post(route('super.contenus.store'), $payload);

        $this->assertDatabaseHas('contenus', ['slug' => 'mon-guide']);
        $this->assertDatabaseHas('contenus', ['slug' => 'mon-guide-2']);
    }

    public function test_content_creation_is_restricted_and_validated(): void
    {
        $payload = ['categorie' => 'priere', 'titre' => 'Nouvelle', 'corps' => 'Texte'];

        $this->actingAs(User::factory()->admin()->create(['paroisse_id' => Paroisse::factory()->create()->id]))
            ->post(route('super.contenus.store'), $payload)
            ->assertForbidden();

        $this->actingAs(User::factory()->superAdmin()->create())
            ->post(route('super.contenus.store'), ['categorie' => 'chapelet', 'titre' => '', 'corps' => ''])
            ->assertSessionHasErrors(['categorie', 'titre', 'corps']);

        $this->assertDatabaseMissing('contenus', ['titre' => 'Nouvelle']);
    }

    public function test_super_admin_can_delete_custom_content_but_not_protected_content(): void
    {
        $super = User::factory()->superAdmin()->create();
        $perso = Contenu::create(['categorie' => 'priere', 'slug' => 'perso', 'titre' => 'Perso', 'corps' => 'Texte', 'ordre' => 9]);

        $this->actingAs($super)->delete(route('super.contenus.destroy', $perso))->assertRedirect();
        $this->assertDatabaseMissing('contenus', ['slug' => 'perso']);

        $credo = Contenu::where('slug', 'credo')->firstOrFail();
        $mystere = Contenu::where('categorie', 'chapelet')->firstOrFail();

        $this->actingAs($super)->delete(route('super.contenus.destroy', $credo))->assertSessionHasErrors('contenu');
        $this->actingAs($super)->delete(route('super.contenus.destroy', $mystere))->assertSessionHasErrors('contenu');
        $this->assertDatabaseHas('contenus', ['slug' => 'credo']);
    }

    public function test_only_super_admin_can_delete_content(): void
    {
        $perso = Contenu::create(['categorie' => 'priere', 'slug' => 'perso', 'titre' => 'Perso', 'corps' => 'Texte', 'ordre' => 9]);

        $this->actingAs(User::factory()->admin()->create(['paroisse_id' => Paroisse::factory()->create()->id]))
            ->delete(route('super.contenus.destroy', $perso))
            ->assertForbidden();

        $this->assertDatabaseHas('contenus', ['slug' => 'perso']);
    }

    public function test_content_update_is_validated(): void
    {
        $contenu = Contenu::where('slug', 'credo')->firstOrFail();

        $this->actingAs(User::factory()->superAdmin()->create())
            ->put(route('super.contenus.update', $contenu), ['titre' => '', 'corps' => ''])
            ->assertSessionHasErrors(['titre', 'corps']);
    }
}
