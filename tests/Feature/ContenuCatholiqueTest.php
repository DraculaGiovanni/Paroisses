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

    public function test_content_update_is_validated(): void
    {
        $contenu = Contenu::where('slug', 'credo')->firstOrFail();

        $this->actingAs(User::factory()->superAdmin()->create())
            ->put(route('super.contenus.update', $contenu), ['titre' => '', 'corps' => ''])
            ->assertSessionHasErrors(['titre', 'corps']);
    }
}
