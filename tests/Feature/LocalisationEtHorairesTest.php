<?php

namespace Tests\Feature;

use App\Models\Horaire;
use App\Models\Paroisse;
use App\Models\User;
use App\Support\Localisation;
use App\Support\PlusCode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use Tests\TestCase;

class LocalisationEtHorairesTest extends TestCase
{
    use RefreshDatabase;

    public function test_full_plus_code_is_decoded(): void
    {
        $point = PlusCode::decoder('8FVC9G8F+6W');

        $this->assertEqualsWithDelta(47.36556, $point['latitude'], 0.0001);
        $this->assertEqualsWithDelta(8.52481, $point['longitude'], 0.0001);
    }

    public function test_short_plus_code_is_resolved_from_the_city(): void
    {
        $resultat = Localisation::analyser('9C8H+G7J, Rue 203, Cotonou');

        $this->assertEqualsWithDelta(6.3663, $resultat['latitude'], 0.001);
        $this->assertEqualsWithDelta(2.4281, $resultat['longitude'], 0.001);
        $this->assertSame('Cotonou', $resultat['ville']);
        $this->assertSame('Rue 203', $resultat['adresse']);
    }

    public function test_google_maps_format_with_country_is_accepted(): void
    {
        $resultat = Localisation::analyser('9C8H+G7J Cotonou, Bénin');

        $this->assertSame('Cotonou', $resultat['ville']);
        $this->assertNull($resultat['adresse']);
    }

    public function test_invalid_locations_are_rejected(): void
    {
        Http::fake(fn () => Http::response([], 500));

        foreach (['Rue 203, Cotonou', '9C8H+G7J', '9C8H+G7J, Rue 1, Villeinconnue'] as $texte) {
            try {
                Localisation::analyser($texte);
                $this->fail("« {$texte} » aurait dû être refusé.");
            } catch (InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_super_admin_creates_a_parish_from_a_plus_code(): void
    {
        $this->actingAs(User::factory()->superAdmin()->create())
            ->post(route('super.paroisses.store'), [
                'nom' => 'Saint Pierre Tokan',
                'localisation' => '9C8H+G7J, Rue 203, Cotonou',
                'admin_name' => 'Père Pierre',
                'admin_email' => 'pierre@example.com',
                'admin_password' => 'motdepasse1',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('super.paroisses.index'));

        $paroisse = Paroisse::where('slug', 'saint-pierre-tokan')->firstOrFail();
        $this->assertEqualsWithDelta(6.3663, $paroisse->latitude, 0.001);
        $this->assertSame('Cotonou', $paroisse->ville);
        $this->assertSame('Rue 203', $paroisse->adresse);
    }

    public function test_invalid_location_blocks_parish_creation(): void
    {
        $this->actingAs(User::factory()->superAdmin()->create())
            ->post(route('super.paroisses.store'), [
                'nom' => 'Paroisse X',
                'localisation' => 'pas un code',
                'admin_name' => 'Père X',
                'admin_email' => 'x@example.com',
                'admin_password' => 'motdepasse1',
            ])
            ->assertSessionHasErrors('localisation');

        $this->assertDatabaseMissing('paroisses', ['nom' => 'Paroisse X']);
    }

    public function test_parish_admin_can_update_location_from_a_plus_code(): void
    {
        $paroisse = Paroisse::factory()->create();
        $cure = User::factory()->admin()->create(['paroisse_id' => $paroisse->id]);

        $this->actingAs($cure)
            ->put(route('admin.paroisse.update'), ['nom' => $paroisse->nom, 'localisation' => '9C8H+G7J, Rue 203, Cotonou'])
            ->assertSessionHasNoErrors();

        $paroisse->refresh();
        $this->assertSame('Cotonou', $paroisse->ville);
        $this->assertEqualsWithDelta(2.4281, $paroisse->longitude, 0.001);
    }

    public function test_a_weekday_mass_is_created_on_several_days_at_once(): void
    {
        $paroisse = Paroisse::factory()->create();
        $cure = User::factory()->admin()->create(['paroisse_id' => $paroisse->id]);

        $this->actingAs($cure)
            ->post(route('admin.horaires.store'), ['type' => 'messe', 'jours' => [1, 2, 3, 4, 5], 'heure' => '06:30'])
            ->assertSessionHasNoErrors();

        $this->assertSame(5, Horaire::where('paroisse_id', $paroisse->id)->where('type', 'messe')->count());

        $this->actingAs($cure)
            ->post(route('admin.horaires.store'), ['type' => 'messe', 'jours' => [4, 5, 6], 'heure' => '06:30'])
            ->assertSessionHasNoErrors();

        $this->assertSame(6, Horaire::where('paroisse_id', $paroisse->id)->count());
    }

    public function test_single_day_creation_still_works_and_a_day_is_required(): void
    {
        $paroisse = Paroisse::factory()->create();
        $cure = User::factory()->admin()->create(['paroisse_id' => $paroisse->id]);

        $this->actingAs($cure)
            ->post(route('admin.horaires.store'), ['type' => 'messe', 'jour_semaine' => 7, 'heure' => '10:00'])
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('horaires', ['paroisse_id' => $paroisse->id, 'jour_semaine' => 7]);

        $this->actingAs($cure)
            ->post(route('admin.horaires.store'), ['type' => 'messe', 'jours' => [], 'heure' => '10:00'])
            ->assertSessionHasErrors();
    }

    public function test_language_is_saved_and_exposed_on_the_public_page(): void
    {
        $paroisse = Paroisse::factory()->create();
        $cure = User::factory()->admin()->create(['paroisse_id' => $paroisse->id]);

        $this->actingAs($cure)
            ->post(route('admin.horaires.store'), ['type' => 'messe', 'jours' => [1, 2], 'heure' => '08:00', 'langue' => 'Fongbé', 'lieu' => 'Grande Chapelle'])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('horaires', ['paroisse_id' => $paroisse->id, 'langue' => 'Fongbé']);

        auth()->logout();
        $this->get(route('paroisse.show', $paroisse))
            ->assertInertia(fn ($page) => $page->where('horaires.0.langue', 'Fongbé'));
    }

    public function test_dashboard_exposes_located_parishes_for_the_map(): void
    {
        $avecPosition = Paroisse::factory()->create(['latitude' => 6.37, 'longitude' => 2.39]);
        Paroisse::factory()->create(['latitude' => null, 'longitude' => null]);
        $cure = User::factory()->admin()->create(['paroisse_id' => $avecPosition->id]);

        $this->actingAs($cure)->get(route('admin.dashboard'))
            ->assertInertia(fn ($page) => $page
                ->has('carte_paroisses', 1)
                ->where('carte_paroisses.0.slug', $avecPosition->slug));
    }
}
