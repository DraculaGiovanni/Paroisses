<?php

namespace Tests\Feature;

use App\Models\Paroisse;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class AccueilTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_sees_only_a_discreet_team_login_link(): void
    {
        $this->get(route('welcome'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Welcome')
                ->where('acces_equipe', 'connexion')
                ->etc()
            );
    }

    public function test_admin_sees_the_administration_link_on_the_home_page(): void
    {
        $paroisse = Paroisse::factory()->create();

        $this->actingAsAdmin($paroisse)->get(route('welcome'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Welcome')
                ->where('acces_equipe', 'administration')
                ->etc()
            );
    }

    public function test_secretariat_sees_its_own_space_link(): void
    {
        $paroisse = Paroisse::factory()->create();

        $this->actingAsSecretariat($paroisse)->get(route('welcome'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Welcome')
                ->where('acces_equipe', 'equipe')
                ->etc()
            );
    }

    public function test_lay_faithful_sees_a_link_to_their_own_account(): void
    {
        $this->actingAs(User::factory()->fidele()->create())
            ->get(route('welcome'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Welcome')
                ->where('acces_equipe', 'fidele')
                ->etc()
            );

        $this->actingAs(User::factory()->fidele()->create())
            ->get(route('compte.edit'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page->component('Fidele/Compte'));
    }

    public function test_chosen_parish_color_is_visible_to_parishioners_and_admin(): void
    {
        $paroisse = Paroisse::factory()->create(['couleur_principale' => '#047857']);

        $propsPublic = $this->get(route('paroisse.show', $paroisse))->viewData('page')['props'];
        $this->assertSame('#047857', $propsPublic['paroisse']['couleur_principale']);

        $propsAdmin = $this->actingAsAdmin($paroisse)
            ->get(route('admin.paroisse.edit'))
            ->viewData('page')['props'];
        $this->assertSame('#047857', $propsAdmin['paroisse']['couleur_principale']);
    }

    public function test_home_page_shares_the_background_video_prop(): void
    {
        $props = $this->get(route('welcome'))->viewData('page')['props'];

        $this->assertArrayHasKey('accueil_video', $props);
        $this->assertTrue($props['accueil_video'] === null || str_starts_with($props['accueil_video'], '/image/'));
    }

    public function test_auth_pages_receive_the_discovered_carousel_images(): void
    {
        $props = $this->get(route('login'))->viewData('page')['props'];

        $this->assertNotEmpty($props['auth_images']);

        foreach ($props['auth_images'] as $url) {
            $this->assertStringStartsWith('/image/', $url);
        }
    }

    public function test_parish_choice_page_lists_public_parish_data(): void
    {
        Paroisse::factory()->create(['nom' => 'Saint-Marc', 'diocese' => 'Cotonou']);
        Paroisse::factory()->create(['nom' => 'Sainte-Anne']);

        $this->get(route('paroisses.choisir'))
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Public/ChoisirParoisse')
                ->has('paroisses', 2)
                ->where('paroisses.0.nom', 'Saint-Marc')
                ->where('paroisses.0.diocese', 'Cotonou')
                ->etc()
            );
    }
}
